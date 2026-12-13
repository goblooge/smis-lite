<?php 
/*
$modifier  = json_decode($item->modifier,true);
$detail = new DBTable($db,"mm_modifier");
$grup = new DBTable($db,"mm_modifier_group");

require_once "menuman/class/component/BigCheckedQuantity.php";
$content .= "<br>";
$content .= "<br>";
foreach($modifier as $m){
    $g = $grup->select($m);
    $content .= "<div class='one-grup'>";
    $content .= "<br>";
    $content .= "<br>";
    $content .= "<h3 class='clear'>".$g->description."</h3>";

    $detail->addCustomKriteria("group_id","='".$g->id."'");
    $dtl = $detail->getData();
    $option  = new OptionBuilder();
    foreach($dtl as $d){
        $option->add($d->name,$d->id,0,NULL,array("price"=>$d->price,"group_id"=>$d->group_id,"id"=>$d->id,"name"=>$d->name));
    }
    if($g->is_multiple=="0"){
        $option->add("","",1);
    }
    $select = new BigCheckedQuantity("group_".$g->id,"",$option->getContent());
    $select->addClass("item-modifier");
    foreach($dtl as $d){
        $select->addCheckbox($d->name,$d->photo,$d->id,ArrayAdapter::format("only-money",$d->price));
    }  

    if($g->is_multiple=="1"){
        $select->setMultiple(true);
    }
    $content.= $select->getHtml();
    $content.="</div>";
}
$content .= "<br>";
$content .= "<br>";
$content .= "   <div class='button-component'>
                    <div class='menuman-white menuman-big  menuman-round' > <a href='#' onClick='frontpage.cancel()' >Cancel</a> </div>
                    <div class='menuman-blue menuman-big menuman-round' > <a href='#' onClick='frontpage.add_to_cart(".(isset($_POST['is_cart'])?"1":"0").")' >".getLanguage($db,"Add to Cart")."</a> </div>
                <div>";