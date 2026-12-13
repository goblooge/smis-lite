<?php
class Label extends HTML{
	public function __construct($id, $name, $value){
		parent::__construct($id, $name, $value);
	}
	
	public function getHtml($is_button=true){
		global $db;
        $value= $this->isLanguageEnabled()?getLanguage($db,$this->value):$this->value;

		$content="<label style=\"".$this->style."\" class=\"".$this->class."\" id=\"".$this->id."\">".$value."</label>";
		return $content;
	}
}