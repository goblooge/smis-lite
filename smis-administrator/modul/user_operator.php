<?php 
$tab=new Tabulator("usertabs", "");
$tab->add("usertabs", "User Management", "smis-administrator/resource/php/user/manage.php",Tabulator::$TYPE_INCLUDE,"fa fa-user-plus");
$tab->add("authoritytabs", "Authorizaion Management", "smis-administrator/resource/php/user/authorization.php",Tabulator::$TYPE_INCLUDE,"fa fa-file-contract");
$tab->add("eventsubscribetabs", "Event Subscribe", "smis-administrator/resource/php/user/user_event_subscribe.php",Tabulator::$TYPE_INCLUDE,"fa fa-bell");
$tab->add("binddevicetabs", "Bind Device", "smis-administrator/resource/php/user/user_bind_device.php", Tabulator::$TYPE_INCLUDE, "fa fa-mobile-alt");
echo $tab->getHtml();
?>