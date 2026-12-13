<?php 
ob_start();
//removing temp dir
loadLibrary("smis-libs-function-file");
deleteFileDir("smis-temp",1);

//udpate cache version
$cache = getSettings($db,"smis-cache-version","");
if($cache==""){
    $cache = intval($cache)*1+1;
    setSettings($db,"smis-cache-version",$cache);
}else{
    $cache = $cache*1+1;
    setSettings($db,"smis-cache-version",$cache);
}

//remove pwa
unlink("index.html");
unlink("manifest.json");
unlink("sw.js");
unlink("index.js");


if(getSettings($db,"smis-pwa-enabled","0")=="0"){
    $p = ResponsePackage::getInstance();
    $p->setWarning(true,"Done..","PWA not Enabled....");
    $p->echoJSON();
    return;
}

//rebuild pwa
$module = getSettings($db,"smis-frontpage-landing","");
$f = getAllFileInDir("./",false,true);
foreach($f as $fx){
    if(endsWith($fx,".js")){
        unlink($fx);
    }
}
if(file_exists($module."/pwa.php")){
    
    require_once $module."/pwa.php";
}
ob_get_clean();

$p = ResponsePackage::getInstance();
$p->setWarning(true,"Done..","Rebuilding Success 
                            <ul>
                                <li>Removing Temporary File</li>
                                <li>Update Cache Version</li>
                                <li>Remove PWA File</li>
                                <li>Rebuild PWA File</li>
                            </ul>");
$p->echoJSON();

global $user;
$dbtaebl = new DBTable($db,"smis_adm_reloader");
$dbtaebl->insert(
    array(
        "username"=>$user->getUsername(),
        "ctime"=>date("Y-m-d H:i:s"),
        "ipaddress"=>getClientIP()
    )
);