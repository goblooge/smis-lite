<?php
/**jumper kiosk machine */

unset($_SESSION['kiosk-machine-cash']);
//unset($_SESSION['kiosk-machine-card']);

$response = ResponsePackage::getInstance();
$response ->setStatus(ResponsePackage::$STATUS_OK);
$p_amount       = doubleval(getSessionContent('cart','total'));

$_SESSION['kiosk-machine-cash'] =$p_amount;
//$_SESSION['kiosk-machine-card'] = $_SESSION['card'];
$_SESSION['kiosk-machine-page'] = "menuman";

ob_start();
require_once "kiosk-machine/resource/php/frontpage/payment.php";
$pm = ob_get_clean();

$response ->setWarning(true,getLanguage($db,"Cash Payment"),$pm,ResponsePackage::$WARNING_FULL_MODEL);
$cancel = "<div class='product-cart'>
    <div class='btn btn-primary' onClick='frontpage.cancel()'><i class='fa fa-times'></i> ".getLanguage($db,"Cancel")." </div>
</div>";
$response ->addWarningButton($cancel);
echo $response ->getJSON();