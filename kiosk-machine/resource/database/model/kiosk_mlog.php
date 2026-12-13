<?php 
$dbcreator = new DBCreator($wpdb,"kiosk_mlog");
$dbcreator->addColumn("money","double");
$dbcreator->addColumn("machine","varchar(64)");
$dbcreator->addColumn("ctime","datetime");
$dbcreator->addColumn("pick","tinyint(1)");
$dbcreator->initialize();