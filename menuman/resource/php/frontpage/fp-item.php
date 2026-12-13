<?php


$id_item = $_POST['id_item'];
$id_cart = isset($_POST['id_cart'])?$_POST['id_cart']:md5($id_item."-".date("Y-m-d H:i:s"));
$dbtable = new DBTable($db,"mm_item");
$item = $dbtable ->select($id_item);

$quantity = 1;
$id_item = $item->id;
$current_modifier = array();
$current_variant = 0;
$current_noted = "";

$cart = getSession('cart');
$varnamecart ="";
$variant_name = "";
$price_this = 0;
$html = "";
$current_group_name = "";
$current_total_groupname = 0;
$count_group_name = 0;
$varprice = 0;

if(isset($cart) && isset($cart['detail']) && isset($cart['detail'][$id_cart]) ){
    $quantity = $cart['detail'][$id_cart]['qty'];
    $mod = $cart['detail'][$id_cart]['modifier'];
    $varnamecart =  $cart['detail'][$id_cart]['name_variant'];
    $variant_name = $cart['detail'][$id_cart]['name_variant'];
    $variant_price = $cart['detail'][$id_cart]['name_variant'];
    $price_this = $cart['detail'][$id_cart]['price'];
    foreach($mod as $m){
        $mid = $m['id'];
        $current_modifier[$mid] = $m['modqty'];
        $ngroup = $m['group_name'];
        $varnamecart .= " <span> ".$m['name']."</span>";

        if($current_group_name!=$ngroup){
            if($current_group_name!=""){
                $html .=  "<div class='ls-modifier-price' >".ArrayAdapter::format("only-money",$current_total_groupname)."</div>";
                $html .=  "</div>";
            }
            $html .= '<div>';
            $html .= '<div class="ls-modifier-title">'.$ngroup.'</div>';
            $current_group_name = $ngroup;
            $current_total_groupname = 0;
            $count_group_name = 0;
        }

        $name = $m['name'];
        if($m['modqty']>1){
            $name .= " x".$m['modqty'];
        }

        $html .= "<div class='ls-modifier-name third-container'>";
            $html .= "<div class='ls-sub-mod-name'>".$name."</div>";
            $html .= "<div class='ls-sub-mod-price' >".ArrayAdapter::format("only-money",$m['price']*$m['modqty'])."</div>"; 
        $html .= "</div>";
        $current_total_groupname +=  $m['price']*$m['modqty'];  
        $count_group_name++; 
    }
    if($count_group_name>0){
        $html .=  "<div class='ls-modifier-price' >".ArrayAdapter::format("only-money",$current_total_groupname)."</div>";
        $html .=  "</div>";
    }
    $current_variant = $cart['detail'][$id_cart]['variant_id'];
    $current_noted = $cart['detail'][$id_cart]['note'];
    $varprice = $cart['detail'][$id_cart]['base_price'];
}

/*
if(isset($cart) && isset($cart['detail']) && isset($cart['detail'][$id_cart]) ){
    $quantity = $cart['detail'][$id_cart]['qty'];
    $mod = $cart['detail'][$id_cart]['modifier'];
    $varnamecart =  $cart['detail'][$id_cart]['name_variant'];
    foreach($mod as $m){
        $mid = $m['id'];
        $current_modifier[$mid] = $m['modqty'];
        $varnamecart .= " <span> ".$m['name']."</span>";
    }

    $current_variant = $cart['detail'][$id_cart]['id_variant'];
    $current_noted = $cart['detail'][$id_cart]['note'];
    $varprice = $cart['detail'][$id_cart]['price'];
}*/

$modifier  = json_decode($item->modifier,true);
$variant = new DBTable($db,"mm_variant");
$variant->setShowAll(true);
$variant->addCustomKriteria(" id_item "," ='".$id_item ."' ");
$dtl  = $variant->getData();
require_once "menuman/class/component/BigCheckedQuantity.php";

$content .= "<div class='one-step preguide' style='display: none;'>";
$content .= "</div>";

$content .= "<br>";
/**variant container */
$content .= "<div class='variant hide one-step' data-voice='vvar-".$item->id."' >";
    $content .= "<h3 class='clear'>Pick the Variant</h3>";
    //$content .=  '<div onclick="frontpage.cancel_warning()" class="kiosk-top-left menuman-blue menuman-big  menuman-round"> <a href="#" > <i class="fa fa-arrow-left"></i> Back</a> </div>';

    $content .='<div class="button-component">
            <div id="variant-back" onclick="frontpage.cancel_warning()" class="menuman-blue kiosk-top-left menuman-big  menuman-round"> 
                <a href="#"> <i class="fa fa-arrow-left"></i> Back</a>
            </div>
        </div>';


    $option  = new OptionBuilder();
    $option->add("","",1);
    foreach($dtl as $d){
        $option->add($d->name,$d->id,0,NULL,array("price"=>$d->price,"id"=>$d->id,"name"=>$d->name));
    }
    $select = new BigCheckedQuantity("id_variant","",$option->getContent());
    $select->setMultiple(false);
    $select->setQuantityEnabled(false);
    $count = count($dtl);
    if($count==1){
        $select->addWrapperClass("singleton");
    }
    if($count==2){
        $select->addWrapperClass("twiny");
    }
    if($count>=7){
        $select->addWrapperClass("minified");
        if($count<=9){
            $select->addWrapperClass("nine");
        }
    }
    if($count>=20){
        $select->addWrapperClass("maximize");
    }
    if($count>32){
        $select->addWrapperClass("scrollied");
    }
    
    foreach($dtl as $d){
        $select->addCheckbox($d->name." <div class='v-description'>".$d->description."</div>",$d->photo,$d->id,ArrayAdapter::format("only-money",$d->price));
    }  
    $select->addAtribute("data-id-item",$id_item);
    $select->addAtribute("data-id-cart",$id_cart);
    $select->setAction("frontpage.loadModifier(this)");
    $content.= $select->getHtml();


$content .= "</div>";

/**modifier container */
$content .= "<div id='mod_container'></div>";

$content .= "<div class='one-step latest-step' data-voice='bt-note'>";


    $content .= "<div class='half-container'>";
        $content .= "<div class='half'>";
            $content .= "<div>";
                $content .= "<h3 class='clear'>Add a Notes</h3>";
                $content .= "<textarea id='frontpage_note' >".$current_noted."</textarea>";
            $content .= "</div>";
        $content .= "</div>";

        $content .= "<div  class='half'>";
            $content .= "<div class='add-component'>";
                    $content .= "<div class='minus'><a href='#' onClick='frontpage.minus()' ><i class='fa fa-minus'></i></a></div>";
                    $content .= "<div class='qty'><input type='text' id='frontpage_qty' value='".$quantity."'></div>";
                    $content .= "<div class='plus'><a href='#' onClick='frontpage.plus()' ><i class='fa fa-plus'></i></a></div>";
            $content .= "</div>";

            $content .= "<div class='variant-description'>";
                $content .= "<div class='third-container'>";
                    $content .= "<div id='ls-variant-name'>".$item->name." - <span id='var-name'>".$variant_name."</span></div>";
                    $content .= "<div  id='ls-variant-price'>".ArrayAdapter::format("only-money",$varprice)."</div>";
                $content .= "</div>";
            $content .= "</div>";

            $content .= "<div class='modifier-description'>";
                $content .= $html;
            $content .= "</div>";

            $content .= "<div class='total-description third-container'>";
                $content .= "<div>Total Price  </div>";
                $content .= "<div id='ls-total-price'>".ArrayAdapter::format("only-money",$price_this)."</div>";
            $content .= "</div>";

        $content .= "</div>";
        
    $content .= "</div>";




    $content .= "<br>";
    $content .= "   <div class='button-component'>
                        <div onClick='frontpage.prev_modifier()'  class='menuman-white menuman-big  menuman-round' > <a href='#' >".getLanguage($db,"Previous")."</a> </div>
                        <div onClick='frontpage.add_to_cart(".(isset($_POST['is_cart'])?"1":"0").")' class='menuman-blue menuman-big menuman-round' > <a href='#'  >".getLanguage($db,"Add to Cart")."</a> </div>
                    </div>";
$content .= "</div>";

$photo = $item->photo;
if($photo=="" || !file_exists("smis-upload/".$photo)){
    $photo = "../menuman/resource/image/default.jpg";
}

$content .= "<input type='hidden' id='frontpage_id_variant' value='".$current_variant."'>";
$content .= "<input type='hidden' id='frontpage_id_cart' value='".$id_cart."'>";
$content .= "<input type='hidden' id='frontpage_id_item' value='".$_POST['id_item']."'>";
$content .= "<input type='hidden' id='frontpage_name' value='".$item->name."'>";
$content .= "<input type='hidden' id='frontpage_price' value='".$item->price."'>";
$content .= "<input type='hidden' id='frontpage_picture' value='".$photo."'>";
//$content .= "<input type='hidden' id='frontpage_qty_id' value='".$item->photo."'>";


$content = "<div class='fp-item tiny'>".$content."</div>";


$response = ResponsePackage::getInstance();
$response ->setStatus(ResponsePackage::$STATUS_OK);
$response ->setWarning(true,$item->name,$content,Modal::$SCREEN_MODEL);
$response ->setContent($current_modifier);
echo $response->getJSON();
