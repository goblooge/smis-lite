<?php
class Email extends HTML{	
	protected $empty;
	protected $other_content;
    protected $model;
    protected $placeholder;
	

	public function __construct($id, $name, $value){
		parent::__construct($id, $name, $value);
		$this->empty			= 'y';
		$this->other_content	= '';
        $this->placeholder      = "";
    }


    public function setPlaceHolder($text){
        if($text!=null){
			global $db;
            $this->placeholder = $this->isLanguageEnabled()?getLanguage($db,$text):$text;
        }
        return $this;
    }
    

	
	public function getHtml(){
		$content="<input ".($this->placeholder!=""?" placeholder = \"".htmlspecialchars($this->placeholder)."\" ":"")." style=\"".$this->style."\" dv=\"".htmlspecialchars($this->value, ENT_QUOTES)."\" ".$this->getDisabled()." empty='".$this->empty."' typical='email' type='email' onkeyup=\"".$this->action."\" ".$this->getAtribute()." class='".$this->class."  ".$this->input_class." ' id=\"".$this->id."\" name='".$this->name."' value=\"".htmlspecialchars($this->value, ENT_QUOTES)."\" />";
		return $content.$this->other_content;		
	}
	
	public function setOtherContent($other){
		$other = "<p id='".$this->id."_others' class='hide'>".$other."</p>";
		$this->other_content=$other;
	}
	
	public function setEmpty($empty){
		$this->empty=$empty;
	}
	
	
}