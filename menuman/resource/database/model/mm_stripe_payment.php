<?php
	$dbcreator = new DBCreator($wpdb,"mm_stripe_payment");
	$dbcreator->addColumn("session_id","varchar(512)");
	$dbcreator->addColumn("orginal_price","double");
	$dbcreator->addColumn("additional_price","double");
    $dbcreator->addColumn("total_price","double");
    $dbcreator->addColumn("cdate","date");
    $dbcreator->addColumn("id_order","int(11)");
    $dbcreator->addColumn("stripe_fee","varchar(255)");
    $dbcreator->addColumn("charge_id","varchar(255)");
    $dbcreator->addColumn("stripe_transfer_fag","varchar(255)");
	$dbcreator->addColumn("random_id","varchar(255)");
    $dbcreator->addColumn("subdomain","varchar(255)");
    $dbcreator->addColumn("connected_id","varchar(255)");
    $dbcreator->setDuplicate(false);
	$dbcreator->initialize();
?>