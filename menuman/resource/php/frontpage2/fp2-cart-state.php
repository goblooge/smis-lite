<?php

require_once "menuman/resource/php/frontpage2/fp2-cart-helper.php";

$response = ResponsePackage::getInstance();
$response->setStatus(ResponsePackage::$STATUS_OK);
$response->setContent(fp2_get_cart_state_data());
echo $response->getJSON();
