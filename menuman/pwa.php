<?php


$logo = getLogo();
$favicon = getFavicon();
$loading = getLogoLoading();
$background = getSettings($db,"background-wallpaper","");

/**manifest */
$content = file_get_contents("menuman/resource/json/manifest.json");
$version = getSettings($db,"smis-cache-version","1");
$content = str_replace("PWA_VERSION",$version,$content);
file_put_contents("manifest.json",$content);
echo "manifest.json success...\n";

/**index.js */
$pwa_index = file_get_contents("menuman/resource/js/pwa_index.js");
$newname = "sw.js";
//$pwa_index = str_replace("menuman_PWA.js",$newname,$pwa_index);
file_put_contents("index.js",$pwa_index);
echo "index.js success...\n";

/**service_worker */
$file_to_add = array();
$file_to_add[] = substr($logo,strpos($logo,"smis-upload",0));
if($favicon!=$logo) $file_to_add[] = substr($favicon,strpos($favicon,"smis-upload",0));
if($loading!=$logo) $file_to_add[] = substr($loading,strpos($loading,"smis-upload",0));


$file_to_add[] = "smis-upload/".$background;
$file_to_add[] = "smis-theme/".getSettings($db,"smis-color-theme","smis-bluish.css");
$dirscan = array(
    "smis-base/js",
    "smis-base/css",
    "smis-framework/jquery",
    "smis-framework/bootstrap/js",
    "smis-framework/bootstrap/css",
    "smis-framework/bootstrap/img",
    "smis-framework/smis/js",
    "smis-libs-out/fontawesome/css",
    "smis-libs-out/fontawesome/webfonts",
    "menuman/resource/css/",
    "menuman/resource/js",
    "menuman/resource/html"
);
foreach($dirscan as $scan){
    $list = getAllFileInDir($scan,false,true);
    foreach($list as $file){
        if($scan=="menuman/resource/js" && strpos($file,"pwa")!==false){
            continue;
        }
        $file_to_add[] = $scan."/".$file;
    }
}


$pwa_sw = file_get_contents("menuman/resource/js/pwa_service_worker.js");
$pwa_sw = str_replace('"FILE_TO_ADD"',"'".implode("',\n'",$file_to_add)."'",$pwa_sw);
$pwa_sw = str_replace("PWA_VERSION",$version,$pwa_sw);
file_put_contents($newname,$pwa_sw);
echo "service worker success as name ... $newname \n";

/**generate index.html */
echo "generating index.html \n";
$full_link 	 = "";
if(strpos(SMIS_BASE_URL, 'https')!==false){
    $full_link 	 = "https://".$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'];
}else{
    $full_link 	 = "http://".$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'];
}
$without_question_mark 	= explode("?",$full_link);
$actual_link 			= $without_question_mark[0];
echo "ACTUAL LINK -> ".$actual_link."\n";
$arrContextOptions=array(
    "ssl"=>array(
        "verify_peer"=>false,
        "verify_peer_name"=>false,
    ),
);

$_GET['smis-frontpage']=1;
unset($_GET);
unset($_COOKIE);
unset($_SESSION);
exec("php index.php index.html >> index.html");