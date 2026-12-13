<?php 
global $db;
// ob_start();


if(isset($_POST['id']) && $_POST['id']!=""  ){
    $id = $_POST['id'];
    $query = "select * from mm_item where id = $id";
    $item = $db->get_row($query); 
    $modifire = json_decode($item->modifier,true);

    $mm_v_m = new DBTable($db, "mm_variant_modifier");
    $mm_v_m->setFetchMethode(DBTable::$ARRAY_FETCH);
    $mm_v_m->setShowAll(true);
    $mm_v_m->addCustomKriteria(" id_item "," = $id ");
    $all_variant_modifire = $mm_v_m->getData();
    if($modifire){

        foreach ($all_variant_modifire as $vm) {
            if(in_array($vm['id_grup_modifier']."",$modifire)){
                
                
            }else{
                $query = "delete from mm_variant_modifier where id = '" . $vm['id'] . "' ";
                $db->query($query);
            }
        }
    }else{
        $query = "delete from mm_variant_modifier where id_item = $id ";
        $db->query($query);
    }
}
