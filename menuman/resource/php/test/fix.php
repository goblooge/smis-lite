<?php
global $db;
$dbitem = new DBTable($db,"mm_item");
$dbitem->setShowAll(true);
$listitem = $dbitem->getData();

$licat = array(); 

foreach($listitem as $lis){
    $id_category = $lis->category_id;
    if(!isset($licat[$id_category])){
        $licat[$id_category] = array();
    }

   

}
foreach($listitem as $lis){
    $id_category = $lis->category_id;
    $modi = json_decode($lis->modifier);
    foreach($modi as $m){
        if(!in_array($m,$licat[$id_category])){
            $licat[$id_category][] = $m;
        }
    }

}
$dbcat = new DBTable($db,"mm_category");
foreach($licat as $id_cat => $mod){
    $idx['id'] = $id_cat;
    $upd['modifier_used'] = json_encode($mod);
    $dbcat->update($upd,$idx);
    
}