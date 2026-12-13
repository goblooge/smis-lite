<?php
class Img extends HTML{
	public function __construct($id, $name, $value){
		parent::__construct($id, $name, $value);
	}
	
	public function getHtml(){
		$content="<img style=\"".htmlspecialchars($this->style, ENT_QUOTES, 'UTF-8')."\" ".$this->getDisabled()." type='button' onclick=\"".htmlspecialchars($this->action, ENT_QUOTES, 'UTF-8')."\" ".$this->atribute." class='".htmlspecialchars($this->class."  ".$this->input_class, ENT_QUOTES, 'UTF-8')."' id='".htmlspecialchars($this->id, ENT_QUOTES, 'UTF-8')."' name='".htmlspecialchars($this->name, ENT_QUOTES, 'UTF-8')."' src='".htmlspecialchars($this->value, ENT_QUOTES, 'UTF-8')."'/>";
		return $content;
	}
}
