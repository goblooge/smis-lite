<?php 
    global $wpdb;
    require_once "smis-base/class/DBCreator.php";
    $dbcreator=new DBCreator($wpdb,"smis_adm_reloader");
    $dbcreator->addColumn("username","varchar(256)");
    $dbcreator->addColumn("ctime","datetime");
    $dbcreator->addColumn("ipaddress","varchar(16)");
    $dbcreator->setDuplicate(false);
    $dbcreator->initialize();