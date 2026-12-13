<?php
global $db;
global $user;

require_once "smis-base/class/UserManager.php";
require_once "smis-base/class/MessageBrokerManager.php";
require_once "smis-base/class/PasswordSecurity.php";

$id_machine = isset($_POST['id_machine']) ? intval($_POST['id_machine']) : 0;
$response = new ResponsePackage();

if ($id_machine <= 0) {
    $response->setAlert(true, "Error", "Invalid machine ID", ResponsePackage::$TIPE_DANGER);
    $response->echoJSON();
    exit;
}

$machineTable = new DBTable($db, "kiosk_machine");
$machine = $machineTable->select($id_machine);

if (!$machine) {
    $response->setAlert(true, "Error", "Kiosk machine not found", ResponsePackage::$TIPE_DANGER);
    $response->echoJSON();
    exit;
}

$machineName = trim((string)$machine->name);
$machineCode = trim((string)$machine->code);

if ($machineName === "") {
    $response->setAlert(true, "Error", "Kiosk machine must have a valid Name before generating a token.", ResponsePackage::$TIPE_DANGER);
    $response->echoJSON();
    exit;
}

// If code is empty, generate an 8-character token code
if ($machineCode === "") {
    $machineCode = substr(bin2hex(random_bytes(6)), 0, 8);
    $machineTable->update(array("code" => $machineCode), array("id" => $id_machine));
}

// 1. Create or update SMIS user with username = machine name, password = machine code, patron = kiosk
$um = UserManager::getInstance($db);
$um->setAlwaysUpdateOnAdd(true);

$result = $um->addUser(
    "kiosk",
    "kiosk-machine",
    $machineName,
    $machineName,
    $machineCode,
    isset($machine->email) ? (string)$machine->email : "",
    UserManager::$AUTHORITY_USER
);

if ($result === -2) {
    $response->setAlert(true, "Error", "Failed to create or update SMIS user for kiosk '$machineName'.", ResponsePackage::$TIPE_DANGER);
    $response->echoJSON();
    exit;
}

// 2. Ensure dedicated broker event machine-event-<MACHINE_NAME>
$eventName = "machine-event-" . $machineName;
$mbm = MessageBrokerManager::getInstance($db);
$mbm->addEvent("kiosk-machine", $eventName, "Kiosk real-time event channel for " . $machineName, "", "", "", "", 1, 0, 0);

// 3. Subscribe user to their dedicated event
$wpdb = $db->getWPDB();
$jsonSubscribed = json_encode(array($eventName));
$wpdb->query("UPDATE smis_adm_user SET event_subscribed = '" . $wpdb->escapeString($jsonSubscribed) . "' WHERE username = '" . $wpdb->escapeString($machineName) . "'");

$msg = "Token user generated successfully for kiosk <strong>" . htmlspecialchars($machineName, ENT_QUOTES, "UTF-8") . "</strong>.<br>"
    . "Username: <code>" . htmlspecialchars($machineName, ENT_QUOTES, "UTF-8") . "</code><br>"
    . "Password / Code: <code>" . htmlspecialchars($machineCode, ENT_QUOTES, "UTF-8") . "</code><br>"
    . "Patron: <code>kiosk</code><br>"
    . "Dedicated Event: <code>" . htmlspecialchars($eventName, ENT_QUOTES, "UTF-8") . "</code>";

$response->setStatus(ResponsePackage::$STATUS_OK);
$response->setAlert(true, "Token Generated", $msg, ResponsePackage::$TIPE_SUCCESS);
$response->echoJSON();

