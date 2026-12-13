<?php 
global $db;
require_once "smis-base/class/MasterTemplate.php";
require_once "smis-administrator/class/responder/DirectAccessResponder.php";
require_once "smis-administrator/class/table/DirectAccessTable.php";

$header      = array("No.","Name","Icon","Provider","Service","Return","Autonomous","Default","Secret","Admin","Disabled","Module","VPath");
$master      = new MasterTemplate($db,"smis_adm_directory","smis-administrator","direct");

$dma = new DirectAccessTable($header,"Direct Access Management");
$dma->setName("direct");

$dbresponder = new DirectAccessResponder($master->getDBtable(),$dma,$master->getAdapter());
$master ->setUITable($dma);
$provider = new OptionBuilder();
$provider->addSingle("",1);
if($dbresponder->isPreload()){
    $list = getListActivePlugins(false);
    foreach($list as $plg){
        if(file_exists($plg."/direct")){
            $file_list = getAllFileInDir($plg."/direct",false,true);
            foreach($file_list as $f){
                $provider->addSingle($plg."/direct/".$f);
            }
        }
    }
}


$master ->setDBResponder($dbresponder);
$master ->getUItable()
        ->setHelpButtonEnabled(true,"smis-administrator","direct_access")
        ->setPrintButtonEnable(false)
        ->setReloadButtonEnable(false)
        ->setDetailButtonEnable(true)
        ->addModal("id","hidden","","")
        ->addModal("","label","Access Rule","<div style='line-height:1.7; color:#555;'>Use this form to describe who can use the direct service.<br><strong>Service Return</strong>: use <code>html</code>, <code>json</code>, or <code>api</code>.<br><strong>Patron Name</strong>: fill patron names separated by comma, for example <code>Staff Sekolah,Bendahara</code>.<br><strong>Admin Only</strong>: if checked, non-administrator users will never see/use this direct even if patron matches.<br><strong>Disabled</strong>: admin-only switch. When checked, this service is treated as unavailable and cannot be forced back on by plugin registration.<br><strong>Page + Action</strong>: used as fallback permission check through <code>\$user-&gt;isAuthorize(page, action)</code> when patron does not match.</div>")
        ->addModal("provider","select2","Provider",$provider->getContent())
        ->addModal("service","text","Service","")
        ->addModal("password","text","Password","")
        ->addModal("autonomous","text","Autonomous","")
        ->addModal("df","checkbox","Default Direct","")
        ->addModal("is_secret","checkbox","Private / Require Login","")
        ->addModal("is_disable","checkbox","Disabled","")
        ->addModal("service_return","text","Service Return","")
        ->addModal("is_administrator","checkbox","Admin Only","")
        ->addModal("patron_name","text","Patron Name","")
        ->addModal("x_page","text","Page","")
        ->addModal("x_action","text","Action","")
        ->addModal("x_icon","text","Icon","")
        ->addModal("x_name","text","Name","")
        ->addModal("x_description","textarea","Description","")
        ->addModal("vpath","text","Virtual Path","")
        ->setHeader($header);
$master ->getAdapter()
        ->add("Name","x_name")
        ->add("Icon","x_icon")
        ->add("Provider","provider")
        ->add("Service","service","")
        ->add("Return","service_return","")
        ->add("Default","df","trivial_1_<i class='fa fa-check'></i>_")
        ->add("Secret","is_secret","trivial_1_<i class='fa fa-lock'></i>_Public")
        ->add("Admin","is_administrator","trivial_1_<i class='fa fa-user-shield'></i>_")
        ->add("Disabled","is_disable","trivial_1_<span class='badge badge-important'>Disabled</span>_<span class='badge badge-success'>Enabled</span>")
        ->add("Autonomous","autonomous","")
        ->add("Module","module")
        ->add("VPath","vpath")
        ->setUseNumber(true,"No.","back.");
$master->setModalTitle("Directory");
$master->setWssEnabled(true);
//$master->setSelect2Enable(true);
$master->addResource("css","smis-adminstrator/resource/css/direct.css");
$master->initialize();
