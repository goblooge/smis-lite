<?php
	global $db;	
	global $user;	
	require_once 'smis-framework/smis/api/SettingsBuilder.php';
	$smis = new SettingsBuilder($db,"settings","menuman","f_setting","Settings");
	$smis ->setShowDescription(true);
    $smis ->setTabulatorMode(Tabulator::$LANDSCAPE_RIGHT);
    
    // if($smis->isGroupAdded("background","Background","fa fa-image")){
    //     $smis    ->addCurrent("ks-bg-desktop","Desktop","","file-single-image","");        
	// 	$smis    ->addCurrent("ks-bg-mobile","Mobile","","file-single-image","");
    // }

    // if($smis->isGroupAdded("debug","Tracking Debug","fa fa-user-secret")){
    //     $smis    ->addCurrent("ks-tracking-debug","Debug","0","checkbox","");
    //     $smis    ->addCurrent("ks-restaurant-sliding-time","Sliding Time","200","text","");
    //     $smis    ->addCurrent("ks-restaurant-sliding-multiply","Mutiple Sliding","200","text","");
    // }

    // if($smis->isGroupAdded("timeset","Active Time","fa fa-clock")){
    //     $smis    ->addCurrent("ks-opening-start","Start","","text","ex 09:00, 20:00");
    //     $smis    ->addCurrent("ks-opening-end","End","","text","ex. 19:00, 17:30");
    // }
    if($smis->isGroupAdded("f_setting","Settings","fa fa-cogs")){
        $smis    ->addCurrent("ks-front-panel-voice","Front Panel Voice","0","checkbox","");
        $smis    ->addCurrent("ks-print-on-accept","Print Recipt On Accept Button","0","checkbox","");
        $smis    ->addCurrent("ks-order-discount","Discount on order's","0","text","% of Discount's on order's");

        $option = new OptionBuilder();
        $option ->add("Landscape","0","1");
        $option ->add("Portrait","1","0");
        $smis   ->addCurrent("mm-front-orientation","Orientation",$option->getContent(),"select","Choose frontpage layout mode");
        $smis   ->addCurrent("mm-front-order-option-enabled","Order Time Screen","1","checkbox","Enable or disable the 'Pick time or click soon as' step");
    }

    
        
    //$smis->setTimeEnabled(true);
    $smis->setPartialLoad(true);
    if(!$user->isAdministrator()){
        // setSession("kr-current-item-subdomain",$_POST['subdomain']);
        $smis->addModuleResource("js","menuman","checking_new_order.js");
    }
    $response = $smis->init ();