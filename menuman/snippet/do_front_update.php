<?php 
global $db;
$query = "SELECT * FROM mm_owner WHERE single_mode=1 AND prop!='del' ";
$cs = $db->get_row($query);
$number = $cs->updaters;
$s_number = $number-5;
if(file_exists("smis-temp/data-updater-".$s_number.".json")){
    unlink("smis-temp/data-updater-".$s_number.".json");
}
if(!file_exists("smis-temp/data-updater-".$number.".json")){
    ob_start();
    require_once "menuman/resource/php/frontpage/fp-list-audio.php";
    $audio = ob_get_clean();
    
    ob_start();
    require_once "menuman/resource/php/frontpage/fp-list-category.php";
    $category = ob_get_clean();
    
    ob_start();
    require_once "menuman/resource/php/frontpage/fp-list-item.php";
    $item = ob_get_clean();
    
    
    $dbtable = new DBTable($db,"mm_item");
    $dbtable->addCustomKriteria(" subdomain "," = '".$cs->subdomain."' ");
    $dbtable ->setOrder(" category_id ASC, order_number ASC ",true);
    $dbtable ->setShowAll(true);
    $data = $dbtable ->view();
    $list = $data['data'];
    
    $varobj = array();
    
    require_once "menuman/function/rebuild_cache.php";
    $count = 0;
    foreach($list as $l){
        $one = rebuild_cache($db,$l->id,$l->description);
        $varobj[$l->id] = $one;
    }
    
    file_put_contents("smis-temp/dataobject.json",json_encode($varobj) );
    $result  = array(
        "item"=>$item,
        "category"=>$category,
        "audio"=>$audio,
        "variant_object"=>$varobj
    );
    //echo json_encode($result);
    
    $rs = ResponsePackage::getInstance();
    $rs->setContent($result);
    $pack = $rs->getPackage();
    $json = json_encode($pack);
    file_put_contents("smis-temp/data-updater-".$number.".json",$json);
    echo $json;
}else{
    echo file_get_contents("smis-temp/data-updater-".$number.".json");
}


