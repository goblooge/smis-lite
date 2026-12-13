<?php 
/** stripe jumper */

global $db;
$price = $_SESSION['cart']['total'];
$cart = $_SESSION['cart'];


/**getting the stripe unique url 
 * 
 * call back url tha tpassed to stripe API
 * https://dulinan.test/?smis_direct=x&sdp=x&sda=x&id=$unique
 * 
*/


$_SESSION['stripe-callback'] = "fp_paid_stripe";
$_SESSION['stripe-page'] = "menuman";
$_SESSION['stripe-action'] = "nb-stripe-process";
$_SESSION['stripe-prototype-name'] = "";
$_SESSION['stripe-prototype-implement'] = "";
$_SESSION['stripe-prototype-slug'] = "";
$_SESSION['stripe-payment'] = $price;

ob_start();
require_once "kiosk-stripe/resource/php/fp-stripe.php";
$clean = ob_get_clean();
$response = ResponsePackage::getInstance();
$response ->setStatus(ResponsePackage::$STATUS_OK);
$response ->setWarning(true,"Stripe",$clean,ResponsePackage::$WARNING_NORMAL_MODEL);
echo $response->getJSON();
