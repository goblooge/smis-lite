<?php 
    $tab = new Tabulator("usertabs", "");
    $tab ->add("usertabs", "User", "smis-administrator/resource/php/user/manage.php",Tabulator::$TYPE_INCLUDE,"fa fa-user-plus");
    $tab ->add("authoritytabs", "Authorization Management", "smis-administrator/resource/php/user/authorization.php",Tabulator::$TYPE_INCLUDE,"fa fa-file-contract");
    $tab ->add("eventsubscribetabs", "Event Subscribe", "smis-administrator/resource/php/user/user_event_subscribe.php",Tabulator::$TYPE_INCLUDE,"fa fa-bell");
    $tab ->add("binddevicetabs", "Bind Device", "smis-administrator/resource/php/user/user_bind_device.php", Tabulator::$TYPE_INCLUDE, "fa fa-mobile-alt");
    $tab ->add("patronize", "Access Template", "smis-administrator/resource/php/user/patronize.php",Tabulator::$TYPE_INCLUDE,"fa fa-user");
    $tab ->add("patron_authorize", "Access Template Settings", "smis-administrator/resource/php/user/patron_authorize.php",Tabulator::$TYPE_INCLUDE,"fa fa-users");
    $tab ->add("patron_event_subscribe", "Access Template Event Subscribe", "smis-administrator/resource/php/user/patron_event_subscribe.php", Tabulator::$TYPE_INCLUDE, "fa fa-bell");
    echo $tab->getHtml();