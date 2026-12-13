<?php
class CheckBox extends HTML{
	private $on;
    private $off;
    private $image;
    private $text;
    private $empty;
    private $is_toggle;
	
	public function __construct($id, $name, $value){
		parent::__construct($id, $name, $value);
		$this->on="on";
		$this->off="off";
        $this->text="&nbsp;";
        $this->empty="y";
        $this->is_toggle=true;
        $this->name = $name;
    }

    public function setToggle($is_toggle){
        $this->is_toggle = $is_toggle;
        return $this;
    }
    
    public function setImage($url){
        $this->image = $url;
        return $this;
    }

    public function setEmpty($empty){
		$this->empty=$empty;
	}
	
	public function getHtml(){
		$checked="";
		if(is_bool($this->value) && $this->value || $this->value=="1" || $this->value==1){
			$checked="checked='checked'";
        }
        $bg = "";
        if($this->image!=null){
            $bg = "style='background:url(\"".$this->image."\") ".$this->style." ' ";
        }else{
            $bg = "style=\" ".$this->style." \" ";
        }
        global $db;
        $name= $this->isLanguageEnabled()?getLanguage($db,$this->name):$this->name;

        $content = $this->is_toggle?"<div  class='div-check ".$this->class."' ".$bg." >":"";
            $content .= "<input empty='".$this->empty."' ".$checked." dv='".$this->value."' ".$this->getDisabled()." id='".$this->id."' data-text-label='".$this->text."'  data-on-label='".$this->on."' data-off-label='".$this->off."' data-on='primary' data-off='' type='checkbox' data-size='normal' onclick=\" ".$this->action." \"  onchange=\" ".$this->onchange." \"  ".$this->atribute."  class=' smis_switch switch-medium ".$this->class."  ".$this->input_class." ' name='".$this->name."'  /> ";
            $content .= "<div class='checkbox_text'>".$name."</div>";            
        $content .=  $this->is_toggle?"</div>":"";
		return $content;
	}
	
	public function setString($on,$off,$text="&nbsp;"){
		$this->on=$on;
		$this->off=$off;
		$this->text=$text==""?"&nbsp;":$text;
	}
}