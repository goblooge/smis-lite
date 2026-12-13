<?php 
    $query = "SELECT * FROM mm_owner WHERE single_mode=1 AND prop!='del' ";
    $cs = $db->get_row($query);

    global $db;
    $dbtable = new DBTable($db,"mm_item");
    //$dbtable->addCustomKriteria(" subdomain "," = '".$cs->subdomain."' ");
    //$dbtable ->addCustomKriteria(" category_id "," ='".$_POST['id']."' ");
    $dbtable ->setOrder(" category_id ASC, order_number ASC ",true);
    $dbtable ->setShowAll(true);
    $data = $dbtable ->view();

    $list = $data['data'];
    $cat = array();
    foreach($list as $x){
        $query = "SELECT * FROM mm_variant WHERE id_item=$x->id AND prop!='del' ";
        $total = $db->get_result($query);

        if(count($total)<1){
            continue;
        }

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
            if($x->out_of_stock=="1"){
                echo  "<div onClick='frontpage.out_of_stock(this)' class='out_of_stock '  data-id='".$x->id."' >Out of Stock</div>";
            }else{
                echo  "<div onClick='frontpage.out_of_stock(this)' class='out_of_stock hide'  data-id='".$x->id."' >Out of Stock</div>";
            }
        echo  "</div>";    
    }
?>