<?php 
global $wpdb;
$dbcreator = new DBCreator($wpdb,"smis_adm_login");
$dbcreator ->addColumn("ctime","datetime");
$dbcreator ->addColumn("uname","varchar(64)");
$dbcreator ->addColumn("upass","varchar(64)");
$dbcreator ->addColumn("ipaddress","varchar(15)");
$dbcreator ->setDuplicate(false);
$dbcreator ->initialize();