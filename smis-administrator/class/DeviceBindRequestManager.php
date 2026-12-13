<?php

require_once "smis-base/class/DeviceLocker.php";
require_once "smis-base/class/Notification.php";
require_once "smis-administrator/class/UserAuthManager.php";
require_once "smis-framework/smis/log/User.php";

/**
 * Manages self-service device bind requests submitted from Kiosk clients
 * until an Administrator or Operator approves and assigns target user + URL.
 */
class DeviceBindRequestManager
{
    const DEFAULT_TTL_SECONDS = 1800; // 30 minutes
    const CONSUMED_GRACE_SECONDS = 120; // Allow polling retry right after pickup

    private $db;
    private $table;

    public function __construct(Database $db)
    {
        $this->db = $db;
        $this->ensureTable();
        $this->table = new DBTable($db, "smis_adm_device_bind_request");
    }

    public function ensureTable()
    {
        $wpdb = $this->db->getWPDB();
        if ($wpdb != null && !$wpdb->is_exist("smis_adm_device_bind_request")) {
            require_once "smis-administrator/resource/database/table/smis_adm_device_bind_request.php";
        }
    }

    public static function generatePairingCode()
    {
        $alphabet = "ABCDEFGHJKLMNPQRSTUVWXYZ23456789";
        $len = strlen($alphabet);
        $code = "";
        for ($i = 0; $i < 6; $i++) {
            try {
                $idx = random_int(0, $len - 1);
            } catch (Exception $e) {
                $idx = mt_rand(0, $len - 1);
            }
            $code .= $alphabet[$idx];
        }
        return substr($code, 0, 3) . "-" . substr($code, 3, 3);
    }

    public static function hashSecret($secret)
    {
        return hash("sha256", trim((string) $secret));
    }

    private static function safeHashEquals($expected, $actual)
    {
        if (function_exists("hash_equals")) {
            return hash_equals((string) $expected, (string) $actual);
        }
        return (string) $expected === (string) $actual;
    }

    public function createOrRefreshRequest($deviceId, $deviceName, $requestSecret, $ipAddress = "")
    {
        $deviceId = substr(trim((string) $deviceId), 0, 128);
        $deviceName = substr(trim((string) $deviceName), 0, 128);
        $requestSecret = trim((string) $requestSecret);
        $ipAddress = substr(trim((string) $ipAddress), 0, 64);

        if ($deviceId === "") {
            return array("status" => false, "message" => "Device ID is required.");
        }
        if (strlen($requestSecret) < 16) {
            return array("status" => false, "message" => "Valid request secret is required.");
        }
        if ($deviceName === "") {
            $deviceName = "Android Kiosk";
        }

        $nowTs = time();
        $nowStr = date("Y-m-d H:i:s", $nowTs);
        $expiresTs = $nowTs + self::DEFAULT_TTL_SECONDS;
        $expiresStr = date("Y-m-d H:i:s", $expiresTs);
        $secretHash = self::hashSecret($requestSecret);

        $safeDeviceId = addslashes($deviceId);
        $existing = $this->db->get_row(
            "SELECT * FROM smis_adm_device_bind_request
             WHERE device_id='" . $safeDeviceId . "' AND status='pending' AND prop!='del'
             ORDER BY id DESC LIMIT 1"
        );

        $requestId = 0;
        $pairingCode = "";
        if ($existing != null && strtotime((string) ($existing->expires_time ?? "")) >= $nowTs) {
            $requestId = intval($existing->id);
            $pairingCode = trim((string) ($existing->pairing_code ?? ""));
            if ($pairingCode === "") {
                $pairingCode = self::generatePairingCode();
            }
            $this->table->update(array(
                "device_name" => $deviceName,
                "pairing_code" => $pairingCode,
                "request_secret_hash" => $secretHash,
                "requested_ip" => $ipAddress,
                "updated_time" => $nowStr,
                "expires_time" => $expiresStr,
            ), array("id" => $requestId));
        } else {
            // Expire any stale pending rows for this device_id before inserting a new one
            $this->expirePendingByDevice($deviceId, $nowStr);
            $pairingCode = self::generatePairingCode();
            $this->table->insert(array(
                "device_id" => $deviceId,
                "device_name" => $deviceName,
                "pairing_code" => $pairingCode,
                "request_secret_hash" => $secretHash,
                "requested_ip" => $ipAddress,
                "status" => "pending",
                "target_user_id" => 0,
                "target_username" => "",
                "token_label" => $deviceName,
                "target_url" => "",
                "auth_id" => 0,
                "approved_by" => "",
                "created_time" => $nowStr,
                "updated_time" => $nowStr,
                "expires_time" => $expiresStr,
                "approved_time" => "0000-00-00 00:00:00",
            ));
            $requestId = intval($this->table->get_inserted_id());
        }

        $row = $this->getById($requestId);
        $this->notifyManagers($row);

        return array(
            "status" => true,
            "message" => "Bind request sent to administrators.",
            "request" => $row,
            "expires_in_seconds" => self::DEFAULT_TTL_SECONDS,
        );
    }

    private function expirePendingByDevice($deviceId, $nowStr)
    {
        $safeDeviceId = addslashes($deviceId);
        $rows = $this->db->get_result(
            "SELECT id FROM smis_adm_device_bind_request
             WHERE device_id='" . $safeDeviceId . "' AND status='pending' AND prop!='del'"
        );
        if (is_array($rows)) {
            foreach ($rows as $row) {
                if (isset($row->id)) {
                    $this->table->update(array(
                        "status" => "expired",
                        "updated_time" => $nowStr,
                    ), array("id" => intval($row->id)));
                }
            }
        }
    }

    private function getManagerUsernamesByRole($role)
    {
        $safeRole = addslashes($role);
        $rows = $this->db->get_result(
            "SELECT username FROM smis_adm_user
             WHERE authority='" . $safeRole . "' AND prop!='del' AND (revoke_access IS NULL OR revoke_access=0)"
        );
        $names = array();
        if (is_array($rows)) {
            foreach ($rows as $r) {
                $uname = trim((string) ($r->username ?? ""));
                if ($uname !== "") {
                    $names[] = $uname;
                }
            }
        }
        return implode(" ", $names);
    }

    private function notifyManagers($req)
    {
        if ($req == null) {
            return;
        }
        $reqId = intval($req->id);
        $devLabel = trim((string) ($req->device_name ?? "Android Kiosk"));
        $code = trim((string) ($req->pairing_code ?? ""));
        $ip = trim((string) ($req->requested_ip ?? ""));

        $msg = "Device Bind Request: " . $devLabel . " (ID: " . $req->device_id . ", Code: " . $code . ")"
            . ($ip !== "" ? " from " . $ip : "") . " — open User Management -> Bind Device to approve.";

        $admins = $this->getManagerUsernamesByRole("administrator");
        $operators = $this->getManagerUsernamesByRole("operator");

        $notif = new Notification($this->db);
        $hasAny = false;
        if ($admins !== "") {
            $keyAdm = md5("bindreq-adm-" . $reqId . "-" . ($req->updated_time ?? ""));
            $notif->addNotification("Device Bind Request", $keyAdm, $msg, "smis-administrator", "user", $admins);
            $hasAny = true;
        }
        if ($operators !== "") {
            $keyOp = md5("bindreq-op-" . $reqId . "-" . ($req->updated_time ?? ""));
            $notif->addNotification("Device Bind Request", $keyOp, $msg, "smis-administrator", "user_operator", $operators);
            $hasAny = true;
        }
        if ($hasAny) {
            $notif->commit();
        }
    }

    private function markRequestNotificationsRead($req)
    {
        if ($req == null) {
            return;
        }
        $code = trim((string) ($req->pairing_code ?? ""));
        if ($code === "") {
            return;
        }
        $admins = $this->getManagerUsernamesByRole("administrator");
        $operators = $this->getManagerUsernamesByRole("operator");
        $allManagers = trim($admins . " " . $operators);
        if ($allManagers === "") {
            return;
        }

        $safeCode = addslashes("(Code: " . $code . ")");
        $safeManagers = addslashes(" " . $allManagers);
        $this->db->query(
            "UPDATE smis_base_notification
             SET readby=CONCAT(COALESCE(readby,''), '" . $safeManagers . "')
             WHERE slug='Device Bind Request' AND message LIKE '%" . $safeCode . "%' AND prop!='del'"
        );
    }

    public function getById($id)
    {
        $id = intval($id);
        if ($id <= 0) {
            return null;
        }
        return $this->db->get_row("SELECT * FROM smis_adm_device_bind_request WHERE id='" . $id . "' AND prop!='del' LIMIT 1");
    }

    public function listPendingRequests()
    {
        $rows = $this->db->get_result(
            "SELECT * FROM smis_adm_device_bind_request
             WHERE status='pending' AND prop!='del'
             ORDER BY id DESC"
        );
        if (!is_array($rows)) {
            return array();
        }

        $nowTs = time();
        $active = array();
        foreach ($rows as $row) {
            $expTs = strtotime((string) ($row->expires_time ?? ""));
            if ($expTs !== false && $expTs < $nowTs) {
                $this->table->update(array(
                    "status" => "expired",
                    "updated_time" => date("Y-m-d H:i:s", $nowTs),
                ), array("id" => intval($row->id)));
                continue;
            }
            $active[] = $row;
        }
        return $active;
    }

    public function countPendingRequests()
    {
        return count($this->listPendingRequests());
    }

    public function approveRequest($requestId, $targetUserId, $tokenLabel, $targetUrl, User $actor)
    {
        if ($actor == null || (!$actor->isAdministrator() && $actor->getCapability() !== "operator")) {
            return array("status" => false, "message" => "Only an administrator or operator can approve device bind requests.");
        }

        $req = $this->getById($requestId);
        if ($req == null) {
            return array("status" => false, "message" => "Bind request not found.");
        }
        if ($req->status !== "pending") {
            return array("status" => false, "message" => "This bind request has already been processed (" . $req->status . ").");
        }
        if (strtotime((string) ($req->expires_time ?? "")) < time()) {
            $this->table->update(array(
                "status" => "expired",
                "updated_time" => date("Y-m-d H:i:s"),
            ), array("id" => intval($req->id)));
            return array("status" => false, "message" => "This bind request has expired. Please tap Bind again on the device.");
        }

        $targetUserId = intval($targetUserId);
        if ($targetUserId <= 0) {
            return array("status" => false, "message" => "Please select a target user.");
        }

        $targetUser = new User();
        if (!$targetUser->loadUser($targetUserId) || $targetUser->isRevokeAccess()) {
            return array("status" => false, "message" => "Selected user account is invalid or disabled.");
        }

        if ($actor->getCapability() === "operator" && $targetUser->isAdministrator()) {
            return array("status" => false, "message" => "Operators cannot approve device bindings for an administrator account.");
        }

        $urlCheck = DeviceLocker::validateTargetUrl($targetUrl);
        if (!$urlCheck["valid"]) {
            return array("status" => false, "message" => $urlCheck["message"]);
        }

        $cleanLabel = trim((string) $tokenLabel);
        if ($cleanLabel === "") {
            $cleanLabel = trim((string) ($req->device_name ?? "")) !== "" ? $req->device_name : "Kiosk Device";
        }
        $cleanLabel = substr($cleanLabel, 0, 64);

        $authManager = new UserAuthManager($this->db);
        $created = $authManager->createToken($targetUserId, $targetUser->getUsername(), $cleanLabel, $urlCheck["url"]);
        if ($created == null || !isset($created->id)) {
            return array("status" => false, "message" => "Failed to create device token.");
        }

        $authManager->bindDevice($created->id, $req->device_id, $req->device_name);

        $nowStr = date("Y-m-d H:i:s");
        $this->table->update(array(
            "status" => "approved",
            "target_user_id" => $targetUserId,
            "target_username" => substr((string) $targetUser->getUsername(), 0, 64),
            "token_label" => $cleanLabel,
            "target_url" => substr($urlCheck["url"], 0, 512),
            "auth_id" => intval($created->id),
            "approved_by" => substr((string) $actor->getUsername(), 0, 64),
            "approved_time" => $nowStr,
            "updated_time" => $nowStr,
        ), array("id" => intval($req->id)));

        $this->markRequestNotificationsRead($req);

        return array(
            "status" => true,
            "message" => "Device approved and bound to " . $targetUser->getUsername() . ".",
            "request" => $this->getById($req->id),
            "auth_id" => intval($created->id),
        );
    }

    public function rejectRequest($requestId, User $actor)
    {
        if ($actor == null || (!$actor->isAdministrator() && $actor->getCapability() !== "operator")) {
            return array("status" => false, "message" => "Only an administrator or operator can reject bind requests.");
        }

        $req = $this->getById($requestId);
        if ($req == null) {
            return array("status" => false, "message" => "Bind request not found.");
        }
        if ($req->status !== "pending") {
            return array("status" => false, "message" => "This bind request has already been processed (" . $req->status . ").");
        }

        $this->table->update(array(
            "status" => "rejected",
            "approved_by" => substr((string) $actor->getUsername(), 0, 64),
            "updated_time" => date("Y-m-d H:i:s"),
        ), array("id" => intval($req->id)));

        $this->markRequestNotificationsRead($req);

        return array(
            "status" => true,
            "message" => "Device bind request rejected.",
        );
    }

    public function checkRequestStatus($deviceId, $requestSecret)
    {
        $deviceId = substr(trim((string) $deviceId), 0, 128);
        $requestSecret = trim((string) $requestSecret);
        if ($deviceId === "" || strlen($requestSecret) < 16) {
            return array("status" => "error", "message" => "Device ID and valid request secret are required.");
        }

        $safeDeviceId = addslashes($deviceId);
        $row = $this->db->get_row(
            "SELECT * FROM smis_adm_device_bind_request
             WHERE device_id='" . $safeDeviceId . "' AND prop!='del'
             ORDER BY id DESC LIMIT 1"
        );

        if ($row == null) {
            return array("status" => "error", "message" => "No active bind request found for this device.");
        }

        $expectedHash = trim((string) ($row->request_secret_hash ?? ""));
        if ($expectedHash === "" || !self::safeHashEquals($expectedHash, self::hashSecret($requestSecret))) {
            return array("status" => "error", "message" => "Bind request session mismatch. Please tap Bind again.");
        }

        $nowTs = time();
        $reqStatus = strtolower(trim((string) ($row->status ?? "")));

        if ($reqStatus === "rejected") {
            return array("status" => "rejected", "message" => "This bind request was rejected by an administrator.");
        }
        if ($reqStatus === "expired") {
            return array("status" => "expired", "message" => "Bind request expired. Please tap Bind again.");
        }

        if ($reqStatus === "pending") {
            if (strtotime((string) ($row->expires_time ?? "")) < $nowTs) {
                $this->table->update(array(
                    "status" => "expired",
                    "updated_time" => date("Y-m-d H:i:s", $nowTs),
                ), array("id" => intval($row->id)));
                return array("status" => "expired", "message" => "Bind request expired. Please tap Bind again.");
            }
            return array(
                "status" => "pending",
                "message" => "Waiting for administrator or operator approval.",
                "data" => array(
                    "request_id" => intval($row->id),
                    "pairing_code" => (string) ($row->pairing_code ?? ""),
                    "expires_time" => (string) ($row->expires_time ?? ""),
                ),
            );
        }

        if ($reqStatus === "consumed") {
            $updatedTs = strtotime((string) ($row->updated_time ?? ""));
            if ($updatedTs === false || ($nowTs - $updatedTs) > self::CONSUMED_GRACE_SECONDS) {
                return array("status" => "expired", "message" => "This bind token has already been claimed. Tap Bind again if needed.");
            }
        }

        if ($reqStatus === "approved" || $reqStatus === "consumed") {
            $authManager = new UserAuthManager($this->db);
            $auth = $authManager->getActiveById(intval($row->auth_id));
            if ($auth == null || trim((string) $auth->device_id) !== $deviceId) {
                return array("status" => "error", "message" => "Assigned device token is no longer active.");
            }

            if ($reqStatus === "approved") {
                $this->table->update(array(
                    "status" => "consumed",
                    "updated_time" => date("Y-m-d H:i:s", $nowTs),
                ), array("id" => intval($row->id)));
            }

            $baseUrl = rtrim((string) get_base_url(), "/");
            $baseUrlWithSlash = $baseUrl !== "" ? $baseUrl . "/" : "";
            $targetUrl = DeviceLocker::normalizeTargetUrl(isset($auth->target_url) ? $auth->target_url : "");

            return array(
                "status" => "approved",
                "message" => "Device bind approved.",
                "data" => array(
                    "request_id" => intval($row->id),
                    "auth_id" => intval($auth->id),
                    "token" => (string) $auth->token,
                    "auth_token" => (string) $auth->token,
                    "username" => (string) $auth->username,
                    "label" => (string) ($auth->token_label ?? ""),
                    "token_label" => (string) ($auth->token_label ?? ""),
                    "smis_base_url" => $baseUrlWithSlash,
                    "launch_url" => ($baseUrl !== "" ? $baseUrl : "") . "/sapi/user/login?mode=launch",
                    "target_url" => $targetUrl,
                    "absolute_target_url" => DeviceLocker::buildAbsoluteUrl($targetUrl),
                    "is_locked" => $targetUrl !== "",
                ),
            );
        }

        return array("status" => "error", "message" => "Unknown bind request state.");
    }

    /**
     * Collect bindable Target URL options installed/configured on this SMIS server
     * for the ComponentFactory more_option second chooser modal.
     */
    public static function getBindableTargetUrls(Database $db)
    {
        $items = array();
        $seen = array();

        $addItem = function ($url, $title, $category, $description) use (&$items, &$seen) {
            $norm = DeviceLocker::normalizeTargetUrl($url);
            $key = strtolower(trim((string) $norm));
            if (isset($seen[$key])) {
                return;
            }
            $seen[$key] = true;
            $items[] = array(
                "url" => $norm,
                "title" => $title,
                "category" => $category,
                "description" => $description,
            );
        };

        $addItem("", "Free (Unrestricted)", "Default", "Leave empty to allow unrestricted access to all menus enabled for the assigned user.");
        $addItem("index.php", "SMIS Workspace (Default)", "Default", "Standard logged-in SMIS workspace.");
        $addItem("index.php?smis-frontpage=0", "SMIS Workspace (Skip Frontpage)", "Default", "Direct SMIS workspace bypassing frontpage redirect.");
        $addItem("index.php?smis-frontpage=1", "Default Frontpage", "Frontpage", "Configured frontpage landing.");

        // Plugin frontpages and known kiosk/cashier entry points
        if (function_exists("getListActivePlugins")) {
            $plugins = getListActivePlugins(false);
            if (is_array($plugins)) {
                foreach ($plugins as $name => $link) {
                    if (file_exists($link . "/frontpage.php")) {
                        $addItem(
                            "index.php?smis-frontpage=1&smis-land=" . rawurlencode($link),
                            "Frontpage: " . $name,
                            "Plugin Frontpage",
                            "Landing frontpage provided by plugin " . $link
                        );
                    }
                    if ($link === "boba" || $name === "boba") {
                        $addItem("index.php?kiosk=1", "Boba Self-Order Kiosk", "Kiosk", "Customer self-service kiosk interface.");
                        $addItem("index.php?dfmenu=fp-cashier", "Boba Cashier", "POS", "Direct cashier interface.");
                        $addItem("index.php?smis_direct=boba_employee_attendance&sdp=pwd2&sda=attendance", "Boba Attendance", "Kiosk", "Employee attendance screen.");
                    }
                }
            }
        }

        // Virtual paths from smis_adm_directory (exclude internal sapi endpoints & bind portal itself)
        $dirRows = $db->get_result(
            "SELECT vpath, module, service FROM smis_adm_directory
             WHERE prop!='del' AND (is_disable IS NULL OR is_disable=0) AND vpath!=''
             ORDER BY module ASC, vpath ASC"
        );
        if (is_array($dirRows)) {
            foreach ($dirRows as $row) {
                $vpath = trim((string) ($row->vpath ?? ""), "/");
                if ($vpath === "" || stripos($vpath, "sapi/") === 0 || $vpath === "smis-bind-device") {
                    continue;
                }
                $mod = trim((string) ($row->module ?? "Direct"));
                $svc = trim((string) ($row->service ?? $vpath));
                $addItem($vpath, $mod . " — /" . $vpath, "Virtual Path", "Direct service: " . $svc);
            }
        }

        // Previously used target_url values from existing device tokens
        $usedRows = $db->get_result(
            "SELECT DISTINCT target_url FROM smis_adm_user_auth
             WHERE target_url!='' AND is_active='1' AND prop!='del'
             ORDER BY target_url ASC"
        );
        if (is_array($usedRows)) {
            foreach ($usedRows as $row) {
                $turl = trim((string) ($row->target_url ?? ""));
                if ($turl !== "") {
                    $addItem($turl, "Previously Used: " . $turl, "Saved Preset", "Re-use target URL already configured on another device.");
                }
            }
        }

        return $items;
    }
}
