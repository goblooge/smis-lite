<?php
	$dbcreator = new DBCreator($wpdb,"mm_variant_modifier");
	$dbcreator->addColumn("id_variant","int(11)");
	$dbcreator->addColumn("id_modifier","int(11)");
	$dbcreator->addColumn("id_grup_modifier","int(11)");
	$dbcreator->addColumn("name_modifier","varchar(64)");
	$dbcreator->addColumn("grup_modifier","varchar(64)");
	$dbcreator->addColumn("id_item","int(11)");
	$dbcreator->addColumn("price","double");
	$dbcreator->addColumn("disable","tinyint(1)");

	$dbcreator->addColumn("last_edit","datetime");	
	$dbcreator->addColumn("last_operator","varchar(64)");	
	$dbcreator->addColumn("last_ip","varchar(16)");	

	$dbcreator->setDuplicate(false);
	$dbcreator->addIndexKey("idx",array("id_variant","id_grup_modifier"));
	$dbcreator->addUniqueKey("variant_mod_unique",array("id_item","id_variant","id_modifier"));
	$dbcreator->initialize();
?>