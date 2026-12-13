<?php 
global $db;
require_once "smis-base/class/DirectAccessManager.php";
$dam = DirectAccessManager::getIntance($db);
$dam->addDirectAccessSettings(0,"kiosk-machine/direct/kiosk_cash.php","kcash","kcash","kcash","kiosk-machine");
$dam->addDirectAccessSettings(0,"kiosk-machine/direct/kiosk_command.php","kcommand","kcommand","kcommand","kiosk-machine");
$dam->addDirectAccessSettings(0,"kiosk-machine/direct/kiosk_event.php","kevent","kevent","kevent","kiosk-machine");
$dam->addDirectAccessSettings(0,"kiosk-machine/direct/kiosk_file_upload.php","kupload","kupload","kupload","kiosk-machine");
$dam->addDirectAccessSettings(0,"kiosk-machine/direct/kiosk_auth.php","kauth","kauth","kauth","kiosk-machine");