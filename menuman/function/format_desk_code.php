<?php

function format_desk_code($desk_number){
    $num = intval($desk_number);
    if($num < 0){
        $num = 0;
    }
    return "D".str_pad($num,3,"0",STR_PAD_LEFT);
}
