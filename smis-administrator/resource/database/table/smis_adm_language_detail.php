<?php 
    global $wpdb;

    require_once "smis-base/class/DBCreator.php";
    $dbcreator=new DBCreator($wpdb,"smis_adm_language_detail");
    $dbcreator->addColumn("str","varchar(512)");
    $dbcreator->addColumn("resource_type","int(11)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_ZERO,false,DBCreator::$ON_UPDATE_NONE,"0 mean string, 1 mean image, 3 mean audio, 4 mean video");
    $dbcreator->addColumn("identifier_name","varchar(256)");
    $dbcreator->addColumn("ignored","tinyint(1)");
    $dbcreator->setDuplicate(false);
    $dbcreator->initialize();