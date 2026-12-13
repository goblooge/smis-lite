<?php 

class BigChecked extends Select{

    public $radiolist = array();
    public $target = "";
    public $wrapper_class = "";
    public $click_hide = false;
    public $icon_position = false;

    public static $ICON_POSITION_LEFT = true;
    public static $ICON_POSITION_RIGHT = false;
    

    public function setIconPosition($position){
        $this->icon_position = $position;
        return $this;
    }

    public function addCheckbox($name,$icon,$value,$desc=null,$class=""){
        $one = array(
            "name"=>$name,
            "icon"=>$icon,
            "value"=>$value,
            "desc"=>$desc,
            "class"=>$class
        );
        $this->radiolist[] = $one;
        return $this;
    }

    public function addWrapperClass($class){
        $this->wrapper_class .= "  ".$class;
    }

    public function setHideOnClick($hide){
        $this->click_hide = $hide;
        return $this;
    }

    public function getHtml(){
        $this->addClass('hide');
        $select = parent::getHtml();
        $is_multiple = $this->isMultiple()?1:0;
        $result = '<div class="purpose-checkbox-wrapper '.$this->wrapper_class.' " >';
        foreach($this->radiolist as $x){
            $result .= '<div class="checkbox radio-'.$this->getID().' purpose-checkbox-input '.$x['class'].' " data-target="#'.$this->getID().'" onclick="checkedgrupclick(this,'.($this->click_hide?1:0).','.$is_multiple.' )" data-value="'.$x['value'].'" >';
                $result .= '<input type="checkbox">';
                $result .= '<label>';
                    if($this->icon_position == self::$ICON_POSITION_RIGHT){
                        $result .= '<span class="label-text tleft">'.$x['name'];
                        if($x['desc']!=null){
                            $result .= '<div class="label-text tleft">'.$x['desc'].'</div>';
                        }
                        $result .= '</span>';
                    }
                    
                    if($x['icon']!=null){
                        $result .= '<span class="label-icon-list-'.($this->icon_position?"left":"right").'">';
                        if(trim($x['icon'])!="" && file_exists("smis-upload/".$x['icon'])){
                            $result .= '<img src="smis-upload/'.$x['icon'].'" >';
                        }else{
                            $result .= '<img src="gizmo/resource/image/nomage.png" >';
                        }
                        $result .= '</span>';
                    }

                    if($this->icon_position == self::$ICON_POSITION_LEFT){
                        $result .= '<span class="label-text tright">'.$x['name'];
                        if($x['desc']!=null){
                            $result .= '<div class="label-text tright">'.$x['desc'].'</div>';
                        }
                        $result .= '</span>';
                    }
                $result .= '</label>';
            $result .= '</div>';

        }
        $result .= '</div>';
        
        return $select.$result;
    }


}
