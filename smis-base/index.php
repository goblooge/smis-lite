<?php
	if(!isset($_POST['action'])){
		header("location:../");
	}else{
		require_once "smis-base/php/".$_POST['action'].".php";
	}

?>