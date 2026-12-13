<?php
global $wpdb;
require_once "smis-base/class/DBCreator.php";

$dbcreator = new DBCreator($wpdb, "smis_adm_device_bind_request");
$dbcreator->addColumn("device_id", "varchar(128)");
$dbcreator->addColumn("device_name", "varchar(128)");
$dbcreator->addColumn("pairing_code", "varchar(16)");
$dbcreator->addColumn("request_secret_hash", "varchar(128)");
$dbcreator->addColumn("requested_ip", "varchar(64)");
$dbcreator->addColumn("status", "varchar(24)", DBCreator::$SIGN_NONE, false, "pending", false, DBCreator::$ON_UPDATE_NONE, "");
$dbcreator->addColumn("target_user_id", "int(11)");
$dbcreator->addColumn("target_username", "varchar(64)");
$dbcreator->addColumn("token_label", "varchar(64)");
$dbcreator->addColumn("target_url", "varchar(512)");
$dbcreator->addColumn("auth_id", "int(11)");
$dbcreator->addColumn("approved_by", "varchar(64)");
$dbcreator->addColumn("created_time", "datetime");
$dbcreator->addColumn("updated_time", "datetime");
$dbcreator->addColumn("expires_time", "datetime");
$dbcreator->addColumn("approved_time", "datetime");
$dbcreator->setDuplicate(false);
$dbcreator->initialize();
