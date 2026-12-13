<?php 
$dbcreator = new DBCreator($wpdb,"kiosk_machine_message");
$dbcreator->addColumn("c_time","datetime",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_NO_DATETIME,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("priority","varchar(8)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("message","varchar(64)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("title","varchar(32)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("kiosk","varchar(32)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("is_clear","tinyint(1)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_ZERO,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->initialize();