<?php
class Password extends HTML{
    protected $typical;
    protected $placeholder;
	public function __construct($id, $name, $value){
        parent::__construct($id, $name, $value);
        $this->placeholder      = "";
        $this->typical = "password";
    }
    
    public function setPlaceHolder($text){
        if($text!=null){
            global $db;
            $this->placeholder = $this->isLanguageEnabled()?getLanguage($db,$this->placeholder):$text;
        }
        return $this;
    }

    public function setTypical($typical){
		$this->typical=$typical;
	}
	
	public function getHtml(){
		$content="<input ".($this->placeholder!=""?" placeholder = \"".htmlspecialchars($this->placeholder)."\" ":"")." style=\"".$this->style."\" dv='".$this->value."' ".$this->getDisabled()." type='password' typical='".$this->typical."' onkeyup=\"".$this->action."\" ".$this->getAtribute()." class='".$this->class."  ".$this->input_class." ' id=\"".$this->id."\" name='".$this->name."' value=\"".$this->value."\"/>";
		return $content;		
	}	
}