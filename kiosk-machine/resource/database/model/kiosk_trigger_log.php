<?php 
$dbcreator=new DBCreator($wpdb,"kiosk_trigger_log");
$dbcreator->addColumn("ctime","double");
$dbcreator->addColumn("machine","varchar(64)");
$dbcreator->addColumn("price","double");
$dbcreator->addColumn("triger","varchar(32)");
$dbcreator->addColumn("id_trigger","int(11)");
$dbcreator->initialize();