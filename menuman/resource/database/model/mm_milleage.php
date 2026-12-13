<?php 
global $wpdb;
require_once "smis-base/class/DBCreator.php";
$dbcreator  = new DBCreator($wpdb,"mm_milleage");
$dbcreator  ->addColumn("subdomain","varchar(128)")
            ->addColumn("mill","double")
            ->addColumn("price","double")
            ->initialize();