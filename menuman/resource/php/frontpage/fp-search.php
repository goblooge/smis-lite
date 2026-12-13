<?php

global $db;
$dbtable = new DBTable($db,"mm_item");
$dbtable ->addCustomKriteria(" LOWER(name) "," LIKE '%".$_POST['name']."%' ");
$dbtable ->setOrder(" name ASC ",true);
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
            $style = "background: url(smis-upload/".$x->photo."); background-size: cover; ";
        } 
        echo  "<div class='$class hide item-product' data-is-single='".$x->is_single_variant."' onClick='frontpage.loadItem(this)' data-id='".$x->id."' data-subdomain='$x->subdomain' data-category='$x->category_id' style='$style'>";
            // echo  "<img src='smis-upload/".$x->photo."' />";
            echo  "<div onClick='frontpage.showImage(".$x->id.")' class='iinfo'><i class='fa fa-info-circle'></i></div>";
            echo  "<div class='image'><img src='".get_fileurl($x->photo)."' /></div>";
            echo  "<div class='iname'>".$x->name."</div>";
            echo  "<div class='description'>".$x->description."</div>";
            echo  "<div class='trapezoid'>Multiprice</div>";
            echo  "<div onClick='frontpage.out_of_stock(this)' class='out_of_stock hide'  data-id='".$x->id."' >Out of Stock</div>";
        echo  "</div>";    
    }
}
