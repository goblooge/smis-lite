<?php 
global $db;
if(getSettings($db,"override_php_ini","0")=="1"){
    $max_execution_time = getSettings($db,"max_execution_time",30);
    $memory_limit = getSettings($db,"memory_limit",'16M');
    $max_post = getSettings($db,"post_max_size",'4M');
    $max_upload = getSettings($db,"upload_max_filesize",'8M');
    ini_set("max_execution_time",$max_execution_time);
    ini_set("memory_limit",$memory_limit);
    ini_set('post_max_size', $max_post);
    ini_set('upload_max_filesize', $max_upload);
}

?>