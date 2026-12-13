<?php
global $wpdb;
require_once "smis-base/class/DBCreator.php";

$dbcreator = new DBCreator($wpdb, "mm_status");
$dbcreator->addColumn("status_name", "varchar(128)");
$dbcreator->addColumn("is_notice_customer", "tinyint(1)");
$dbcreator->addColumn("is_notice_admin", "tinyint(1)");
$dbcreator->addColumn("is_finish", "tinyint(1)");
$dbcreator->addColumn("order_number", "int(11)");
$dbcreator->setDuplicate(false);
$dbcreator->initialize();
?>
