<?php


global $db;

$query = "SELECT * FROM mm_owner WHERE single_mode=1 AND prop!='del' ";
$cs = $db->get_row($query);
$updaters = $cs->updaters;
$s_updaters = $updaters-5;

if(file_exists("smis-temp/product-item-".$s_updaters.".json")){
    unlink("smis-temp/product-item-".$s_updaters.".json");
}

$filename = "smis-temp/product-item-".$updaters.".json";
if(!file_exists($filename) || isset($NO_FORCE_UPDATE)){
    $base = get_base_url();
    $krbase = $base."menuman/resource/sound/";
    $upload = $base."/smis-upload/";
    $final_result = array();
    $final_result['basesound']['click']           = $krbase."button.ogg";
    $final_result['basesound']['payment']         = $krbase."payment.ogg";
    $final_result['basesound']['qrcode']          = $krbase."qrcode.ogg";
    $final_result['basesound']['timeframe']       = $krbase."timeframe.ogg";
    $final_result['basesound']['done']            = $krbase."orderdone.ogg";
    $final_result['basesound']['addotcart']       = $krbase."add-to-cart.ogg";
    $final_result['basesound']['category']        = $krbase."category-note.ogg";
    $final_result['basesound']['note']            = $krbase."last-pages-coive-note.ogg";
    $final_result['basesound']['nocard']          = $krbase."no-card-mode.ogg";
    $final_result['basesound']['description']     = $krbase."description.ogg";
    $final_result['basesound']['proceed']         = $krbase."proceed.ogg";
    $final_result['basesound']['proceed_no_card'] = $krbase."proceed-no-card.ogg";
    $final_result['basesound']['oops']            = $krbase."oops.ogg";
    $final_result['basesound']['welcome']         = trim($cs->welcome_voice)!="" && is_file_exist($cs->welcome_voice)?get_fileurl($cs->welcome_voice):null;
    
    
    $category = explode(",",$cs->category);
    $owner_modifier = explode(",",$cs->modifier,true);
    
    $catdb = new DBTable($db,"mm_category");
    $catdb->setOrder(" order_number ASC ");
    
    $itemdb = new DBTable($db,"mm_item");
    $itemdb->setOrder(" order_number ASC ");
    
    $variantdb = new DBTable($db,"mm_variant");
    $variantdb->setOrder(" order_number ASC ");
    
    $modgroupdb = new DBTable($db,"mm_modifier_group");
    $modgroupdb->setOrder(" order_number ASC ");
    
    $categroylist = array();
    foreach($category as $idcat){
        $catx = $catdb->select($idcat);
        // echo "<script>alert($catx->show_desc)</script>";
        // $photo = null;
        // if(trim($catx->photo)!="" && file_exists("smis-upload/".$catx->photo)){
        //     $photo = $catx->photo;
        // }
        $onecategory       = array();
        $onecategory['id'] = intval($catx->id);
        $onecategory['name'] = $catx->name;
        $onecategory['number'] = intval($catx->order_number);
        // $onecategory['photo'] = get_fileurl($photo);
        $onecategory['photo'] = trim($catx->photo)!="" && file_exists("smis-upload/".$catx->photo)?get_fileurl($catx->photo):null;
        // $onecategory['show_desc'] = false;
        $onecategory['show_desc'] = $catx->show_desc=="0"?false:true;
        $onecategory['itemlist'] = array();
    
        $itemdb->addCustomKriteria("category_id"," = ".$idcat);
        //$itemdb->addCustomKriteria("subdomain"," = '".$cs->subdomain."' "); //no need anymmore
        
        $itemdb->setShowAll(true);
        $itemlist = $itemdb->getData();
    
        
        
        foreach($itemlist as $item){
            
            $oneitem = array();
            $oneitem['id'] = intval($item->id);
            $oneitem['name'] = $item->name;
            $oneitem['number'] = intval($item->order_number);
            $oneitem['description'] = $item->description;
            $oneitem['photo'] = trim($item->photo)!="" && file_exists("smis-upload/".$item->photo)?get_fileurl($item->photo):null; //if photo null show up default image with text
            $oneitem['image_text'] = $item->image_text; //if photo null show up default image with text
            $oneitem['is_single_variant'] = $item->is_single_variant=="1"?1:0; //singgl variant mean no need to show varint and the only vairant availbale is selected 
            $oneitem['variant_voice'] = trim($item->variant_voice)!=""?get_fileurl($item->variant_voice):null; //singgl variant mean no need to show varint and the only vairant availbale is selected 
            $oneitem['out_of_stock'] = $item->out_of_stock=="1"?true:false; 
            $oneitem['variantlist'] = array();
            $imo = json_decode($item->modifier,true);
            //$itemmodifier = array();
            //foreach($imo as $idmod){
            //    if(in_array(intval($idmod),$owner_modifier)){
            //        $itemmodifier[] = $idmod;
            //    }
            //}

            $itemmodifier = $imo;
    
    
            $variantdb->addCustomKriteria(" id_item ","='".$item->id."' ");
            $varlist = $variantdb->getData();
            foreach($varlist as $var){
                $onevar = array();
                $onevar['id'] = intval($var->id);
                $onevar['name'] = $var->name;
                $onevar['description'] = $var->description;
                $onevar['number'] = intval($var->order_number);
                $onevar['price'] = round(floatval($var->price),2);
                $onevar['modifierlist'] = array();
    
                $varmodifier = array();
                $modexclude = json_decode($var->modifiers_exclude,true);
                               
                if($itemmodifier!=''){
                    if(count($itemmodifier)>0){                        
                        foreach($itemmodifier as $idmod){
                            if($modexclude==null || !in_array($idmod,$modexclude)){
                                $varmodifier[] = $idmod;
                            }
                        }
                    }
                }
    
                foreach($varmodifier as $vm){
                    $vmg = $modgroupdb->select($vm);
                    if($vmg==null || $vmg->prop=="del"){
                        continue;
                    }
                    $no_of_modifier = (int)$vmg->number_of_modifier;
                    if($no_of_modifier<=0){
                        $no_of_modifier = null; 
                    }
                    $vgroup                = array();
                    $vgroup['id']          = intval($vmg->id);
                    $vgroup['name']        = $vmg->group_name;
                    $vgroup['number']      = intval($vmg->order_number);
                    $vgroup['group_voice'] = trim($vmg->mod_voice)!=""?get_fileurl($vmg->mod_voice):null;
                    $vgroup['is_multiple'] = $vmg->is_multiple=="1"?1:0;
                    $vgroup['limit_on_modifier'] = $no_of_modifier;
                    $vgroup['list']        = array();
    
                    $krvardet = array();            
                    $query = "SELECT * FROM mm_vvariant_modifier where id_variant='".$var->id."' AND id_grup_modifier='".$vmg->id."' AND prop!='del'  ";
                    $result = $db->get_result($query);
                    foreach($result as $res){
                        $krvardet[$res->id_modifier] = array(
                            "id"=>intval($res->id_modifier),
                            "name"=>$res->name_modifier,
                            "price"=>round(floatval($res->price),2),
                            "disable"=>$res->disable,
                            "order_number"=>intval($res->order_number)
                        );
                    }
    
                    //adding modifier detail that no yet added
                    $query = "SELECT * FROM mm_modifier where group_id='".$vmg->id."' ORDER BY order_number ASC";
                    $resultx = $db->get_result($query);
                    // print_r($resultx);
                    foreach($resultx as $res){
                        if($res->prop=='del' && isset($krvardet[$res->id])){
                            unset($krvardet[$res->id]); //becasue already delete (prop del)
                            continue;
                        }
    
                        if(!isset($krvardet[$res->id]) && $res->no_automatic=="0"  ){
                            $krvardet[$res->id] = array(
                                "id"=>intval($res->id),
                                "name"=>$res->name,
                                "price"=>round(floatval($res->price),2),
                                "disable"=>"0",
                                "order_number"=>intval($res->order_number)
                            );
                        }
                    }
    
                    //the item that no disabled is acceptable
                    $unsorted_verdet = array();
                    foreach($krvardet as $vardet){
                        if($vardet['disable']=="0"){
                            unset($vardet['disable']);
                            $order_number = intval($vardet['order_number']);
                            if(!isset($unsorted_verdet[$order_number])){
                                $unsorted_verdet[$order_number] = array();
                            }
                            $unsorted_verdet[$order_number][] = $vardet;
                        }
                    }
                    //ksort($unsorted_verdet);
                    foreach($unsorted_verdet as $nm=>$list){
                        foreach($list as $l){
                            $vgroup['list'][] = $l;
                        }
                    }
                    if(count($vgroup['list'])>0){                       
                        $onevar['modifierlist'][] = $vgroup;
                    }
                }
                
                usort($onevar['modifierlist'],function($a,$b){
                    if ($a['number'] == $b['number']) return 0;
                    return ($a['number'] < $b['number']) ? -1 : 1;;
                });
                $oneitem['variantlist'][] = $onevar;
            }
            if(count(($oneitem['variantlist']))>0){

                $onecategory['itemlist'][] = $oneitem;
            }
    
            // $onecategory['itemlist'][] = $oneitem;
        }
        if(count($onecategory['itemlist'])>0){
            $categroylist[] = $onecategory;
        }
    }
    if(isset($NO_FORCE_UPDATE)){
        $JSON_RESULT = $categroylist;
    }else{
        $final_result['categorylist'] = $categroylist;
        $json = json_encode($final_result);
        file_put_contents($filename,$json);
        echo $json;    
    }
}else{
    $json = file_get_contents($filename);
    echo $json;
}
