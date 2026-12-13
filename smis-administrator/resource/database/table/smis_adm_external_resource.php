<?php 
    global $wpdb;
    require_once "smis-base/class/DBCreator.php";
    $dbcreator=new DBCreator($wpdb,"smis_adm_external_resource");
    $dbcreator->addColumn("position","int(11)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_ZERO,false,DBCreator::$ON_UPDATE_NONE,"");
    $dbcreator->addColumn("resource","text",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_NONE,false,DBCreator::$ON_UPDATE_NONE,"");
    $dbcreator->addColumn("type","varchar(3)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"");
    $dbcreator->addColumn("on_user","varchar(15)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"");
    $dbcreator->addColumn("scripted","text",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"");
    $dbcreator->addColumn("active","tinyint(1)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_ZERO,false,DBCreator::$ON_UPDATE_NONE,"");
    $dbcreator->setDuplicate(false);
    $dbcreator->initialize();