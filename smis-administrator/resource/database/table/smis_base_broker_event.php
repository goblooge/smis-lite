<?php
global $wpdb;
require_once "smis-base/class/DBCreator.php";
$dbcreator = new DBCreator($wpdb, "smis_base_broker_event");
$dbcreator->addColumn("module", "varchar(64)");
$dbcreator->addColumn("event_name", "varchar(64)");
$dbcreator->addColumn("event_description", "varchar(128)");
$dbcreator->addColumn("access_page", "varchar(64)");
$dbcreator->addColumn("access_action", "varchar(64)");
$dbcreator->addColumn("event_js_path", "varchar(512)");
$dbcreator->addColumn("event_function", "varchar(512)");
$dbcreator->addColumn("is_enabled", "tinyint(1)");
$dbcreator->addColumn("is_public", "tinyint(1)");
$dbcreator->addColumn("need_confirm", "tinyint(2)");
$dbcreator->initialize();
