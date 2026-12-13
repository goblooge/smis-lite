<?php 
require_once "menuman/class/responder/ModifierResponder.php";
$uitable = new Table(array());
$uitable->setName("o_modifier2depth_detail_edit");
$dbtable = new DBTable($db,"mm_modifier_group");

$adapter = new SimpleAdapter();
$modif = ModifierResponder::getInstance(new DBTable($db,"mm_modifier"),$uitable,$adapter);

if(isset($_POST['command']) && $_POST['command']=="save"){
    $dbres = new DBResponder($dbtable,$uitable,$adapter);
    $res = $dbres->command($_POST['command']);
    $id = $res['content']['id'];
    /**commit paket operasi */
    $modif ->commit($id);
    echo json_encode( $res);
    return;
}

$id = $_POST['id'];
$current = array(
    "id"=>"",
    "group_name"=>"",
    "description"=>"",
    "is_multiple"=>"",
    "is_quantity"=>"",
    "id_child"=>$_POST['id_child'],
    "subdomain"=>$_POST['merchant_subdomain']
);

if($id!="" && $id!="0"){
    $x = $dbtable->select($id);
    $current = array(
        "id"=>$x->id,
        "group_name"=>$x->group_name,
        "description"=>$x->description,
        "is_multiple"=>$x->is_multiple,
        "is_quantity"=>$x->is_quantity,
        "subdomain"=>$x->subdomain,
        "id_child"=>$x->id_child,
    );
}
$uitable ->clearContent()
		 ->addModal("id","hidden","",$current['id'])
		 ->addModal("id_child","hidden","",$current['id_child'])
         ->addModal("group_name","text","Name",$current['group_name'],"n")
         ->addModal("description","textarea","Description",$current['description'],"n")
         ->addModal("is_multiple","checkbox","Multiple",$current['is_multiple'],"y")
         ->addModal("id_child","hidden","",$_POST['id_child'],"y")
         ->addModal("is_quantity","checkbox","Has Quantity",$current['is_quantity'])
         ->addModal("subdomain","text","Sub Domain",$current['subdomain'],"y",null,true);


$modal = $uitable->getModal();
$modal ->setModalSize(Modal::$HALF_MODEL);
$modal	->setTitle("Modifier");

$button = new Button("","","Back");
$button ->setIsButton(Button::$ICONIC_TEXT);
$button ->setAction("o_modifier2depth_detail_edit.kembali()");
$button ->setClass("btn-primary fleft");
$button ->setIcon("fa fa-arrow-left");

$simpan = new Button("","","Save");
$simpan ->setAction("o_modifier2depth_detail_edit.save()");
$simpan ->setIsButton(Button::$ICONIC_TEXT);
$simpan ->setClass("btn-primary fright");
$simpan ->setIcon("fa fa-save");

echo addJS("menuman/resource/js/o_modifier2depth_detail_edit.js",false);
$form = $modal->getForm();
$form ->setTitle("Modifier");
echo $form->getHtml();
echo "<div class='clear'></br></div>";
echo $button->getHtml();
echo $simpan->getHtml();


require_once "menuman/resource/php/modifier2/modifier2depth_detail_detail.php";
echo "<div class='clear'></br></div>";


/**clearing all session */
$modif->clearSession();

?>

<style>
.fright{float:right;}
.fleft{float:left;}
</style>