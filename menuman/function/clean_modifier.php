<?php 
function clean_modifier(Database $db){
    $query = "UPDATE mm_variant_modifier LEFT JOIN mm_modifier ON mm_variant_modifier.id_modifier = mm_modifier.id set mm_variant_modifier.prop=mm_modifier.prop where mm_modifier.prop='del' ";
    $db->query($query);
}