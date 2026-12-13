<?php 

if(!issetSession('cart')){
    $array['cart'] = array();
    $array['cart']['detail']=array();
    setSession('cart',$array);
}

$id_cart = $_POST['id_cart'];
$id_item = $_POST['id_item'];
$name = $_POST['name'];
$price = $_POST['price']*1;
$qty = $_POST['qty'];
$picture= $_POST['picture'];
$modifier = isset($_POST['modifier']) && is_array($_POST['modifier']) ? $_POST['modifier'] : array();
$id_variant = $_POST['id_variant'];
$name_variant = $_POST['name_variant'];
$noted = $_POST['note'];

if($picture==""){
    $picture = "../menuman/resource/image/default.jpg";
}

$newmod = array();
foreach($modifier as $m){
    if(!isset($m['modqty']) || $m['modqty']==0){
        $m['modqty'] = 1;
    }
    $price += $m['price']*$m['modqty'];
    $newmod[]  = $m;
}
$total = $qty*$price;
$detail = getSessionContent('cart','detail');
if($detail==null){
    $detail = array();
}
$detail[$id_cart] = array(
    "id"=>$id_item,
    "id_cart"=>$id_cart,
    "variant_id"=>$id_variant,
    "name_variant"=>$name_variant,
    "name"=>$name,
    "base_price"=>$_POST['price'],
    "price"=>$price,
    "total"=>$total,
    "qty"=>$qty,
    "photo"=>$picture,
    "modifier"=>$newmod,
    "note"=>$noted,
);
$total  = 0;
$quantity = 0;
foreach($detail as $x){
    $total += $x['total'];
    $quantity += $x['qty'];
}

setSessionContent('cart','detail',$detail);
setSessionContent('cart','total',$total);
$rs['total_price'] = ArrayAdapter::format("money",$total);
$rs['cart_total'] = $quantity;

require_once "menuman/function/get_current_restaurant.php";
$current = get_current_restaurant();
$sub = $current;
$dbt = new DBTable($db,"mm_owner");
$r = $dbt->select(array("subdomain"=>$sub));

$cash_only      = intval($r->cash_only);
$skip_timepick  = intval($r->skip_timepick);

$iamdone = '';
$continue = '<div class="btn-giant btn-menuman menuman-white menuman-big  menuman-round" onclick="hideWarning()"> <a href="#"> <i class="fa fa-arrow-left"></i>  Continue </a> </div>';
$open_cart = '<div class="btn-giant btn-menuman menuman-white menuman-big menuman-round" onclick="hideWarning(); setTimeout(function(){ frontpage.showCart(); }, 150);"> <a href="#"> <i class="fa fa-shopping-cart"></i> Cart </a> </div>';
if($cash_only==1 && $skip_timepick=="1"){
    $iamdone = '<div class="btn-giant btn-menuman menuman-white menuman-big  menuman-round" onclick="frontpage.submit_pide_cash();"> <a href="#"> Finish <i class="fa fa-arrow-right"></i> </a> </div>';
}else if($cash_only==0 && $skip_timepick==1){
    $iamdone = '<div class="btn-giant btn-menuman menuman-white menuman-big  menuman-round" onclick="frontpage.pickup_delivery();hideWarning();"> <a href="#"> Finish <i class="fa fa-arrow-right"></i> </a> </div>';
}else if($cash_only==1 && $skip_timepick==0){
    $iamdone = '<div class="btn-giant btn-menuman menuman-white menuman-big  menuman-round" onclick="frontpage.order_option();hideWarning();"> <a href="#"> Finish <i class="fa fa-arrow-right"></i> </a> </div>';
}else{
    $iamdone = '<div class="btn-giant btn-menuman menuman-white menuman-big  menuman-round" onclick="frontpage.order_option();hideWarning();"> <a href="#"> Finish <i class="fa fa-arrow-right"></i> </a> </div>';
}

$html = " <div class=\"half-container\" > <div class='half'>$iamdone</div> <div class='half'>$continue</div>   </div>";
$html .= "<div class=\"half-container\" ><div class='half' style='float:none;margin:14px auto 0;'>$open_cart</div></div>";

$response = ResponsePackage::getInstance();
$response ->setContent($rs);
$response ->setStatus(ResponsePackage::$STATUS_OK);
$response ->setWarning(true,"Whats Next ?",$html,ResponsePackage::$WARNING_HALF_MODEL);
echo $response ->getJSON();
