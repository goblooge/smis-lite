<?php 

$detail = getSessionContent("cart","detail");
$reference = md5(json_encode($detail).date("Y-M-D H:i:s"));

global $db;
$cart   = getSessionContent('cart','detail');
$total  = getSessionContent('cart','total');
$name   = $_POST['pide-name'];
$random_id   = isset($_POST['pide-random-id'])?$_POST['pide-random-id']:"";

$phone   = $_POST['pide-phone'];
$service   = $_POST['pide-service'];
$payment_method = isset($_POST['pide-methode']) ? trim($_POST['pide-methode']) : "";
$desk_id = isset($_POST['pide-desk-id']) ? intval($_POST['pide-desk-id']) : 0;
$desk_code = isset($_POST['pide-desk-code']) ? trim($_POST['pide-desk-code']) : "";
//$delivery   = $_SESSION['pide-delivery'];
//$note   = $_SESSION['pide-note'];
$time_pick   = $_SESSION['pide-time'];

//$pickup   = $_SESSION['pide-pickup'];
//$card   = isset($_SESSION['card'])?$_SESSION['card']:"";
//$id_pickup   = $_SESSION['pide-id-pickup'];
global $db;
require_once "menuman/function/order_status_helper.php";
$query = "SELECT * FROM mm_owner WHERE single_mode=1 AND prop!='del' ";
$cs = $db->get_row($query);
$subdomain = $cs->subdomain;

$additonal_cost = $_SESSION['stripe-additional-payment'] ;
require_once "menuman/function/create_number.php";
$number = create_number($db,$subdomain);

$subdomain = getSession("kr-subdomain");

$header             = new DBTable($db,"mm_order");
$is_paid = 0;
$paywith = "pending";
$success_title = "Your order has been excepted and will be ready soon.";
$success_note = "Please make a note of your order number. Thank you !";

if($payment_method=="bill"){
    $is_paid = 1;
    $paywith = "bill acceptor";
}else if($payment_method=="cashier"){
    $is_paid = 0;
    $paywith = "pay at cashier";
    $success_title = "Your order has been saved and payment is pending.";
    $success_note = "Please note your order number and proceed to the cashier to complete payment.";
}else if($payment_method=="sms"){
    $is_paid = 0;
    $paywith = "sms";
}else if($payment_method=="clover"){
    $is_paid = 1;
    $paywith = "credit card";
}else if($payment_method=="card"){
    $is_paid = 0;
    $paywith = "qr code";
}else if($payment_method!=""){
    $paywith = $payment_method;
}

$data['name']       = $name;
$data['phone']      = $phone;
$data['service']    = $service;
$data['delivery']   = $time_pick;
$data['note']       = $note;
$data['is_paid']    = $is_paid;
$data['pickup']     = $pickup;
$data['id_pickup']  = $id_pickup;
$data['id_desk']    = $desk_id;
$data['desk']       = $desk_code;
$data['total']      = $total;
$data['additional_cost']      = $additonal_cost;
$data['card']       = $random_id; //smsm using this random id
$data['paywith']    = $paywith;
$data['ctime']      = date("Y-m-d H:i:s");
$data['subdomain']  = $subdomain=="" || $subdomain==null?$_POST['subdomain']:$subdomain;
$data['number']     = $number ;
$default_status = menuman_get_default_status($db);
if($default_status!=null){
    $data['status_id'] = $default_status->id;
    $data['status'] = $default_status->status_name;
}
$data['last_status_updated_time'] = date("Y-m-d H:i:s");

//$next_id = $header ->getNextID();
/*
if($_POST['pay-methode']=="cash"){
    require_once "kiosk-machine/function/get_bill_acceptor_money.php";
    $get_machine = get_machine_acceptor($db,$_POST['machine']);
    $money_payment = get_bill_acceptor_money($db,$get_machine);     
    if($money_payment!=$total){
        $response = ResponsePackage::getInstance();
        $response ->setStatus(ResponsePackage::$STATUS_OK);
        $response ->setWarning(true,"Failed","The Cash Acceptor Experiencing Trouble Please Inform Our Tech about this or Try Again!! ");
        echo $response ->getJSON();
        return;
    }else{
        set_bill_acceptor_token($db,$get_machine,$next_id);
        $data['paywith'] = "cash";
    }
}else{
    if(isset($_SESSION['stripe-token-success'])){
        require_once "kiosk-stripe/function/kiosk_stripe_checker.php";
        $checker = check_kiosk_stripe($db,$_SESSION['stripe-token-success'],$total);
        if($checker==0){
            take_kiosk_stripe($db,$_SESSION['stripe-token-success'],$next_id);
            $data['paywith'] = "stripe";
        }else{
            $response = ResponsePackage::getInstance();
            $response ->setStatus(ResponsePackage::$STATUS_OK);
            $response ->setWarning(true,"Failed","The Online Payment Experiencing Trouble (Error Code ".$checker." ) Please Inform Our Tech about this or Try Again!! ");
            echo $response ->getJSON();
            return;
        }
    }else{
        $response = ResponsePackage::getInstance();
        $response ->setStatus(ResponsePackage::$STATUS_OK);
        $response ->setWarning(true,"Failed","The Online Payment Experiencing Trouble Please Inform Our Tech about this or Try Again!! ");
        echo $response ->getJSON();
        return;
    }
    
}*/

$header ->insert($data);
$id_order = $header ->get_inserted_id();

$detail = new DBTable($db,"mm_order_detail");
foreach($cart as $c){
    $x['order_id']           = $id_order;
    $x['item_id']            = $c['id'];
    $x['item_name']          = $c['name'];
    $x['item_base_name']     = $c['name'];
    $x['item_variant']       = $c['name_variant'];
    $x['variant_id']         = $c['id_variant'];
    $x['item_price']         = $c['price'];
    $x['item_base_price']    = $c['base_price'];
    $x['item_total']         = $c['total'];
    $x['item_modifier']      = json_encode($c['modifier']);
    $x['item_qty']           = $c['qty'];
    $x['note']               = $c['note'];
    
    $modifier           = $c['modifier'];
    $variant            = $c['name_variant'];
    $name = array();
    foreach($modifier as $m){
        $name[] = $m['name']." (".$m['modqty'].") ";
    }
    $x['item_name'] .= " ".$variant." - ".implode(", ",$name);
    $detail->insert($x);
}

$table = new TablePrint("","");
$table ->setMaxWidth(false);
$table ->addColumn("RECEIPT NUMBER ",1,1);
$table ->addColumn(":",1,1);
$table ->addColumn($id_order,1,1);
$table ->commit("header");

$table ->addColumn("&nbsp;",3,1);
$table ->commit("header");

if($desk_code!=""){
    $table ->addColumn("Desk",1,1);
    $table ->addColumn(":",1,1);
    $table ->addColumn($desk_code,1,1);
    $table ->commit("header");
    $table ->addColumn("&nbsp;",3,1);
    $table ->commit("header");
}

foreach($cart as $c){
    $modifier           = $c['modifier'];
    $variant            = $c['name_variant'];
    $name = array();
    foreach($modifier as $m){
        $name[] = $m['name']." (".$m['modqty'].") ";
    }
    $c['name'] .= " ".$variant." - ".implode(", ",$name);

    $table ->addColumn($c['name']." @".ArrayAdapter::format("only-money",$c['price'])."  x".$c['qty'],2,1);
    $table ->addColumn(ArrayAdapter::format("only-money",$c['total']),1,1);
    $table ->commit("body");    
}
$table ->addColumn("Total",1,1);
$table ->addColumn(":",1,1);
$table ->addColumn( ArrayAdapter::format("only-money",$total),1,1);
$table ->commit("footer");  
$table ->addColumn("&nbsp;",3,1);
$table ->commit("footer");


$table ->addColumn("<img src='$qrname' />",3,1);
$table ->commit("footer");

//$js =addJS("menuman/resource/js/html2canvas.js",false);
//$js .= addJS("menuman/resource/js/print_receipt.js",false);
$js = "";

$hidden = new Hidden("id_receipt","","$id_order");
$base_url = get_base_url();
if(substr($base_url,-1)!="/"){
    $base_url .= "/";
}
$receipt_url = $base_url."index.php?smis_direct=pdf_receipt&sdp=goldreceipt&sda=pdf_receipt&id_order=".$id_order;
$receipt_download_url = $receipt_url."&download=1";
$track_url = $base_url."index.php?smis_direct=track_order&sdp=goldtrack&sda=order_status&id_order=".$id_order;
$is_apps_mode = isset($_GET['isapps']) && $_GET['isapps']=="1";

$button_html = "
    <div class='order-success-actions'>
        <div class='order-success-btn menuman-blue menuman-round' onclick=\"frontpage_open_saved_order_receipt('".$receipt_url."')\">
            <i class='fa fa-receipt'></i>
            <span>".($is_apps_mode?"Open Receipt":"View Receipt")."</span>
        </div>
        <div class='order-success-btn menuman-blue menuman-round' onclick=\"frontpage_download_saved_order_receipt('".$receipt_download_url."')\">
            <i class='fa fa-download'></i>
            <span>Download PDF</span>
        </div>
        <div class='order-success-btn menuman-blue menuman-round' onclick=\"frontpage_open_saved_order_receipt('".$track_url."')\">
            <i class='fa fa-truck'></i>
            <span>Track Order</span>
        </div>
        <div class='order-success-btn menuman-blue menuman-round' onclick='front_reload()'>
            <i class='fa fa-check'></i>
            <span>New Order</span>
        </div>
    </div>
";

$response = ResponsePackage::getInstance();
$response ->setStatus(ResponsePackage::$STATUS_OK);
$response ->setWarning(true,$success_title," 
                        <div class='order-success-card'>
                            <div class='order-success-number-block'>
                                <div class='order-success-label'>Order ID</div>
                                <div class='circle-big-number'>#".$id_order."</div>
                            </div>
                            <div class='order-success-number-block'>
                                <div class='order-success-label'>Receipt Number</div>
                                <div class='circle-big-number'>$number</div>
                            </div>
                            <div class='order-success-message'>
                                <h3>".$success_note."</h3>
                            </div>
                            <div class='order-success-actions'>".$button_html."</div>
                        </div>
                        ".$hidden->getHtml()."
                        <div id='print_receipt' style='display:none;'>".$table ->getHtml()."</div>
                        ".$js,Modal::$HALF_MODEL,true);
//$response ->setReload(true,10000);

$b = new Button("","","");
$b ->setAction("takeit()");
//$response ->setReload(true,3000);
//$response ->addWarningButton($b);
echo $response->getJSON();

require_once "menuman/resource/php/frontpage/fp-clear-cart.php";
