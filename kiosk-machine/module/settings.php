<?php
	global $db;	
	require_once 'smis-framework/smis/api/SettingsBuilder.php';
	$smis = new SettingsBuilder($db,"settings","kiosk-machine","settings","Settings");
	$smis ->setShowDescription(true);
    $smis ->setTabulatorMode(Tabulator::$LANDSCAPE_RIGHT);
    
    if($smis->isGroupAdded("billacc","Money Detector","fa fa-coins")){
        $machine = new OptionBuilder();
        $machine ->add("Define in Config","config","1");
        $machine ->add("IP Address","ipaddress","0");
        $machine ->add("Posted","posted","0");

        $smis    ->addSectionCurrent("Machine System");
        $smis    ->addCurrent("kiosk-accept-test","Machine Test Enabled ","0","checkbox","If this still for testing please use check this box, be carefull to change this menu default was uncheck");
        $smis    ->addCurrent("kiosk-machine-detection","Machine Data Detection Based ON",$machine->getContent(),"select","Set Machine Detection Base On What ?");
        $smis    ->addSectionCurrent("Machine Server");
        $smis    ->addCurrent("kiosk-url","URL Server","localhost","text","");
        $smis    ->addCurrent("kiosk-port","Port Bill Server","8082","text","");
        $smis    ->addCurrent("kiosk-code","Code Bill Server","1234567890","text","");
        $smis    ->addCurrent("kiosk-moneylog","Use Money Log by trigger","","checkbox","");
        $activet = new OptionBuilder();
        $activet->add('Default',"0","1");
        $activet->add('Video',"1","0");
        $activet->add('Image',"2","0");
        
        $smis    ->addCurrent("kiosk-activate-load-video","Activate Custom Video/Image",$activet->getContent(),"select","");
        $smis    ->addCurrent("kiosk-load-video","Load Video Preview","","file-single-video","");
        $smis    ->addCurrent("kiosk-load-image","Load Image Preview","","file-single-image","");
        

        $smis    ->addCurrent("kiosk-show-payment-title","Show the Payment Title","1","checkbox","");
        $smis    ->addCurrent("kiosk-disabled-clear-on-load","Preserve pending money on payment load","0","checkbox","Off: automatically clear pending money when payment opens. On: preserve it for the next payment.");
    }

    $smis->setPartialLoad(true);
    $response = $smis->init ();
