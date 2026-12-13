<?php

/**
 * Helper for per-device persistent WebView sessions, target URL normalization,
 * and URL lock enforcement for smis_adm_user_auth tokens.
 */
class DeviceLocker
{
    const COOKIE_NAME = "smis_device";
    const COOKIE_LIFETIME_SECONDS = 315360000; // 10 years (matches User no_timeout expiry)

    /**
     * Validate and normalize target_url into a safe SMIS-relative path+query string.
     * Empty string means unrestricted ("Free") mode.
     *
     * @param string $rawUrl
     * @param string|null $baseUrl
     * @return array{valid:bool,url:string,message:string}
     */
    public static function validateTargetUrl($rawUrl, $baseUrl = null)
    {
        $url = trim((string) $rawUrl);
        if ($url === "") {
            return array("valid" => true, "url" => "", "message" => "");
        }

        if (preg_match('/[\r\n\0]/', $url)) {
            return array("valid" => false, "url" => "", "message" => "Target URL contains invalid control characters.");
        }

        if (preg_match('/^\s*(javascript|data|vbscript)\s*:/i', $url)) {
            return array("valid" => false, "url" => "", "message" => "Target URL scheme is not allowed.");
        }

        if (strpos($url, "//") === 0) {
            return array("valid" => false, "url" => "", "message" => "Protocol-relative URLs are not allowed.");
        }

        if ($baseUrl === null) {
            $baseUrl = function_exists("get_base_url") ? get_base_url() : "";
        }
        $baseUrl = trim((string) $baseUrl);

        if (preg_match('#^https?://#i', $url)) {
            $parsedTarget = parse_url($url);
            $parsedBase = $baseUrl !== "" ? parse_url($baseUrl) : false;
            if (!is_array($parsedTarget) || empty($parsedTarget["host"])) {
                return array("valid" => false, "url" => "", "message" => "Target URL is malformed.");
            }
            if (!is_array($parsedBase) || empty($parsedBase["host"])) {
                return array("valid" => false, "url" => "", "message" => "Use a relative internal path for Target URL.");
            }

            $targetHost = strtolower($parsedTarget["host"]);
            $baseHost = strtolower($parsedBase["host"]);
            $targetPort = isset($parsedTarget["port"]) ? intval($parsedTarget["port"]) : null;
            $basePort = isset($parsedBase["port"]) ? intval($parsedBase["port"]) : null;
            if ($targetHost !== $baseHost || $targetPort !== $basePort) {
                return array("valid" => false, "url" => "", "message" => "External URLs are not allowed for Target URL.");
            }

            $basePath = isset($parsedBase["path"]) ? rtrim((string) $parsedBase["path"], "/") : "";
            $targetPath = isset($parsedTarget["path"]) ? (string) $parsedTarget["path"] : "/";
            if ($basePath !== "") {
                if (strpos($targetPath, $basePath) !== 0) {
                    return array("valid" => false, "url" => "", "message" => "Target URL path must stay inside SMIS base path.");
                }
                $targetPath = substr($targetPath, strlen($basePath));
            }

            $rebuilt = ltrim((string) $targetPath, "/");
            if (isset($parsedTarget["query"]) && $parsedTarget["query"] !== "") {
                $rebuilt .= "?" . $parsedTarget["query"];
            }
            if (isset($parsedTarget["fragment"]) && $parsedTarget["fragment"] !== "") {
                $rebuilt .= "#" . $parsedTarget["fragment"];
            }
            $url = $rebuilt;
        } else {
            while (strpos($url, "./") === 0) {
                $url = substr($url, 2);
            }
            $url = ltrim($url, "/");
        }

        if ($url === "") {
            $url = "index.php";
        }

        if (strlen($url) > 512) {
            return array("valid" => false, "url" => "", "message" => "Target URL exceeds maximum length of 512 characters.");
        }

        return array("valid" => true, "url" => $url, "message" => "");
    }

    /**
     * Normalize target_url, returning empty string when blank or invalid.
     */
    public static function normalizeTargetUrl($rawUrl, $baseUrl = null)
    {
        $res = self::validateTargetUrl($rawUrl, $baseUrl);
        return $res["valid"] ? $res["url"] : "";
    }

    /**
     * Build an absolute redirect URL for the given relative target_url.
     */
    public static function buildAbsoluteUrl($targetUrl, $baseUrl = null)
    {
        if ($baseUrl === null) {
            $baseUrl = function_exists("get_base_url") ? get_base_url() : "";
        }
        $baseUrl = rtrim(trim((string) $baseUrl), "/");
        $normalized = self::normalizeTargetUrl($targetUrl, $baseUrl);
        if ($normalized === "") {
            return $baseUrl !== "" ? $baseUrl . "/" : "index.php";
        }
        return ($baseUrl !== "" ? $baseUrl . "/" : "") . ltrim($normalized, "/");
    }

    /**
     * Bind the current HTTP response and PHP session to a device auth row and issue
     * a persistent HttpOnly smis_device cookie.
     */
    public static function startDeviceSession(UserAuthManager $manager, $auth, $refreshCookieSecret = true)
    {
        if ($auth == null || !isset($auth->id)) {
            return false;
        }

        $authId = intval($auth->id);
        $targetUrl = self::normalizeTargetUrl(isset($auth->target_url) ? $auth->target_url : "");

        setSession("device_auth_id", $authId);
        setSession("device_target_url", $targetUrl);

        if ($refreshCookieSecret || trim((string) ($auth->device_cookie_hash ?? "")) === "") {
            $secret = $manager->generateDeviceCookieSecret();
            $hash = hash("sha256", $secret);
            if ($manager->setDeviceCookieHash($authId, $hash)) {
                setSMISCookie(self::COOKIE_NAME, $authId . ":" . $secret, time() + self::COOKIE_LIFETIME_SECONDS);
            }
        } elseif (issetHasCookie(self::COOKIE_NAME)) {
            setSMISCookie(self::COOKIE_NAME, getCookie(self::COOKIE_NAME), time() + self::COOKIE_LIFETIME_SECONDS);
        }

        return true;
    }

    /**
     * Clear active device session markers and expire the persistent device cookie.
     */
    public static function clearDeviceSessionAndCookie()
    {
        if (function_exists("unsetSession")) {
            unsetSession("device_auth_id");
            unsetSession("device_target_url");
        }
        if (function_exists("unsetSMISCookie")) {
            unsetSMISCookie(self::COOKIE_NAME);
        }
    }

    /**
     * Fetch active smis_adm_user_auth row by ID via $wpdb (safe before Database $db init).
     */
    public static function getActiveAuthById($wpdb, $authId)
    {
        $authId = intval($authId);
        if ($wpdb == null || $authId <= 0) {
            return null;
        }
        try {
            $query = "SELECT * FROM smis_adm_user_auth WHERE id='" . $authId . "' AND is_active='1' AND prop!='del' LIMIT 1";
            return $wpdb->get_row($query);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Validate <auth_id>:<raw_secret> cookie against smis_adm_user_auth.device_cookie_hash via $wpdb.
     */
    public static function validateCookieValue($wpdb, $cookieValue)
    {
        $raw = trim((string) $cookieValue);
        if ($wpdb == null || $raw === "" || strpos($raw, ":") === false) {
            return null;
        }

        $parts = explode(":", $raw, 2);
        if (count($parts) !== 2 || !ctype_digit($parts[0])) {
            return null;
        }

        $authId = intval($parts[0]);
        $secret = trim((string) $parts[1]);
        if ($authId <= 0 || strlen($secret) !== 64 || !ctype_xdigit($secret)) {
            return null;
        }

        $row = self::getActiveAuthById($wpdb, $authId);
        if ($row == null) {
            return null;
        }

        $storedHash = trim((string) ($row->device_cookie_hash ?? ""));
        if (strlen($storedHash) !== 64 || !ctype_xdigit($storedHash)) {
            return null;
        }

        $computed = hash("sha256", $secret);
        if (!self::safeHashEquals($storedHash, $computed)) {
            return null;
        }

        return $row;
    }

    /**
     * Verify an active PHP session tied to a device_auth_id against smis_adm_user_auth.
     * Refreshes device_target_url from the latest DB row so server edits apply on reload.
     *
     * @return array{valid:bool,auth:object|null}
     */
    public static function verifyActiveDeviceSession($wpdb, $userId)
    {
        if (!issetSession("device_auth_id")) {
            return array("valid" => true, "auth" => null);
        }

        $deviceAuthId = intval(getSession("device_auth_id"));
        if ($deviceAuthId <= 0) {
            self::clearDeviceSessionAndCookie();
            return array("valid" => false, "auth" => null);
        }

        $auth = self::getActiveAuthById($wpdb, $deviceAuthId);
        if ($auth == null || intval($auth->user_id) !== intval($userId)) {
            self::clearDeviceSessionAndCookie();
            return array("valid" => false, "auth" => null);
        }

        // If a persistent device cookie hash is registered for this token, verify the browser cookie too.
        $storedHash = trim((string) ($auth->device_cookie_hash ?? ""));
        if ($storedHash !== "") {
            if (!issetHasCookie(self::COOKIE_NAME)) {
                self::clearDeviceSessionAndCookie();
                return array("valid" => false, "auth" => null);
            }
            $cookieAuth = self::validateCookieValue($wpdb, getCookie(self::COOKIE_NAME));
            if ($cookieAuth == null || intval($cookieAuth->id) !== $deviceAuthId) {
                self::clearDeviceSessionAndCookie();
                return array("valid" => false, "auth" => null);
            }
        }

        setSession("device_target_url", self::normalizeTargetUrl($auth->target_url ?? ""));
        return array("valid" => true, "auth" => $auth);
    }

    /**
     * Recover an expired PHP session using the smis_device persistent cookie.
     */
    public static function recoverFromCookie($wpdb, User $user)
    {
        if ($wpdb == null || !issetHasCookie(self::COOKIE_NAME)) {
            return false;
        }

        $auth = self::validateCookieValue($wpdb, getCookie(self::COOKIE_NAME));
        if ($auth == null) {
            unsetSMISCookie(self::COOKIE_NAME);
            return false;
        }

        if (!$user->loadUser($auth->user_id) || $user->isRevokeAccess()) {
            unsetSMISCookie(self::COOKIE_NAME);
            return false;
        }

        if (!$user->establishDeviceSession(true)) {
            unsetSMISCookie(self::COOKIE_NAME);
            return false;
        }

        setSession("device_auth_id", intval($auth->id));
        setSession("device_target_url", self::normalizeTargetUrl($auth->target_url ?? ""));
        setSMISCookie(self::COOKIE_NAME, getCookie(self::COOKIE_NAME), time() + self::COOKIE_LIFETIME_SECONDS);
        return true;
    }

    /**
     * Whether the current session is a locked device token (target_url is non-empty).
     */
    public static function isLockedSession()
    {
        if (!function_exists("issetSession") || !issetSession("device_auth_id")) {
            return false;
        }
        return intval(getSession("device_auth_id")) > 0 && self::getLockedTargetUrl() !== "";
    }

    /**
     * Return the active session's locked target_url, or empty string when unrestricted.
     */
    public static function getLockedTargetUrl()
    {
        if (!function_exists("issetSession") || !issetSession("device_auth_id")) {
            return "";
        }
        if (intval(getSession("device_auth_id")) <= 0 || !issetSession("device_target_url")) {
            return "";
        }
        return trim((string) getSession("device_target_url"));
    }

    /**
     * Determine whether an incoming GET request matches the locked target_url.
     */
    public static function isCurrentRequestAllowed($targetUrl, $requestUri = null, $queryParams = null, $baseUrl = null, $virtualPath = null)
    {
        $target = self::normalizeTargetUrl($targetUrl, $baseUrl);
        if ($target === "") {
            return true;
        }

        if ($queryParams === null) {
            $queryParams = $_GET;
        }
        if ($requestUri === null) {
            $requestUri = isset($_SERVER["REQUEST_URI"]) ? (string) $_SERVER["REQUEST_URI"] : "";
        }
        if ($baseUrl === null) {
            $baseUrl = function_exists("get_base_url") ? get_base_url() : "";
        }
        if ($virtualPath === null) {
            global $VIRTUAL_PATH;
            $virtualPath = isset($VIRTUAL_PATH) ? (string) $VIRTUAL_PATH : "";
        }

        $normVpath = trim(strtolower((string) $virtualPath), "/");
        if ($normVpath === "sapi/user/login" || (isset($queryParams["smis_direct"]) && trim((string) $queryParams["smis_direct"]) === "ulogin")) {
            return true;
        }

        $parsedTarget = parse_url($target);
        $targetPath = isset($parsedTarget["path"]) ? (string) $parsedTarget["path"] : "";
        $targetQuery = array();
        if (isset($parsedTarget["query"]) && $parsedTarget["query"] !== "") {
            parse_str($parsedTarget["query"], $targetQuery);
        }

        $normTargetPath = self::normalizeRoutePath($targetPath);

        $parsedReqPath = parse_url($requestUri, PHP_URL_PATH);
        $reqPath = is_string($parsedReqPath) ? $parsedReqPath : "";
        $basePath = $baseUrl !== "" ? (string) parse_url($baseUrl, PHP_URL_PATH) : "";
        $basePath = rtrim(trim($basePath), "/");
        if ($basePath !== "" && strpos($reqPath, $basePath) === 0) {
            $reqPath = substr($reqPath, strlen($basePath));
        }
        $normReqPath = self::normalizeRoutePath($reqPath);

        if ($normReqPath !== $normTargetPath) {
            $vpathStripped = self::normalizeRoutePath($virtualPath);
            if ($vpathStripped === "" || $vpathStripped !== $normTargetPath) {
                return false;
            }
        }

        foreach ($targetQuery as $k => $v) {
            if (!isset($queryParams[$k]) || (string) $queryParams[$k] !== (string) $v) {
                return false;
            }
        }

        // Prevent overriding frontpage or direct service flags when not part of target_url.
        if (!isset($targetQuery["smis-frontpage"]) && isset($queryParams["smis-frontpage"]) && (string) $queryParams["smis-frontpage"] === "1") {
            return false;
        }
        if (!isset($targetQuery["smis_direct"]) && isset($queryParams["smis_direct"]) && trim((string) $queryParams["smis_direct"]) !== "") {
            return false;
        }

        return true;
    }

    /**
     * Detect whether an incoming UI/AJAX request targets administrative modules.
     */
    public static function isAdminRequestBlocked($post = null, $get = null)
    {
        if ($post === null) {
            $post = $_POST;
        }
        if ($get === null) {
            $get = $_GET;
        }

        if (isset($post["page"]) && trim((string) $post["page"]) === "smis-administrator") {
            return true;
        }
        if (isset($post["prototype_implement"]) && strpos(trim((string) $post["prototype_implement"]), "smis-administrator") === 0) {
            return true;
        }
        if (isset($get["page"]) && trim((string) $get["page"]) === "smis-administrator") {
            return true;
        }
        return false;
    }

    private static function safeHashEquals($expected, $actual)
    {
        if (function_exists("hash_equals")) {
            return hash_equals((string) $expected, (string) $actual);
        }
        return (string) $expected === (string) $actual;
    }

    private static function normalizeRoutePath($path)
    {
        $path = trim(trim((string) $path), "/");
        if ($path === "" || strcasecmp($path, "index.php") === 0) {
            return "index.php";
        }
        $path = preg_replace('#/index\.php$#i', "", $path);
        return trim((string) $path, "/");
    }
}
