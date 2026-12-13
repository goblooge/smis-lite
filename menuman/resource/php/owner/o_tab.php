<?php 
global $db;
$id_owner = $_POST['id_owner'];
$dbtabel = new DBTable($db,"mm_owner");
$oww = $dbtabel->select($id_owner);


$tab = new Tabulator("o_tab","",Tabulator::$POTRAIT);
$tab->add("o_category","Category","",Tabulator::$TYPE_HTML,"fa fa-list-alt");
$tab->add("o_item","Item","",Tabulator::$TYPE_HTML,"fa fa-list");
$tab->add("o_modifier","Modifier","",Tabulator::$TYPE_HTML,"fa fa-utensils");
$tab->add("o_modifier2","Modifier - 2 Depth","",Tabulator::$TYPE_HTML,"fa fa-utensils");
$tab->add("o_order","Order Today","",Tabulator::$TYPE_HTML,"fa fa-book");
$tab->setPartialLoad(true,"menuman","o_tab","o_tab",false);
$tab->addLoadData("merchant_subdomain",$oww->subdomain);

$merchant_subdomain = new Hidden("merchant_subdomain","",$oww->subdomain);
echo $merchant_subdomain->getHtml();

$btn = Button::generateButton("","","Back","back_to_merchant()","btn-primary",null,"fa fa-arrow-left");
echo "<h3>".$btn->getHtml()." Access Control of Merchant ".$oww->username." </h3>";
echo $tab->getHtml();
echo addJS("menuman/resource/js/o_tab.js",false);