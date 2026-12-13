<?php 
if(function_exists('getSettings')){
    if(getSettings($db,"smis-pwa-enabled","0")=="1"){
        require_once "smis-base/php/smis-body.php";
    }else{
        echo  "<div id='ring-body'>";
            echo '<div class="lds-dual-ring">';
            echo "<link href='smis-base/css/smis-ring-loader.css' rel='stylesheet' />";
            echo '</div>';
        echo '</div>';
    }
    
}

