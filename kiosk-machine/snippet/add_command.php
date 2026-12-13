<?php 
global $db;
global $user;
$id_machine = isset($_POST['id_machine']) ? intval($_POST['id_machine']) : 0;
$params     = isset($_POST['params']) ? $_POST['params'] : '';
$commanded  = isset($_POST['command']) ? $_POST['command'] : '';
$via_wss    = isset($_POST['via_wss']) ? intval($_POST['via_wss']) : 1;

$machine = new DBTable($db, "kiosk_machine");
$m = $machine->select($id_machine);

if (!$m) {
    $response = new ResponsePackage();
    $response->setAlert(true, "Error", "Kiosk machine not found.", ResponsePackage::$TIPE_DANGER);
    $response->echoJSON();
    exit;
}

$command = new DBTable($db, "kiosk_command");
$cmdId = $command->insert(
    array(
        "c_time"   => date("Y-m-d H:i:s"),
        "command"  => $commanded,
        "params"   => $params,
        "user"     => is_object($user) ? $user->getUsername() : "system",
        "machine"  => $m->name,
        "is_taken" => 0
    )
);

// Dispatch real-time WebSocket event notice if requested
$eventDispatched = false;
if ($via_wss == 1) {
    try {
        require_once "smis-base/class/MessageBrokerManager.php";
        $mbm = MessageBrokerManager::getInstance($db);
        $eventName = "machine-event-" . $m->name;

        // Ensure broker event channel is registered
        $mbm->addEvent("kiosk-machine", $eventName, "Kiosk real-time event channel for " . $m->name, "", "", "", "", 1, 0, 0);

        $mbm->addEventTrigger(
            "kiosk-machine",
            $eventName,
            array(
                "command" => $commanded,
                "params"  => $params,
                "machine" => $m->name,
                "user"    => is_object($user) ? $user->getUsername() : "system",
                "time"    => date("Y-m-d H:i:s"),
                "cmd_id"  => $cmdId
            ),
            $m->name,
            0
        );
        $eventDispatched = true;
    } catch (Exception $e) {
    }
}

$response = new ResponsePackage();
if ($eventDispatched) {
    $response->setAlert(
        true,
        "Command Dispatched (WSS)",
        "Command <strong><code>" . htmlspecialchars($commanded, ENT_QUOTES, "UTF-8") . "</code></strong> dispatched via real-time event <code>machine-event-" . htmlspecialchars($m->name, ENT_QUOTES, "UTF-8") . "</code>."
    );
} else {
    $response->setAlert(
        true,
        "Command Queued (Polling)",
        "Command <strong><code>" . htmlspecialchars($commanded, ENT_QUOTES, "UTF-8") . "</code></strong> queued into database for standard polling."
    );
}
$response->echoJSON();
