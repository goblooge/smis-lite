<?php

require_once "smis-base/class/DeviceLocker.php";

class UserAuthManager
{
    private $db;
    private $table;

    public function __construct(Database $db)
    {
        $this->db = $db;
        $this->table = new DBTable($db, "smis_adm_user_auth");
    }

    public static function generateToken()
    {
        try {
            return bin2hex(random_bytes(32));
        } catch (Exception $e) {
            return md5(uniqid("", true) . " " . microtime(true) . " " . rand(0, 999999)) .
                md5(microtime(true) . " " . uniqid("", true));
        }
    }

    public static function getBearerTimeLimit(Database $db)
    {
        $limit = intval(getSettings($db, "smis-bearer-time-limit", "300"));
        if ($limit <= 0) {
            $limit = 300;
        }
        return $limit;
    }

    public static function normalizeUtcTimestamp($utcTimestamp)
    {
        if (is_numeric($utcTimestamp)) {
            return intval($utcTimestamp);
        }
        $utcTimestamp = trim((string) $utcTimestamp);
        if ($utcTimestamp == "") {
            return 0;
        }
        $parsed = strtotime($utcTimestamp . " UTC");
        if ($parsed === false) {
            return 0;
        }
        return intval($parsed);
    }

    public static function generateBearer($token, $deviceId, $utcTimestamp)
    {
        $token = trim((string) $token);
        $deviceId = trim((string) $deviceId);
        $utcTimestamp = self::normalizeUtcTimestamp($utcTimestamp);
        return hash_hmac("sha256", $deviceId . "|" . $utcTimestamp, $token);
    }

    private static function safeHashEquals($expected, $actual)
    {
        if (function_exists("hash_equals")) {
            return hash_equals((string) $expected, (string) $actual);
        }
        return (string) $expected === (string) $actual;
    }

    public function createToken($userId, $username, $label = "", $targetUrl = "")
    {
        $label = trim((string) $label);
        if ($label == "") {
            $label = "Mobile Login";
        }
        $normalizedTargetUrl = DeviceLocker::normalizeTargetUrl($targetUrl);

        $data = array(
            "user_id" => $userId,
            "username" => $username,
            "token" => self::generateToken(),
            "token_label" => substr($label, 0, 64),
            "device_id" => "",
            "device_name" => "",
            "bind_time" => "0000-00-00 00:00:00",
            "created_time" => date("Y-m-d H:i:s"),
            "last_login_time" => "0000-00-00 00:00:00",
            "last_login_ip" => "",
            "target_url" => substr($normalizedTargetUrl, 0, 512),
            "device_cookie_hash" => "",
            "is_active" => "1"
        );

        $this->table->insert($data);
        return $this->table->select($this->table->get_inserted_id());
    }

    public function updateToken($userId, $id, $label, $targetUrl = "")
    {
        $existing = $this->getActiveByUserAndId($userId, $id);
        if ($existing == null) {
            return null;
        }

        $label = trim((string) $label);
        if ($label == "") {
            $label = trim((string) ($existing->token_label ?? "")) !== "" ? $existing->token_label : "Mobile Login";
        }
        $normalizedTargetUrl = DeviceLocker::normalizeTargetUrl($targetUrl);

        $this->table->update(array(
            "token_label" => substr($label, 0, 64),
            "target_url" => substr($normalizedTargetUrl, 0, 512)
        ), array(
            "id" => intval($id),
            "user_id" => intval($userId)
        ));

        return $this->getActiveByUserAndId($userId, $id);
    }

    public function updateTokenTarget($userId, $id, $targetUrl = "")
    {
        $existing = $this->getActiveByUserAndId($userId, $id);
        if ($existing == null) {
            return null;
        }

        $normalizedTargetUrl = DeviceLocker::normalizeTargetUrl($targetUrl);
        $this->table->update(array(
            "target_url" => substr($normalizedTargetUrl, 0, 512)
        ), array(
            "id" => intval($id),
            "user_id" => intval($userId)
        ));

        return $this->getActiveByUserAndId($userId, $id);
    }

    public function getActiveById($id)
    {
        $id = intval($id);
        if ($id <= 0) {
            return null;
        }

        $query = "SELECT * FROM smis_adm_user_auth WHERE id='" . $id . "' AND is_active='1' AND prop!='del' LIMIT 1";
        return $this->db->get_row($query);
    }

    public function getActiveByUserAndId($userId, $id)
    {
        $userId = intval($userId);
        $id = intval($id);
        if ($userId <= 0 || $id <= 0) {
            return null;
        }

        $query = "SELECT * FROM smis_adm_user_auth WHERE id='" . $id . "' AND user_id='" . $userId . "' AND is_active='1' AND prop!='del' LIMIT 1";
        return $this->db->get_row($query);
    }

    public function generateDeviceCookieSecret()
    {
        return self::generateToken();
    }

    public function setDeviceCookieHash($id, $hash)
    {
        $id = intval($id);
        if ($id <= 0) {
            return false;
        }

        $this->table->update(array(
            "device_cookie_hash" => substr(trim((string) $hash), 0, 128)
        ), array("id" => $id));
        return true;
    }

    public function validateDeviceCookie($cookieValue)
    {
        $raw = trim((string) $cookieValue);
        if ($raw === "" || strpos($raw, ":") === false) {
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

        $row = $this->getActiveById($authId);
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

    public function getById($id)
    {
        return $this->table->select($id);
    }

    public function getByUserAndId($userId, $id)
    {
        return $this->table->select(array(
            "id" => $id,
            "user_id" => $userId
        ));
    }

    public function getByToken($token)
    {
        return $this->table->select(array(
            "token" => trim((string) $token),
            "is_active" => "1"
        ));
    }

    public function getByDeviceId($deviceId)
    {
        $deviceId = substr(trim((string) $deviceId), 0, 128);
        if ($deviceId == "") {
            return array();
        }

        $safeDeviceId = addslashes($deviceId);
        $query = "SELECT * FROM smis_adm_user_auth WHERE device_id='" . $safeDeviceId . "' AND is_active='1' AND prop!='del' ORDER BY id DESC";
        $result = $this->db->get_result($query);
        return $result == null ? array() : $result;
    }

    public function getUserTokens($userId)
    {
        $userId = intval($userId);
        if ($userId <= 0) {
            return array();
        }

        $query = "SELECT * FROM smis_adm_user_auth 
            WHERE user_id='" . $userId . "' 
            AND is_active='1' 
            AND prop!='del'
            ORDER BY id DESC";
        $result = $this->db->get_result($query);
        return $result == null ? array() : $result;
    }

    public function getUserTokensByUsername($username)
    {
        $username = trim((string) $username);
        if ($username == "") {
            return array();
        }

        $safeUsername = addslashes($username);
        $query = "SELECT * FROM smis_adm_user_auth 
            WHERE username='" . $safeUsername . "' 
            AND is_active='1' 
            AND prop!='del'
            ORDER BY id DESC";
        $result = $this->db->get_result($query);
        return $result == null ? array() : $result;
    }

    public function getUserTokensFlexible($userId, $username = "")
    {
        $tokens = array();
        $seen = array();

        if (intval($userId) > 0) {
            $tokens = $this->getUserTokens($userId);
            foreach ($tokens as $token) {
                if (isset($token->id)) {
                    $seen[$token->id] = true;
                }
            }
        }

        if (count($tokens) == 0 || trim((string) $username) != "") {
            $fallbackTokens = $this->getUserTokensByUsername($username);
            foreach ($fallbackTokens as $token) {
                $tokenId = isset($token->id) ? $token->id : null;
                if ($tokenId === null || isset($seen[$tokenId])) {
                    continue;
                }
                $tokens[] = $token;
                $seen[$tokenId] = true;
            }
        }

        return $tokens;
    }

    public function revokeToken($userId, $id)
    {
        $token = $this->getByUserAndId($userId, $id);
        if ($token == null) {
            return false;
        }

        $this->table->update(array(
            "is_active" => "0",
            "prop" => "del",
            "device_cookie_hash" => ""
        ), array(
            "id" => $id,
            "user_id" => $userId
        ));
        return true;
    }

    public function bindDevice($id, $deviceId, $deviceName = "")
    {
        $this->table->update(array(
            "device_id" => substr(trim((string) $deviceId), 0, 128),
            "device_name" => substr(trim((string) $deviceName), 0, 128),
            "bind_time" => date("Y-m-d H:i:s")
        ), array("id" => $id));
    }

    public function touchLogin($id, $ipAddress, $deviceName = "")
    {
        $data = array(
            "last_login_time" => date("Y-m-d H:i:s"),
            "last_login_ip" => substr(trim((string) $ipAddress), 0, 64)
        );

        $deviceName = trim((string) $deviceName);
        if ($deviceName != "") {
            $data["device_name"] = substr($deviceName, 0, 128);
        }

        $this->table->update($data, array("id" => $id));
    }

    public function validateBearerAccess($deviceId, $utcTimestamp, $bearer)
    {
        $rawUtcTimestamp = $utcTimestamp;
        $deviceId = substr(trim((string) $deviceId), 0, 128);
        $bearer = trim((string) $bearer);
        $utcTimestamp = self::normalizeUtcTimestamp($utcTimestamp);
        $nowUtc = time();
        $limit = self::getBearerTimeLimit($this->db);
        $debug = array(
            "device_id" => $deviceId,
            "device_id_present" => $deviceId != "",
            "bearer_present" => $bearer != "",
            "bearer_length" => strlen($bearer),
            "utc_timestamp_raw" => $rawUtcTimestamp,
            "utc_timestamp_normalized" => $utcTimestamp,
            "server_utc_now" => $nowUtc,
            "server_utc_time" => gmdate("Y-m-d H:i:s", $nowUtc),
            "time_limit" => $limit,
            "delta_seconds" => $utcTimestamp > 0 ? abs($nowUtc - $utcTimestamp) : null
        );

        if ($deviceId == "") {
            $debug["error_stage"] = "device_id";
            return array("status" => false, "message" => "Device ID is required.", "auth" => null, "debug" => $debug);
        }
        if ($bearer == "") {
            $debug["error_stage"] = "bearer";
            return array("status" => false, "message" => "Bearer is required.", "auth" => null, "debug" => $debug);
        }
        if ($utcTimestamp <= 0) {
            $debug["error_stage"] = "timestamp";
            return array("status" => false, "message" => "UTC timestamp is required.", "auth" => null, "debug" => $debug);
        }

        if (abs($nowUtc - $utcTimestamp) > $limit) {
            $debug["error_stage"] = "time_window";
            return array(
                "status" => false,
                "message" => "Bearer time window expired.",
                "auth" => null,
                "debug" => $debug
            );
        }

        $candidates = $this->getByDeviceId($deviceId);
        $debug["candidate_count"] = count($candidates);
        $debug["candidate_usernames"] = array();
        foreach ($candidates as $candidate) {
            $debug["candidate_usernames"][] = isset($candidate->username) ? $candidate->username : "";
        }
        if (count($candidates) == 0) {
            $debug["error_stage"] = "device_binding";
            return array("status" => false, "message" => "Device token binding not found.", "auth" => null, "debug" => $debug);
        }

        foreach ($candidates as $candidate) {
            $expected = self::generateBearer($candidate->token, $deviceId, $utcTimestamp);
            if (self::safeHashEquals($expected, $bearer)) {
                $debug["matched_username"] = isset($candidate->username) ? $candidate->username : "";
                $debug["matched_token_label"] = isset($candidate->token_label) ? $candidate->token_label : "";
                return array("status" => true, "message" => "Bearer valid.", "auth" => $candidate, "debug" => $debug);
            }
        }

        $debug["error_stage"] = "signature";
        return array("status" => false, "message" => "Bearer signature invalid.", "auth" => null, "debug" => $debug);
    }
}
