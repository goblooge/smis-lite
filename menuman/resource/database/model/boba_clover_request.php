<?php 
$dbcreator=new DBCreator($wpdb,"boba_clover_request");
$dbcreator->addColumn("clover_session_number","varchar(128)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_ZERO,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("clover_charge_amount","double",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_ZERO,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("clover_charge_paid","double",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_ZERO,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("clover_ext_id","varchar(64)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_ZERO,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("clover_ext_id_responded","varchar(64)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_ZERO,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("clover_id","varchar(64)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_ZERO,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("order_id","varchar(64)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_ZERO,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addColumn("ctime","datetime",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_NO_DATETIME,false,DBCreator::$ON_UPDATE_NONE,"");
$dbcreator->addUniqueKey("clover_ext_id",array("clover_ext_id"));
$dbcreator->initialize();