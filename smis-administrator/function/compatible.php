<?php
function compatible_test($plg,$plugins){
         $result            = "<h5>PLUGINS ".strtoupper($plg)." </h5>";
         $result           .= "<ul>";
         if(file_exists($plg."/compatible.php")){                  
                  global $compatible;
                  require_once $plg."/compatible.php";
                  foreach($compatible as $modul=>$mm){
                           $min     = $mm['min'];
                           $max     = $mm['max'];
                           if(!isset($plugins[$modul])){
                                    $result .= " => <span class='label label-inverse'> $modul Not Found Minimal Version ".$min."</span>";
                           }else{
                                    $plug    = $plugins[$modul];
                                    $version = $plug->getVersion();
                                    $result .= "";
                                    $result .= "<li>$modul (".$version.") ";
                                    if(strcmp($version,$min)<0){
                                             $result .= " => <span class='label label-warning'> $modul Update Min ".$min."</span>";
                                    }else if(strcmp($version,$max)>0){
                                             $result .= " => <span  class='label label-info'> $plg Tested with ".$version."</span>";
                                    }else{
                                             $result .= " => <span  class='label label-success'> Compatible</span> " ;
                                    }         
                           }
                           $result .= "</li>";
                  }
                  
         }else{
                  $result .= "<li>File ".$plg."/compatible.php <span class='label label-Important'>Not Found</span> Compatible Test Failed !!</li>";
         }
         $result .= "</ul>";
         $compatible = array();
         return $result;
}