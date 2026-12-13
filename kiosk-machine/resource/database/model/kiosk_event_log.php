<?php 
$dbcreator = new DBCreator($wpdb,"kiosk_event_log");
$dbcreator->addColumn("ctime","datetime");
$dbcreator->addColumn("title","varchar(32)");
$dbcreator->addColumn("status","varchar(32)");//normal, warning, danger, error
$dbcreator->addColumn("message","varchar(64)");
$dbcreator->addColumn("machine","varchar(32)");
$dbcreator->addIndexKey("idx_kiosk_event_log_machine_ctime",array("machine","ctime"));
$dbcreator->initialize();