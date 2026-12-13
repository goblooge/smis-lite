<?php

global $db;
$dbtable = new DBTable($db,"mm_item");
$dbtable ->addCustomKriteria(" category_id "," ='".$_POST['id']."' ");
$dbtable ->setOrder(" order_number ASC ",true);
$dbtable ->setShowAll(true);
$data = $dbtable ->view();
$list = $data['data'];

if(count($list) == 0){
    echo "<h1 style='color:var(--lblue);'>No item found !!!</h1>";
}else{
    foreach($list as $x){
        $class = "";
        $style = "";
        if(false && $x->photo!="" && file_exists("smis-upload/".$x->photo)){
            $class = "wimg";
            $style = "background: url(smis-upload/".$x->photo."); background-size: cover;";
        } 
        echo  "<div class='$class' style='$style'>";
            // echo  "<img src='smis-upload/".$x->photo."' />";
            echo  "<div onClick='frontpage.showImage(".$x->id.")' class='iinfo'><i class='fa fa-info-circle'></i></div>";
            echo  "<div onClick='frontpage.loadItem(this)' data-is-single='".$x->is_single_variant."' data-id='".$x->id."' class='image'><img src='".get_fileurl($x->photo)."' /></div>";
            echo  "<div onClick='frontpage.loadItem(this)' data-is-single='".$x->is_single_variant."' data-id='".$x->id."' class='iname'>".$x->name."</div>";
            echo  "<div onClick='frontpage.loadItem(this)' data-is-single='".$x->is_single_variant."' data-id='".$x->id."' class='description'>".$x->description."</div>";
            echo  "<div onClick='frontpage.loadItem(this)' data-is-single='".$x->is_single_variant."' data-id='".$x->id."' class='trapezoid'>Multiprice</div>";
            echo  "<div onClick='frontpage.out_of_stock(this)' class='out_of_stock'  data-id='".$x->id."' >Out of Stock</div>";
        echo  "</div>";    
    }
}
