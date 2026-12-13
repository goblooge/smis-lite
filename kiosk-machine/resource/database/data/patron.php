<?php
global $db;
require_once "smis-base/class/PatronManager.php";

$pm = PatronManager::getInstance($db);
$pm->addAccess("kiosk-machine","home");
$pm->addAccess("kiosk-machine","dashboard");
$pm->addAccess("kiosk-machine","machine");
$pm->addAccess("kiosk-machine","kiosk_money");
$pm->addAccess("kiosk-machine","owner");

$pm->setSidebarMode(PatronManager::$MENU_MULTIPLE);
$pm->setHome("kiosk-machine");
$pm->setCSS("smis-bluish.css");
$pm->commit("Kiosk Owner","kiosk-machine");

$pmKiosk = PatronManager::getInstance($db);
$pmKiosk->addAccess("kiosk-machine", "home");
$pmKiosk->setSidebarMode(PatronManager::$MENU_SINGLE);
$pmKiosk->setHome("kiosk-machine");
$pmKiosk->commit("kiosk", "kiosk-machine");
