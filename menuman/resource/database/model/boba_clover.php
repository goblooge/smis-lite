<?php 
$dbcreator=new DBCreator($wpdb,"boba_clover");
$dbcreator->addColumn("clover_id","varchar(64)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("external_id","varchar(64)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("order_id","varchar(64)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("amount","double",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_ZERO,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("tip","double",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_ZERO,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("tax","double",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_ZERO,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("offline","varchar(8)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("authcode","varchar(64)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("card_type","varchar(64)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("card_num","varchar(64)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("card_name","varchar(64)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("card_transaction","varchar(64)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("notes","varchar(64)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("is_success","int(11)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_ZERO,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("ctime","datetime",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_NO_DATETIME,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("token","varchar(32)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("refund","int(11)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_ZERO,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("rf_amount","double",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_ZERO,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("rf_message","varchar(128)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("id_transaction","varchar(128)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"");

$dbcreator->initialize();