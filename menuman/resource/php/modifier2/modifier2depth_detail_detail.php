<?php
global $db;
require_once "smis-base/class/MasterTemplate.php";
require_once "menuman/class/responder/ModifierResponder.php";
$master = new MasterTemplate($db,"mm_modifier","menuman","modifier2depth_detail_detail");
$responder = ModifierResponder::getInstance($master->getDBtable(),$master->getUItable(),$master->getAdapter());
$master->setDBresponder($responder); 

$adapter = $master->getAdapter();
$adapter ->setUseNumber(true,"No.","back.");
$adapter ->add("Name","name");
$adapter ->add("Price","price");
$adapter ->add("Photo","photo","image-single-class-dmage");

$master->getUItable()->setHeader(array("No.","Name","Photo"));
$master->getUItable()->setPrintButtonEnable(false);
$master->getUItable()->setFooterVisible(false);
$master->getUItable()->setEditButtonEnable(true);
$master->setModalTitle("Modifier");

$table = $master->getUItable();
$table ->setName("modifier2depth_detail_detail");
$table ->addModal("id","hidden","","");
$table ->addModal("name","text","Name","");
$table ->addModal("photo","file-single-image","Photo","");

$master->addRegulerData("group_id","modifier2depth_detail_edit_id",MasterTemplate::$DATA_FREE_ID_VALUE);
$master->addSaveData("group_id","modifier2depth_detail_edit_id",MasterTemplate::$DATA_FREE_ID_VALUE);
$responder->setParentID($_POST['group_id']);

$but = new Button("","","");
$but->addClass("btn btn-primary handle-modifier-detail");
$but->setIcon("fas fa-arrows-alt-v");
$but->setIsButton(Button::$ICONIC);
$master ->getUITable()->addContentButton("",$but);
$master ->getUITable()->setButtonMode(Button::$ICONIC);

$master->getDBtable()->setShowAll(true);
$master->getUITable()->setReloadButtonEnable(false);
$master->getDBtable()->setOrder("order_number ASC");
$master->addModuleResource("css","menuman","modifier2depth_detail_detail.css");
$master->initialize();
