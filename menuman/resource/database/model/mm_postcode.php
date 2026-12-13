<?php 
global $wpdb;
require_once "smis-base/class/DBCreator.php";
$dbcreator  = new DBCreator($wpdb,"mm_postcode");
$dbcreator  ->addColumn("idtide","varchar(64)")
            ->addColumn("postcode","varchar(10)")
            ->addColumn("address","varchar(128)")
            ->addColumn("full_address","varchar(256)")
            ->addColumn("searcher","varchar(256)")
            ->addColumn("fake","tinyint(1)")
            ->addUniqueKey("idtide",array("idtide"))
            ->addIndexKey("postcode",array("postcode"))            
            ->initialize();