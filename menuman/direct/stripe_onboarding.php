<?php
global $db;
global $user;
// echo "<script>alert('dsfd');</script>";
echo addCSS("kiosk-stripe/resource/css/onboarding.css",false);
$stripeMode = getSettings($db,"stripe-allow-mode","");  
if($stripeMode == 0){
 $secretKey = getSettings($db,"stripe-secret-key","");
}else{
 $secretKey = getSettings($db,"stripe-test-secret-key","");
}

$stripeCode = $_GET['code'];
$url = "https://connect.stripe.com/oauth/token";
$curl = curl_init($url);
curl_setopt($curl, CURLOPT_URL, $url);
curl_setopt($curl, CURLOPT_POST, true);
curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
$headers = array(
   "Authorization:Bearer $secretKey",
   "Content-Type: application/x-www-form-urlencoded",
);
curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
$data = "code=$stripeCode&grant_type=authorization_code";
curl_setopt($curl, CURLOPT_POSTFIELDS, $data);
curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);
curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
$resp = curl_exec($curl);
// echo $resp;
$checkResponse = json_decode($resp,true);
curl_close($curl);
if($checkResponse['error']){
  echo "<p id='message'>Error in connecting stripe...</p>";
  echo "<p id='message'>Try again with provided link. Thanks!</p>";

return;
}
$stripeConnectedId = $checkResponse['stripe_user_id'];
$user = getSession("stripe-onboarding-user");

$dbtable = new DBTable($db,"smis_adm_user");
$usr = $dbtable->select(array("username"=>$user));

if($usr==null){
    echo "<p id='message'>Restaurant Not Found...</p>";
    return;
}

$upd['stripe_connected_id']    = $checkResponse['stripe_user_id'];
$upd['access_token']           = $checkResponse['access_token'];
$upd['livemode']               = $checkResponse['livemode']?1:0;
$upd['refresh_token']          = $checkResponse['refresh_token'];
$upd['token_type']             = $checkResponse['token_type'];
$upd['stripe_publishable_key'] = $checkResponse['stripe_publishable_key'];
$upd['scope']                  = $checkResponse['scope'];

$idx = array("userid"=>$usr->id);

$scr = new DBTable($db,"stripe_client_id");
if ($scr->update($upd,$idx)) {
  $currentDomain = $_SERVER['REQUEST_URI'];
  echo "<p id='message'>Congratulation your Bank Account has been connected with Marchant and connect id is (".$stripeConnectedId.")</p>";
  echo "<p id='stripeconnected'>Stripe Connected</p>";
  // echo "<script type='text/javascript'>window.top.location='https://megapos.site/success';</script>";
} else {
  // echo "<script type='text/javascript'>window.top.location='https://megapos.site/error';</script>";
  echo "<p id='message'>Error updating record: " . $db->error."</p>";
}

