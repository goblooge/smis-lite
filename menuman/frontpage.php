<?php 

global $db;
$fpx = getSettings($db,"mm-fp-select",1);
if($fpx==1){
      require_once "menuman/resource/php/frontpage/index.php";
}else{
      require_once "menuman/resource/php/frontpage2/index.php";
}