<?php
    global $NAVIGATOR;
    global $db;
    $mr = new Menu ("fa fa-terminal");
    $mr ->addProperty ('title','Kiosk Machine');
    $mr ->addProperty ('name','Kiosk Machine');
    $mr ->addSubMenu  ("Dashboard","kiosk-machine","dashboard_kiosk_machine","dashboard_kiosk_machine","fa fa-tachometer-alt");
    $mr ->addSubMenu  ("Machine","kiosk-machine","machine","machine","fa fa-desktop");
    $mr ->addSubMenu  ("Owner","kiosk-machine","owner","owner","fa fa-users");
    $mr ->addSubMenu  ("Machine Test","kiosk-machine","machine_test","machine_test","fa fa-terminal");
    $mr ->addSubMenu  ("Kiosk Money", "kiosk-machine", "kiosk_money", "" ,"fa fa-money-bill");
    $mr ->addSubMenu  ("Settings", "kiosk-machine", "settings", "" ,"fa fa-cogs");
    $mr ->addSubMenu  ("Key Maker", "kiosk-machine", "keymaker", "" ,"fa fa-key");

    //$mr ->addSubMenu  ("Print", "kiosk-machine", "print_boba", "" ,"fa fa-print","","","boba");
    $NAVIGATOR->addMenu($mr,'kiosk-machine');
