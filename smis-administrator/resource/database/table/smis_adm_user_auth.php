<?php
global $wpdb;
require_once "smis-base/class/DBCreator.php";

$dbcreator = new DBCreator($wpdb, "smis_adm_user_auth");
$dbcreator->addColumn("user_id", "int(11)");
$dbcreator->addColumn("username", "varchar(64)");
$dbcreator->addColumn("token", "varchar(128)");
$dbcreator->addColumn("token_label", "varchar(64)");
$dbcreator->addColumn("device_id", "varchar(128)");
$dbcreator->addColumn("device_name", "varchar(128)");
$dbcreator->addColumn("bind_time", "datetime");
$dbcreator->addColumn("created_time", "datetime");
$dbcreator->addColumn("last_login_time", "datetime");
$dbcreator->addColumn("last_login_ip", "varchar(64)");
$dbcreator->addColumn("target_url", "varchar(512)");
$dbcreator->addColumn("device_cookie_hash", "varchar(128)");
$dbcreator->addColumn("is_active", "tinyint(1)", DBCreator::$SIGN_NONE, false, 1, false, DBCreator::$ON_UPDATE_NONE, "");
$dbcreator->addUniqueKey("unik_token", array("token"));
$dbcreator->setDuplicate(false);
$dbcreator->initialize();
