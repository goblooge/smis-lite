<?php 
global $db;
global $user;
require_once "menuman/class/responder/ModifierResponder.php";
$uitable = new Table(array());
$uitable->setName("modifier_edit");
$dbtable = new DBTable($db,"mm_modifier_group");

$adapter = new SimpleAdapter();
//$modif = ModifierResponder::getInstance(new DBTable($db,"mm_modifier"),$uitable,$adapter);

if(isset($_POST['command']) && $_POST['command']=="save"){
    $dbres = new DBResponder($dbtable,$uitable,$adapter);
    if($dbres->isSave()){
        $dbres->addColumnFixValue("last_edit",date("Y-m-d H:i:s"));
        $dbres->addColumnFixValue("last_operator",$user->getUsername());
        $dbres->addColumnFixValue("last_edit",$user->get_client_ip());
        setSettings($db,"kr-last-edit",date("Y-m-d H:i:s"));
    }
    $res = $dbres->command($_POST['command']);
    $id = $res['content']['id'];
    // print($id);
    /**commit paket operasi */
    //$modif ->commit($id);
    echo json_encode( $res);
    return;
}


$id = $_POST['id'];
$current = array(
    "id"=>"",
    "group_name"=>"",
    "description"=>"",
    "is_multiple"=>"",
    "number_of_modifier"=>"",
    "order_number"=>0,
    "is_quantity"=>"",
    "mod_voice"=>"",
    "web_mod_voice"=>"",
    "subdomain"=>getSession("kr-subdomain-login")
);

if($user->isAdministrator()){
    $current['subdomain'] = getSession("kr-current-item-subdomain");
}

if($id!="" && $id!="0"){
    $x = $dbtable->select($id);
    $current = array(
        "id"=>$x->id,
        "order_number"=>$x->order_number,
        "group_name"=>$x->group_name,
        "description"=>$x->description,
        "is_multiple"=>$x->is_multiple,
        "number_of_modifier"=>$x->number_of_modifier,
        //"order_number"=>$x->order_number,
        "mod_voice"=>$x->mod_voice,
        "web_mod_voice"=>$x->web_mod_voice,
        "is_quantity"=>$x->is_quantity,
        "subdomain"=>$x->subdomain
    );
}else{
    $query = "SELECT * FROM mm_modifier_group WHERE prop!='del' order by order_number desc";
    $last_modifir = $db->get_row($query);
    $current['order_number'] = $last_modifir->order_number+1;
    $dbtable->insert(array("group_name"=>"* New Modifier","order_number"=>$last_modifir->order_number+1));
    $current['id'] = $dbtable->get_inserted_id();
    $current['group_name'] = "* New Modifier";
}
$uitable ->clearContent()
		 ->addModal("id","hidden","",$current['id'])
		 ->addModal("order_number","hidden","",$current['order_number'])
         ->addModal("group_name","text","Name",$current['group_name'],"n")
         ->addModal("mod_voice","file-single-audio","Voice",$current['mod_voice'])
         ->addModal("web_mod_voice","file-single-audio","Web Voice",$current['web_mod_voice'])
         ->addModal("description","textarea","Description",$current['description'],"n")
         ->addModal("is_multiple","checkbox","Multiple",$current['is_multiple'],"y")
         //->addModal("order_number","text","Order Number",$current['order_number'],"y")
         ->addModal("is_quantity","checkbox","Has Quantity",$current['is_quantity'])
         ->addModal("number_of_modifier","number","No of modifier to select",$current['number_of_modifier'],"y");
         //->addModal("subdomain","text","Sub Domain",$current['subdomain'],"y",null,true);


$modal = $uitable->getModal();
$modal ->setModalSize(Modal::$HALF_MODEL);
$modal	->setTitle("Modifier");

$button = new Button("","","Back");
$button ->setIsButton(Button::$ICONIC_TEXT);
$button ->setAction("modifier_edit.save()");
$button ->setClass("btn-primary fleft");
$button ->setIcon("fa fa-arrow-left");

$simpan = new Button("","","Save");
$simpan ->setAction("modifier_edit.save()");
$simpan ->setIsButton(Button::$ICONIC_TEXT);
$simpan ->setClass("btn-primary fright");
$simpan ->setIcon("fa fa-save");

echo addJS("menuman/resource/js/modifier_edit.js",false);
$form = $modal->getForm();
$form ->setTitle("Modifier");
echo $form->getHtml();
echo "<div class='clear'></br></div>";
echo $button->getHtml();
echo $simpan->getHtml();

if($user->isAdministrator()){
    
    echo "<div style='display: flex; justify-content: center;'><audio src='/smis-upload/".$current['mod_voice']."' type='audio/ogg' controls=''></audio><audio src='/smis-upload/".$current['web_mod_voice']."' type='audio/ogg' controls=''></audio></div>";
}
require_once "menuman/resource/php/modifier/modifier_detail.php";
echo "<div class='clear'></br></div>";


/**clearing all session */
//$modif->clearSession();

?>

<style>
.fright{float:right;}
.fleft{float:left;}
</style>