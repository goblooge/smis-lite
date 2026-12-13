<?php
global $db;
global $user;

require_once "smis-base/functions/smis-libs-function-base.php";
require_once "smis-framework/smis/log/User.php";
require_once "smis-administrator/class/DeviceBindRequestManager.php";

$isAllowedManager = $user != null && ($user->isAdministrator() || $user->getCapability() === "operator");
if (!$isAllowedManager) {
    $res = ResponsePackage::getInstance();
    $res->setStatus(ResponsePackage::$STATUS_OK);
    $res->setContent(array("error" => "Not Authorized"));
    $res->setAlert(true, "Not Authorized", "Only an administrator or operator can manage device bind requests.", ResponsePackage::$TIPE_DANGER);
    $res->echoJSON();
    return;
}

$manager = new DeviceBindRequestManager($db);
$command = isset($_POST["command"]) ? trim((string) $_POST["command"]) : "list_pending";
$res = ResponsePackage::getInstance();
$res->setStatus(ResponsePackage::$STATUS_OK);

if ($command === "list_target_urls") {
    $res->setContent(array(
        "urls" => DeviceBindRequestManager::getBindableTargetUrls($db)
    ));
    $res->echoJSON();
    return;
}

if ($command === "approve") {
    $requestId = isset($_POST["request_id"]) ? intval($_POST["request_id"]) : 0;
    $targetUserId = isset($_POST["target_user_id"]) ? intval($_POST["target_user_id"]) : 0;
    $tokenLabel = isset($_POST["token_label"]) ? trim((string) $_POST["token_label"]) : "";
    $targetUrl = isset($_POST["target_url"]) ? trim((string) $_POST["target_url"]) : "";

    $out = $manager->approveRequest($requestId, $targetUserId, $tokenLabel, $targetUrl, $user);
    if (!empty($out["status"])) {
        $req = $out["request"];
        $res->setContent(array(
            "success" => "1",
            "auth_id" => intval($out["auth_id"]),
            "target_user_id" => intval($req->target_user_id),
            "target_username" => (string) $req->target_username,
            "target_url" => (string) $req->target_url,
            "pending_count" => $manager->countPendingRequests(),
        ));
        $res->setAlert(true, "Device Approved", $out["message"], ResponsePackage::$TIPE_INFO);
    } else {
        $res->setContent(array("success" => "0"));
        $res->setAlert(true, "Approval Failed", isset($out["message"]) ? $out["message"] : "Failed to approve device.", ResponsePackage::$TIPE_DANGER);
    }
    $res->echoJSON();
    return;
}

if ($command === "reject") {
    $requestId = isset($_POST["request_id"]) ? intval($_POST["request_id"]) : 0;
    $out = $manager->rejectRequest($requestId, $user);
    if (!empty($out["status"])) {
        $res->setContent(array(
            "success" => "1",
            "pending_count" => $manager->countPendingRequests(),
        ));
        $res->setAlert(true, "Request Rejected", $out["message"], ResponsePackage::$TIPE_INFO);
    } else {
        $res->setContent(array("success" => "0"));
        $res->setAlert(true, "Reject Failed", isset($out["message"]) ? $out["message"] : "Failed to reject request.", ResponsePackage::$TIPE_DANGER);
    }
    $res->echoJSON();
    return;
}

// Default: list_pending
$pendingRows = $manager->listPendingRequests();
$requests = array();
$nowTs = time();
foreach ($pendingRows as $row) {
    $expTs = strtotime((string) ($row->expires_time ?? ""));
    $remMin = $expTs !== false ? max(1, intval(ceil(($expTs - $nowTs) / 60))) : 0;
    $requests[] = array(
        "id" => intval($row->id),
        "device_id" => (string) ($row->device_id ?? ""),
        "device_name" => (string) ($row->device_name ?? ""),
        "pairing_code" => (string) ($row->pairing_code ?? ""),
        "requested_ip" => (string) ($row->requested_ip ?? ""),
        "created_time" => (string) ($row->created_time ?? ""),
        "updated_time" => (string) ($row->updated_time ?? ""),
        "expires_time" => (string) ($row->expires_time ?? ""),
        "expires_in_minutes" => $remMin,
    );
}

$roleFilter = $user->getCapability() === "operator" ? " AND authority!='administrator' " : "";
$uRows = $db->get_result(
    "SELECT id, username, realname, authority FROM smis_adm_user
     WHERE prop!='del' AND (revoke_access IS NULL OR revoke_access=0)" . $roleFilter . "
     ORDER BY username ASC"
);
$users = array();
if (is_array($uRows)) {
    foreach ($uRows as $u) {
        $users[] = array(
            "id" => intval($u->id),
            "username" => (string) ($u->username ?? ""),
            "realname" => (string) ($u->realname ?? ""),
            "authority" => (string) ($u->authority ?? ""),
        );
    }
}

$res->setContent(array(
    "requests" => $requests,
    "users" => $users,
    "pending_count" => count($requests),
));
$res->echoJSON();
