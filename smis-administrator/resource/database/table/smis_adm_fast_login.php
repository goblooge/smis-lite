<?php
global $wpdb;
require_once "smis-base/class/DBCreator.php";

$dbcreator = new DBCreator($wpdb, "smis_adm_fast_login");
$dbcreator->addColumn("challenge_token", "varchar(128)");
$dbcreator->addColumn("status", "varchar(24)");
$dbcreator->addColumn("approved_user_id", "int(11)");
$dbcreator->addColumn("approved_username", "varchar(64)");
$dbcreator->addColumn("device_id", "varchar(128)");
$dbcreator->addColumn("device_name", "varchar(128)");
$dbcreator->addColumn("token_label", "varchar(64)");
$dbcreator->addColumn("created_time", "datetime");
$dbcreator->addColumn("expired_time", "datetime");
$dbcreator->addColumn("approved_time", "datetime");
$dbcreator->addColumn("consumed_time", "datetime");
$dbcreator->addColumn("login_ip", "varchar(64)");
$dbcreator->addColumn("session", "varchar(128)");
$dbcreator->addUniqueKey("unik_fast_login_challenge", array("challenge_token"));
$dbcreator->initialize();
