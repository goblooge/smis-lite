<?php 
require_once "menuman/class/component/BigChecked.php";
class BigCheckedQuantity extends BigChecked{

    private $is_quantity = true;

    public function setQuantityEnabled($qty){
        $this->is_quantity = $qty;
    }

    public function getHtml(){
        $this->addClass('hide');
        $select = Select::getHtml();
        $is_multiple = $this->isMultiple()?1:0;
        $result = '<div class="purpose-checkbox-wrapper '.$this->wrapper_class.' " >';
        foreach($this->radiolist as $x){
            $result .= '<div class="check-container">';
                if($x['icon']!=null && trim($x['icon'])!="" && file_exists("smis-upload/".$x['icon']) ){
                    $result .= '<span onclick="frontpage.info(this)" class="info-image" > <i class="fa fa-info-circle"></i> </span>';
                    $result .= '<div onclick="frontpage.dispose_image(this)" class="image-info hide"> <img src="smis-upload/'.$x['icon'].'" ></div>';
                }
                $result .= '<div class="checkbox-square checkbox radio-'.$this->getID().' purpose-checkbox-input '.$x['class'].' " data-target="#'.$this->getID().'" onclick="checkedgrupclick(this,'.($this->click_hide?1:0).','.$is_multiple.' )" data-value="'.$x['value'].'" >';
                    $result .= '<input type="checkbox">';
                    $result .= '<label class="square"></label>';
                    $result .= '<div class="label-name tcenter '.($this->is_quantity?"label-has-quantor":"").' ">'.$x['name'].'</div>';
                    if($x['desc']!=null){
                        $result .= '<div class="label-desc tcenter '.($this->is_quantity?"desc-has-quantor":"").' ">'.$x['desc'].'</div>';
                    }
                $result .= '</div>';
                if($this->is_quantity){
                    $result .= '<div class="quantor"><div class="qabsolute">';
                        $result .= '<div class="control" onclick="frontpage.down(this)"><i class="fa fa-minus"></i></div>';
                        $result .= '<div><input type="text" id="qty-id-'.$x['value'].'" class="qty-mod qty-id-'.$x['value'].'" value="0" readonly></div>';
                        $result .= '<div  class="control" onclick="frontpage.up(this)"><i class="fa fa-plus"></i></div>';
                    $result .= '</div></div>';
                }
            $result .= '</div>';


        }
        $result .= '</div>';
        
        return $select.$result;
    }
}
