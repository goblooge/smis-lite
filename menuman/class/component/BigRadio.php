<?php 

class BigRadio extends Select{

    public $radiolist = array();
    public $target = "";
    public $icon_position = false;

    public static $ICON_POSITION_LEFT = true;
    public static $ICON_POSITION_RIGHT = false;
    

    public function setIconPosition($position){
        $this->icon_position = $position;
        return $this;
    }
    
    public function addRadio($name,$icon,$value,$desc=null){
        $one = array(
            "name"=>$name,
            "icon"=>$icon,
            "value"=>$value,
            "desc"=>$desc
        );
        $this->radiolist[] = $one;
        return $this;
    }

    public function getHtml(){
        $this->addClass('hide');
        $select = parent::getHtml();

        $result = '<div class="purpose-radios-wrapper">';
        foreach($this->radiolist as $x){
            $result .= '<div class="purpose-radio" data-target="#'.$this->getID().'" onclick="radiogrupclick(this)" data-value="'.$x['value'].'" >';
                //$result .= '<input type="radio" name="purpose" class="radio-'.$this->getID().' purpose-radio-input" data-target="#'.$this->getID().'" onclick="radiogrupclick(this)" value="'.$x['value'].'">';
                $result .= '<label for="current-phone" class="image purpose-radio-label">';
                        if($this->icon_position==self::$ICON_POSITION_RIGHT){
                            $result .= '<span class="label-text tcenter isright">'.$x['name'].'</span>';
                        }
                        if($x['icon']!=null){
                            $result .= '<span class="label-icon">';
                                if(trim($x['icon'])!="" && file_exists("smis-upload/".$x['icon'])){
                                    $result .= '<img src="smis-upload/'.$x['icon'].'" >';
                                }else if(file_exists($x['icon']) ){
                                    $result .= '<img src="'.$x['icon'].'" >';
                                }else{
                                    $result .= '<img src="gizmo/resource/image/nomage.png" >';
                                }
                            $result .= '</span>';
                        }
                        if($this->icon_position==self::$ICON_POSITION_LEFT){
                            $result .= '<span class="label-text tcenter  isleft">'.$x['name'].'</span>';
                        }
                        if($x['desc']!=null){
                            $result .= '<span class="label-text tcenter">'.$x['desc'].'</span>';
                        }
                    $result .= '</label>';
            $result .= '</div>';
        }
        $result .= '</div>';
        
        return $select.$result;
    }


}