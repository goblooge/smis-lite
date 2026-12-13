<?php
global $querylog;
global $db;
$id_variant = $_POST['id_variant'];
$content = "";
if($id_variant!=""){

    

    $id_item = $_POST['id_item'];
    $dbtable = new DBTable($db,"mm_item");
    $item = $dbtable ->select($id_item);
    $modifier  = json_decode($item->modifier,true);

    $konwer = new DBTable($db,"mm_owner");
    $o = $konwer->select(array("subdomain"=>$item->subdomain));
    $omod = array();
    if(trim($o->modifier)!=""){
        $omod = explode(",",trim($o->modifier));
    }

    $dvvar = new DBTable($db,"mm_variant");
    $variant = $dvvar->select($id_variant);
    $exclude = json_decode($variant->modifiers_exclude,true);
    if($exclude==null){
        $exclude=array();
    }
    $id_item = $item->id;
    
    $grup = new DBTable($db,"mm_modifier_group");
    $grup->setOrder("order_number ASC ");

    $nmod = array();
    foreach($modifier as $m){
        $m = trim($m);
        if($m=="" || in_array($m,$exclude) || !in_array($m,$omod)  ){ //exlude and not in owner modifier will be remove 
            continue;
        }
        $nmod[] = trim($m);
    }
    $list_mod = array();
    $grup->addCustomKriteria(" id "," IN (".implode(",",$nmod).") ");
    $parentgroup = $grup->getData();

    foreach($parentgroup as $p){
        if($p->is_depth==0){
            $list_mod[] = $p;
        }else{
            $grup->setCustomKriteria(array());
            $grup->addCustomKriteria(" id_child "," ='".$p->id."' ");
            $child_group = $grup->getData();
            foreach($child_group as $c){
                $list_mod[] = $c;
            }
        }
    }
    require_once "menuman/class/component/BigCheckedQuantity.php";
    $content .= "<br>";

    /**get detail of modifier item */
    $detail = new DBTable($db,"mm_vvariant_modifier");
    $krmod = new DBTable($db,"mm_modifier");
    foreach($list_mod as $g){
        $content_modifier = "";
        $content_modifier .= "<div class='one-grup one-step hide' data-voice='vmod-".$g->id."' >";
        $content_modifier .= "<br>";
        $content_modifier .= "<h3 class='clear'>".$g->description."</h3>";
        $detail->addCustomKriteria("id_grup_modifier","='".$g->id."'");
        $detail->addCustomKriteria("id_variant","='".$id_variant."'");
        $detail->setOrder(" order_number ASC ",true);
        //$detail->addCustomKriteria("disable","='0'");
        
        $detail->setShowAll(true);
        $grup_name = $g->group_name;

        $krmod->setShowAll(true);
        $krmod->addCustomKriteria("group_id","='".$g->id."'");
        $krmod->addCustomKriteria("no_automatic","=0");
        $krmod->setOrder(" order_number ASC ",true);
        
        $krmodifier = $krmod->getData();
        $realmod = array();
        foreach($krmodifier as $k){
            $realmod[$k->id]=$k; //real raw modifier data
        }

        $all_sorted = array();

        $dtl = $detail->getData();
        $option  = new OptionBuilder();
        foreach($dtl as $d){
            $price = $d->price;
            if(doubleval($price)==0){
                $price = $d->mod_price; //if price zero then use default price from mm_modifier
            }
            if($d->disable==0){
                $number = intval($d->order_number);
                if(!isset($all_sorted[$number])){
                    $all_sorted[$number] = array();
                }
                $all_sorted[$number][] = array(
                    "name"=>$d->name_modifier,
                    "id_modifier"=>$d->id_modifier,
                    "price"=>$price,
                    "group_id"=>$d->id_grup_modifier,
                    "photo"=>$d->photo
                );
                //$option->add($d->name_modifier,$d->id_modifier,0,NULL,array("price"=>$price,"group_id"=>$d->id_grup_modifier,"id"=>$d->id_modifier,"name"=>$d->name_modifier));
            }
            if(isset($realmod[$d->id_modifier])){
                unset($realmod[$d->id_modifier]);
            }
        }
        
        
        //additional from not save modifier
        foreach($realmod as $modname=>$k){
            $number = intval($k->order_number);
            if(!isset($all_sorted[$number])){
                $all_sorted[$number] = array();
            }
            $all_sorted[$number][] = array(
                "name"=>$k->name,
                "id_modifier"=>$k->id,
                "price"=>$k->price,
                "group_id"=>$k->group_id,
                "photo"=>$k->photo
            );
            //$option->add($k->name,$k->id,0,NULL,array("price"=>$k->price,"group_id"=>$k->group_id,"id"=>$k->group_id,"name"=>$k->name));
        }

        /**stop or prevent the modidifier group show up, while there is no modifier item to show up */
        if(count($all_sorted)==0){
            $content_modifier="";
            continue;
        }
        $content.=$content_modifier;

        //after sort put here
        foreach($all_sorted as $number=>$array){
            foreach($array as $a){
                $option->add($a['name'],$a['id_modifier'],0,NULL,array("price"=>$a['price'],"group_id"=>$a['group_id'],"id"=>$a['id_modifier'],"name"=>$a['name']));
            }
        }

        $select = new BigCheckedQuantity("group_".$g->id,"",$option->getContent());
        $count = 0;
        $select->addAtribute(" group_name ",$grup_name);
        $select->setQuantityEnabled($g->is_quantity=="1");
        $select->addAtribute(" data-max-select ",$g->number_of_modifier);
        $select->addClass("item-modifier");
        //ksort($all_sorted);
        $querylog->addMessage(json_encode($all_sorted));
        foreach($all_sorted as $number=>$array){
            foreach($array as $a){
                $select->addCheckbox($a['name'],$a['photo'],$a['id_modifier'],ArrayAdapter::format("only-money",$a['price']));
                $count++;
            }
        }

        //foreach($dtl as $d){
        //    $price = $d->price;
        //    if(doubleval($price)==0){
        //        $price = $d->mod_price;
        //    }
        //    if($d->disable==0){
        //        $count++;
        //        $select->addCheckbox($d->name_modifier,$d->photo,$d->id_modifier,ArrayAdapter::format("only-money",$price));
        //    }
        //}

        if($g->is_multiple=="0"){
            $option->add("","",1);
        }else{
            $select->setMultiple(true);
        }
        
        //additional from not save modifier
        //foreach($realmod as $modname=>$k){
        //    $count++;
        //    $select->addCheckbox($k->name,$k->photo,$k->id,ArrayAdapter::format("only-money",$k->price));
        //}

        //count determine here which class it is
        if($count==1){
            $select->addWrapperClass("singleton");
        }
        if($count==2){
            $select->addWrapperClass("twiny");
        }
        if($count>=7){
            $select->addWrapperClass("minified nine");

        }
        if($count>9){
            $select->addWrapperClass("scrollied ");
        }

        $content.= $select->getHtml();
        $content .= "<div class='button-component'>
                        <div onClick='frontpage.prev_modifier()' class='menuman-white menuman-big  menuman-round' > <a href='#'  >".getLanguage($db,"Previous")."</a> </div>
                        <div onClick='frontpage.next_modifier()' class='menuman-blue menuman-big menuman-round' > <a href='#'  >".getLanguage($db,"Next")."</a> </div>
                    </div>";
        $content.="</div>";
    }
    $content .= "<br>";
    
}

$response = ResponsePackage::getInstance();
$response ->setStatus(ResponsePackage::$STATUS_OK);
$response ->updateElementHTML("#mod_container",null,$content);
echo $response->getJSON();
