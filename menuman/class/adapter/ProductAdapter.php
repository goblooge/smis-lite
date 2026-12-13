<?php 
class ProductAdapter extends ArrayAdapter{
    private $is_new = false;

    public function setNew($new){
        $this->is_new = $new;
        return $this;
    }

    //$adapter->add("Name","name");
    //$adapter->add("Photo","photo","image-single-class-dmage");
    //$adapter->add("Description","description");
    //$adapter->add("Price","price","money");

    public function adapt($onerow){
        $array = array();
        $src = "";
        if($onerow->photo!=""){
            $src	= get_fileurl($onerow->photo);
        }else{
            $src	= "menuman/resource/image/default.jpg";
        }
        $array["id"] = $onerow->id;
        $array["Photo"] = "<img style='dmage' class='smis_img_style' src='".$src."' >";
        $array["Name"] = $onerow->name;
        $array["Price"] = ArrayAdapter::format("money-only",$onerow->price);
        $array["Description"] = $onerow->description;
        $array['out_of_stock'] = $onerow->out_of_stock;
        return $array;
    }


} 
