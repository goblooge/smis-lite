<?php
class Hidden extends HTML{
    protected $empty;
    protected $typical;
    protected $model;
    public function setEmpty($empty){
        $this->empty=$empty;
    }
    
    public function setTypical($typical){
        $this->typical=$typical;
    }
    
    public function setModel($model){
        $this->model=$model;
    }
    public function __construct($id, $name, $value){
        parent::__construct($id, $name, $value);
    }
    
    public function getHtml(){
        $content="<input dv=\"".htmlspecialchars($this->value, ENT_QUOTES)."\" ".$this->getDisabled()." empty='".$this->empty."' typical='".$this->typical."' type='hidden' onkeyup=\"".$this->action."\" ".$this->getAtribute()." class='".$this->class." ".$this->input_class."' id=\"".$this->id."\" name='".$this->name."' value=\"".htmlspecialchars($this->value, ENT_QUOTES)."\" />";
        return $content;
    }
}