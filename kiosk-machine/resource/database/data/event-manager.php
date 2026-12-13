<?php
global $db;
require_once "smis-base/class/MessageBrokerManager.php";

$mbm = MessageBrokerManager::getInstance($db);
$wpdb = $db->getWPDB();

// Ensure all existing kiosk machines have their dedicated event registered
$machines = $wpdb->get_results("SELECT name FROM kiosk_machine WHERE name IS NOT NULL AND name != ''");
if ($machines != null) {
    foreach ($machines as $m) {
        $mbm->addEvent("kiosk-machine", "machine-event-" . $m->name, "Kiosk real-time event channel for " . $m->name, "", "", "", "", 1, 0, 0);
        $mbm->addEvent("kiosk-machine", "cash-inserted-" . $m->name, "Kiosk cash inserted event channel for " . $m->name, "", "", "", "", 1, 1, 0);
        $mbm->addEvent("kiosk-machine", "refill-updated-" . $m->name, "Kiosk refill updated event channel for " . $m->name, "", "", "", "", 1, 1, 0);
    }
}
$mbm->addEvent("kiosk-machine", "cash_inserted", "Kiosk generic cash inserted broadcast", "", "", "", "", 1, 1, 0);
$mbm->addEvent("kiosk-machine", "refill_updated", "Kiosk generic refill updated broadcast", "", "", "", "", 1, 1, 0);

