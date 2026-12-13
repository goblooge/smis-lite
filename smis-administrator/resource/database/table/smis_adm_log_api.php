<?php 
    global $wpdb;
    require_once "smis-base/class/DBCreator.php";
    $dbcreator=new DBCreator($wpdb,"smis_adm_log_api");
    $dbcreator->addColumn("service_time","datetime");
    $dbcreator->addColumn("service_id","int(11)");
    $dbcreator->addColumn("command","varchar(64)");
    $dbcreator->addColumn("url","text");
    $dbcreator->addColumn("post","text");
    $dbcreator->addColumn("get","text");
    $dbcreator->addColumn("header","text");    
    $dbcreator->addColumn("error","text");
    $dbcreator->addColumn("vpath","varchar(128)");    
    $dbcreator->addColumn("error_log","text");    
    $dbcreator->addColumn("response_result","text");
    $dbcreator->setDuplicate(false);
    $dbcreator->initialize();