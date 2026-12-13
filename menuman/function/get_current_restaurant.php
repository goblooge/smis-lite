<?php 

function get_current_restaurant(){
    global $db;
    $query = "SELECT * FROM mm_owner WHERE single_mode=1 AND prop!='del' ";
    $cs = $db->get_row($query);
    if($cs==null){
        return null;
    }else{
        return $cs->subdomain;
    }
}