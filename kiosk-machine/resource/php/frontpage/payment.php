<?php
global $db;
echo addJS("kiosk-machine/resource/js/Payment.js",false);
echo addJS("kiosk-machine/resource/js/fp-payment.js",false);
//echo addJS("kiosk-machine/resource/js/paypal.js",false);
echo addCSS("kiosk-machine/resource/css/fp-payment.css",false);

$port = getSettings($db,"kiosk-port","8082");
$code = getSettings($db,"kiosk-code","1234567890");
$url = getSettings($db,"kiosk-url","localhost");

$hport = new Hidden("kiosk-port","",$port);
$hcode = new Hidden("kiosk-code","",$code);
$hurl = new Hidden("kiosk-url","",$url);
$price = new Hidden("kiosk-price","",$_SESSION['kiosk-machine-cash']);
$card = new Hidden("kiosk-card","",$_SESSION['kiosk-machine-card']);
$page = new Hidden("kiosk-page","",$_SESSION['kiosk-machine-page']);
//$callback = new Hidden("kiosk-callback","",$_SESSION['kiosk-machine-callback']);

echo $hcode->getHtml();
echo $hport->getHtml();
echo $hurl->getHtml();
echo $price->getHtml();
echo $card->getHtml();
echo $page->getHtml();


/*
$currency = getSettings($db,"boba-paypal-currency","");
$sandbox = getSettings($db,"boba-paypal-client-sandbox","");
$production = getSettings($db,"boba-paypal-client-production","");
*/

$currency = get_currency();
if(isset($_SESSION['kiosk-machine-currency'])){
    $currency = $_SESSION['kiosk-machine-currency'];
}

require_once "kiosk-machine/function/get_bill_acceptor_money.php";
// The setting controls this behavior: default clears stale pending bills;
// enabling "Preserve" keeps cash inserted before the payment screen opens.
clear_all_token_all_machine($db);

?>

<div id='fp-payment-container'>
<?php 
    $show = getSettings($db,"kiosk-show-payment-title","1")=="1"; 
    if($show){ ?>
        <div class="payment-title">
            <h1>Cost : <?php echo $currency; ?><font id='p_cost'>0</font> </h1>
            <h1>Paid : <?php echo $currency; ?><font id='p_payment'>0</font> </h1>
            <h1>Left : <?php echo $currency; ?><font id='p_left'>0</font> </h1>
        </div>
    <?php } ?>
    <div class='p_pad p_cash_pad'>
        
        <?php 
                $load_video = getSettings($db,"kiosk-activate-load-video","0");
                if($load_video=="1"){
                    ?>
                        <div class='video-money' style=" text-align: center; margin-top: 10px; margin-bottom: 10px; max-height:80%;">
                            <video autoplay style="height: 200px;">
                                <source src="<?php echo getLangResource($db,"smis-upload/".getSettings($db,"kiosk-load-video","0"),3,"Cash Video Loader"); ?>" type="video/mp4" />
                            </video>
                        </div>
                    <?php
                }else if($load_video=="2"){
                    ?>
                    <div class='video-money' style=" text-align: center; margin-top: 10px; margin-bottom: 10px; ">
                            <div  style="height: 200px;">
                                <img src="<?php echo getLangResource($db,"smis-upload/".getSettings($db,"kiosk-load-image","0"),3,"Cash Image Loader"); ?>"  />
                            </div>
                        </div>
                    <?php
                }else{
                    ?>
                        <div class='money-put'> <h1><i id='spinner' class='fa fa-life-ring '></i> <?php echo $currency; ?><font id='p_cash'>0</font></h1></div>
                    <?php
                }
            ?>
        <div class='payment-footer'>
        <h3><?php echo getLanguage($db,"Please insert Exact Amount When Light come on. no change is given"); ?></h3>
        </div>
    </div>
</div>
