<?php 
$restaurant = $_GET['restaurant'];

$zip = new ZipArchive;
if ($zip->open('smis-temp/used_'.$restaurant.'.zip', ZipArchive::CREATE) === FALSE){
    echo "Zip Failed";
    return;
}


 /**category */
 $kres = new DBTable($db,"mm_category");
 $kres->setShowAll(true);
 $kr = $kres->getData();
 foreach($kr as $k){
       $photo = $k->photo;
       if(trim($photo)=="" || !is_file_exist($photo)){
             continue;
       }
       $zip->addFile("smis-upload/".$photo);
 }

 /**owner data voice */
 $kres = new DBTable($db,"mm_owner");
 $kres->addCustomKriteria("subdomain"," ='$restaurant' "); 
 $kres->setShowAll(true);
 $kr = $kres->getData();
 foreach($kr as $k){
       $voice = $k->welcome_voice;
       if(trim($voice)=="" || !is_file_exist($voice)){
             continue;
       }
       $zip->addFile("smis-upload/".$voice);
 }

 /**modifier group data voice */
 $kmod = new DBTable($db,"mm_modifier_group");
 $kmod->setShowAll(true);
 $km = $kmod->getData();
 foreach($km as $m){
       if(!in_array($m->id,$owner_modifier)){
             continue;
       }
       $voice = $m->mod_voice;
       if(trim($voice)=="" || !is_file_exist($voice)){
             continue;
       }
 }

 /**variant data voice */
 $kitem = new DBTable($db,"mm_item");
 $kres->addCustomKriteria("subdomain"," ='$restaurant' "); 
 $kitem->setShowAll(true);
 $kitem = $kitem->getData();
 foreach($kitem as $i){
       $voice = $i->variant_voice;
       if(trim($voice)=="" || !is_file_exist($voice)){
             continue;
       }
       $zip->addFile("smis-upload/".$voice);
 }

 $zip->close();
