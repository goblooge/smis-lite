<?php 
global $db;

if(isset($_POST['command']) && $_POST['command']=="do_duplicate"){
    $dbt = new DBTable($db,"mm_owner");
    $exist = $dbt->is_exist(array("subdomain"=>$_POST['m_restaurant']));
    if($exist){
        $response = new ResponsePackage();
        $response->setWarning(true,"Retaurant Sub Domain is Exist","unfortunately its failed because resturant subdoamin is already exist ".$_POST['m_restaurant'],ResponsePackage::$WARNING_NORMAL_MODEL);
        $response->addWarningButton($button);
        echo $response->getJSON();
    }

    $one = $dbt->select($_POST['m_id']);
    $owner = (array) $one;

    unset($owner['id']);
    $owner['username']   = $_POST['m_username'];
    $owner['password']   = $_POST['m_password'];
    $owner['subdomain']  = $_POST['m_restaurant'];
    $owner['email']      = $_POST['m_email'];
    $owner['is_active']  = 0;    
    $dbt->insert($owner);
    $id_owner = $dbt->get_inserted_id();

    $kritem = new DBTable($db,"mm_item");
    $kritem->addCustomKriteria("subdomain","='".$one->subdomain."' ");
    $kritem->setShowAll(true);
    $item = $kritem->getData();

    $krvariant = new DBTable($db,"mm_variant");
    $krvarmod = new DBTable($db,"mm_variant_modifier");
    $message = "Duplicate Restaurant ".$one->subdomain." into Restaurant ".$_POST['m_restaurant']."<br> <ul>";
    //loop item
    foreach($item as $i){
        $itm = (array) $i;
        $message .="<li>Item ".$itm['name']."</br><ol>";

        unset($itm['id']);
        $itm['name'] = "[*] ".$itm['name'];
        $itm['subdomain'] = $_POST['m_restaurant'];
        $kritem->insert($itm);
        $id_item = $kritem->get_inserted_id();

        $krvariant->addCustomKriteria("id_item","='".$i->id."' ");
        $krvariant->setShowAll(true);
        $variant = $krvariant->getData();

        //loop variant
        foreach($variant as $v){
            $var = (array) $v;
            unset($var['id']);
            $message .="<li>&nbsp;&nbsp;&nbsp;&nbsp; Variant ".$var['name']."</br><ul>";

            $var['subdomain'] = $_POST['m_restaurant'];
            $var['id_item']   = $id_item;

            
            $krvariant->insert($var);
            $id_variant = $krvariant->get_inserted_id();

            $krvarmod->addCustomKriteria("id_variant","='".$v->id."' ");
            $krvarmod->setShowAll(true);
            $varmod = $krvarmod->getData();

            //loop variant modifier
            foreach($varmod as $vm){
                $varmod = (array) $vm;
                $message .="<li>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; ".$varmod['name_modifier']."</li>";

                unset($varmod['id']);
                $varmod['id_variant'] = $id_variant;
                $varmod['id_item']    = $id_item;
                $krvarmod->insert($varmod);
            }
            $message .="</ul></li>";
        }
        $message .="</ol></li>";

    }
    $message .="</ul>";

    $response = new ResponsePackage();
    $response->setWarning(true,"Success",$message,ResponsePackage::$WARNING_NORMAL_MODEL);
    echo $response->getJSON();
    return;
}

$tabel = new Table(array());
$tabel->setName("owner");

$tabel->addModal("m_id","hidden","",$_POST['id'],"n");
$tabel->addModal("m_restaurant","text","Sub Domain","","n");
$tabel->addModal("m_username","text","Username","","n");
$tabel->addModal("m_password","text","Password","","n");
$tabel->addModal("m_email","text","Email","","n");

$button = new Button("","","Save");
$button->setIcon("fa fa-save");
$button->setIsButton(Button::$ICONIC_TEXT);
$button->setClass("btn btn-primary");
$button->setAction("owner.do_uplicate()");

$response = new ResponsePackage();
$response->setWarning(true,"Duplicate Into",$tabel->getModal()->getForm()->setTitle("")->getHtml(),ResponsePackage::$WARNING_NORMAL_MODEL);
$response->addWarningButton($button);
echo $response->getJSON();