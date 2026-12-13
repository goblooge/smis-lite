<?php 
    /** this is supposed work if separated each table activate */
    global $wpdb;
    require_once "smis-base/class/DBCreator.php";
    $dbcreator = new DBCreator($wpdb,"smis_adm_log_list");
    $dbcreator->addColumn("dbname","varchar(128)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"");
    $dbcreator->addColumn("status","tinyint(1)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_ZERO,false,DBCreator::$ON_UPDATE_NONE,"");
    $dbcreator->addColumn("slug_first","varchar(64)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"");
    $dbcreator->addColumn("slug_last","varchar(100)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"");
    $dbcreator->setDuplicate(false);
    $dbcreator->initialize();