<?php 
/**
 * for the first time a logined user
 * will be automatically redirect here
 * this is the first landing page
 * 
 * @author      : Nurul Huda
 * @copyright   : goblooge@gmail.com
 * @since       : 17 Aug 2014
 * @version     : 1.0.1
 * @license     : LGPLv2
 * */	 

echo "<html>"; 
	echo "<head>"; 
		echo "<title>".getTitle()."</title>";
		echo '<meta http-equiv="Cache-Control" content="no-store, no-cache, must-revalidate">';
		echo '<meta http-equiv="Pragma" content="no-cache">';
		echo '<meta http-equiv="Expires" content="0">';
		echo '<meta http-equiv="X-UA-Compatible" content="IE=edge">';
		echo '<meta charset="utf-8">';

		echo '<link rel="icon" type="image/png" href="'.getFavicon().'" />';
		echo '<link rel="shortcut icon" type="image/jpg" href="'.getFavicon().'"/>';
		echo '<link rel="apple-touch-icon" href="'.getFavicon().'"/>';
		if(function_exists("getSettings") && getSettings($db,"smis-jquery-custom","")=="" || true){
			echo addJS("framework/jquery/jquery-2.1.1.min.js");
		}else{
			echo addJS(getSettings($db,"smis-jquery-custom",""),false);
		}

		if(function_exists("getSettings") ){
			echo getSettings($db,"smis-head-meta","");
		}
		echo addJS("base/js/smis-base-jquery-cache-buster.js");		
		echo '<meta name="viewport" content="width=device-width, initial-scale=1.0,maximum-scale=1, user-scalable=0">';

			/**theme handler */
          	$theme = "smis-custom-default.css";
			if(function_exists("getSettings")){
				$theme = getSettings($db, "smis-color-theme", $theme);
			}
			$manifest = "";
			$pwajs 	  = "";
			$metacolor = "#FFFFFF";
            if(function_exists("getSettings") && getSettings($db,"smis-pwa-enabled","0")=="1"){
				$manifest = "manifest.json"; //no need setting always manifest.js
				$pwajs = "index.js"; //no need setting always index.js
				$metacolor = getSettings($db, "smis_autonomous_meta_color", $metacolor);
			}else{
				echo addJS("smis-base/js/smis-load-first.js",false);
			}
			if($manifest!=""){
				echo "<link rel='manifest' href='".$manifest."'>";	
			}
			echo '<meta name="theme-color" content="'.$metacolor.'">';
			echo '<meta name="msapplication-TileColor" content="'.$metacolor.'">';
			echo '<meta name="msapplication-navbutton-color" content="'.$metacolor.'">';
			echo '<meta name="apple-mobile-web-app-status-bar-style" content="'.$metacolor.'">';
			if(function_exists("addCSS")){
                global $user;
				if($user!=null && $user->getCSS()!="" && (strpos($user->getCSS(),".css")!==false || strpos($user->getCSS(),".")===false ) ){
					$theme = $user->getCSS();
				}
				
				if(strpos($theme,".css")===false){
					if(strpos($theme,"/")===false){
						/*main styles*/
						if(file_exists($theme."/styles.css")){
							$theme = $theme."/styles.css";
							//echo addCSS($theme."/styles.css",false);
						}else{
							$theme = $theme."/resource/css/styles.css";
							//echo addCSS($theme."/resource/css/styles.css",false);
						}
					}else{
						/**sub css */
						$css = $theme;
						$cx = explode("/",$css);
						$module = $cx[0];
						$subs = $cx[1];
						$theme = $module."/resource/css/styles-".$subs.".css";
						//echo addCSS(,false);
					}
				}else{
					$theme = "smis-theme/".$theme;
					//echo addCSS("smis-theme/".$theme,false);
				}
            }else {
				$theme = "smis-theme/".$theme;
				//echo "<link rel='stylesheet' type='text/css' href='smis-theme/".$theme."'>";
			}
			
			if(!file_exists($theme)){
				$theme = "smis-theme/smis-bluish.css";
			}
			echo addCSS($theme,false);

			echo addJS("base/js/smis-base-android.js");
			echo addJS("framework/jquery/jquery.maskMoney.js");
			echo addJS("framework/jquery/jquery.touchSwipe.min.js");
			echo addJS("framework/bootstrap/js/bootstrap-typeahead.js");
			echo addJS("framework/bootstrap/js/bootstrap.min.js");
			echo addJS("framework/bootstrap/js/bootbox.min.js");
			echo addJS("framework/bootstrap/js/bootstrap-slider.min.js");
			//echo addJS("framework/bootstrap/js/bootstrap-slider.js");
			echo addJS("framework/bootstrap/js/bootstrap-colorpicker.js");
			echo addJS("base/js/smis-base-ui.js");
			echo addJS("base/js/smis-base-money.js");
			echo addJS("base/js/smis-base-table.js");
			echo addJS("base/js/smis-base-format.js");
			echo addJS("base/js/smis-base-file.js");
			echo addJS("base/js/smis-base-print.js");
			echo addJS("base/js/smis-base-summernote.js");
			echo addJS("base/js/smis-base-loading.js");
			echo addJS("base/js/smis-base-smodal.js");
			echo addJS("base/js/smis-modal-watchdog.js");
			echo addJS("base/js/smis-base-tree.js");
			echo addJS("base/js/smis-base-shortcut.js");
			echo addJS("base/js/smis-base-clipboard.js");
			echo addJS("base/js/smis-index.js");
			echo addJS("base/js/smis-base-shorcut.js");
			echo addJS("base/js/smis-base-drawing.js");
			echo addJS("framework/bootstrap/js/summernote.min.js");
			echo addJS("framework/bootstrap/js/jquery.visible.min.js");

			echo addJS("framework/bootstrap/js/jquery.ui.widget.js");
			echo addJS("framework/bootstrap/js/jquery.iframe-transport.js");
			echo addJS("framework/bootstrap/js/jquery.knob.js");
			echo addJS("framework/bootstrap/js/jquery.fileupload.js");
			echo addJS("base/js/smis-md5.js");
			echo addJS("base/js/smis-console-log.js");
			//echo addJS("base/js/smis-index-home.js");
			echo addJS("base/js/smis-base-swipe.js");

			echo addCSS("framework/bootstrap/css/jquery.fileupload.css");
			echo addJS("framework/smis/js/table_action.js");
			echo addJS("framework/smis/js/child_parent.js");
			echo addJS("framework/smis/js/file_action.js");
			echo addJS("framework/smis/js/report_action.js");
			echo addJS("framework/smis/js/settings_action.js");
			echo addJS("framework/smis/js/template_engine.js");

			echo addJS ( "framework/bootstrap/js/bootstrap-datetimepicker.js" );
			echo addCSS ( "framework/bootstrap/css/bootstrap-datetimepicker.css" );
			echo addCSS ( "framework/bootstrap/css/bootstrap-slider.min.css" );
			
		
	echo "</head>";
		
	global $user;
	$css	= "";
	$img	= "";
	if($user!=null){
		$css	 = " hue-rotate(".$user->getColorSlide()."deg) ";
		$css	.= " invert(".$user->getColorInvert().") ";
		$css	.= " grayscale(".($user->getColorGrayscale()/100).") ";
		$img	 = " hue-rotate(".(360-$user->getColorSlide())."deg) ";
		$img	.= " invert(".($user->getColorInvert()).") ";
		$img	 = "<style type='text/css'>#non_printing_area img,#printing_area {-webkit-filter:".$img.";} </style>";
		if($user->getColorSlide()!=0 || $user->getColorInvert()!=0){
			echo $img;
		}
		if($user->getSliderModel()=="1"){
			echo addCSS("base/css/smis-base-slider-setup.css");
		}
    }
    $wallpaper = "";
    if(function_exists('getSettings')){
        $wallpaper = getSettings($db,"background-wallpaper","");
        if($wallpaper!=""){
            $wallpaper = ";background-image:url('smis-upload/".$wallpaper."');background-repeat:no-repeat;background-size:cover;padding:0px;";
        }    
    }

	echo '<body style="'.($css==""?"":"-webkit-filter:".$css).' '.$wallpaper.' " >';
		echo '<div id="body">';
			require_once "smis-base/php/smis-body-loader.php";
		echo "</div>";
		if($pwajs!=""){
			if(function_exists("getSettings") ){
				if(getSettings($db,"smis-pwa-enabled","0")=="1"){
					echo "<script src='".$pwajs."?verr=".getSettings($db,"smis-cache-version","1")."'></script>";
				}
			}
		}
		if(function_exists("getSettings") ){
			$hiden = new Hidden("reload-on-login","",getSettings($db,"smis-reload-on-login","0"));
			echo $hiden->getHtml();	
		}
		if(function_exists("getSettings") ){
			$custom = trim(getSettings($db,"smis-color-theme-custom","",true));
			if($custom!=""){
				if(strpos($custom,"<style>")===false){
					$custom = "<style>".$custom."</style>";
				}
				echo $custom;
			}
		}

		

	echo "</body>";
echo "</html>";
