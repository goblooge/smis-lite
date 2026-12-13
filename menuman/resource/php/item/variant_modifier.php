<?php 
global $db;
global $user;
require_once "smis-base/class/MasterSlaveTemplate.php";
$m = new MasterSlaveTemplate($db,"mm_variant_modifier",$_POST['page'],$_POST['action']);

$id_item = "";
$name_item = "";
$id_variant = "";
$name_variant = "";
$mod = "";
$modif = array();
if($m->getDBResponder()->isPreload()){
    $id_item = $_POST['id_item'];
    $item = new DBTable($db,"mm_item");
    $it = $item->select($id_item);
    $name_item = $it->name; 
    $modifier = json_decode($it->modifier,true);
    
    $owner = new DBTable($db,"mm_owner");
    $o = $owner->select(array("subdomain"=>$it->subdomain));
    $omod = explode(",",$o->modifier);

    $variant = new DBTable($db,"mm_variant");
    $vr = $variant->select($_POST['id_variant']);
    $id_variant = $vr->id;
    $name_variant = $vr->name;
    $variant_exclude = json_decode($vr->modifiers_exclude,true);
    if(!$variant_exclude){
        $variant_exclude=array();
    }
    //global $querylog;
    //$querylog->addMessage("MODIFIER => ".json_encode($modifier));
    //$querylog->addMessage("EXCLUDE => ".json_encode($variant_exclude));
    // echo $variant_exclude;
    $newmod = array();
    if($modifier){
        foreach($modifier as $mdx){
            if(!in_array($mdx,$variant_exclude) && in_array($mdx,$omod)){
                $newmod[] = $mdx;
            }
        }
    }
    $mod = implode(",",$newmod);
    //$querylog->addMessage("NEW MOD => ".json_encode($newmod));

    $query = "SELECT * FROM mm_modifier_group WHERE ( id IN ($mod) OR id_child IN ($mod) ) AND is_depth = 0 AND prop != 'del' ";
    if($user->getPatron()=="Restaurant Owner"){
        $query .= " AND subdomain = '".getSession("kr-subdomain-login")."' ";
    }
    $r = $db->get_result($query);

    $md = new OptionBuilder();
    foreach($r as $x){        
        if(!in_array($x->id,$variant_exclude)){
            $md->add($x->group_name,$x->id);
        }
    }
    $modif=$md->getContent();
    
}
// echo 
$m->getUITable()->addModal("id_item","hidden","",$id_item);
$m->getUITable()->addModal("name_item","hidden","",$name_item,"n",null,true);
$m->getUITable()->addModal("id_variant","hidden","",$id_variant);
$m->getUITable()->addModal("name_variant","hidden","",$name_variant,"n",null,true);
$m->getUITable()->addModal("id_grup_modifier","select","Modifier", $modif);
$m->getUITable()->setButtonMode(Button::$ICONIC);
$form = $m->getForm()->setTitle("Modifier Price of Variant ".$name_variant." of ".$name_item);

$bulk = ButtonGroup::generateButton('',"","Set All Price","variant_modifier.set_all()","btn-primary","","fa fa-money-bill-alt");
$form ->addElement("",$bulk);

$aneble = ButtonGroup::generateButton('',"","","variant_modifier.enable_all()","btn-success","","fa fa-check");
$form ->addElement("",$aneble);
$daneble = ButtonGroup::generateButton('',"","","variant_modifier.disable_all()","btn-warning","","fa fa-times");
$form ->addElement("",$daneble);


$m->getUITable()->addContentButton("enable_it",$aneble);
$m->getUITable()->addContentButton("disable_it",$daneble);

$m->getUITable()->clearContent();
$m->getUITable()->addModal("id","hidden","","");
$m->getUITable()->addModal("name_modifier","text","Name","","n",null,true);
$m->getUITable()->addModal("price","money","Price","");
// $m->getUITable()->addModal("disable","checkbox","Disable","");

$m->getUITable()->setHeader(array("Group","Modifier","Price","Enable"));
$m->getAdapter()->add("Group","grup_modifier");
$m->getAdapter()->add("Modifier","name_modifier");
$m->getAdapter()->add("Price","price","money");
$m->getAdapter()->add("Enable","disable","trivial_0_<i class='fa fa-check'></i>_<i class='fa fa-times'></i>");


$m->getUITable()->setReloadButtonEnable(false);
$m->getUITable()->setPrintButtonEnable(false);
$m->setModalTitle("Add Variant");
$m->setAutoReload(true);
$m->addRegulerData("id_item","id_item",MasterTemplate::$DATA_ID_VALUE);
$m->addRegulerData("id_variant","id_variant",MasterTemplate::$DATA_ID_VALUE);
$m->addRegulerData("id_grup_modifier","id_grup_modifier",MasterTemplate::$DATA_ID_VALUE);
$m->getUITable()->setDelButtonEnable(false);
$m->getUITable()->setAddButtonEnable(false);

if($m->getDBResponder()->isView()){
    $m->getDBTable()->addCustomKriteria(" id_variant "," ='".$_POST['id_variant']."' ");
    $m->getDBTable()->addCustomKriteria(" id_grup_modifier "," ='".$_POST['id_grup_modifier']."' ");
    $m->getDBTable()->setOrder(" grup_modifier ASC ");
    $m->getDBTable()->setShowAll(true);
}
$m->getDBTable()->setColumn(array("id","prop","price","name_modifier"));
$m->addModuleResource("js","menuman","variant_modifier.js");
$m->getUITable()->setFooterVisible(false);


if($m->getDBResponder()->isSave()){
    $m->getDBResponder()->addColumnFixValue("last_edit",date("Y-m-d H:i:s"));
    $m->getDBResponder()->addColumnFixValue("last_operator",$user->getUsername());
    $m->getDBResponder()->addColumnFixValue("last_edit",$user->get_client_ip());
}

if($m->getDBResponder()->isSave() || $m->getDBResponder()->isDel()){
    setSettings($db,"kr-last-edit",date("Y-m-d H:i:s"));
}


$m->initialize();

if($m->getDBResponder()->isPreload()){
    //fill the item as default.
    $query = "SELECT mm_modifier.*, mm_modifier_group.group_name, mm_modifier_group.id as id_grup  FROM mm_modifier LEFT JOIN mm_modifier_group ON mm_modifier.group_id = mm_modifier_group.id WHERE mm_modifier.prop != 'del' AND mm_modifier.group_id IN ($mod) ";
    
    $list = $db->get_result($query);
    if(trim($id_variant)!="" && $id_variant!=null && $id_variant!=0 && $id_variant!="0"){
        foreach($list as $l){
            $var_data                       = array();            
            $var_data['id_variant']         = $id_variant;
            $var_data['id_modifier']        = $l->id;
            $var_data['id_grup_modifier']   = $l->id_grup;
            $var_data['name_modifier']      = $l->name;
            $var_data['price']              = $l->price;
            $var_data['grup_modifier']      = $l->group_name;
            $var_data['id_item']            = $id_item;
    
            $disable = 1;//$l->no_automatic; 
            //automatic = 0
            //no automati = 1
    
            $diff                = array();
            $diff['id_variant']  = $id_variant;
            $diff['id_item']     = $id_item;
            $diff['id_modifier'] = $l->id;
            $diff['price']       = $l->price;
            
            $dbtabel = $m->getDBTable();
            if($dbtabel->is_exist($diff)){
                $m->getDBTable()->update($var_data,$diff);
            }else{
                $var_data['disable'] = $disable;
                $m->getDBTable()->insert($var_data);
            }
        }    
    }
}
