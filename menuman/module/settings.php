<?php
	global $db;	
	require_once 'smis-framework/smis/api/SettingsBuilder.php';
	$smis = new SettingsBuilder($db,"settings","menuman","settings","Settings");
	$smis ->setShowDescription(true);
    $smis ->setTabulatorMode(Tabulator::$LANDSCAPE_RIGHT);
    
    if($smis->isGroupAdded("background","Background","fa fa-image")){
        $smis    ->addCurrent("ks-bg-desktop","Desktop","","file-single-image","");        
		$smis    ->addCurrent("ks-bg-mobile","Mobile","","file-single-image","");
    }

    if($smis->isGroupAdded("debug","Tracking Debug","fa fa-user-secret")){
        $smis    ->addCurrent("ks-tracking-debug","Debug","0","checkbox","");
        $smis    ->addCurrent("ks-restaurant-sliding-time","Sliding Time","200","text","");
        $smis    ->addCurrent("ks-restaurant-sliding-multiply","Mutiple Sliding","200","text","");
    }

    if($smis->isGroupAdded("timeset","Active Time","fa fa-clock")){
        $smis    ->addCurrent("ks-opening-start","Start","","text","ex 09:00, 20:00");
        $smis    ->addCurrent("ks-opening-end","End","","text","ex. 19:00, 17:30");
    }
    if($smis->isGroupAdded("android","Android","fa fa-mobile")){
        $smis    ->addCurrent("ks-android-version","Android Version","0","text","ex 1");
    }
    if($smis->isGroupAdded("f_setting","Settings","fa fa-cogs")){
        $smis    ->addCurrent("ks-front-panel-voice","Front Panel Voice","0","checkbox","");
    }
    if($smis->isGroupAdded("payment","Payment","fa fa-credit-card")){
        $customer_option = new OptionBuilder();
        $customer_option->add("Required","required","0");
        $customer_option->add("Optional","optional","1");
        $customer_option->add("Hidden","hidden","0");

        $smis    ->addCurrent("ks-payment-qrcode","Scan QR Code","0","checkbox","");
        $smis    ->addCurrent("ks-payment-sms","Link SMS","0","checkbox","");
        $smis    ->addCurrent("ks-payment-credit-card","Credit Card","0","checkbox","");
        $smis    ->addCurrent("ks-payment-cash-cashier","Cash on Cashier","0","checkbox","");
        $smis    ->addCurrent("ks-payment-cash-acceptor","Cash on Machine","0","checkbox","");
        $smis    ->addSectionCurrent("Customer Information");
        $smis    ->addCurrent("ks-customer-name-mode","Customer Name",$customer_option->getContent(),"select","Required, optional, or hidden on payment screen")
                 ->addCurrent("ks-customer-phone-mode","Customer Phone",$customer_option->getContent(),"select","Required, optional, or hidden on payment screen");
    }

    if($smis->isGroupAdded("clover","Clover","fa fa-calculator")){
        $option = new OptionBuilder();
        $option ->add("Offline","0","1");
        $option ->add("Online","1","0");
        $smis   ->addCurrent("mm-clover-bridge-url","Clover Bridge Server URL","http://localhost/","text","Where Server Bridge Installed");
        
        $smis   ->addSectionCurrent("Clover");
        $smis   ->addCurrent("mm-clover-bridge-port","Clover Bridge Server Port","8081","text","Port of Clover Server Bridge")
                ->addCurrent("mm-clover-bridge-auth","Clover Bridge Server Auth","1234567","text","Auth Clover Bridge")
                ->addCurrent("mm-clover-bridge-response-auth","Clover Bridge Response Auth","1234567","text","Auth Clover Bridge Response")
                ->addCurrent("mm-clover-bridge-server-position","Clover Bridge Server Postion", $option ->getContent(),"select","Offline if The Server in Local PC and Online if The server Online at some host")
                ->addCurrent("mm-clover-session-trait","Trait Different Session as Success", 0,"checkbox","if checked then different sale code as long as the back is correct will treat as success");   
    }

     if($smis->isGroupAdded("fp","Frontpage","fa fa-desktop")){
        $fro = new OptionBuilder();
        $fro->add("Model Default","1","1");
        $fro->add("New Model","2","0");
        
        $smis    ->addCurrent("mm-fp-select","Frontpage Model",$fro->getContent(),"select","");
    }

    //$smis->setTimeEnabled(true);
    $smis->setPartialLoad(true);
    $response = $smis->init ();
