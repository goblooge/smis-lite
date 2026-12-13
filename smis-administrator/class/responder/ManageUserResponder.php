<?php

require_once "smis-base/class/PasswordSecurity.php";

class ManageUserResponder extends DuplicateResponder {
	private $generated_password = null;

	private function credentialContent($username,$password) {
		$username = htmlspecialchars((string)$username,ENT_QUOTES,'UTF-8');
		$password = htmlspecialchars((string)$password,ENT_QUOTES,'UTF-8');
		return "<div class='alert alert-warning'><strong>Save this password now.</strong> " .
			"It is shown only once and cannot be recovered after this dialog is closed.</div>" .
			"<p>Username: <strong>".$username."</strong></p>" .
			"<label>Temporary Password</label>" .
			"<div class='input-group'><input id='smis-generated-user-password' class='form-control' readonly value='".$password."'>" .
			"<span class='input-group-btn'><button type='button' class='btn btn-info' " .
			"onclick=\"var e=document.getElementById('smis-generated-user-password');e.select();" .
			"if(navigator.clipboard){navigator.clipboard.writeText(e.value);}else{document.execCommand('copy');}\">" .
			"<i class='fa fa-copy'></i> Copy Password</button></span></div>";
	}

	private function passwordSchemaError($pack) {
		$pack->setContent(array('success'=>0));
		$pack->setStatus(ResponsePackage::$STATUS_OK);
		$pack->setAlertVisible(false);
		$pack->setWarning(true,"Password Database Update Required",
			"Change <strong>smis_adm_user.password</strong> to <strong>VARCHAR(255)</strong> manually, then try again.");
		return $pack->getPackage();
	}
	private function getSecurityState($id) {
		if($id==="" || $id==="0" || $id===0){
			return null;
		}
		$id = $this->dbtable->escaped_string((string)$id);
		return $this->dbtable->get_db()->get_row("SELECT id, revoke_access, prop".(User::hasNoTimeoutColumn()?", no_timeout":"")." FROM smis_adm_user WHERE id='".$id."'");
	}

	private function revokeWhenRequired($before,$id) {
		if($before==null){
			return;
		}
		$after = $this->getSecurityState($id);
		$was_no_timeout = isset($before->no_timeout) && intval($before->no_timeout)===1;
		$is_no_timeout = $after!=null && isset($after->no_timeout) && intval($after->no_timeout)===1;
		$was_revoked = isset($before->revoke_access) && intval($before->revoke_access)===1;
		$is_revoked = $after==null || (isset($after->revoke_access) && intval($after->revoke_access)===1);
		$is_deleted = $after==null || (isset($after->prop) && $after->prop==="del");
		if(($was_no_timeout && !$is_no_timeout) || (!$was_revoked && $is_revoked) || $is_deleted){
			User::revokePersistentLogin($id,true);
		}
	}

	public function command($command) {
		$pack = ResponsePackage::getInstance();
		$content = NULL;
		$status = 'not-command'; // not-authorized, not-command, fail, success
		$alert = array ();
			
		if ($command == 'save') {
			$id = isset($_POST['id'])?$_POST['id']:0;
			$before = $this->getSecurityState($id);
			try{
				$content = $this->save ();
			}catch(RuntimeException $e){
				return $this->passwordSchemaError($pack);
			}
			if(isset($content['success']) && intval($content['success'])===1){
				$this->revokeWhenRequired($before,$content['id']);
			}
			$pack->setContent ( $content );
			$pack->setStatus ( ResponsePackage::$STATUS_OK );

			if ($_POST ['id'] == '' || $_POST ['id'] == '0') {
				$pack->setAlertVisible ( false );
				if(isset($content['success']) && intval($content['success'])===1 && $this->generated_password!==null){
					$pack->setWarning(true,"User Saved",
						$this->credentialContent(isset($_POST['username'])?$_POST['username']:'',$this->generated_password));
				}else{
					$pack->setWarning(true,"User Not Saved","The user account could not be created.");
				}
			} else {
				$pack->setAlertContent ( "User Saved,", "User Saved", ResponsePackage::$TIPE_INFO);
				$pack->setAlertVisible ( false);
			}
		} else if ($command == 'reset') {
			$content = $this->reset ();
			if(isset($content['success']) && intval($content['success'])===1){
				User::revokePersistentLogin($_POST['id'],true);
			}
			$pack->setContent ( $content );
			$pack->setStatus ( ResponsePackage::$STATUS_OK );
			$pack->setAlertVisible ( false );
			if(isset($content['success']) && intval($content['success'])===1){
				$pack->setWarning(true,"Password Reset",
					$this->credentialContent(isset($content['username'])?$content['username']:'',$this->generated_password));
			}else{
				$pack->setWarning(true,"Password Reset Failed",isset($content['error'])?$content['error']:"Password could not be reset.");
			}
		} else if ($command == 'restore') {
			$content = $this->restore ();
			if(isset($content['success']) && intval($content['success'])===1){
				User::revokePersistentLogin($_POST['id'],true);
			}
			$pack->setContent ( $content );
			$pack->setStatus ( ResponsePackage::$STATUS_OK );
			$pack->setAlertVisible ( false );
			if(isset($content['success']) && intval($content['success'])===1){
				$pack->setWarning(true,"User Restored",
					$this->credentialContent(isset($content['username'])?$content['username']:'',$this->generated_password));
			}else{
				$pack->setWarning(true,"User Restore Failed",isset($content['error'])?$content['error']:"User could not be restored.");
			}
		}else if($command==='del'){
			$id = isset($_POST['id'])?$_POST['id']:0;
			$pack = parent::command($command);
			User::revokePersistentLogin($id,true);
			return $pack;
		}else if($command==='bulk_del'){
			$ids = isset($_POST['id']) && is_array($_POST['id'])?$_POST['id']:array();
			$pack = parent::command($command);
			foreach($ids as $id){
				User::revokePersistentLogin($id,true);
			}
			return $pack;
		}else {
			$pack = parent::command ( $command );
			return $pack;
		}
		return $pack->getPackage ();
	}
	public function reset() {
		$id ['id'] = $_POST ['id'];
		$current = $this->dbtable->select($id,false,true);
		if($current==null){
			return array('type'=>'update','id'=>$id['id'],'success'=>0,'error'=>'User was not found.');
		}
		global $wpdb;
		$this->generated_password = PasswordSecurity::generateTemporaryPassword();
		try{
			$data ['password'] = PasswordSecurity::hashForDatabase($wpdb,$this->generated_password);
		}catch(RuntimeException $e){
			return array('type'=>'update','id'=>$id['id'],'success'=>0,'error'=>'Change smis_adm_user.password to VARCHAR(255) manually, then try again.');
		}
		$result = $this->dbtable->update ( $data, $id );
		$user = $this->dbtable->select($id);
		$success ['type'] = 'update';
		$success ['id'] = $id ['id'];
		$success ['username'] = $user!=null?$user->username:'';
		$success ['success'] = 1;
		if (intval($result)<=0)
			$success ['success'] = 0;
		return $success;
	}

	public function restore() {
		$id ['id'] = $_POST ['id'];
		$current = $this->dbtable->select($id,false,false);
		if($current==null){
			return array('type'=>'update','id'=>$id['id'],'success'=>0,'error'=>'User was not found.');
		}
		$data ['prop'] = "";
		global $wpdb;
		$this->generated_password = PasswordSecurity::generateTemporaryPassword();
		try{
			$data ['password'] = PasswordSecurity::hashForDatabase($wpdb,$this->generated_password);
		}catch(RuntimeException $e){
			return array('type'=>'update','id'=>$id['id'],'success'=>0,'error'=>'Change smis_adm_user.password to VARCHAR(255) manually, then try again.');
		}
		$result = $this->dbtable->update ( $data, $id );
		$user = $this->dbtable->select($id);
		$success ['type'] = 'update';
		$success ['id'] = $id ['id'];
		$success ['username'] = $user!=null?$user->username:'';
		$success ['success'] = 1;
		if (intval($result)<=0)
			$success ['success'] = 0;
		return $success;
	}
	
	public function postToArray() {
		$s = parent::postToArray ();
		global $user;
		if(isset($s['no_timeout']) && (!$user || !$user->isAdministrator())){
			unset($s['no_timeout']);
		}
		if (isset ( $_POST ['id'] ) && isset ( $_POST ['command'] ) && $_POST ['command'] == 'save') {
			if ($_POST ['id'] == '0' || $_POST ['id'] == '') {
				global $wpdb;
				$this->generated_password = PasswordSecurity::generateTemporaryPassword();
				$s ['password'] = PasswordSecurity::hashForDatabase($wpdb,$this->generated_password);
			} else if ($_POST ['id'] != '0' && $_POST ['id'] != '') {
				if (isset ( $s ["username"] ))
					unset ( $s ["username"] );
				if (isset ( $s ["realname"] ))
					unset ( $s ["realname"] );
			}
		}
		return $s;
	}
}
?>
