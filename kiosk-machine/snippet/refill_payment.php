<?php 
global $db;
global $user;
$machine = new DBTable($db,"kiosk_machine");
$idMachine = isset($_POST['id_machine']) ? $_POST['id_machine'] : "";
$m = $machine->select($idMachine);
$response = new ResponsePackage();
if ($m == null) {
    $response->setAlert(true,"Error","Kiosk machine not found.",ResponsePackage::$TIPE_DANGER);
    $response->echoJSON();
    return;
}
require_once "kiosk-machine/function/kiosk_refill_helper.php";
$enabled = isset($_POST['command']) && $_POST['command'] == "refill";
$username = is_object($user) ? $user->getUsername() : "";
kiosk_apply_refill_mode_transition($db, $machine, $m, $enabled, $username);

$response->setAlert(true,"Success","Command Saved...and already sent...");
$response->echoJSON();
