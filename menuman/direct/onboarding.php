<?php 

// require_once "menuman/resource/php/frontpage/onboarding";

// <?php 
global $user;
$userId = "";
$direclyt = false;
if(issetSession("stripe-onboarding-user")){
    $userId = getSession("stripe-onboarding-user");
    $direclyt = true;
}else{
    $userId = $user->getUsername();
    setSession("stripe-onboarding-user",$userId);
}

$stripeMode = getSettings($db,"stripe-allow-mode","");
if($stripeMode == 0){
    $clientId = getSettings($db,"stripe-live-mode-client-id");
}else{
    $clientId = getSettings($db,"stripe-test-mode-client-id");
}

$dbt = new DBTable($db,"stripe_client_id");
$client = $dbt->select(array("username"=>$userId));
$stripe_connected_id = "";
if($client==null){
    $new = array(
        "username"=>$userId,
        "userid"=>getSession("userid")
    );   
    $dbt->insert($new);
}else{
    $stripe_connected_id = $client->stripe_connected_id;
}

echo addCSS("kiosk-stripe/resource/css/onboarding.css",false);
if($stripe_connected_id==""){
    // echo $_SERVER['SERVER_NAME'];
    $url = "https://megapos.site/stripe?return=https://".$_SERVER['SERVER_NAME']."/stripe-onboarding/".$userId."&user=".$userId."&url=https://connect.stripe.com/express/oauth/authorize?client_id=".$clientId;
    // echo $url;
    // $url = "https://connect.stripe.com/express/oauth/authorize?response_type=code&client_id=".$clientId."&redirect_uri=https://megapos.site/stripe-onboarding.php?domain=".$userId;
    // if($direclyt){
    //     $x = ob_get_clean();
    //     echo "<script type='text/javascript'>window.top.location='$url';</script>";
    //     return;
    // }

    echo"<p id='message'>For enabling your restaurant to make sales, please connect your Stripe. Click on the “Connect Stripe” button below to complete the onboarding</p>";
    echo "<a href='".$url."' onclick='_droidsmis.golink(this.href)' target='_blank' id='stripeId'>Connect Stripe</a>";
} else{
    echo "<p id='stripeconnected'>Stripe Connected</p>";
} 
if(!$user->isAdministrator()){
    // setSession("kr-current-item-subdomain",$_POST['subdomain']);
    echo addJS("menuman/resource/js/checking_new_order.js",false);
}
?>