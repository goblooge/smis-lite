<?php 
$dbcreator = new DBCreator($wpdb,"kiosk_command");
$dbcreator->addColumn("c_time","datetime");
$dbcreator->addColumn("command","varchar(64)");
$dbcreator->addColumn("params","text");
$dbcreator->addColumn("user","varchar(64)");
$dbcreator->addColumn("machine","varchar(32)");
$dbcreator->addColumn("is_taken","tinyint(1)");
$dbcreator->addIndexKey("idx_kiosk_command_poll",array("machine","is_taken","c_time"));
$dbcreator->initialize();