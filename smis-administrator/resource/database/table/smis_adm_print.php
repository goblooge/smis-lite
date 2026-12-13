<?php 
    global $wpdb;
    require_once "smis-base/class/DBCreator.php";
    $dbcreator=new DBCreator($wpdb,"smis_adm_print");
    $dbcreator->addColumn("is_taken","tinyint(1)");
    $dbcreator->addColumn("ctime","datetime");
    $dbcreator->addColumn("ptime","datetime");
    $dbcreator->addColumn("print","text");
    $dbcreator->addColumn("slug","varchar(32)");
    $dbcreator->addColumn("methode","varchar(32)");
    $dbcreator->addColumn("filtering","varchar(32)");
    $dbcreator->initialize();
