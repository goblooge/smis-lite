<?php

class Form{
	
	private $id;
	private $class;
	private $title;
	private $element;
	private $is_multipart;
	private $component_class;
    private $container_class;
    private $use_smis_form_class;
	private $is_lang;

    public static $SIZE_NORMAL_MEDIUM = "normal_model_medium_component";
	
	public function __construct($id,$class,$title){
		$this->id=$id;
		$this->class=$class;
		$this->title=$title;
		$this->element=array();
		$this->is_multipart=false;
        $this->component_class="";
        $this->container_class="";
        $this->use_smis_form_class=true;
		$this->is_lang=$this->isLanguageEnabled();
		
    }

    public function setUseSmisFormClass($used){
        $this->use_smis_form_class = $used;
        return $this;
    }

    public function setClass($class){
        $this->class = $class;
        return $this;
    }
    
    public function addClass($class){
        $this->class .= " ".$class;
        return $this;
    }

    public function addContainerClass($class){
        $this->container_class .= " ".$class;
        return $this;
    }

	public function setComponentClass($class){
		$this->component_class=$class;
		return $this;
	}
	
	public function setMultipart($multi){
		$this->is_multipart=$multi;
		return $this;
	}
	
	public function setTitle($title){
		$this->title=$title;
		return $this;
    }
    
    public function setID($id){
		$this->id=$id;
		return $this;
	}
	
	public function setElement($element){
		$this->element=$element;
		return $this;
	}
	
	public function getSize(){
		return count($this->element);
	}

	public function addButton($id,$name,$value,$action,$class,$attribute,$icon="fa  fa-cog"){
		$button = Button::generateButton($id,$name,$value,$action,$class,$attribute,$icon);
		$this->addElement($name,$button->getHtml());
	}
	
	public function addElement($name,$html,$class="",$shift=false){
		global $db;
        $name= $this->is_lang?getLanguage($db,$name):$name;

		$element=array();
		$element['name']=$name;
		$element['html']=$html;
		$element['class']=$class;
		if($this->element==null){
			$this->element=array();
        }
        if($shift){
            array_unshift($this->element, $element);
        }else{
            $this->element[]=$element;
        }
		return $this;
	}
	
	public function getElement(){
		return $this->element;
	}

	
	public function getHtml(){
			$multi="";
			if($this->is_multipart){
				$multi="enctype='multipart/form-data'";
			}
            $content="<div class='form-container ".$this->container_class." ' ".$multi." >
                        <div autocomplete='".date("Ymdhis")."'  autocomplete='new-password' role='form' id='".$this->id."' class='".($this->use_smis_form_class?"smis_form":"")."'>";
            //$content .= '<input autocomplete="off" name="hidden" type="text" style="display:none;">';
			global $db;
			$title = $this->isLanguageEnabled()?getLanguage($db,$this->title):$this->title;
            if($title!="") $content.="<legend>".$title."</legend>";			
				foreach($this->element as $e){		
					$elm="";
					$class="";
					if(is_object($e['html'])) {
						$elm=$e['html']->getHtml();
						$class=$e['html']->getID();
					}else $elm=$e['html'];
					
					
					if($e['name']==null) {
						$content.="<div class='  ".$this->component_class." ".$this->class." ".$class." ".$e['class']."'>".$elm." </div>";
					}else if($e['name']=="&nbsp;") {
						$content.="<div class='  ".$this->component_class." ".$this->class." ".$class." ".$e['class']."'> <label class='label-space'>".$e['name']."</label> ".$elm." </div>";
					}else {
						$content.="<div class=' ".$this->component_class." ".$this->class." ".$class." ".$e['class']."'> <label>".$e['name']."</label> ".$elm." </div>";
					}
				}
			$content.="</div></div>";
		return $content;
			
	}

	public function isLanguageEnabled(){
		if(defined("SMIS_LANGUAGE")){
			return SMIS_LANGUAGE==1;
		}
		return false;
	}
}