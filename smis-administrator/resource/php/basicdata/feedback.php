<?php 
require_once 'smis-base/class/MasterTemplate.php';
global $db;
global $user;
global $notification;

$feedback=new MasterTemplate($db, "smis_base_feedback", "smis-administrator", "feedback");
$feedback->setTruncateEnable(true);
$feedback->getDBtable() ->setOrder(" id DESC ");
$feedback->getDBResponder()->addColumnFixValue("tanggal_balas",date("Y-m-d H:i:s"));
$uitable=$feedback->getUItable();
$header=array("User","Time","Ask","Date Reply","Reply","All User");
$opt = new OptionBuilder();
$opt->add("Individual","0");
$opt->add("All User","1");

$o = new OptionBuilder();

$all = new DBTable($db,"smis_adm_user");
$all->setShowAll(true);
$x = $all->getData();
foreach($x as $l){
	$o->add($l->realname,$l->realname);	
}

$uitable->setHeader($header)
		->setDelButtonEnable(false)
		->setEditButtonEnable(true)
		->setPrintButtonEnable(false)
		->setAddButtonEnable(true)
		->setReloadButtonEnable(false)
		->addModal("user","select2", "User", $o->getContent(),"y",NULL,false)
		->addModal("all_user","select", "For", $opt->getContent())
		->addModal("isi_tanya","textarea", "Ask", "Announcement From Admin","y",NULL,true)
		->addModal("isi_balas","textarea", "Reply", "")
		
		->addModal("id","hidden", "", "");
$adapter=$feedback->getAdapter();
$adapter->add("Time", "tanggal_tanya","date d M Y H:i")
		->add("User", "user")
		->add("Ask","isi_tanya")
		->add("Date Reply", "tanggal_balas","date d M Y H:i")
		->add("Reply", "isi_balas")
		->add("All User","all_user", "trivial_1_<span class='badge badge-important'> <i class='fa fa-check'>Yes</i></span> _No");

if($feedback->getDBResponder()->isSave()){
	$_POST['tanggal_balas']=date("Y-m-d H:i:s");
}
$feedback->getUITable()->setCloneButtonEnable(true);
$feedback->setModalTitle("Reply Feedback");
$feedback->addDisableOnEdit("user");
$feedback->setSelect2Enable(true);
$feedback ->setModalSize(Modal::$HALF_MODEL);
$feedback ->setModalComponentSize(Modal::$MEDIUM);
$feedback ->setWssEnabled(true);
$feedback->initialize();

if($feedback->getDBResponder()->isSave()){
	if($_POST['id']==""){
		$_POST['id'] = $feedback->getDBTable()->get_inserted_id();
	}

	if($_POST['all_user']=="1"){
		$notification->addNotification("Announcement From Admin","announcement-".$_POST['id'],"Admin Make Announcement : ".$_POST['isi_balas'],"smis-tools","feedback","");
	}else{
		$notification->addNotification("Answer From Admin","answer-".$_POST['id'],"Admin Answer your Feedback : ".$_POST['isi_balas'],"smis-tools","feedback",$_POST['user']);
	}
}

?>