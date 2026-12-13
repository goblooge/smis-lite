<?php 

$_SESSION['stripe-callback'] = "fp_paid"; // functon callback that will be called
$_SESSION['stripe-page'] = "menuman"; //the page that used the stripe mmodule
$_SESSION['stripe-action'] = "kr-stripe-process"; // action that will called after payment successfully
$_SESSION['stripe-prototype-name'] = ""; //the prototype name
$_SESSION['stripe-prototype-implement'] = ""; ////the protype implement
$_SESSION['stripe-prototype-slug'] = ""; //the prototype slug
$_SESSION['stripe-payment'] = $_POST['price']; // the price that will be put on stripe

ob_start();
require_once "kiosk-stripe/resource/php/fp-stripe.php";
$clean = ob_get_clean();

$response = ResponsePackage::getInstance();
$response ->setStatus(ResponsePackage::$STATUS_OK);
$response ->setWarning(true,"Stripe",$clean,Modal::$HALF_MODEL);
echo $response->getJSON();


// $EPT_CODE       = getSettings($db,"menuman-monetico-ept-code","");
// $SECURITY_KEY   = getSettings($db,"menuman-monetico-security-code","");
// $COMPANY_CODE   = getSettings($db,"menuman-monetico-company-code","");

// require_once "menuman/resource/php/frontpage/fp-save-order.php";
// require_once "menuman/vendor/autoload.php";

// use DansMaCulotte\Monetico\Monetico;
// use DansMaCulotte\Monetico\Requests\PurchaseRequest;
// use DansMaCulotte\Monetico\Resources\BillingAddressResource;
// use DansMaCulotte\Monetico\Resources\ShippingAddressResource;
// use DansMaCulotte\Monetico\Resources\ClientResource;

// $monetico = new Monetico($EPT_CODE,$SECURITY_KEY,$COMPANY_CODE);
// $purchase = new PurchaseRequest([
//     'reference' => $id_order,
//     'description' => 'Food Purchase  Number #'.$id_order,
//     'language' => 'En',
//     'email' => '',
//     'amount' => $total,
//     'currency' => getSettings($db,"menuman-currency","EUR"),
//     'datetime' => new DateTime(),
//     'successUrl' => getSettings($db,"menuman-success-url","")."&&id=".$id_order ,
//     'errorUrl' => getSettings($db,"menuman-failed-url","")."&&id=".$id_order,
// ]);

// $billingAddress = new BillingAddressResource([
//     'name' => 'dans ma culotte',
//     'addressLine1' => '42 rue des serviettes',
//     'city' => 'Coupeville',
//     'postalCode' => '42000',
//     'country' => 'FR',
// ]);
// $purchase->setBillingAddress($billingAddress);

// $shippingAddress = new ShippingAddressResource([
//     'name' => 'dans ma culotte',
//     'addressLine1' => '42 rue des serviettes',
//     'city' => 'Coupeville',
//     'postalCode' => '42000',
//     'country' => 'FR',
// ]);
// $purchase->setShippingAddress($shippingAddress);

// $client = new ClientResource([
//     'civility'  => 'Mr/Mrs',
//     'firstName' => $name,
//     'lastName'  => '',
// ]);
// $purchase->setClient($client);

// $url    = PurchaseRequest::getUrl();
// $fields = $monetico->getFields($purchase);

// $response = ResponsePackage::getInstance();
// $response ->setStatus(ResponsePackage::$STATUS_OK);
// $response ->setDownload(true,$url);
// echo $response->getJSON();
