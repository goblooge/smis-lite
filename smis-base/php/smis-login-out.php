<?php 
	global $user;
	$response=ResponsePackage::getInstance();
	$response->setAlertVisible(true);
	$response->setStatus(ResponsePackage::$STATUS_LOGOUT);
	$response->setAlertContent("Logging out...","",ResponsePackage::$TIPE_INFO);
	$response->setContent("");
	setChangeCookie(false);
	if($user!=null)
		$user->logout();
	logout();
	echo json_encode($response->getPackage());
?>