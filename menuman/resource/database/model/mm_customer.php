<?php 
global $wpdb;
require_once "smis-base/class/DBCreator.php";
$dbcreator  = new DBCreator($wpdb,"mm_customer");
$dbcreator  ->addColumn("fname","varchar(128)")
            ->addColumn("lname","varchar(128)")
            ->addColumn("phone","varchar(32)")
            ->addColumn("address","varchar(1024)")
            ->addColumn("postal_code","varchar(10)")
            ->addColumn("longitude","varchar(128)")
            ->addColumn("latitude","varchar(128)")
            ->addColumn("milleage","text")
            ->addUniqueKey("phone",array("phone"))
            ->initialize();