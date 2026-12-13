<?php 

require_once "menuman/function/success_payment_stripe.php";

$success = 0;
if($success){
    success_payment_stripe($stripe);
}else{
    payment_not_success($stripe);
}