<?php
	$dbcreator = new DBCreator($wpdb,"mm_order");
	$dbcreator->addColumn("number","int(11)");
	$dbcreator->addColumn("ctime","datetime");
	$dbcreator->addColumn("name","varchar(128)");
	$dbcreator->addColumn("phone","varchar(32)");
	$dbcreator->addColumn("total","double");
	$dbcreator->addColumn("cdate","date");
	$dbcreator->addColumn("note","varchar(256)");
	$dbcreator->addColumn("is_paid","tinyint(1)");
    $dbcreator->addColumn("service","varchar(16)");   
	$dbcreator->addColumn("card","varchar(32)");// this would contain random_id of the payment mm_stripe_payment     
	$dbcreator->addColumn("total_price","double");
    $dbcreator->addColumn("pay_id","varchar(64)");
    $dbcreator->addColumn("dine_pick_delivery","varchar(8)");
	$dbcreator->addColumn("delivery","varchar(512)");
    $dbcreator->addColumn("pickup","varchar(512)");
	$dbcreator->addColumn("id_pickup","int(11)");
	$dbcreator->addColumn("id_desk","int(11)");
	$dbcreator->addColumn("desk","varchar(32)");
	$dbcreator->addColumn("paywith","varchar(16)");
	$dbcreator->addColumn("status","varchar(32)"); //"" , "Accept", "Reject"
	$dbcreator->addColumn("status_id","int(11)");
	$dbcreator->addColumn("last_status_updated_time","datetime");
	$dbcreator->addColumn("additional_cost","double"); // cost that addition
	$dbcreator->addColumn("subdomain","varchar(64)");
	$dbcreator->addColumn("is_auto_print","tinyint(1)");
	$dbcreator->addColumn("is_auto_print_paid","tinyint(1)");
	$dbcreator->addColumn("printed","tinyint(1)");
	$dbcreator->setDuplicate(false);
	$dbcreator->initialize();
?>
