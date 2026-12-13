<?php 

function rebuild_cache(Database $db,$id_item,$description){
    if($description){
        $item = new DBTable($db,"mm_item");
        $i = $item->select($id_item);
        $description = $i->description;
    }
    
    $variant = new DBTable($db,"mm_variant");
    $variant->addCustomKriteria("id_item"," = $id_item");
    $variant->setOrder("order_number ASC");
    $variant->setShowAll(true);
    $v = $variant->getData();
    
    $list = array();
    foreach($v as $vx){
        if(trim($vx->modifiers_exclude)!=""){
            $dxm = json_decode(trim($vx->modifiers_exclude),true);
            $modex = implode(",",$dxm);    
        }else{
            $modex = array();
        }
        $list[] = array(
            "variant_price"=> $vx->price,
            "variant_price_currency"=>ArrayAdapter::format("only-money",$vx->price),
            "id_variant"=> $vx->id,
            "variant_name"=> $vx->name,
            "variant_number"=> $vx->order_number,
            "variant_description"=> $vx->description,
            "modifier_group_exclude"=> $modex
        );
    }

    $descr = explode(",",$description);
    $fdesc = array();
    foreach($descr as $dx){
        $dx = trim($dx);
        $fdesc[] = array("description"=>"&nbsp;".$dx."&nbsp;");
    }

    //$voice = "";
    //if(trim($i->variant_voice)!=""){
    //    $voice = get_base_url().'/smis-upload/'.(trim($i->variant_voice));
    //}
    
    $minified = "";
    $count = count($list);
    
    if($count==1){
        $minified = "singleton";
    }else if($count==2){
        $minified = "twiny";
    }else if($count>=7){
        $minified = "minified nine maximized";
        if($count>9){
            $minified = "minified maximized nine scrollied";
        }
    }


    $final = array(
        "variant-list"=>$list,
        "id_item"=> $id_item,
        "id_cart"=> "",
        "photo"=> $i->photo=="" || !file_exists($i->photo) ?"../menuman/resource/image/default.jpg":urlencode($i->photo),
        "photo-display"=> "block",
        "text-display"=>$i->photo=="" || !file_exists($i->photo)?"block":"none",
        "text-image"=>$i->image_text,
        "l-description"=> $fdesc,
        "minified"=>$minified,
        "maximize"=>$count>=20?"":"",
        "variant-voice"=> "vvar-".$i->id,
        "price"=> $i->price,
        "noted"=> "",
        "is_cart"=> "",
        "current_variant"=> "",
        "item_name"=> $i->name,
        "item_price"=> $i->price,
        "quantity"=>1
    );
    
    //echo json_encode($final);
    //$encode = json_encode($final);
    //file_put_contents("smis-temp/ks-fp-item-".$id_item.".json",$encode);
    return $final;
}