<?php
global $wpdb;
require_once "smis-base/class/DBCreator.php";
$dbcreator = new DBCreator($wpdb, "smis_base_event");
$dbcreator->addColumn("ctime", "datetime");
$dbcreator->addColumn("module", "varchar(64)");
$dbcreator->addColumn("event_name", "varchar(64)");
$dbcreator->addColumn("payload", "text");
$dbcreator->addColumn("target_user", "text");
$dbcreator->addColumn("received_user", "text");
$dbcreator->addColumn("need_confirm", "tinyint(2)");
$dbcreator->addColumn("confirm_user", "text");
$dbcreator->addColumn("is_confirmed", "tinyint(1)");
$dbcreator->initialize();
