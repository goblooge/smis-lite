<?php
global $wpdb;
require_once "smis-base/class/DBCreator.php";
$dbcreator  = new DBCreator($wpdb,"mm_pickup");
$dbcreator  ->addColumn("order_number","int(11)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_ZERO,false,DBCreator::$ON_UPDATE_NONE,"")
            ->addColumn("name","varchar(128)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"")
            ->addColumn("picture","varchar(1024)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"")
            ->addColumn("address","varchar(1024)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"")
            ->addColumn("phone","varchar(32)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"")
            ->initialize();

