<?php 
$dbcreator = new DBCreator($wpdb,"kiosk_machine_status");
$dbcreator->addColumn("money","double",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_ZERO,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("payout","int(11)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_ZERO,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("cashbox","int(11)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_ZERO,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("is_inhibited","tinyint(1)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_ZERO,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("route","varchar(8)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("min","int(11)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_ZERO,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("max","int(11)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_ZERO,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("kiosk","varchar(32)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->initialize();