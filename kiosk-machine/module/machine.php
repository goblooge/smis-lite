<?php
global $db;
global $user;
require_once "smis-base/class/MasterTemplate.php";
require_once "kiosk-machine/class/responder/MachineResponder.php";

$master = new MasterTemplate($db,"kiosk_machine","kiosk-machine","machine");
$responder = new MachineResponder($master->getDBTable(),$master->getUITable(),$master->getAdapter());
$master->setDBResponder($responder);
$uitable  = $master ->getUITable();
$uitable  ->setHeader(array ('No.','Name',"Status","Today","Yesterday","Week","Month","Year","Cash Box","Currency"));
$uitable  ->setTitle("Kiosk Machine Management");
$uitable  ->setDefaultLimitNumber(10);
$uitable  ->setPrintButtonEnable(false);
$uitable  ->setReloadButtonEnable(false);
$uitable  ->setRowAction("detail");
$uitable  ->setForceToNonPhone(true);
 
$master->getDBResponder()->addDetail("IP","ip","");
$master->getDBResponder()->addDetail("Owner","owner","");
$master->getDBResponder()->addDetail("Code","code","");
$master->getDBResponder()->addDetail("Delay(s)","second_delay","back second");
$master->getDBResponder()->addDetail("Last Money Inserted","last_money_inserted","date d M Y h:i A");
$master->getDBResponder()->addDetail("Last Detected","last_synch","date d M Y h:i A");
$master->getDBResponder()->addDetail("Currency","machine_currency");
$master->getDBResponder()->addDetail ( "Last Cleared", "last_clear","date d M Y h:i A" );

$master->getDBResponder()->setDetailTitle("Machine Detail");

//$uitable->addContentButtonItem("","","Command","commander","btn-primary","","fa fa-terminal");
$uitable->setMaxContentButton(1,"Action");

$type = new OptionBuilder();
$type->addSingle("Bill Acceptor");
$type->addSingle("Coin Acceptor");
$type->addSingle("Bill & Coin Acceptor");
$type->addSingle("Smart Payout");

$rev = new OptionBuilder();
$rev->add("Full","full",1);
$rev->add("Half","half",1);

$b = Button::generateButton("","","QRCode","","btn-special","","fa fa-qrcode");
$uitable->addContentButton("qrcode",$b);
$b = Button::generateButton("","","URL","","btn-special","","fa fa-link");
$uitable->addContentButton("gourl",$b);
$b = Button::generateButton("","","Generate Token","","btn-success","","fa fa-key");
$uitable->addContentButton("generate_token",$b);

$uitable->addModal ( "id", "hidden", "", "" );
$uitable->addModal ( "type", "select", "Type", $type->getContent() );
$uitable->addModal ( "name", "text", "Kiosk Name", "" );
$uitable->addModal ( "email", "text", "E-Mail", "" );
$uitable->addModal ( "description", "text", "Description", "" );
$uitable->addModal ( "machine_currency", "text", "Currency", "" );
if($user->getPatron()=="Kiosk Owner"){
	$uitable->addModal ( "owner", "hidden", "", $user->getUsername() );
}else{
	$uitable->addModal ( "owner", "text", "Owner", "" );
}
$uitable->addModal ( "ip", "text", "IP", "" );
$uitable->addModal ( "code", "text", "Code", "" );
$uitable->addModal ( "second_delay", "text", "Delay(s)", "10" );
if($user->getPatron()=="Kiosk Owner"){
	$uitable->addModal ( "revenue", "hidden", "", "" );
}else{
	$uitable->addModal ( "revenue", "select", "Revenue", $rev->getContent() );
}


$uitable->addModal ( "", "label", "Off Kiosk", "" );
$uitable->addModal ( "off_start", "time", "Start", "" );
$uitable->addModal ( "off_end", "time", "End", "" );

$uitable->addModal ( "", "label", "Trigger Command", "" );
$uitable->addModal ( "activate_trigger_command", "checkbox", "Activate", "" );
$uitable->addModal ( "", "label", "External Notice", "" );
$uitable->addModal ( "channel_telegram", "text", "Telegram", "" );
$uitable->addModal ( "channel_email", "text", "Email", "" );

require_once "kiosk-machine/class/adapter/MachineAdapter.php";
$adapter = new MachineAdapter();
$adapter ->setUseNumber(true,"No.","back.")
		 ->add ( "Name", "name" )
		 ->add ( "Today", "this_day","only-money" )
		 ->add ( "Yesterday", "this_yesterday","only-money" )
		 ->add ( "Week", "this_week" ,"only-money")
		 ->add ( "Month", "this_month" ,"only-money")
		 ->add ( "Year", "this_year" ,"only-money")
		 ->add ( "Cash Box", "cash_box" ,"only-money")
		 ->add ( "Currency", "machine_currency" );

$master ->setAdapter($adapter);		 
$master ->setModalTitle("Machine");
$master ->setTimeEnable(true);

/** Extra Leson */
	$but = new Button("","","Price");
	$but->setIcon("fa fa-money-bill-alt");
	$but->setClass("btn-primary");
	$but->setIsButton(Button::$ICONIC_TEXT);
	$uitable->addContentButton("extra",$but);

	$dbtable = new DBTable($db,"kiosk_trigger");
	$dbtable->setShowAll(true);
	$dbtable->setOrder("amount ASC");

	$adapter = new SimpleAdapter();
	$adapter ->setUseNumber(true,"No.","back.");
	$adapter ->add("Amount","amount");
	$adapter ->add("Params","params");
	$adapter ->add("Invoked","invoked");

	$in = new OptionBuilder();
	$in->addSingle("Shutdown");
	$in->addSingle("Restart");
	$in->addSingle("Command",1);

	$table = new Table(array("No.","Amount","Params","Invoked"));
	$table ->setFooterVisible(false);
	$table ->setName("extra");
	$table ->addModal("id","hidden","","");
	$table ->addModal("invoked","select","Invoked",$in->getContent());
	$table ->addModal("params","text","Parameters");
	$table ->addModal("amount","text","Amount");

	$table ->setForceToNonPhone(true);
	$table ->setEditButtonEnable(true);
	$table ->setReloadButtonEnable(false);
	$table ->setPrintButtonEnable(false);
	$modal = $table->getModal()->setTitle("Price");
	$modal ->setComponentSize(Modal::$SMALL);

	$dbresponder = new DBResponder($dbtable,$table,$adapter);
	$master ->addSuperCommandResponder("extra",$dbresponder,$modal);
	$master ->addSuperCommandArray("extra", "id", "id");
	$master ->addAutoFocus("extra",true);
	$master ->addSuperCommandColumn("extra","id")
			->addSuperCommandColumn("extra","amount")
			->addSuperCommandColumn("extra","invoked")
			->addSuperCommandColumn("extra","params");
	if(isset($_POST['super_command']) && $_POST['super_command']=="extra"){
		if($dbresponder->isView()){
			$dbtable ->addCustomKriteria(" id_machine "," = '".$_POST['id_machine']."' ");
		}
	}
/**Extra */

if($user->getPatron()=="Kiosk Owner"){
	$uitable  ->setHeader(array ('No.','Name',"Status","Today","Yesterday","Week","Month","Year","Currency"));
	$master->getDBTable()->addCustomKriteria(" owner "," = '".$user->getUsername()."' ");
}

$master ->addModuleResource("js","kiosk-machine","machine.js");
$master ->initialize();

if($master->getDBResponder()->isPreload()){
	echo "
		<div id='machine_div_container' class='hide'>
			<a href='#' class='btn btn-primary' onclick='machine.back()' ><i class='fa fa-arrow-left'></i> Back</a>
			</br>
			</br>
			<div id='machine_div'></div>
		</div>";
}