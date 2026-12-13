<?php
global $db;
global $user;

require_once "smis-administrator/class/table/PatronTable.php";

$header	 = array('No.','Name',"Predefined Module");
$uitable = new PatronTable($header ,"",NULL,true);
$access  = new Button("","","Access");
$access  ->setIsButton(Button::$ICONIC)
		 ->setIcon("fa fa-key")
		 ->setClass("btn-inverse");
$subscribeBtn = new Button("","","Event Subscribe");
$subscribeBtn->setIsButton(Button::$ICONIC)
		 ->setIcon("fa fa-bell")
		 ->setClass("btn-info");
$uitable ->addContentButton("access",$access)
		 ->addContentButton("event_subscribe",$subscribeBtn)
		 ->setName("patronize");
$uitable ->setReloadButtonEnable(false);
$uitable ->setPrintButtonEnable(false);

/* this is respond when system have to response */
if(isset($_POST['command'])){
	$array	 = array('id','name',"user_dashboard","user_home","user_navigator","st_mmode","css");
    $adapter = new SimpleAdapter();
    $adapter ->add("Name","name");
	$adapter ->add("Predefined Module","predefined_by");	
	$adapter ->add("is_predefined","is_predefined");
	
    $adapter ->setUseNumber(true,"No.","back.");
	$dbtable = new DBTable($db,"smis_adm_patron",$array);
	$dbres 	 = new DBResponder($dbtable,$uitable,$adapter);
	$data 	 = $dbres->command($_POST['command']);
	echo json_encode($data);
	return;
}

$home    = new OptionBuilder();
$home ->add("","",$chome==""?"1":"0");

$nav      = new OptionBuilder();
$nav ->add("","",$cnavigator==""?"1":"0");

$dashboard  = new OptionBuilder();
$dashboard ->add("","",$cdashboard==""?"1":"0");

$list_bg 		 = getAllFileInDir ( "smis-theme/" );
$option_css		 = new OptionBuilder();
foreach ( $list_bg as $slug ) {
	$option_css->add($slug,$slug,0,"Original");
}

$list = getListActivePlugins(false);
foreach($list as $name=>$link){
    if(file_exists($link."/home.php")){
        $home ->add($name,$link,$chome==$link?"1":"0");    
    }
    if(file_exists($link."/navigator.php")){
        $nav ->add($name,$link,$cnavigator==$link?"1":"0");    
    }
    if(file_exists($link."/dashboard.php")){
        $dashboard ->add($name,$link,$cdashboard==$link?"1":"0");    
    }

	
	if(file_exists($link."/styles.css")){
        $option_css ->add($name."-styles",$link,0,"Module");    
    }

	if(file_exists($link."/resource/css/styles.css")){
        $option_css ->add($name."-styles",$link,$current_css==$link?"1":"0","Module");    
    }

	$flist = getAllFileInDir($link."/resource/css/");
	foreach($flist as $f){
		if($f!="styles.css" && strpos($f,"styles-")!==false){
			$nm = str_replace("styles-","",$f);
			$nm = str_replace(".css","",$nm);
			$option_css ->add($name."/".$nm."-styles",$link."/".$nm,$current_css==$link."/".$nm?"1":"0","Module");
		}
	}
}



$opsi_mmode		 = new OptionBuilder();
$opsi_mmode		 ->add("Multiple Menu","multiple")
				 ->add("Single Menu","single")
				 ->add("Single Menu > 5","single_5")
				 ->add("Single Menu > 6","single_6")
				 ->add("Single Menu > 7","single_7")
				 ->add("Single Menu > 8","single_8")
				 ->add("Sidebar Menu","sidebar")
                 ->add("Bottom Menu","bottom")
                 ->add("Compact Menu","compact")
				 ->add("No Menu","nomenu");

/* This is Modal Form and used for add and edit the table */
$uitable ->addModal("id","hidden","","")
		 ->addModal("name","text","Name","")
		 ->addModal("","label","User Interface","")
         ->addModal("css","select","Theme",$option_css->getContent())
         ->addModal("user_dashboard","select","Dashboard",$dashboard->getContent())
         ->addModal("user_home","select","Home",$home->getContent())
         ->addModal("user_navigator","select","Navigator",$nav->getContent())
         ->addModal("st_mmode","select","Mode",$opsi_mmode->getContent());
$modal   = $uitable->getModal();
$modal   ->setTitle("Access Template");

echo $uitable ->getHtml();
echo $modal	  ->getHtml();
echo addJS  ("framework/smis/js/table_action.js");
echo addJS  ("administrator/resource/js/module/patronize.js?v=" . time());
//echo addCSS ("administrator/resource/css/patronize.css");