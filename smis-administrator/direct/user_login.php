<?php

global $db;

require_once "smis-administrator/class/UserAuthManager.php";
require_once "smis-administrator/class/DeviceBindRequestManager.php";
require_once "smis-base/class/DeviceLocker.php";

$mode = isset($_POST["mode"]) ? $_POST["mode"] : (isset($_GET["mode"]) ? $_GET["mode"] : "");
$mode = strtolower(trim((string) $mode));

if (!function_exists("smis_user_login_resolve_param")) {
    function smis_user_login_resolve_param($postKey, $getKey = null, $serverKey = null)
    {
        if (isset($_POST[$postKey]) && trim((string) $_POST[$postKey]) !== "") {
            return trim((string) $_POST[$postKey]);
        }
        if ($getKey !== null && isset($_GET[$getKey]) && trim((string) $_GET[$getKey]) !== "") {
            return trim((string) $_GET[$getKey]);
        }
        if ($serverKey !== null && isset($_SERVER[$serverKey]) && trim((string) $_SERVER[$serverKey]) !== "") {
            return trim((string) $_SERVER[$serverKey]);
        }
        return "";
    }
}

if (!function_exists("smis_user_login_extract_bearer")) {
    function smis_user_login_extract_bearer()
    {
        if (function_exists("smis_direct_get_bearer_token")) {
            return smis_direct_get_bearer_token();
        }
        $header = "";
        if (isset($_SERVER["HTTP_AUTHORIZATION"])) {
            $header = $_SERVER["HTTP_AUTHORIZATION"];
        } else if (isset($_SERVER["Authorization"])) {
            $header = $_SERVER["Authorization"];
        } else if (function_exists("apache_request_headers")) {
            $headers = apache_request_headers();
            if (isset($headers["Authorization"])) {
                $header = $headers["Authorization"];
            } else if (isset($headers["authorization"])) {
                $header = $headers["authorization"];
            }
        }
        $header = trim((string) $header);
        if ($header !== "" && stripos($header, "Bearer ") === 0) {
            return trim(substr($header, 7));
        }
        $bearer = smis_user_login_resolve_param("bearer", "bearer");
        if ($bearer !== "") {
            return $bearer;
        }
        return smis_user_login_resolve_param("token", "token");
    }
}

if ($mode === "request_bind") {
    if (!headers_sent()) {
        header("Content-Type: application/json; charset=utf-8");
        header("Cache-Control: no-store, no-cache, must-revalidate");
    }
    $deviceId = smis_user_login_resolve_param("device_id", "device_id", "HTTP_X_DEVICE_ID");
    if ($deviceId === "") {
        $deviceId = smis_user_login_resolve_param("mac_address", "mac_address");
    }
    $deviceName = smis_user_login_resolve_param("device_name", "device_name", "HTTP_X_DEVICE_NAME");
    $requestSecret = smis_user_login_resolve_param("request_secret", "request_secret", "HTTP_X_BIND_SECRET");

    $reqManager = new DeviceBindRequestManager($db);
    $result = $reqManager->createOrRefreshRequest($deviceId, $deviceName, $requestSecret, getClientIP());
    if (empty($result["status"])) {
        echo json_encode(array(
            "status" => "error",
            "message" => isset($result["message"]) ? $result["message"] : "Failed to submit bind request.",
            "data" => array()
        ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return;
    }

    $req = $result["request"];
    echo json_encode(array(
        "status" => "pending",
        "message" => $result["message"],
        "data" => array(
            "request_id" => intval($req->id),
            "device_id" => (string) $req->device_id,
            "device_name" => (string) $req->device_name,
            "pairing_code" => (string) $req->pairing_code,
            "expires_in_seconds" => intval($result["expires_in_seconds"]),
            "expires_time" => (string) $req->expires_time,
        )
    ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    return;
}

if ($mode === "check_bind") {
    if (!headers_sent()) {
        header("Content-Type: application/json; charset=utf-8");
        header("Cache-Control: no-store, no-cache, must-revalidate");
    }
    $deviceId = smis_user_login_resolve_param("device_id", "device_id", "HTTP_X_DEVICE_ID");
    if ($deviceId === "") {
        $deviceId = smis_user_login_resolve_param("mac_address", "mac_address");
    }
    $requestSecret = smis_user_login_resolve_param("request_secret", "request_secret", "HTTP_X_BIND_SECRET");

    $reqManager = new DeviceBindRequestManager($db);
    $check = $reqManager->checkRequestStatus($deviceId, $requestSecret);
    echo json_encode(array(
        "status" => isset($check["status"]) ? $check["status"] : "error",
        "message" => isset($check["message"]) ? $check["message"] : "",
        "data" => isset($check["data"]) ? $check["data"] : array(),
    ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    return;
}

if ($mode === "launch") {
    $deviceId = smis_user_login_resolve_param("device_id", "device_id", "HTTP_X_DEVICE_ID");
    if ($deviceId === "") {
        $deviceId = smis_user_login_resolve_param("mac_address", "mac_address");
    }
    $deviceName = smis_user_login_resolve_param("device_name", "device_name", "HTTP_X_DEVICE_NAME");
    $utcTimestamp = smis_user_login_resolve_param("utc_timestamp", "utc_timestamp", "HTTP_X_SMIS_UTC_TIMESTAMP");
    if ($utcTimestamp === "") {
        $utcTimestamp = smis_user_login_resolve_param("timestamp", "timestamp");
    }
    $bearer = smis_user_login_extract_bearer();
    $wantsJson = strtolower(smis_user_login_resolve_param("format", "format")) === "json";

    $manager = new UserAuthManager($db);
    $validated = $manager->validateBearerAccess($deviceId, $utcTimestamp, $bearer);
    if (!$validated["status"]) {
        if (!headers_sent()) {
            header("HTTP/1.1 401 Unauthorized");
            header("Content-Type: application/json; charset=utf-8");
        }
        echo json_encode(array(
            "status" => "error",
            "message" => $validated["message"],
            "data" => array()
        ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return;
    }

    $auth = $validated["auth"];
    $authUser = new User();
    $authUser->setAutonomous(getSettings($db, "smis_autonomous_id", ""));
    $userRow = $authUser->getUserByUsername($auth->username);
    if ($userRow == null || (isset($userRow->revoke_access) && intval($userRow->revoke_access) === 1) || !$authUser->loginByUsername($auth->username)) {
        if (!headers_sent()) {
            header("HTTP/1.1 401 Unauthorized");
            header("Content-Type: application/json; charset=utf-8");
        }
        echo json_encode(array(
            "status" => "error",
            "message" => "User access has been disabled or is no longer available.",
            "data" => array()
        ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return;
    }

    if (!$authUser->establishDeviceSession(false)) {
        if (!headers_sent()) {
            header("HTTP/1.1 401 Unauthorized");
            header("Content-Type: application/json; charset=utf-8");
        }
        echo json_encode(array(
            "status" => "error",
            "message" => "Unable to establish device session.",
            "data" => array()
        ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return;
    }

    DeviceLocker::startDeviceSession($manager, $auth, true);
    $manager->touchLogin($auth->id, getClientIP(), $deviceName);

    $targetUrl = DeviceLocker::normalizeTargetUrl(isset($auth->target_url) ? $auth->target_url : "");
    $redirectTarget = $targetUrl;
    if ($redirectTarget === "") {
        $requestedRedirect = smis_user_login_resolve_param("redirect", "redirect");
        $redirectValidation = DeviceLocker::validateTargetUrl($requestedRedirect);
        if ($redirectValidation["valid"] && $redirectValidation["url"] !== "") {
            $redirectTarget = $redirectValidation["url"];
        }
    } else if (isset($_COOKIE["smis-index"]) && !headers_sent()) {
        unset($_COOKIE["smis-index"]);
        setcookie("smis-index", "", time() - 3600, "/");
    }

    $redirectAbsoluteUrl = DeviceLocker::buildAbsoluteUrl($redirectTarget);

    if ($wantsJson) {
        if (!headers_sent()) {
            header("Content-Type: application/json; charset=utf-8");
        }
        echo json_encode(array(
            "status" => "success",
            "message" => "Device launch authorized.",
            "data" => array(
                "auth_id" => intval($auth->id),
                "username" => $auth->username,
                "device_id" => $deviceId,
                "target_url" => $targetUrl,
                "is_locked" => $targetUrl !== "",
                "redirect_url" => $redirectAbsoluteUrl
            )
        ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return;
    }

    if (!headers_sent()) {
        header("Location: " . $redirectAbsoluteUrl, true, 302);
    }
    echo "<meta http-equiv='refresh' content='0;url=" . htmlspecialchars($redirectAbsoluteUrl, ENT_QUOTES, "UTF-8") . "' />";
    return;
}

if (!headers_sent()) {
    header("Content-Type: application/json; charset=utf-8");
}

$token = isset($_POST["token"]) ? $_POST["token"] : (isset($_GET["token"]) ? $_GET["token"] : "");
$deviceId = isset($_POST["device_id"]) ? $_POST["device_id"] : (isset($_POST["mac_address"]) ? $_POST["mac_address"] : (isset($_GET["device_id"]) ? $_GET["device_id"] : ""));
$deviceName = isset($_POST["device_name"]) ? $_POST["device_name"] : (isset($_GET["device_name"]) ? $_GET["device_name"] : "");

$token = trim((string) $token);
$deviceId = trim((string) $deviceId);
$deviceName = trim((string) $deviceName);

$response = array(
    "status" => "error",
    "message" => "Login by token failed.",
    "data" => array()
);

if ($token == "") {
    $response["message"] = "Token is required.";
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    return;
}

if ($deviceId == "") {
    $response["message"] = "Device ID is required.";
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    return;
}

$manager = new UserAuthManager($db);
$auth = $manager->getByToken($token);

if ($auth == null) {
    $response["message"] = "Token not found or already revoked.";
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    return;
}

if (!isset($auth->device_id) || trim($auth->device_id) == "") {
    $manager->bindDevice($auth->id, $deviceId, $deviceName);
    $auth = $manager->getByToken($token);
} else if (trim($auth->device_id) != $deviceId) {
    $response["message"] = "This token is already bound to another device.";
    $response["data"] = array(
        "label" => isset($auth->token_label) ? $auth->token_label : "",
        "token_label" => isset($auth->token_label) ? $auth->token_label : "",
        "device_name" => isset($auth->device_name) ? $auth->device_name : ""
    );
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    return;
}

$authUser = new User();
$authUser->setAutonomous(getSettings($db, "smis_autonomous_id", ""));

if (!$authUser->loginByUsername($auth->username)) {
    $response["message"] = "User for this token is no longer available.";
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    return;
}

$userRow = $authUser->getUserByUsername($auth->username);
if ($userRow == null || (isset($userRow->revoke_access) && $userRow->revoke_access == "1")) {
    $response["message"] = "User access has been disabled.";
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    return;
}

$authUser->establishDeviceSession(false);
$manager->touchLogin($auth->id, getClientIP(), $deviceName);
$freshUser = $authUser->getUserByUsername($auth->username);
$utcTimestamp = time();
$bearer = UserAuthManager::generateBearer($auth->token, $deviceId, $utcTimestamp);
$bearerTimeLimit = UserAuthManager::getBearerTimeLimit($db);
$normalizedTargetUrl = DeviceLocker::normalizeTargetUrl(isset($auth->target_url) ? $auth->target_url : "");
$launchUrl = rtrim(get_base_url(), "/") . "/sapi/user/login?mode=launch";

$response["status"] = "success";
$response["message"] = "Login by token success.";
$response["data"] = array(
    "session" => getSession("session"),
    "user_id" => $freshUser != null ? $freshUser->id : "",
    "username" => $auth->username,
    "userphoto" => get_fileurl($freshUser->foto),
    "useremail" => $freshUser->email,
    "realname" => $freshUser != null ? $freshUser->realname : "",
    "authority" => $freshUser != null ? $freshUser->authority : "",
    "device_id" => $deviceId,
    "device_name" => $deviceName,
    "auth_token" => $auth->token,
    "bearer" => $bearer,
    "bearer_utc_timestamp" => $utcTimestamp,
    "bearer_utc_time" => gmdate("Y-m-d H:i:s", $utcTimestamp),
    "bearer_time_limit" => $bearerTimeLimit,
    "label" => isset($auth->token_label) ? $auth->token_label : "",
    "token_label" => isset($auth->token_label) ? $auth->token_label : "",
    "target_url" => $normalizedTargetUrl,
    "absolute_target_url" => $normalizedTargetUrl !== "" ? DeviceLocker::buildAbsoluteUrl($normalizedTargetUrl) : "",
    "is_locked" => $normalizedTargetUrl !== "",
    "launch_url" => $launchUrl,
    "token_created_time" => isset($auth->created_time) ? $auth->created_time : "",
    "token_bind_time" => isset($auth->bind_time) ? $auth->bind_time : "",
    "token_last_used_time" => date("Y-m-d H:i:s"),
    "token_last_used_ip" => getClientIP(),
    "smis_base_url" => get_base_url(),
    "autonomous_id" => getSettings($db, "smis_autonomous_id", ""),
    "autonomous_name" => getSettings($db, "smis_autonomous_title", ""),
    "logo" => getLogo(),
);

echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
