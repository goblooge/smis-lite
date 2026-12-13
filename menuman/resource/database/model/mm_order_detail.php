<?php
	$dbcreator = new DBCreator($wpdb,"mm_order_detail");
	$dbcreator->addColumn("order_id","int(11)");
	$dbcreator->addColumn("item_id","int(11)");
	$dbcreator->addColumn("item_base_name","varchar(64)");
	$dbcreator->addColumn("item_name","varchar(128)");
	$dbcreator->addColumn("item_variant","varchar(32)");
	$dbcreator->addColumn("variant_id","int(11)");
	$dbcreator->addColumn("item_modifier","text");
	$dbcreator->addColumn("item_price","double");
	$dbcreator->addColumn("item_base_price","double");
	$dbcreator->addColumn("item_qty","int(11)");
	$dbcreator->addColumn("item_total","double");
	$dbcreator->addColumn("note","varchar(128)");
	$dbcreator->addIndexKey("korder",array("item_id"));
    $dbcreator->setDuplicate(false);
	$dbcreator->initialize();
?>