<?php 
global $wpdb;
require_once "smis-base/class/DBCreator.php";
$dbcreator  = new DBCreator($wpdb,"mm_employee");
$dbcreator  ->addColumn("fname","varchar(128)")
            ->addColumn("mname","varchar(128)")
            ->addColumn("lname","varchar(128)")
            ->addColumn("username","varchar(64)")
            ->addColumn("cardnumber","varchar(64)")
            ->addColumn("status","tinyint(1)")
            ->addColumn("password","varchar(128)")
            ->addColumn("subdomain","varchar(128)")
            ->initialize();