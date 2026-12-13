<?php

/**this is where payment success and generate new order */

show_error();

global $db;
require_once('kiosk-stripe/library/vendor/autoload.php');

$session_id = $_GET["session_id"];
$random_id = $_GET["random_id"];
$subdomain = $_GET['subd'];

//make default single subdomain
if ($subdomain == "" ||  $subdomain == null) {
    $query = "SELECT * FROM mm_owner WHERE single_mode=1 AND prop!='del' ";
    $cs = $db->get_row($query);
    if ($cs != null) {
        $subdomain = $cs->subdomain;
    }
}

$currency     = getSettings($db, "stripe-currency", "");
$secretKey    = getSettings($db, "stripe-secret-key", "");
$currency     = getSettings($db, "stripe-currency", "gbp");

$krowner = new DBTable($db, "mm_owner");
$owner = $krowner->select(array("subdomain" => $subdomain));

$stripitem = new DBTable($db, "stripe_client_id");
$connecteid = $stripitem->select(array("username" => $owner->username));

/*if($subdomain!=""){
  $dbtaeble = new DBTable($db,"mm_owner");
  $owner = $dbtaeble->select(array("subdomain"=>$subdomain));
  $secretKey = $owner->st_secret;
  $currency = $owner->st_currency;
}*/


$stripe = new \Stripe\StripeClient($secretKey);
$sessionResponse = $stripe->checkout->sessions->retrieve($session_id, []);
$paymentIntentId = $sessionResponse->payment_intent;

$stripe = new \Stripe\StripeClient($secretKey);
$paymentIntentResponse =  $stripe->paymentIntents->retrieve($paymentIntentId, []);
$chargeId = $paymentIntentResponse->charges->data[0]->id;

$json = file_get_contents("smis-temp/" . $random_id . ".json");
$_SESSION['cart'] = json_decode($json, true);
$payment_data = array(
    "session_id" => $session_id,
    "orginal_price" => $_SESSION['cart']['total'],
    "additional_price" => $_SESSION['cart']['additional_cost'],
    "charge_id" => $chargeId,
    "total_price" => $_SESSION['cart']['total'] + $_SESSION['cart']['additional_cost'],
    "cdate" => date("Y-m-d"),
    "random_id" => $random_id,
    "subdomain" => $subdomain,
    "connected_id" => $connecteid->stripe_connected_id
);

$cart_detail = $_SESSION['cart']['detail'];

ob_start();
$cart   = $_SESSION['cart']['detail'];
$price =  $_SESSION['cart']['total'];

$additional_cost = $_SESSION['cart']['additional_cost'];
$total =  $_SESSION['cart']['total'] + $additional_cost;

$name   = $_SESSION['cart']['pide-name'];

$phone   = $_SESSION['cart']['pide-phone'];
$service   = $_SESSION['cart']['pide-service'];
$delivery   = $_SESSION['cart']['pide-delivery'];
$pickup   = $_SESSION['cart']['pide-pickup'];
$note   = $_SESSION['cart']['pide-note'];
$card   = $random_id; //isset($_SESSION['card'])?$_SESSION['card']:"";
// $id_pickup   = $_SESSION['pide-id-pickup'];

require_once "menuman/function/create_number.php";
$number = create_number($db, $subdomain);


/**check if the item already in the card by compare between random_id whith card in mm_order */
$query = "SELECT * FROM mm_order where card = '$random_id' ";
$exist_order = $db->get_row($query);

if ($exist_order == null) {
    // current orde rnot exist then create new one
    $header             = new DBTable($db, "mm_order");
    $data['name']       = $name;
    $data['phone']      = $phone;
    $data['service']    = $service;
    $data['delivery']   = $delivery;
    $data['pickup']     = $pickup;
    $data['note']     = $note;
    // $data['id_pickup']  = $id_pickup;
    $data['is_paid']    = 1;
    $data['total']      = $total;
    $data['card']       = $card;
    $data['ctime']      = date("Y-m-d H:i:s");
    $data['subdomain']  = $subdomain;
    $data['number']     = $number;
    $data['additional_cost'] = $additional_cost;

    $header->insert($data);
    $id_order = $header->get_inserted_id();
    //$_SESSION['taken_order_id'] = $id_order;

    $detail = new DBTable($db, "mm_order_detail");
    foreach ($cart as $c) {
        $newdetail = array();
        $newdetail['order_id']        = $id_order;
        $newdetail['item_id']         = $c['id'];
        $newdetail['item_variant']    = $c['name_variant'];
        $newdetail['variant_id']      = $c['variant_id'];
        $newdetail['item_base_name']  = $c['name'];
        $newdetail['item_base_price'] = $c['base_price'];
        $newdetail['item_price']      = $c['price'];
        $newdetail['item_total']      = $c['total'];
        $newdetail['item_qty']        = $c['qty'];
        $newdetail['item_modifier']   = json_encode($c['modifier']);
        $newdetail['note']            = $c['note'];

        $modifier           = $c['modifier'];
        $variant            = $c['name_variant'];
        $name = array();
        foreach ($modifier as $m) {
            $name[] = $m['name'] . " (" . $m['modqty'] . ") ";
        }
        $newdetail['item_name'] .= " " . $variant . " - " . implode(", ", $name);
        $detail->insert($newdetail);
    }
    ob_get_clean();
} else {
    //update the current order that already paid
    $id_order = $exist_order->id;
    $number = $exist_order->number;
    $query = "UPDATE mm_order set is_paid = 1  , is_auto_print_paid=1 WHERE id = '" . $id_order . "' ";
    $db->query($query);
}
$query = "SELECT * FROM mm_stripe_payment where session_id = '$session_id' ";
$exist_session_id = $db->get_row($query);

if ($exist_session_id == null) {
    $payment_data['id_order'] = $id_order;
    $pytable = new DBTable($db, "mm_stripe_payment");
    $pytable->insert($payment_data);
}
/**clearing the session or order id */


$tp = new TablePrint("receipt_print");
$xdata = new DBTable($db, "mm_order");
$pd = $xdata->select($id_order);

$customername = trim($pd->name) != "" ? trim($pd->name) : "No Name";
$phone = $pd->phone;
// $phone = trim($pd->phone)!=""?trim($pd->phone):"No";
$is_paid = trim($pd->is_paid) == "1" ? "Paid" : "Not Paid";

$tp->addColumn("", 1, 1)
    ->addColumn("", 1, 1)
    ->addColumn("", 1, 1)
    ->addColumn("", 1, 1)
    ->addColumn("", 1, 1)
    ->commit("header");
$tp->addColumn("<h1>" . strtoupper($subdomain) . "</h1>", 5, 1, null, null, "center-text")
    ->commit("header");
$tp->addColumn("<h3>".ucwords($pd->service)." order</h3>", 5, 1, null, null, "center-text")
    ->commit("header");
    
$tp->addColumn("Order  #", 1, 1, null, null, "nowrap")
    ->addColumn($pd->number, 4, 1)
    ->commit("header");
    
$tp->addColumn("Name   :", 1, 1, null, null, "nowrap")
    ->addColumn($customername, 4, 1)
    ->commit("header");

$tp->addColumn("Phone  :", 1, 1, null, null, "nowrap")
    ->addColumn($phone, 4, 1)
    ->commit("header");



if ($pd->pickup != "") {

    $tp->addColumn("Address:", 1, 1, null, null, "nowrap")
        ->addColumn($pd->pickup, 4, 1)
        ->commit("header");
}
// $type = $pd->dine_pick_delivery==""?"Shop":$pd->dine_pick_delivery;        
//     $fd[] = array("t"=>"Type   : ","s"=>9,"a"=>0);
//     $fd[] = array("t"=>"".$type."\n\n","s"=>9,"a"=>0);

// $tp->addColumn("Order  #", 1, 1, null, null, "nowrap")
//     ->addColumn($pd->number, 4, 1)
//     ->commit("header");

$tp->addColumn("Time    :", 1, 1, null, null, "nowrap")
    ->addColumn(ArrayAdapter::format("date m/d/Y g:i A", $pd->ctime), 4, 1)
    ->commit("header");

$tp->addColumn("<hr>", 5, 1, null, null, "border-bottom")
    ->commit("header");
// $fd[] = array("t"=>"- - - - - - - - - - - - - - - - - - - - - - - - \n","s"=>0,"a"=>0);
if ($pd->delivery != "") {
    $tp->addColumn("Scheduled: " . ArrayAdapter::format("date h:i A", $pd->delivery), 5, 1, null, null, "center-text padding-none")
        ->commit("header");
    // $fd[] = array("t"=>$this->f(2,24,"Scheduled : ".ArrayAdapter::format("date h:i A",$pd->delivery),"\n"),"s"=>13,"a"=>0);
} else {
    $tp->addColumn("Soon As", 5, 1, null, null, "center-text padding-none")
        ->commit("header");
    // $fd[] = array("t"=>$this->f(2,24,"Soon As","\n"),"s"=>13,"a"=>0);
}

$detail = new DBTable($db, "mm_order_detail");
$detail->setFetchMethode(DBTable::$ARRAY_FETCH);
$detail->setShowAll(true);
$detail->addCustomKriteria("order_id", "='" . $id_order . "'");
$cart_details = $detail->getData();
$total_item = 0;
foreach ($cart_details as $ca) {
    $tp->addColumn("<hr>", 5, 1, null, null, "border-bottom")
        ->commit("header");
    $item_id = intval($ca['item_id']);
    $variant_id = intval($ca['variant_id']);

    $query = "SELECT * FROM mm_variant WHERE id=$variant_id AND prop!='del' ";
    $mm_variant = $db->get_row($query);
    $variant_name = $mm_variant->name;

    $query = "SELECT * FROM mm_item WHERE id=$item_id AND prop!='del' ";
    $mm_item = $db->get_row($query);
    $item_des = $mm_item->image_text;
    $item_base_name = $mm_item->name;

    $query = "SELECT * FROM mm_category WHERE id=$mm_item->category_id AND prop!='del' ";
    $mm_category = $db->get_row($query);

    if ($mm_category->show_desc) {
        $item_base_name = $item_des;
    }

    //START TITLE OF THE ITEM
    $tp->addColumn($ca['item_qty'] . "x " . $variant_name . ", " . $item_base_name, 4, 1)
        ->addColumn("£ " . number_format($ca['item_base_price'] * $ca['item_qty'], 2), 1, 1, null, null, "right-text nowrap")
        ->commit("header");






    $detail_modifier = json_decode($ca['item_modifier'], true);
    $mdx = array();
    foreach ($detail_modifier as $md) {
        $group_name = $md['group_name'];
        if (!isset($mdx[$group_name])) {
            $mdx[$group_name] = array();
        }
        $mdx[$group_name][] = $md;
    }

    //START FOR EACH MODIFIER
    foreach ($mdx as $title => $lmod) {

        //this is where $title is actually the group modifier name 
        $first = true;


        foreach ($lmod as $mod) {
            $modname = $mod['name'];
            if (intval($mod['modqty']) > 1) {
                $modname = $mod['name'] . " x" . $mod['modqty'];
            }
            $tp->addColumn($modname, 4, 1)
                ->addColumn(floatval($mod['price']) == 0 ? "" : "£ " . number_format(floatval($mod['price']), 2), 1, 1, null, null, "right-text nowrap")
                ->commit("header");
            // $res = $this->fcut(16,$modname);
            // $fd[] = array("t"=>$this->f(1,6,$mod['price']==0?"":number_format($mod['price'],2),"\n"),"s"=>3,"a"=>0);

        }
    }

    if (trim($ca['note']) != "") {
        $tp->addColumn("Note", 1, 1)
            ->addColumn(trim($ca['note']), 3, 1)
            ->commit("header");
    }

    $total_item += $ca['item_qty'];
}

$tp->addColumn("<hr>", 5, 1, null, null, "border-bottom")
    ->commit("header");


$tp->addColumn('Total Price', 4, 1)
    ->addColumn(ArrayAdapter::format("only-money", $payment_data['orginal_price']), 1, 1, null, null, "right-text nowrap")
    ->commit("header");

if ($payment_data['additional_price'] * 1 > 0) {
    $tp->addColumn('Service Charge', 4, 1)
        ->addColumn(ArrayAdapter::format("only-money", $payment_data['additional_price']), 1, 1, null, null, "right-text nowrap")
        ->commit("header");
}

$tp->addColumn('Total', 4, 1)
    ->addColumn(ArrayAdapter::format("only-money", $payment_data['total_price']), 1, 1, null, null, "right-text nowrap")
    ->commit("header");
$tp->addColumn("<hr>", 5, 1, null, null, "border-bottom")
    ->commit("header");
$tp->addColumn('Payment', 4, 1)
    ->addColumn("Paid", 1, 1)
    ->commit("header");
$tp->addColumn("<hr>", 5, 1, null, null, "border-bottom")
    ->commit("header");
    
$tp->addColumn("<h1>Thank You!</h1>", 5, 1, null, null, "center-text")
    ->commit("header");
    
// $fd[] = array("t"=>"- - - - - - - - - - - - - - - - - - - - - - - - \n","s"=>0,"a"=>0);
// $fd[] = array("t"=>$this->f(0,7,"TOTAL: "),"s"=>3,"a"=>0);
// $fd[] = array("t"=>$this->f(1,17,"GBP ".number_format($pd->total,2),"\n\n"),"s"=>3,"a"=>0);
// // $fd[] = array("t"=>"\n","s"=>0,"a"=>0);
// $fd[] = array("t"=>$this->f(0,7,"ITEM : "),"s"=>3,"a"=>0);
// $fd[] = array("t"=>$this->f(1,17,$total_item,"\n"),"s"=>3,"a"=>0);
// $fd[] = array("t"=>"- - - - - - - - - - - - - - - - - - - - - - - - \n","s"=>0,"a"=>0);        
// $fd[] = array("t"=>"Payment :  $is_paid\n","s"=>18,"a"=>0);
// $fd[] = array("t"=>"- - - - - - - - - - - - - - - - - - - - - - - - \n","s"=>0,"a"=>0);        
// $fd[] = array("t"=>"","s"=>1,"a"=>-100);






//$tp = new TablePrint("receipt_print");    
// nurl table start
// $tp	->addColumn("<h3>Mega POS</h3>", 5,1,null,null,"center")
//     ->commit("header");
// $tp	->addColumn("<h5>Shop order</h5>",5,1,null,null,"btom center")
//     ->commit("header");

// $tp	->addColumn("Time",2, 1)
//     ->addColumn(ArrayAdapter::format("date m/d/Y g:i A",date("Y-m-d H:i")), 3,1)
//     ->commit("header");

// $tp	->addColumn('Payment',2, 1)
//     ->addColumn("Paid",3, 1)
//     ->commit("header");

// $tp	->addColumn('Number',2, 1)
//     ->addColumn("#".$id_order,3, 1)
//     ->commit("header");

// $tp	->addColumn('Price',2, 1)
//     ->addColumn(ArrayAdapter::format("only-money",$payment_data['orginal_price']),3, 1)
//     ->commit("header");

// if($payment_data['additional_price']*1>0){
//     $tp	->addColumn('Service Charge',2, 1)  
//         ->addColumn(ArrayAdapter::format("only-money",$payment_data['additional_price']),3, 1)
//         ->commit("header");
// }

// $tp	->addColumn('Total',2, 1)
//     ->addColumn(ArrayAdapter::format("only-money", $payment_data['total_price']),3, 1)
//     ->commit("header");

// $tp	->addColumn("<h5>ITEMS</h5>", 3,1,null,null,"receipt_title center");
// $tp	->addColumn("<h5>Qty</h5>", 1,1,null,null,"receipt_title center");
// $tp	->addColumn("<h5>Price</h5>", 1,1,"body",null,"receipt_title center");

// $no = 0; 
// foreach($cart_detail as $c){
//     $tp	->addColumn(++$no.".", 1,1,null,null,"item")
//         ->addColumn($c['name'], 2,1,null,null,"item")
//         ->addColumn($c['qty'], 1,1,null,null,"item")
//         //->addColumn(ArrayAdapter::format("only-money", $c['total']), 1,1,null,null,"item")
//         // ->addColumn("", 1,1,null,null,"item")
//         ->commit("body");
//     $name_variant = str_replace($c['name'],"",$c['item_variant']);
//     $tp	->addColumn("", 1)
//         ->addColumn("<i>".$name_variant."</i>", 2,1,null,null,"variant")
//         ->addColumn(ArrayAdapter::format("only-money", $c['base_price']), 1,1,null,null,"variant")
//         // ->addColumn("", 1)
//         ->commit("body");
//     $modifier = $c['modifier'];
//     foreach($modifier as $m){
//         $tp	->addColumn("", 1);
//         $tp	->addColumn($m['name'], 1);
//         $tp	->addColumn($m['modqty']==""?"1":$m['modqty'], 1);
//         $tp	->addColumn(ArrayAdapter::format("only-money", $m['price']*$m['modqty']), 1);
//         $tp	->addColumn("", 1);
//         $tp->commit("body");
//     }

//     if(trim($c['note'])!=""){
//         $tp	->addColumn("Note", 5,1,"body")
//             ->addColumn($c['note'], 5,1,"body")
//             ->addColumn("&nbsp;", 5,1,"body");
//     }
// }
// $tp	->addColumn("Thank You", 5,1,null,null,"title btom btop")
//     ->commit("footer");

// nurl table end
//echo addJS("menuman/resource/js/access_url.js",false);


// $filename = "smis-temp/$random_id.pdf";
// $ifname = "smis-temp/$random_id.jpg";

// require_once "smis-libs-out/mpdf-7.1.0/vendor/autoload.php";
// $mpdf = new \Mpdf\Mpdf(['mode' => 'utf-8', 'format' => [80, 400]]);
// $stylesheet = file_get_contents('menuman/resource/css/success-test.css');
// $mpdf->WriteHTML($stylesheet,1);
// $mpdf->WriteHTML("<html><body>".$tp->getHtml()."</body><html>");
// $mpdf->showImageErrors = true;
// $mpdf->Output($filename,"F");

// require_once "smis-base/class/PrintSpooler.php";
// $p = PrintSpooler::getInstance($db);
// $p->addPrintJob(get_base_url()."/".$filename,"receipt");

// unset($_SESSION['taken_order_id']);
// unlink("smis-temp/".$random_id.".json");



/**sending payment to stripe*/
if ($exist_session_id == null) {
    $dxp = array();
    $dxp['amount'] = doubleval($payment_data['total_price']);
    $dxp['currency'] = $currency;
    $dxp['destination'] = $payment_data['connected_id'];
    $dxp['source_transaction'] =  $chargeId;
    $dxp['subdomain'] = $subdomain;
    $dbtable = new DBTable($db, "stripe_payout_log");


    ob_start();
    try {
        // print_r(doubleval($payment_data['orginal_price'])*100);
        $stripe = new \Stripe\StripeClient($secretKey);
        $stripe->transfers->create([
            'amount' => doubleval($payment_data['total_price']) * 100,
            'currency' => $currency,
            'destination' => $payment_data['connected_id'],
            'source_transaction' => $chargeId,
        ]);
        $dbtable->insert($dxp);
    } catch (Exception $e) {
    }
    ob_get_clean();
}
echo "
<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta http-equiv='X-UA-Compatible' content='IE=edge'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Payment Successfull</title>";
echo addCSS("menuman/resource/css/success_url.css", false);
// <link rel='stylesheet' href='menuman/resource/css/success_url.css'>
echo "</head>
<body>
    <div style='text-align: center;'>
    <h3>MEGAPOS</h3>
    <h1 class='h1tag'>Payment Done!</h1>
    <h2 class='h2tag'>Order received in Kitchen successfully.</h2>
    </div>
        <div class='circle-big-number'>" . $number . "</div>
        <br><br>
        <div class='grey'>
        " . $tp->getHtml() . "
        </div>
</body>
</html>
";
