<?php
global $db;
require_once "smis-base/class/PatronManager.php";
$pm = PatronManager::getInstance($db);
$pm->addAccess("menuman","category");
$pm->addAccess("menuman","modifier");
$pm->addAccess("menuman","modifier2");
$pm->addAccess("menuman","modifier2depth");
$pm->addAccess("menuman","item");
$pm->addAccess("menuman","order");
$pm->addAccess("menuman","onboard");
$pm->addAccess("menuman","summary");
$pm->addAccess("menuman","f_setting");
$pm->addAccess("menuman","printer");
$pm->setCSS("menuman");
$pm->setHome("menuman");
$pm->setNavigator("menuman");
$pm->setSidebarMode(PatronManager::$MENU_NOMENU);
$pm->commit("Restaurant Owner","menuman");

$pm->addAccess("menuman","order");
$pm->addAccess("menuman","phone_order");
$pm->setCSS("menuman");
$pm->setHome("menuman");
$pm->setNavigator("menuman");
$pm->setSidebarMode(PatronManager::$MENU_NOMENU);
$pm->commit("Restaurant Employee","menuman");