<?php
global $db;
global $user;

require_once "smis-base/functions/smis-libs-function-base.php";
require_once "smis-framework/smis/log/User.php";

$isAllowedManager = $user != null && ($user->isAdministrator() || $user->getCapability() === "operator");
if (!$isAllowedManager) {
    $res = ResponsePackage::getInstance();
    $res->setStatus(ResponsePackage::$STATUS_OK);
    $res->setContent(0);
    $res->setAlert(true, "Not Authorized", "Only an administrator or operator can manage user device tokens.", ResponsePackage::$TIPE_DANGER);
    $res->echoJSON();
    return;
}

if (isset($_POST["command"]) && $_POST["command"] === "list_target_urls") {
    require_once "smis-administrator/class/DeviceBindRequestManager.php";
    $res = ResponsePackage::getInstance();
    $res->setStatus(ResponsePackage::$STATUS_OK);
    $res->setContent(array(
        "urls" => DeviceBindRequestManager::getBindableTargetUrls($db)
    ));
    $res->echoJSON();
    return;
}

$targetUserId = isset($_POST["target_userid"]) ? intval($_POST["target_userid"]) : (isset($_POST["userid"]) ? intval($_POST["userid"]) : 0);
if ($targetUserId <= 0) {
    $res = ResponsePackage::getInstance();
    $res->setStatus(ResponsePackage::$STATUS_OK);
    $res->setContent(array("data" => array(), "total" => 0, "recordsTotal" => 0, "recordsFiltered" => 0));
    if (isset($_POST["command"]) && $_POST["command"] !== "list") {
        $res->setContent(0);
        $res->setAlert(true, "User Not Selected", "Please select a target user first.", ResponsePackage::$TIPE_WARNING);
    }
    $res->echoJSON();
    return;
}

$targetUser = new User();
if (!$targetUser->loadUser($targetUserId)) {
    $res = ResponsePackage::getInstance();
    $res->setStatus(ResponsePackage::$STATUS_OK);
    $res->setContent(0);
    $res->setAlert(true, "User Not Found", "Selected user account no longer exists.", ResponsePackage::$TIPE_WARNING);
    $res->echoJSON();
    return;
}

if ($user->getCapability() === "operator" && $targetUser->isAdministrator()) {
    $res = ResponsePackage::getInstance();
    $res->setStatus(ResponsePackage::$STATUS_OK);
    $res->setContent(0);
    $res->setAlert(true, "Not Allowed", "Operators cannot manage device tokens belonging to an administrator.", ResponsePackage::$TIPE_WARNING);
    $res->echoJSON();
    return;
}

$smisDeviceTokenTargetUser = $targetUser;
$smisDeviceTokenTableName = "admin_device_token";
require "smis-administrator/resource/php/user/device_token.php";
