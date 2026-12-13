<?php
/**save id pickup delivery etc */
$_SESSION['pide-name']  = $_POST['pide-name'];
$_SESSION['pide-phone']  = $_POST['pide-phone'];
$_SESSION['pide-service']  = $_POST['pide-service'];
$_SESSION['pide-delivery']  = $_POST['pide-delivery'];
$_SESSION['pide-pickup']  = $_POST['pide-pickup'];
$_SESSION['pide-id-pickup']  = $_POST['pide-id-pickup'];
/*
global $db;
$result ="<div class='half-container'>
            <div class='half'>
                <div>
                    <a onClick='frontpage.nb_stripe()' class='menuman-btn menuman-btn-primary fp-start menuman-round' > 
                    <i class='fa fa-credit-card'></i> ".getLanguage($db,"Online Payment")."
                    </a>
                </div>
            </div>

            <div class='half'>
                <div>
                    <a onClick='frontpage.fp_cash()' class='menuman-btn menuman-btn-primary fp-start menuman-round' > 
                    <i class='fa fa-money-bill-alt'></i> ".getLanguage($db,"Cash")."
                    </a>
                </div>
            </div>
        </div>";

$repsonse = ResponsePackage::getInstance();
$repsonse ->setStatus(ResponsePackage::$STATUS_OK);
$repsonse ->setWarning(true,getLanguage($db,"Choose Payment Methode"),$result,Modal::$HALF_MODEL);
echo $repsonse->getJSON();*/

require_once "menuman/resource/php/frontpage/nb-stripe.php";