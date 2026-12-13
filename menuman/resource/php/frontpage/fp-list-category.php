<?php 
global $db;
$query = "SELECT * FROM mm_owner WHERE single_mode=1 AND prop!='del' ";
$cs = $db->get_row($query);
$single_mode = null;
$category = array();
if($cs!=null){
      $single_mode = $cs->subdomain;
      $category = explode(",",$cs->category);
}

$dbtable = new DBTable($db,"mm_category");
$dbtable ->setOrder(" order_number ASC ",true);
$dbtable ->setShowAll(true);
$data = $dbtable ->view();
$list = $data['data'];

foreach($list as $x){
    if(!in_array($x->id,$category)){
        continue;
    }
    $query = "SELECT * FROM mm_item WHERE category_id=$x->id AND prop!='del' ";
    $total = $db->get_result($query);

    if(count($total)<1){
        continue;
    }
    $check=false;
    foreach($total as $t){
        $query = "SELECT * FROM mm_variant WHERE id_item=$t->id AND prop!='del' ";
        $total = $db->get_result($query);

        if(count($total)>0){
            $check=true;
        }
    }
    if(!$check){
        continue;
    }
    echo  "<div class='cat cat-".$x->subdomain."' onClick='frontpage.loadCategory(this)' data-id='".$x->id."'>";
        echo  "<img src='smis-upload/".$x->photo."' />";
        echo  "<h3>".getLanguage($db,$x->name)."</h3>";
    echo  "</div>";
}