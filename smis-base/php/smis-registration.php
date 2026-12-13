<?php 
global $wpdb;
require_once "smis-base/class/PasswordSecurity.php";
$response = ResponsePackage::getInstance();
$response->setAlertVisible ( true );
$response->setStatus ( ResponsePackage::$STATUS_UNAHTORIZED);
$response->setAlertContent ( "Your Are not Authorize", "you are not authorize to access this page", "alert-danger" );
$response->setContent ( "" );

if($_POST['command'] && $_POST['command']=="save"){
	if(getSettings($db, "smis-enable-registration", "0")=="1"){
		$dbtable=new DBTable($db, "smis_adm_user");
		$id=array("username"=>$username);
		if(!$dbtable->is_exist($id) && $_POST['username']!=""){
			$temporary_password = PasswordSecurity::generateTemporaryPassword();
			$array=array();
			$array['username']=$_POST['username'];
			$array['realname']=$_POST['realname'];
			$array['email']=$_POST['email'];
			$array['menu']=$_POST['menu'];
			try{
				$array['password']=PasswordSecurity::hashForDatabase($wpdb,$temporary_password);
			}catch(RuntimeException $e){
				$response->setStatus(ResponsePackage::$STATUS_OK);
				$response->setAlertContent("Database Update Required","The password database is not ready. Please contact the administrator.","alert-danger");
				echo json_encode($response->getPackage());
				return;
			}
			$array['authority']="user";
			$inserted = $dbtable->insert($array);
			$response->setStatus ( ResponsePackage::$STATUS_OK);
			if($inserted!==false){
				$safe_password = htmlspecialchars($temporary_password,ENT_QUOTES,'UTF-8');
				$response->setWarning(true,"User Saved","Save this temporary password now. It is shown only once: <strong>".$safe_password."</strong>");
				$response->setAlertContent ( "Success", "User Saved", "alert-success" );
			}else{
				$response->setAlertContent ( "Failed", "User could not be saved", "alert-danger" );
			}
		}else{
			$response->setStatus ( ResponsePackage::$STATUS_OK);
			$response->setAlertContent ( "Fail", "Username Have Been Used", "alert-danger" );
		}
	
	}	
}else{
	$response->setStatus ( ResponsePackage::$STATUS_OK);
	$response->setAlertVisible(false);
	$response->setContent ( "" );
}

echo json_encode($response->getPackage());
?>
