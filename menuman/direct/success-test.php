<?php 
/**this is where payment success and generate new order */

global $db;
$session_id = '4c293c91247d8b1407409a886db5c4d9';
$random_id = '4c293c91247d8b1407409a886db5c4d9';

$json=file_get_contents("menuman/resource/json/cart-test.json");
$_SESSION['cart'] = json_decode($json,true);
 $payment_data = array(
    "session_id" => $session_id ,
    "orginal_price" =>$_SESSION['cart']['total'],
    "additional_price" =>$_SESSION['cart']['additional_cost'] ,
    "charge_id" => $chargeId,
    "total_price" =>$_SESSION['cart']['total']+$_SESSION['cart']['additional_cost'],
    "cdate" =>date("Y-m-d"),
    "random_id" =>$random_id
 );

$cart_detail = $_SESSION['cart']['detail'];

ob_start();
$cart   = $_SESSION['cart']['detail'];
$price =  $_SESSION['cart']['total']; 

$additional_cost = $_SESSION['cart']['additional_cost'];
$total =  $_SESSION['cart']['total'] + $additional_cost;

$name   = $_SESSION['pide-name'];
$phone   = $_SESSION['pide-phone'];
$service   = $_SESSION['pide-service'];
$delivery   = $_SESSION['pide-delivery'];
$pickup   = $_SESSION['pide-pickup'];
$card   = isset($_SESSION['card'])?$_SESSION['card']:"";
$id_pickup   = $_SESSION['pide-id-pickup'];

$tp = new TablePrint("receipt_print");    
$tp	->addColumn("<h3>Mega POS</h3>", 5,1,null,null,"center")
    ->commit("header");
//$tp	->addColumn($address, 5,1,null,null,"center")
//    ->commit("header");
$tp	->addColumn("<h5>Shop order</h5>",5,1,null,null,"btom center")
    ->commit("header");

$tp	->addColumn("Time",2, 1)
    ->addColumn(ArrayAdapter::format("date m/d/Y g:i A",date("Y-m-d H:i")), 3,1)
    ->commit("header");
$tp	->addColumn('Number',2, 1)
    ->addColumn("#".$id_order,3, 1)
    ->commit("header");
$tp	->addColumn('Price',2, 1)
    ->addColumn(ArrayAdapter::format("only-money",$payment_data['orginal_price']),3, 1)
    ->commit("header");
if($payment_data['additional_price']*1>0){
    $tp	->addColumn('Service Charge',2, 1)  
        ->addColumn(ArrayAdapter::format("only-money",$payment_data['additional_price']),3, 1)
        ->commit("header");
}

$tp	->addColumn('Total',2, 1)
    ->addColumn(ArrayAdapter::format("only-money", $payment_data['total_price']),3, 1)
    ->commit("header");

$tp	->addColumn("<h5>ITEMS</h5>", 3,1,null,null,"receipt_title center");
$tp	->addColumn("<h5>Qty</h5>", 1,1,null,null,"receipt_title center");
$tp	->addColumn("<h5>Price</h5>", 1,1,"body",null,"receipt_title center");

$no = 0; 
foreach($cart_detail as $c){
    $tp	->addColumn(++$no.".", 1,1,null,null,"item")
        ->addColumn($c['name'], 2,1,null,null,"item")
        //->addColumn(ArrayAdapter::format("only-money", $c['price']), 1,1,null,null,"item")
        ->addColumn(" x ".$c['qty'], 1,1,null,null,"item")
        ->addColumn(ArrayAdapter::format("only-money", $c['total']), 1,1,null,null,"item")
        ->commit("body");


    $tp	->addColumn("", 1)
        ->addColumn("<i>".$c['name_variant']."</i>", 2,1,null,null,"variant")
        ->addColumn(ArrayAdapter::format("only-money", $c['base_price']), 1,1,null,null,"variant")
//        ->addColumn("", 1)
        ->addColumn("", 1)
        ->commit("body");
    $modifier = $c['modifier'];
    foreach($modifier as $m){
        $tp	->addColumn("", 1);
        $tp	->addColumn($m['name'], 1);
        $tp	->addColumn(" x ".$m['modqty'], 1);
        $tp	->addColumn(ArrayAdapter::format("only-money", $m['price']*$m['modqty']), 1);
        $tp	->addColumn("", 1);
        $tp->commit("body");
    }

    if(trim($c['note'])!=""){
        $tp	->addColumn("Note", 5,1,"body")
            ->addColumn($c['note'], 5,1,"body")
            ->addColumn("&nbsp;", 5,1,"body");
    }
}
$tp	->addColumn("Thank You", 5,1,null,null,"title btom btop")
    ->commit("footer");
echo $tp->getHtml();



//echo addJS("smis-framework/jquery/jquery-2.1.1.min.js",false);
//echo addJS("menuman/resource/js/html2canvas.min.js",false);
//echo addJS("menuman/resource/js/success-test.js",false);
echo addCSS("menuman/resource/css/success-test.css",false);

$filename = "smis-temp/$random_id.pdf";
$ifname = "smis-temp/$random_id.jpg";

require_once "smis-libs-out/mpdf-7.1.0/vendor/autoload.php";
$mpdf = new \Mpdf\Mpdf(['mode' => 'utf-8', 'format' => [80, 400]]);
$stylesheet = file_get_contents('menuman/resource/css/success-test.css');
$mpdf->WriteHTML($stylesheet,1);
$mpdf->WriteHTML("<html><body>".$tp->getHtml()."</body><html>");
$mpdf->showImageErrors = true;
$mpdf->Output($filename,"F");

/*
$image = new Imagick($filename);
$image->resizeImage( 80, 400, imagick::FILTER_LANCZOS, 0);
$image->setImageFormat( "jpg" );
$image->writeImage($ifname);
*/
require_once "smis-base/class/PrintSpooler.php";
$p = PrintSpooler::getInstance($db);
$p->addPrintJob(get_base_url()."/".$filename,"receipt");

unset($_SESSION['taken_order_id']);
unlink("smis-temp/".$random_id.".json");
?>