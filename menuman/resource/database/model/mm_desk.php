<?php
global $wpdb;
require_once "smis-base/class/DBCreator.php";
$dbcreator  = new DBCreator($wpdb,"mm_desk");
$dbcreator  ->addColumn("desk_number","int(11)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_ZERO,false,DBCreator::$ON_UPDATE_NONE,"")
            ->addColumn("subdomain","varchar(64)",DBCreator::$SIGN_NONE,false,DBCreator::$DEFAULT_EMPTY,false,DBCreator::$ON_UPDATE_NONE,"")
            ->addUniqueKey("desk_number_subdomain",array("desk_number","subdomain"))
            ->initialize();
