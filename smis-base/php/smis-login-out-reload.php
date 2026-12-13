<?php 
global $user;
setChangeCookie(false);
if($user!=null)
	$user->logout();
logout();
?>