<?php 

if(!is_authorize()){
    if(!issetSession('language') || isset($_POST['language'])){
        setSession('language',$_POST['language']);
    }
}

$link       = get_base_url();
$response = ResponsePackage::getInstance();
$response ->setStatus(ResponsePackage::$STATUS_OK);
$response->setLink(true,$link,array());
echo $response->getJSON();