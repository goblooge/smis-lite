<?php
global $wpdb;
$dbcreator = new DBCreator($wpdb, "smis_adm_login_attempt");
$dbcreator->addColumn("username", "varchar(100)");
$dbcreator->addColumn("ip", "varchar(64)");
$dbcreator->addColumn("attempt", "int(11)");
$dbcreator->addColumn("last_attempt", "datetime");
$dbcreator->addColumn("locked_until", "datetime");
$dbcreator->addUniqueKey("user_ip_uniq", array("username", "ip"));
$dbcreator->setDuplicate(false);
$dbcreator->initialize();
