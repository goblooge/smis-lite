<?php 
global $db;
$query = "SELECT * FROM mm_owner WHERE single_mode=1 AND prop!='del' ";
$cs = $db->get_row($query);
$single_mode = null;
$owner_modifier = array();
if($cs!=null){
      $single_mode = $cs->subdomain;
      $owner_modifier = explode(",",$cs->modifier,true);
}

$pupload = $base."/smis-upload/";
$krbase = $base."/menuman/resource/sound/";

 /**owner data voice */
 $kres = new DBTable($db,"mm_owner");
 if($single_mode!=null && $single_mode!=""){
       $kres->addCustomKriteria("subdomain"," ='$single_mode' "); 
 }
 $kres->setShowAll(true);
 $kr = $kres->getData();
 foreach($kr as $k){
       $sub = $k->subdomain;
       $voice = $k->welcome_voice;
       if(trim($voice)=="" || !is_file_exist($voice)){
             continue;
       }
       if(strpos($voice,".wav")!=false){
             echo '<audio preload="auto" id="welcome-'.$sub.'"><source src="'.get_fileurl($voice).'" type="audio/wav"></audio>';
       }else{
             echo '<audio preload="auto" id="welcome-'.$sub.'"><source src="'.get_fileurl($voice).'" type="audio/ogg"></audio>';
       }            
 }

 /**modifier group data voice */
 $kmod = new DBTable($db,"mm_modifier_group");
 $kmod->setShowAll(true);
 $km = $kmod->getData();
 foreach($km as $m){
       //if(!in_array($m->id,$owner_modifier)){
       //      continue;
       //}
       $voice = $m->mod_voice;
       if(trim($voice)=="" || !is_file_exist($voice)){
             continue;
       }
       if(strpos($voice,".wav")!=false){
             echo '<audio preload="auto" id="vmod-'.$m->id.'"><source src="'.get_fileurl($voice).'" type="audio/wav"></audio>';
       }else{
             echo '<audio preload="auto" id="vmod-'.$m->id.'"><source src="'.get_fileurl($voice).'" type="audio/ogg"></audio>';
       }            
 }

 /**variant data voice */
 $kitem = new DBTable($db,"mm_item");
 if($single_mode!=null && $single_mode!=""){
       $kres->addCustomKriteria("subdomain"," ='$single_mode' "); 
 }
 $kitem->setShowAll(true);
 $kitem = $kitem->getData();
 foreach($kitem as $i){
       $voice = $i->variant_voice;
       if(trim($voice)=="" || !is_file_exist($voice)){
             continue;
       }
       if(strpos($voice,".wav")!=false){
             echo '<audio preload="auto" id="vvar-'.$i->id.'"><source src="'.get_fileurl($voice).'" type="audio/wav"></audio>';
       }else{
             echo '<audio preload="auto" id="vvar-'.$i->id.'"><source src="'.get_fileurl($voice).'" type="audio/ogg"></audio>';
       }    
 }
