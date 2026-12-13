<?php

class FastLoginManager
{
    private $db;
    private $table;

    public function __construct(Database $db)
    {
        require_once "smis-administrator/resource/database/table/smis_adm_fast_login.php";
        require_once "smis-administrator/class/UserAuthManager.php";
        $this->db = $db;
        $this->table = new DBTable($db, "smis_adm_fast_login");
    }

    public static function generateChallengeToken()
    {
        try {
            return bin2hex(random_bytes(32));
        } catch (Exception $e) {
            return md5(uniqid("", true) . microtime(true) . rand(0, 999999)) .
                md5(rand(0, 999999) . uniqid("", true) . microtime(true));
        }
    }

    public static function getTimeLimit(Database $db)
    {
        $limit = intval(getSettings($db, "smis-fast-login-time-limit", "180"));
        if ($limit <= 0) {
            $limit = 180;
        }
        return $limit;
    }

    public static function createQrFile($url, $challengeId)
    {
        $fileName = "smis-temp/fast-login-qr-" . intval($challengeId) . ".png";
        require_once "smis-libs-out/phpqrcode/qrlib.php";
        QRcode::png($url, $fileName, QR_ECLEVEL_M, 6, 2);
        return $fileName;
    }

    public function getByChallenge($challengeToken)
    {
        $challengeToken = trim((string) $challengeToken);
        if ($challengeToken == "") {
            return null;
        }
        return $this->table->select(array("challenge_token" => $challengeToken));
    }

    public function createChallenge()
    {
        $limit = self::getTimeLimit($this->db);
        $now = time();
        $data = array(
            "challenge_token" => self::generateChallengeToken(),
            "status" => "pending",
            "approved_user_id" => 0,
            "approved_username" => "",
            "device_id" => "",
            "device_name" => "",
            "token_label" => "",
            "created_time" => date("Y-m-d H:i:s", $now),
            "expired_time" => date("Y-m-d H:i:s", $now + $limit),
            "approved_time" => "0000-00-00 00:00:00",
            "consumed_time" => "0000-00-00 00:00:00",
            "login_ip" => "",
            "session" => ""
        );
        $this->table->insert($data);
        return $this->table->select($this->table->get_inserted_id());
    }

    public function createApprovedChallengeWithToken($token, $deviceId, $deviceName = "")
    {
        $message = "";
        $resolved = $this->getAuthFromReusableToken($token, $deviceId, $deviceName, $message);
        if ($resolved == null) {
            return array("status" => false, "message" => $message, "data" => array());
        }

        $auth = $resolved["auth"];
        $userRow = $resolved["user"];
        $challengeRow = $this->createChallenge();

        $this->table->update(array(
            "status" => "approved",
            "approved_user_id" => isset($userRow->id) ? $userRow->id : 0,
            "approved_username" => isset($auth->username) ? $auth->username : "",
            "device_id" => substr(trim((string) $deviceId), 0, 128),
            "device_name" => substr(trim((string) $deviceName), 0, 128),
            "token_label" => isset($auth->token_label) ? substr(trim((string) $auth->token_label), 0, 64) : "",
            "approved_time" => date("Y-m-d H:i:s"),
            "login_ip" => substr(trim((string) getClientIP()), 0, 64)
        ), array("id" => $challengeRow->id));

        $updated = $this->table->select($challengeRow->id);
        return array(
            "status" => true,
            "message" => "Mobile fast login challenge created.",
            "data" => array(
                "challenge" => $updated->challenge_token,
                "approved_username" => $updated->approved_username,
                "device_id" => $updated->device_id,
                "device_name" => $updated->device_name,
                "token_label" => $updated->token_label,
                "status" => $updated->status,
                "created_time" => $updated->created_time,
                "expired_time" => $updated->expired_time
            )
        );
    }

    public function buildApproveUrl($challengeToken)
    {
        return rtrim(get_base_url(), "/") . "/sapi/fast-login?mode=approve&challenge=" . rawurlencode($challengeToken);
    }

    public function buildStatusUrl($challengeToken)
    {
        return rtrim(get_base_url(), "/") . "/sapi/fast-login?mode=status&challenge=" . rawurlencode($challengeToken);
    }

    public function normalizeRowStatus($row)
    {
        if ($row == null) {
            return "missing";
        }

        $status = isset($row->status) ? trim((string) $row->status) : "";
        if ($status == "") {
            $status = "pending";
        }

        if ($status == "pending") {
            $expires = isset($row->expired_time) ? strtotime($row->expired_time) : false;
            if ($expires !== false && $expires < time()) {
                $status = "expired";
                $this->table->update(array("status" => "expired"), array("id" => $row->id));
                $row->status = "expired";
            }
        }

        return $status;
    }

    private function getAuthFromReusableToken($token, $deviceId, $deviceName, &$message)
    {
        $message = "";
        $manager = new UserAuthManager($this->db);
        $auth = $manager->getByToken($token);

        if ($auth == null) {
            $message = "Token not found or already revoked.";
            return null;
        }

        if (!isset($auth->device_id) || trim((string) $auth->device_id) == "") {
            $manager->bindDevice($auth->id, $deviceId, $deviceName);
            $auth = $manager->getByToken($token);
        } else if (trim((string) $auth->device_id) != $deviceId) {
            $message = "This token is already bound to another device.";
            return null;
        }

        $authUser = new User();
        $authUser->setAutonomous(getSettings($this->db, "smis_autonomous_id", ""));
        if (!$authUser->loginByUsername($auth->username)) {
            $message = "User for this token is no longer available.";
            return null;
        }

        $userRow = $authUser->getUserByUsername($auth->username);
        if ($userRow == null || (isset($userRow->revoke_access) && $userRow->revoke_access == "1")) {
            $message = "User access has been disabled.";
            return null;
        }

        $manager->touchLogin($auth->id, getClientIP(), $deviceName);
        return array(
            "auth" => $auth,
            "user" => $userRow
        );
    }

    public function approveChallengeWithToken($challengeToken, $token, $deviceId, $deviceName = "")
    {
        $row = $this->getByChallenge($challengeToken);
        if ($row == null) {
            return array("status" => false, "message" => "Fast login challenge not found.", "data" => array());
        }

        $status = $this->normalizeRowStatus($row);
        if ($status == "expired") {
            return array("status" => false, "message" => "Fast login challenge already expired.", "data" => array());
        }
        if ($status == "consumed") {
            return array("status" => false, "message" => "Fast login challenge already used.", "data" => array());
        }

        $message = "";
        $resolved = $this->getAuthFromReusableToken($token, $deviceId, $deviceName, $message);
        if ($resolved == null) {
            return array("status" => false, "message" => $message, "data" => array());
        }

        $auth = $resolved["auth"];
        $userRow = $resolved["user"];

        $this->table->update(array(
            "status" => "approved",
            "approved_user_id" => isset($userRow->id) ? $userRow->id : 0,
            "approved_username" => isset($auth->username) ? $auth->username : "",
            "device_id" => substr(trim((string) $deviceId), 0, 128),
            "device_name" => substr(trim((string) $deviceName), 0, 128),
            "token_label" => isset($auth->token_label) ? substr(trim((string) $auth->token_label), 0, 64) : "",
            "approved_time" => date("Y-m-d H:i:s"),
            "login_ip" => substr(trim((string) getClientIP()), 0, 64)
        ), array("id" => $row->id));

        $updated = $this->table->select($row->id);
        return array(
            "status" => true,
            "message" => "Fast login approved successfully.",
            "data" => array(
                "challenge" => $updated->challenge_token,
                "approved_username" => $updated->approved_username,
                "device_id" => $updated->device_id,
                "device_name" => $updated->device_name,
                "token_label" => $updated->token_label,
                "status" => $updated->status
            )
        );
    }

    public function getChallengeStatus($challengeToken)
    {
        $row = $this->getByChallenge($challengeToken);
        if ($row == null) {
            return array("status" => false, "message" => "Fast login challenge not found.", "data" => array());
        }

        $status = $this->normalizeRowStatus($row);
        $row = $this->table->select($row->id);

        return array(
            "status" => true,
            "message" => "Fast login challenge loaded.",
            "data" => array(
                "challenge" => $row->challenge_token,
                "status" => $status,
                "approved_username" => isset($row->approved_username) ? $row->approved_username : "",
                "device_id" => isset($row->device_id) ? $row->device_id : "",
                "device_name" => isset($row->device_name) ? $row->device_name : "",
                "token_label" => isset($row->token_label) ? $row->token_label : "",
                "created_time" => isset($row->created_time) ? $row->created_time : "",
                "expired_time" => isset($row->expired_time) ? $row->expired_time : "",
                "approved_time" => isset($row->approved_time) ? $row->approved_time : "",
                "consumed_time" => isset($row->consumed_time) ? $row->consumed_time : ""
            )
        );
    }

    public function consumeApprovedChallenge($challengeToken)
    {
        $row = $this->getByChallenge($challengeToken);
        if ($row == null) {
            return array("status" => false, "message" => "Fast login challenge not found.", "data" => array());
        }

        $status = $this->normalizeRowStatus($row);
        if ($status == "expired") {
            return array("status" => false, "message" => "Fast login challenge already expired.", "data" => array("status" => "expired"));
        }
        if ($status == "consumed") {
            return array("status" => true, "message" => "Fast login already completed.", "data" => array("status" => "consumed", "reload" => true));
        }
        if ($status != "approved") {
            return array("status" => true, "message" => "Fast login still waiting for approval.", "data" => array("status" => $status, "reload" => false));
        }

        $username = isset($row->approved_username) ? trim((string) $row->approved_username) : "";
        if ($username == "") {
            return array("status" => false, "message" => "Approved user is empty.", "data" => array());
        }

        $authUser = new User();
        $authUser->setAutonomous(getSettings($this->db, "smis_autonomous_id", ""));
        if (!$authUser->loginByUsername($username)) {
            return array("status" => false, "message" => "User for approved fast login is no longer available.", "data" => array());
        }

        $userRow = $authUser->getUserByUsername($username);
        if ($userRow == null || (isset($userRow->revoke_access) && $userRow->revoke_access == "1")) {
            return array("status" => false, "message" => "User access has been disabled.", "data" => array());
        }

        $authUser->login(1);
        $this->table->update(array(
            "status" => "consumed",
            "consumed_time" => date("Y-m-d H:i:s"),
            "login_ip" => substr(trim((string) getClientIP()), 0, 64),
            "session" => getSession("session")
        ), array("id" => $row->id));

        return array(
            "status" => true,
            "message" => "Fast login success.",
            "data" => array(
                "status" => "consumed",
                "reload" => true,
                "username" => $username,
                "session" => getSession("session")
            )
        );
    }
}
