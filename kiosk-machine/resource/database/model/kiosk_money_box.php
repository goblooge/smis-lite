<?php 
$dbcreator=new DBCreator($wpdb,"kiosk_money_box");
$dbcreator->addColumn("money","double");
$dbcreator->addColumn("stored_box","varchar(16)");
$dbcreator->addColumn("inhibited","tinyint(1)");
$dbcreator->addColumn("route","varchar(8)");
$dbcreator->addColumn("currency","varchar(5)");
$dbcreator->addColumn("machine","varchar(32)");
$dbcreator->addColumn("type","varchar(5)");
$dbcreator->addColumn("max_item","int(11)");
$dbcreator->addColumn("min_item","int(11)");
$dbcreator->addColumn("ctime","datetime");
$dbcreator->addColumn("last_warning","datetime");
$dbcreator->addIndexKey("idx_kiosk_money_box_machine",array("machine"));
$dbcreator->initialize();
