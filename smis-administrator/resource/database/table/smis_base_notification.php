<?php 
    global $wpdb;
    require_once "smis-base/class/DBCreator.php";
    $dbcreator=new DBCreator($wpdb,"smis_base_notification");
    $dbcreator->addColumn("tanggal","datetime");
    $dbcreator->addColumn("slug","varchar(32)");
    $dbcreator->addColumn("passkey","varchar(32)");
    $dbcreator->addColumn("user","text");
    $dbcreator->addColumn("readby","text");
    $dbcreator->addColumn("page","varchar(32)");
    $dbcreator->addColumn("action","varchar(32)");
    $dbcreator->addColumn("message","text");
    $dbcreator->setDuplicate(true);
    $dbcreator->initialize();