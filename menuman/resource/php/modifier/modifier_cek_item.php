<?php 

if(isset($_POST['command']) && $_POST['command']!="" ){

    if($_POST['command']=="enable_all"){
        $query = "UPDATE mm_variant_modifier SET disable = 0  WHERE id_modifier='".$_POST['id']."'  ";
        $db->query($query);
    }else if($_POST['command']=="disable_all"){
        $query = "UPDATE mm_variant_modifier SET disable = 1  WHERE id_modifier='".$_POST['id']."'  ";
        $db->query($query);
    }else if($_POST['command']=="enable_it"){
        $query = "UPDATE mm_variant_modifier SET disable = 0  WHERE id='".$_POST['id_mod']."'  ";
        $db->query($query);
    }else if($_POST['command']=="disable_it"){
        $query = "UPDATE mm_variant_modifier SET disable = 1  WHERE id='".$_POST['id_mod']."'  ";
        $db->query($query);
    }

}

global $db;
$id = $_POST['id'];
if(strlen($id)==32){
    $id = -1;
}
$dbtale = new DBTable($db,"mm_variant_modifier");
$query = "  SELECT mm_variant_modifier.id, mm_variant_modifier.id_variant, mm_variant_modifier.id_item as id_item, mm_variant_modifier.disable, mm_variant.name as variant_name, mm_item.name as item_name, mm_item.subdomain 
            FROM mm_variant_modifier 
            LEFT JOIN mm_variant ON mm_variant_modifier.id_variant = mm_variant.id 
            LEFT JOIN mm_item ON mm_variant_modifier.id_item = mm_item.id 
            ";
$qcount = "SELECT COUNT(*) FROM mm_variant_modifier ";
$dbtale->setPreferredQuery(true,$query,$qcount);
$dbtale->addCustomKriteria(" mm_variant_modifier.id_modifier "," ='".$id."' ");
$dbtale->setUseWhereforView(true);
$dbtale->setShowAll(true);
$list = $dbtale->getData("","");

$adapter = new SimpleAdapter();
$adapter->add("Restaurant","subdomain");
$adapter->add("ID Item","id_item");
$adapter->add("ID Variant","id_variant");
$adapter->add("Item","item_name");
$adapter->add("Variant","variant_name");
$adapter->add("Enable","disable","trivial_0_<i class='fa fa-check'></i>_<i class='fa fa-times'></i>");
$body = $adapter->getContent($list);

$table = new Table(array("Restaurant","ID Item","Item","ID Variant","Variant","Enable"));
$table->setName("modifier_detail");
$table->setContent($body);
$table->setFooterControlVisible(false);
$table->setForceToNonPhone(true);
$table->setAddButtonEnable(false);
$table->setReloadButtonEnable(false);
$table->setEditButtonEnable(false);
$table->setDelButtonEnable(false);
$table->setPrintButtonEnable(false);

$aneble = ButtonGroup::generateButton('',"","","modifier_detail.enable_all($id)","btn-success","","fa fa-check");
$table ->addHeaderButton($aneble);
$daneble = ButtonGroup::generateButton('',"","","modifier_detail.disable_all($id)","btn-warning","","fa fa-times");
$table ->addHeaderButton($daneble);


$table->addContentButton("enable_it",$aneble);
$table->addContentButton("disable_it",$daneble);

$hidden = new Hidden("modifier_cek_item_id","",$id);

$res = ResponsePackage::getInstance();
$res->setWarning(true,"Used In",$table->getHtml().$hidden->getHtml());
$res->echoJSON();