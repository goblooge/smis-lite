<?php 
global $db;
global $user;
$uitable = new Table(array());
$uitable->setName("o_item_edit");
$dbtable = new DBTable($db,"mm_item");
$adapter = new SimpleAdapter();
if(isset($_POST['command'])){
    $dbres = new DBResponder($dbtable,$uitable,$adapter);
    $res = $dbres->command($_POST['command']);
    echo json_encode($res);
    return;
}

$id = $_POST['id'];
require_once "smis-base/class/HelperData.php";
$kriteria = array("subdomain"=>" ='".$_POST['merchant_subdomain']."'");
$category = HelperData::getSelector($db,"mm_category","name","id", $current['category_id'],null,null,$kriteria);
$kriteria = array(" id_child"=>" = 0 ","subdomain"=>" ='".$_POST['merchant_subdomain']."'");
$modifier = HelperData::getSelector($db,"mm_modifier_group","group_name","id",null,null,null,$kriteria);

$uitable ->clearContent();
$uitable  ->addModal("id","hidden","",$id)
          ->addModal("photo","file-single-image","Photo","","n")
          ->addModal("modifier","multiple-checkbox","Modifier",$modifier,"y")
          ->addModal("category_id","select","Category",$category,"n")
          ->addModal("name","text","Name","","n")
          ->addModal("description","text","Description(use comma)","","y")
          ->addModal("is_single_variant","checkbox","Single Variant","","y")
          ->addModal("subdomain","text","Sub Domain",$_POST['merchant_subdomain'],"y",null,true);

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
echo addJS("menuman/resource/js/o_item_edit.js",false);
$form = $modal->getForm();
$form ->setTitle("-");
echo $form->getHtml();

echo "<div class='clear'></br></div>";
require_once "menuman/resource/php/owner/o_item_container.php";

$button = new Button("","","Back");
$button ->setIsButton(Button::$ICONIC_TEXT);
$button ->setAction("o_item_edit.save()");
$button ->setClass("btn-primary fleft");
$button ->setIcon("fa fa-arrow-left");

$simpan = new Button("","","Save");
$simpan ->setAction("o_item_edit.save()");
$simpan ->setIsButton(Button::$ICONIC_TEXT);
$simpan ->setClass("btn-primary fright");
$simpan ->setIcon("fa fa-save");
echo "<div class='clear'></br></div>";
echo $button->getHtml();
echo $simpan->getHtml();

?>

<style>
.fright{float:right;}
.fleft{float:left;}
</style>