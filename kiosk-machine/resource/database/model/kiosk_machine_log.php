<?php 
$dbcreator = new DBCreator($wpdb,"kiosk_machine_log");
$dbcreator->addColumn("c_time","datetime",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_NO_DATETIME,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("photo","varchar(1024)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("menu","varchar(64)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("kiosk","varchar(32)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addIndexKey("idx_kiosk_machine_log_kiosk_id",array("kiosk","id"));
$dbcreator->initialize();