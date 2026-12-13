<?php 
global $wpdb;
require_once "smis-base/class/DBCreator.php";
$dbcreator  = new DBCreator($wpdb,"mm_device");
$dbcreator  ->addColumn("serial","varchar(128)")
            ->addColumn("frontend","tinyint(1)")
            ->addColumn("restaurant","varchar(512)")
            ->addColumn("notes","varchar(512)")
            ->addColumn("printername","varchar(64)")
            ->addColumn("printsize","int(11)")
            ->addColumn("live_device","tinyint(1)")
            ->addColumn("last_ol","datetime")
            ->initialize();