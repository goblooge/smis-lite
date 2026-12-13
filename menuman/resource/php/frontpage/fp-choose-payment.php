<?php 
global $db;
$to_name  = $_POST['pide-name']==""?"No Name":$_POST['pide-name'];
$to_phone = $_POST['pide-phone'];
$methode  = $_POST['pide-methode'];

if($methode=="sms" && trim($to_phone)==""){
  $resp = ResponsePackage::getInstance();
  $resp->setWarning(true,"Phone Required","Phone number is required to send the payment link by SMS.");
  $resp->echoJSON();
  return;
}

setSessionContent('cart','pide-name',$_POST['pide-name']);
setSessionContent('cart','pide-phone',$_POST['pide-phone']);
setSessionContent('cart','pide-service',$_POST['pide-service']);
setSessionContent('cart','pide-time',$_POST['pide-time']);



$subdomain = getSession("kr-subdomain");
if($subdomain==null || $subdomain==""){
  $subdomain = $_POST['subdomain'];
  if($subdomain==""){
      require_once "menuman/function/get_current_restaurant.php";
      $subdomain = get_current_restaurant();
  }
}

$currentDomain  = $_SERVER['REQUEST_URI'];
$serverName     = $_SERVER['SERVER_NAME'];
$expordeUrl     = implode('/', array_splice( explode('/', $currentDomain), 0, -1 ) );
$random_id      = md5(date("Y-m-d H:i:s")."-".rand(0,10000)." - ".session_id());
$successUrl     = $serverName.$expordeUrl.'/index.php?smis_direct=kstripe&sdp=kstripe&sda=kstripe&random_id='.$random_id.'&&subd='.$subdomain.'&session_id={CHECKOUT_SESSION_ID}';
$totalPrice     = doubleval(getSessionContent('cart','total'));

$serviceAmount    = getSettings($db,"service-total-amount","");
$additional_cost  = 0;
if($totalPrice != 0 && $totalPrice < $serviceAmount){
  $additional_cost  = doubleval(getSettings($db,"stripe-service-less-three",0));
}elseif($totalPrice != 0 && $totalPrice >= $serviceAmount){
  $additional_cost  = doubleval(getSettings($db,"stripe-service-greater-three",0));
}
$totalPrice = ($totalPrice + $additional_cost) * 100;
setSessionContent('cart','additional_cost',$additional_cost);
file_put_contents('smis-temp/'.$random_id.".json",json_encode(getSession('cart')));

$currency     = getSettings($db,"stripe-currency","");
$secretKey    = getSettings($db,"stripe-secret-key","");  

if($secretKey=="" || $currency==""){
  $resp = ResponsePackage::getInstance();
  $resp->setWarning(true,"Key Not Set ".$subdomain," Please Set the Key and Currency First ".$subdomain );
  $resp->addWarningButton($button);
  $resp->echoJSON();
  return;
}


$array = ['cancel_url'=>'https://example.com/cancel','success_url'=>'https://'.$successUrl,'line_items'=>[0 => ['price_data' => ['currency' => $currency,'product_data' =>['name'=>'MegaPos Order'], 'unit_amount' => $totalPrice],'quantity'=>1]],'mode'=>'payment'];
$requestBody = http_build_query($array);
$data = $requestBody;
$url = "https://api.stripe.com/v1/checkout/sessions";
$curl = curl_init($url);
curl_setopt($curl, CURLOPT_URL, $url);
curl_setopt($curl, CURLOPT_POST, true);
curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
$headers =   array(
  "Content-Type: application/x-www-form-urlencoded",
  'Authorization: Bearer '.$secretKey
);
curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
curl_setopt($curl, CURLOPT_POSTFIELDS, $data);
curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);
curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
$response = curl_exec($curl);
curl_close($curl);
$results = json_decode($response);
$hostedCheckoutUrl = $results->url;

file_put_contents("smis-temp/debug_".$random_id.".txt",$response);


setSession("random-id-payment",$random_id);
require_once "menuman/function/ks_guid.php";

if($methode=="sms"){
  $md5 = md5($hostedCheckoutUrl);
  $random_start = rand(0,10);
  $random_len = rand(5,6);
  $md5 = substr($md5,$random_start,$random_len);
  $nlink = new DBTable($db,"stripe_link");
  $data = array(
    "linker"=>$hostedCheckoutUrl,
    "subdomain"=>$subdomain,
    "shortlink"=>$md5
  );
  $nlink->insert($data);

  $ulink = get_base_url()."index.php?smis_direct=p&sdp=a&sda=y&&sdb=".$subdomain."&&ul=".$md5;
  $msg = "Hello, ".$to_name.", this message from ".$subdomain.", please click this link below to proceed your payment !!! ".$ulink;

  require_once "twilio/function/send_twilio_sms.php";
  send_twilio_sms($db,$to_phone,$msg);

  $resp = ResponsePackage::getInstance();
  $resp->setContent($random_id);
  $resp->echoJSON();
  //save here but not paid yet
}else{
  $fname = "smis-temp/myqr_".ks_guid().".png";
  require_once "smis-libs-out/phpqrcode/qrlib.php";
  QRcode::png($hostedCheckoutUrl, $fname, QR_ECLEVEL_Q,4,4);  

  $button = new Button("","","Cancel");
  //$button->addAtribute("onclick","$('#warning').smodal('hide')");
  $button->setAction("$('#warning').smodal('hide')");
  $button->setIsButton(BUtton::$ICONIC_TEXT);
  $button->setIcon("fa fa-times");
  $button->setClass("menuman-blue menuman-big menuman-round proceed-btn no-cash-only no-skip-timepicker padding10");

  $result = "<div style='text-align:center;'><img src='$fname' /></div> <style>#warning .close{display:none;}</style>";
  $resp = ResponsePackage::getInstance();
  $resp->setWarning(true,"Please Scan This QR Code " ,$result);
  $resp->addWarningButton($button);
  $resp->setContent("($secretKey = $stripeMode ) ".$response."  ".$totalPrice." ".$currency." ".json_encode(getSession('cart')));
  $resp->echoJSON();
}



