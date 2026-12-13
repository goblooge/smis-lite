<?php 
$dbcreator=new DBCreator($wpdb,"kiosk_cashbox");
$dbcreator->addColumn("money","double",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_ZERO,false,DBCreator::$ON_UPDATE_NONE,"money value");
$dbcreator->addColumn("currency","varchar(16)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"money currency");
$dbcreator->addColumn("gen_datetime","varchar(32)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"date time generate by machine");
$dbcreator->addColumn("gen_hash","varchar(32)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"generate hash to prevent re-send");
$dbcreator->addColumn("machine","varchar(32)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"machine put money");
$dbcreator->addColumn("dtime","datetime",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_NO_DATETIME,false,DBCreator::$ON_UPDATE_NONE,"date and time create");
$dbcreator->addColumn("guid","varchar(40)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_NONE,false,DBCreator::$ON_UPDATE_NONE,"Log Status");
$dbcreator->initialize();