<?php 
global $db;
global $user;
$uitable = new Table(array());
$uitable->setName("item_edit");
$dbtable = new DBTable($db,"mm_item");
$adapter = new SimpleAdapter();
if(isset($_POST['command'])){
    $dbres = new DBResponder($dbtable,$uitable,$adapter);
    $res = $dbres->command($_POST['command']);
    echo json_encode($res);
    return;
}

$item = $dbtable->select($_POST['id']);
$subdomain = $item->subdomain;

$owner = new DBTable($db,"mm_owner");
$o = $owner->select(array("subdomain"=>$subdomain));

$id = $_POST['id'];

$catdb = new DBTable($db,"mm_category");
$catdb->setShowAll(true);
$listcategory = $catdb->getData();
$option_category = array();
foreach($listcategory as $l){
    $mod = json_decode($l->modifier_used);

    $option_category[] = array(
        "name"=>$l->name,
        "value"=>$l->id,
        "extra"=>array(
            "mod_used"=>$mod?implode(",",$mod):''
        )
    );
}


//$kriteria = array(" id "=>"  IN (". $o->category.")");
//$category = HelperData::getSelector($db,"mm_category","name","id", $current['category_id'],null,);
//$kriteria = array(" id_child"=>" = 0 "," id "=>" IN (".$o->modifier.")");
require_once "smis-base/class/HelperData.php";
$modifier = HelperData::getSelector($db,"mm_modifier_group","group_name","id",null,"order_number");

$uitable ->clearContent();
$uitable  ->addModal("id","hidden","",$id)
          ->addModal("modifier","multiple-checkbox","Modifier",$modifier,"y")
          ->addModal("photo","file-single-image","Photo","","n")
          ->addModal("category_id","select","Category",$option_category,"n",null,true)
          ->addModal("name","text","Name","","n")
          ->addModal("is_single_variant","checkbox","Single Variant","","y")
          ->addModal("variant_voice","file-single-audio","Voice","","y")
          ->addModal("web_variant_voice","file-single-audio","Web Voice","","y")
          ->addModal("description","text","Description(use comma)","","n")
          ->addModal("image_text","textarea","Image Text","","n");
          //->addModal("subdomain","hidden","Sub Domain",getSession("kr-subdomain-login"),"y",null,true);

$modal = $uitable->getModal();
$modal ->setModalSize(Modal::$HALF_MODEL);

echo addJS ( "framework/bootstrap/js/bootstrap-datetimepicker.js" );
echo addCSS ( "framework/bootstrap/css/bootstrap-datetimepicker.css" );
echo '<script type="text/javascript">';
    if(defined("SMIS_DATEPICKER_TODAY") && SMIS_DATEPICKER_TODAY==1){
        echo "$('.mydate').datetimepicker({startView:'month',minView:'month',autoclose:true,todayBtn:true,todayHighlight:true});";
        echo '$(".mydatetime").datetimepicker({ minuteStep: 1,autoclose:true,todayBtn:true,todayHighlight:true});';
    }else{
        echo "$('.mydate').datetimepicker({startView:'month',minView:'month',autoclose:true});";
        echo '$(".mydatetime").datetimepicker({ minuteStep: 1,autoclose:true});';
    }
echo '</script>';
echo addJS("menuman/resource/js/item_edit.js",false);
$form = $modal->getForm();
$form ->setTitle("-");
echo $form->getHtml();


$button = new Button("","","Back");
$button ->setIsButton(Button::$ICONIC_TEXT);
$button ->setAction("item_edit.backward()");
$button ->setClass("btn-primary fleft");
$button ->setIcon("fa fa-arrow-left");

$simpan = new Button("","","Save");
$simpan ->setAction("item_edit.save()");
$simpan ->setIsButton(Button::$ICONIC_TEXT);
$simpan ->setClass("btn-primary fright");
$simpan ->setIcon("fa fa-save");
echo "<div class='clear'></div>";
echo $button->getHtml();
echo $simpan->getHtml();


if($user->isAdministrator()){
    
    echo "<div style='display: flex; justify-content: center;'><audio src='/smis-upload/".$item->variant_voice."' type='audio/ogg' controls=''></audio><audio src='/smis-upload/".$item->web_variant_voice."' type='audio/ogg' controls=''></audio></div>";
}

echo "<div class='clear'></br></div>";
require_once "menuman/resource/php/item/item_container.php";


?>

<style>
.fright{float:right;}
.fleft{float:left;}
</style>