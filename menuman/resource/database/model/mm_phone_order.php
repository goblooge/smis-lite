<?php 
$dbcreator = new DBCreator($wpdb,"mm_phone_order");
$dbcreator->addColumn("id_customer","int(11)");
$dbcreator->addColumn("subdomain","varchar(64)");
$dbcreator->addColumn("cdate","datetime");
$dbcreator->addColumn("name","varchar(64)");
$dbcreator->addColumn("phone","varchar(32)");
$dbcreator->addColumn("is_paid","tinyint(1)");
$dbcreator->addColumn("address","varchar(512)");
$dbcreator->addColumn("order_detail","text");
$dbcreator->addColumn("order_type","varchar(32)");//deliver, pickup, shop
$dbcreator->setDuplicate(false);
$dbcreator->initialize();