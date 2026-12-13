<?php 
function create_number($db,$subdomain){
    $query = "SELECT max(number) as total FROM mm_order where subdomain='$subdomain' AND DATE(ctime)='".date("Y-m-d")."' ";
    $number = $db->get_var($query);
    if($number==null || intval($number)==0){
        return 1;
    }else{
        return intval($number)+1;
    }
}