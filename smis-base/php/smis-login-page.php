<?php 
	global $db;
	global $wpdb;
	if(isset($_POST['command']) && $_POST['command']=="do-reset-password"){
		require_once 'smis-base/php/smis-function.php';
		require_once 'smis-base/php/smis-init-variable.php';
		$response = ResponsePackage::getInstance();
		$pass = $_POST['pass'];
		$token = $_POST['token'];
		
		if(function_exists('smis_is_strong_password') && !smis_is_strong_password($pass)){
			$response->setAlert(true,"Weak Password","Password must be at least 8 characters long and contain uppercase, lowercase, numbers, and symbols.",Alert::$DANGER);
			$response->echoJSON();
			return;
		}

		require_once "smis-base/class/UserManager.php";
		$um  = UserManager::getInstance($db);
		$reset = $um->resetPasswordByToken($token,$pass);
		if($reset){
			$response->setAlert(true,"Success","Password successfully reset, please proceed to the Login Page.",Alert::$SUCCESS);
		}else{
			$response->setAlert(true,"Failed","Your password reset link may have expired or is invalid. Please request a new one.",Alert::$DANGER);
		}
		$response->echoJSON();
		return;
	}

	if(isset($_POST['command']) && $_POST['command']=="is_login"){
		$response = ResponsePackage::getInstance();
		if(is_authorize(is_realtime())){
			$response->setContent(1);
		}else{
			$response->setContent(0);
		}
		echo $response->getJSON();
		return;
	}

	if(isset($_POST['command']) && $_POST['command']=="reset-password"){
		
		require_once 'smis-base/php/smis-function.php';
		require_once 'smis-base/php/smis-init-variable.php';
		
		$response = ResponsePackage::getInstance();
		$mail = isset($_POST['mail']) ? trim($_POST['mail']) : '';
		require_once "smis-base/class/UserManager.php";
		$um  = UserManager::getInstance($db);
		$reset = $um->getUserResetLink($mail);
		
		// Generic response to eliminate user enumeration (OWASP ASVS / NIST)
		$response->setAlert(true,"Password Reset","If your email address is registered in our system, a password reset link has been sent. Please check your inbox and spam folder.",Alert::$SUCCESS);
		$response->echoJSON();
		
		if($reset != null){
			/**sending mail here */
			$mailset = getSettings($db,"smis-mail-reset","");
			if($mailset==""){
				$mailset = "smis-administrator";
			}
			$_POST['reset_link'] = $reset['link'];
			$_POST['reset_name'] = $reset['name'];
			ob_start();
			require_once $mailset."/mail-reset.php";
			$mailcontent = ob_get_clean();
			
			ob_start();
			require_once "smis-tools/function/send_mail.php";
			send_mail($mail,"Password Reset" ,"-",$mailcontent);
			$result = ob_get_clean();
		}
		return;
	}


	/*this is used for preparing instalation for smis */
	if(isset($_POST['username']) && isset($_POST['password']) || isset($_POST['pin']) ){
		require_once "smis-base/class/LoginThrottler.php";

		$username=isset($_POST['username'])?$_POST['username']:"";
        $password=isset($_POST['password'])?$_POST['password']:"";
        $pin=isset($_POST['pin'])?$_POST['pin']:"";

		$target_key = $pin !== "" ? ("pin:" . $pin) : $username;

		// 1. Check account / target lockout
		$lockout = LoginThrottler::checkLockout($wpdb, $target_key, $db);
		if($lockout['locked']){
			$mins = max(1, ceil($lockout['remaining_seconds'] / 60));
			$response=ResponsePackage::getInstance();
			$response->setAlertVisible(true);
			$response->setAlertContent("Account Locked","Too many failed login attempts. Please try again in {$mins} minute(s).",ResponsePackage::$TIPE_DANGER);
			$response->setContent("fail");
			echo json_encode($response->getPackage());
			return;
		}

		// 2. Check captcha lockout when captcha is active
		$is_captcha_active = (getSettings($db, "smis-captcha-login-enabled", "0") == "1");
		if($is_captcha_active){
			$captcha_lock = LoginThrottler::checkCaptchaLockout($wpdb, $target_key, $db);
			if($captcha_lock['locked']){
				$mins = max(1, ceil($captcha_lock['remaining_seconds'] / 60));
				$response=ResponsePackage::getInstance();
				$response->setAlertVisible(true);
				$response->setAlertContent("Captcha Locked","Too many failed captcha attempts. Please try again in {$mins} minute(s).",ResponsePackage::$TIPE_DANGER);
				$response->setContent("fail");
				echo json_encode($response->getPackage());
				return;
			}
		}

		// 3. Apply progressive delay
		LoginThrottler::applyProgressiveDelay($wpdb, $target_key, $db);

		// 4. Captcha check (enforced whenever captcha is enabled in system settings)
		if($is_captcha_active){
			if(!issetSession('captcha') || !isset($_POST['captcha']) || getSession('captcha')!=$_POST['captcha']){
				$captcha_fail = LoginThrottler::recordCaptchaFailure($wpdb, $target_key, $db);
				$response=ResponsePackage::getInstance();
				$response->setAlertVisible(true);
				if(!empty($captcha_fail['locked'])){
					$cap_mins = intval($captcha_fail['lock_minutes']);
					$response->setAlertContent("Captcha Locked","Too many failed captcha attempts. Please try again in {$cap_mins} minute(s).",ResponsePackage::$TIPE_DANGER);
				}else{
					$response->setAlertContent("Captcha Error","Captcha was incorrect, please try again.",ResponsePackage::$TIPE_DANGER);
				}
				$response->setContent("fail");
				require_once "smis-base/class/Captcha.php";
				$captcha = Captcha::create();
				$response->updateElementHTML(".captcha_container",null,$captcha['image']);
				setSession('captcha',$captcha['code']);
				echo json_encode($response->getPackage());
				return;
			}
			LoginThrottler::recordCaptchaSuccess($wpdb, $target_key);
		}

        $user_row = null;
        if($pin==""){
			$user_row = User::authenticateCredentials($username,$password);
        }else{
            $pin_escaped = $wpdb->escapeString($pin);
            $query="SELECT * FROM smis_adm_user WHERE pin='$pin_escaped' AND DATE(last_login_time)=CURDATE() AND prop!='del'";
            $user_row=$wpdb->get_row($query); 
        }
	
		if($user_row==null ){            
            // Record failure in throttler
            $fail_info = LoginThrottler::recordFailure($wpdb, $target_key, $db);

            $raw_ip = getClientIP();
            $ipaddress = filter_var($raw_ip, FILTER_VALIDATE_IP) ? $raw_ip : '0.0.0.0';
            $ipaddress = $wpdb->escapeString($ipaddress);

            $uname = isset($_POST['username'])?$_POST['username']:(isset($_POST['pin'])?$_POST['pin']:"");
            $uname = $wpdb->escapeString($uname);
            $upass = "[redacted]";

            $ctime    = date("Y-m-d H:i:s");
            $query = "INSERT INTO smis_adm_login (`uname`,`upass`,`ipaddress`,`ctime`) VALUES ('$uname','$upass','$ipaddress','$ctime') ;";
            $wpdb->query($query);
             
			//login fail
			require_once("smis-base/functions/smis-libs-function-base.php");
			$response=ResponsePackage::getInstance();
			$response->setAlertVisible(true);
			if(!empty($fail_info['locked'])){
				$lock_mins = intval($fail_info['lock_minutes']);
				$response->setAlertContent("Account Locked","Too many failed login attempts. Please try again in {$lock_mins} minute(s).",ResponsePackage::$TIPE_DANGER);
			}else{
				$response->setAlertContent(getSettings($db,"smis-alert-onlogin-fail-title","Login Failed"),getSettings($db,"smis-alert-onlogin-fail-content","please contact the administrator"),ResponsePackage::$TIPE_INFO);
			}
			$response->setContent("fail");

			if($is_captcha_active && getSession('captcha')){
				/**renew captcha */
				require_once "smis-base/class/Captcha.php";
				$captcha = Captcha::create();
				$response->updateElementHTML(".captcha_container",null,$captcha['image']);
				setSession('captcha',$captcha['code']);
			}else if(!$is_captcha_active && issetSession('captcha')){
				unsetSession('captcha');
			}

			echo json_encode($response->getPackage());
		}else{
			if($user_row->revoke_access=="1"){
				$response=ResponsePackage::getInstance();
				$response->setAlertVisible(true);
				$response->setAlertContent("Access Revoke","unfortunately your access has been revoked",ResponsePackage::$TIPE_DANGER);
				$response->setContent("fail");
				echo json_encode($response->getPackage());	
			}else{
				// Record successful login in throttler
				LoginThrottler::recordSuccess($wpdb, $target_key);

				//login success
				$user = new User();
				$user->loadUser($user_row->id);
				$user->login(isset($_POST['udecide'])?$_POST['udecide']*1:0);
				
				$response=ResponsePackage::getInstance();
				$response->setAlertVisible(true);
				$response->setAlertContent("Login Success","success",ResponsePackage::$TIPE_INFO);
				$response->setContent("success");
				$response->setStatus("ok");
				echo json_encode($response->getPackage());			
			}
		}
		return;
	
	}	

	require_once 'smis-base/functions/smis-libs-function-base.php';
	$captcha = null;
	if(getSettings($db,"smis-captcha-login-enabled","0")=="1"){
		require_once "smis-base/class/Captcha.php";
		$captcha = Captcha::create();
	}

	
	$name  = getSettings($db, "smis_autonomous_title", "");
	$fpage = getSettings($db,"smis-frontpage-enabled","0");
	$udecide = getSettings($db,"smis-login-remember-user-decide","0")=="1";
	
	$modal=new Modal("smis-login","",$name);
	$modal->setAlwaysShow(true);
	$logo=getLogo();
	$modal->addHTML("
			<style>
				#smis-login-top {
					display:flex;
					align-items:center;
					justify-content:flex-start;
					gap:18px;
					flex-wrap:nowrap;
				}
				#smis_logo {
					flex:0 0 150px;
					text-align:center;
				}
				#smis_logo img {
					max-width:150px;
					width:100%;
					height:auto;
				}
				#smis-login-regular {
					flex:1 1 auto;
					min-width:0;
					max-width:320px;
				}
				#smis-login-regular .captcha_container {
					display:block;
					width:100%;
					margin:10px 0 8px;
					line-height:0;
					overflow:hidden;
				}
				#smis-login-regular .captcha_container img {
					display:block;
					width:100%;
					max-width:100%;
					height:auto;
				}
				#smis-login-regular #captcha {
					display:block;
					width:100%;
					box-sizing:border-box;
					margin-top:0;
				}
					#smis-fast-login-side {
						flex:0 0 300px;
						width:300px;
						max-width:300px;
					display:none;
					margin:0;
					padding:0;
					background:transparent;
					border:0;
						overflow:hidden;
					}
					#smis-fast-login-mode-choice {
						padding-top:10px;
						text-align:center;
						display:flex;
						flex-direction:column;
						align-items:stretch;
						gap:8px;
					}
					#smis-fast-login-mode-choice .btn {
						margin-right:0;
						margin-bottom:0;
						width:100%;
						box-sizing:border-box;
					}
					#smis-fast-login-scan-area video {
						width:100%;
						height:auto;
						background:#000;
						border:1px solid #ddd;
					}
					#smis-fast-login-side label {
					display:block;
					font-weight:bold;
					margin-bottom:2px;
					font-size:11px;
					line-height:1.2;
				}
				#smis-fast-login-side input {
					width:100%;
					box-sizing:border-box;
					font-size:11px;
					padding:4px 6px;
					height:28px;
				}
				#smis-fast-login-side .smis-fast-login-qr-wrap {
					text-align:center;
					margin-bottom:10px;
				}
					#smis-fast-login-side .smis-fast-login-qr-wrap img {
						max-width:260px;
						width:260px;
						height:auto;
						border:1px solid #ddd;
						padding:8px;
						background:#fff;
					}
					#smis-fast-login-hidden-meta {
						display:none;
					}
					#smis-fast-login-scan-actions {
						margin-top:8px;
						display:flex;
						justify-content:flex-end;
						gap:6px;
					}
					#smis-login-top.fast-login-mode {
						display:flex;
						align-items:flex-start;
						justify-content:flex-start;
					}
					#smis-login-top.fast-login-mode #smis-fast-login-side {
						display:block;
					}
					#smis-login-top.fast-login-mode #smis-login-regular {
						display:none;
					}
					#smis-fast-login-status {
						margin-top:6px;
						margin-bottom:0;
						padding:6px 8px;
						font-size:18px;
						text-align:center;
						background:transparent;
						border:0;
						color:#3c763d;
						box-shadow:none;
					}
					@media (max-width: 767px) {
						#smis-login-top {
							display:block;
						}
						#smis_logo {
							margin:0 auto 12px;
							flex:none;
						}
						#smis-login-regular .div-check {
							display:flex;
							align-items:center;
							justify-content:flex-start;
							float:none;
							width:100%;
							margin:10px 0 0;
						}
						#smis-login-regular #udecide {
							flex:0 0 16px;
							width:16px !important;
							height:16px !important;
							min-height:0 !important;
							margin:0 8px 0 0 !important;
						}
						#smis-login-regular .div-check .checkbox_text {
							float:none;
							width:auto;
							line-height:16px;
							white-space:nowrap;
						}
						#smis-fast-login-side {
							width:auto;
							max-width:none;
							margin-top:12px;
						}
						#smis-login-top.fast-login-mode {
							display:block;
							text-align:center;
						}
						#smis-login-top.fast-login-mode #smis-fast-login-side {
							margin:12px auto 0;
						}
					}
			</style>
		<div id='smis-login-top'>
			<div id='smis_logo'><img src='".$logo."'></div>
			<div id='smis-login-regular'>
	","before");

    $tuser=new Text("","","");
	$tuser->addClass("confuse confuse-username");
	$tuser->addAtribute("placeholder","username");
	$tuser->addAtribute("cata-confuse","username");
    if($fpage!="1"){
        $tuser->addAtribute("autofocus");
    }
	$pass = new Password("","","");
	$pass->addClass("confuse confuse-password");
	$pass->addAtribute("placeholder","password");
	$pass->addAtribute("data-confuse","password");
	
	$tmail=new Text("mail-login","mail-login","");
	$tmail->addAtribute("placeholder","E-Mail");
	
    $modal->addElement("",$tuser);
	$modal->addElement("",$pass);
	$modal->addElement("",$tmail);
	
	unsetSession('captcha');

	if($captcha!=null){
		$modal->addElement("",new HTML("captcha_container","",$captcha['image']));
		$capt = new Text("captcha","captcha","");
		$capt->addAtribute("placeholder","Captcha");
		$modal->addElement("",$capt);
		setSession('captcha',$captcha['code']);
	}
	if($udecide){
		$modal->addElement("",new CheckBox("udecide","Remember Me ",""));
	}else{
		$modal->addElement("",new Hidden("udecide","udecide","0"));
	}
		$modal->addHTML("</div>
			<div id='smis-fast-login-side'>
				<div id='smis-fast-login-mode-choice'>
					<button type='button' class='btn btn-primary btn-sm' onclick='fast_login_generate()'><i class='fa fa-qrcode'></i> Show</button>
					<button type='button' class='btn btn-info btn-sm' onclick='fast_login_scan_mode()'><i class='fa fa-camera'></i> Scan</button>
				</div>
				<div id='smis-fast-login-loading' style='display:none;'>Preparing QR...</div>
				<div id='smis-fast-login-content' style='display:none;'>
					<div class='smis-fast-login-qr-wrap'>
						<img id='smis-fast-login-qr' src='' alt='Fast Login QR'>
					</div>
					<div id='smis-fast-login-hidden-meta'>
						<input type='text' id='smis-fast-login-link' readonly onclick='this.select()'>
						<input type='text' id='smis-fast-login-challenge' readonly onclick='this.select()'>
					</div>
					<div id='smis-fast-login-status' class='alert alert-info'><i class='fa fa-sync-alt fa-spin'></i></div>
				</div>
				<div id='smis-fast-login-scan-area' style='display:none;'>
					<div id='smis-fast-login-scan-loading' class='alert alert-info' style='margin-bottom:8px;'>Open your camera and point it to the QR displayed by the mobile app.</div>
					<video id='smis-fast-login-video' autoplay playsinline muted></video>
					<div style='margin-top:8px;'>
						<input type='text' id='smis-fast-login-scan-input' placeholder='Paste challenge or scan URL manually' onclick='this.select()'>
					</div>
					<div id='smis-fast-login-scan-actions'>
						<button type='button' class='btn btn-primary btn-sm' onclick='fast_login_submit_scan()'><i class='fa fa-sign-in-alt'></i> Login</button>
					</div>
				</div>
			</div>
		</div>","after");
	
	
	if($fpage=="1"){
		$front_button = new Button("front-page-button", "", " Frontpage");
		$front_button->setIcon("fa fa-desktop");
		$front_button->addClass("btn btn-primary btn-left");
		$front_button->setAction("frontpage_switch()");
		$front_button->setIsButton(Button::$ICONIC_TEXT);
		$modal->addFooter($front_button);
    }

    
    if(getSettings($db,"smis-frontpage-reset","0")=="1"){
        $front_button = new Button("mail-forgot-btn", "", " Forgot Password");
		$front_button->setIcon("fa fa-question-circle");
		$front_button->addClass("btn  btn-left");
		$front_button->setAction("forgot_password(true)");
		$front_button->setIsButton(Button::$ICONIC_TEXT);
		$modal->addFooter($front_button);

		$front_button = new Button("mail-back-btn", "", " Back");
		$front_button->setIcon("fa fa-arrow-left");
		$front_button->addClass("btn  btn-left");
		$front_button->setAction("forgot_password(false)");
		$front_button->setIsButton(Button::$ICONIC_TEXT);
		$modal->addFooter($front_button);

		$resetln=new Button("reset-buttons", "", "Send Reset Link");
		$resetln->setIcon("fa fa-paper-plane");
		$resetln->addClass("btn btn-primary");
		$resetln->setAction("send_reset_link()");
		$resetln->setIsButton(Button::$ICONIC_TEXT);
		$modal->addFooter($resetln);
    }

	$log_in=new Button("login-button", "", " Login");
	$log_in->setIcon("fa fa-sign-in-alt");
	$log_in->addClass("btn btn-primary");
	$log_in->setAction("login()");
	$log_in->setIsButton(Button::$ICONIC_TEXT);
	$modal->addFooter($log_in);

	$fast_login=new Button("fast-login-button", "", " Fast Login");
	$fast_login->setIcon("fa fa-qrcode");
	$fast_login->addClass("btn btn-info");
	$fast_login->setAction("fast_login()");
	$fast_login->setIsButton(Button::$ICONIC_TEXT);
	$modal->addFooter($fast_login);

	$fast_login_back=new Button("fast-login-back-button", "", " Back");
	$fast_login_back->setIcon("fa fa-arrow-left");
	$fast_login_back->addClass("btn");
	$fast_login_back->setAction("fast_login_back()");
	$fast_login_back->setIsButton(Button::$ICONIC_TEXT);
	$modal->addFooter($fast_login_back);
	
	if(getSettings($db,"smis-multisite-enabled","0")=="1"){
		$button=new Button("multisite-button", "", "Site Map");
		$button->setIcon("fa fa-sitemap");
		$button->addClass("btn btn-inverse");
		$button->setAction("to_sitemap()");
		$button->setIsButton(Button::$ICONIC_TEXT);
		$modal->addFooter($button);
	    }
	    $res="<div id='body'>";
    
    if(getUserDevice()=="phone"){
        $modal->addHTML($log_in->getHtml(),"after");
        $modal->clearFooter();
	    }
		$res.= $modal->getHtml();
		$res.= "<input type='hidden' id='smis-fast-login-base' value='".htmlspecialchars(rtrim(get_base_url(), "/"), ENT_QUOTES, "UTF-8")."'>";
		$res.= "<input type='hidden' id='reload-on-login' value='".htmlspecialchars(getSettings($db, "smis-reload-on-login", "0"), ENT_QUOTES, "UTF-8")."'>";

		$res.= addJS("framework/smis/js/table_action.js");
	$login_fp = getSettings($db,"smis-frontpage-login","");
	$result = "";
	if($login_fp==""){
		$res.= addCSS("base/css/smis-login-page-no-frontpage.css");
	}else{
		$res.= addCSS("base/css/smis-login-page-with-frontpage.css");
		ob_start();
		require_once $login_fp."/login-page.php";
		$result = ob_get_clean();
	}
	$res.= addJS("base/js/smis-login-page.js");
	$res.= addJS("base/js/smis-base-android.js");
	$res.="</div>";
	$res.="<div class='login-page-custom'>".$result."</div>";
	echo $res;
