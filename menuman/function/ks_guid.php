<?php 
function ks_guid(){
    $year = date("Y");
    $month = date("m");
    $day = date("d");
    $hhtt = date("Hi");
    if($day<10){
        $day= "0".$day;
    }
    if($month<10){
        $month= "0".$month;
    }

    $rand1 = rand(100,$year);
    $rand2 = rand(10,$month*1+$day*1);
    $rand3 = rand(10000,$hhtt);
    
    $result = "";
    if($rand1%2==0){
        $year = $year-$rand2;
        $result = $year.$rand1.$month.$rand2.$day.$rand3;
    }else{
        $year = $year+$rand2;
        $result = $rand1.$year.$month.$rand2.$rand3.$day;
    }
    return $result;
}