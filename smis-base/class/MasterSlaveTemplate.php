<?php 
require_once 'smis-base/class/MasterTemplate.php';

/**
 * this class used for creating UI that contains master and slave 
 * so this system will always create a child parent data
 * @since 27 Dec 2015
 * @license LGPL v3
 * @copyright Nurul Huda <goblooge@gmail.com>
 * @author goblooge
 *
 */
class MasterSlaveTemplate extends MasterTemplate{
	/* @var Form */
	protected $form;	
	/* @var Array */
	protected $view_data;
	/* @var Array */
	protected $flag;
	/* @var Array */
	protected $flag_title;
	/* @var Array */
	protected $flag_warning;
	/* @var Array */
	protected $element_between;
	/* @var bool */
	protected $flag_on_view;

	
	
	public function __construct($db,$tbl,$page=null,$action=null){
		parent::__construct($db, $tbl, $page, $action);
		$this->form=NULL;
		$this->autoreload=false;		
		$this->flag=array();
		$this->flag_title=array();
		$this->flag_warning=array();
        $this->view_data=array();
		$this->flag_on_view = false;
		$this->element_between = array();
	}

	/**
	 * set is the flag also run on view
	 * @param bool $enabled
	 * @return MasterSlaveTemplate;
	 */
	public function setFlagOnView($enabled){
		$this->flag_on_view = $enabled;
		return $this;
	}
	
	/**
	 * get the form of master template of the system
	 * return could be Null or a form
	 * @param string $renew
	 * @return Form;
	 */
	public function getForm($renew=false,$title=""){
		if($renew || $this->form==NULL){
			$this->form=$this->uitable->getModal()->getForm()->setTitle($title);
			$this->uitable->clearContent();
		}
		return $this->form;
	}

	/**
	 * @brief set The Form
	 * @param Form $form
	 * @return MasterSlaveTemplate;
	 */
	public function setForm($form){
		$this->form=$form;
		return $this;
	}
	
	/**
	 * @brief adding flag on the front if empty then it cannot proceed additional 
	 * @param string $flag is the slug string of the element that want to be mandatory
	 * @param string $title is the element that want to be mandatory
	 * @param string $warning_message is the warning message that want to be mandatory
	 */
	public function setFlag($flag,$title,$warning_message){
		$this->addFlag($flag, $title, $warning_message);
		return $this;
	}
	
	/**
	 * @brief adding flag on the front if empty then it cannot proceed additional 
	 * @param string flag is the slug string of the element that want to be mandatory
	 * @param string title is the element that want to be mandatory
	 * @param string content is the warning message that want to be mandatory
	 * @return MasterSlaveTemplate;
	 */
	public function addFlag($flag,$title,$warning_message){
		$this->flag[$flag]=$flag;
		$this->flag_title[$flag]=$title;
		$this->flag_warning[$flag]=$warning_message;	
		return $this;	
	}

	/**
	 * @brief add HTML element 
	 * @param Html $element is the slug string of the element that want to be mandatory
	 * @return MasterSlaveTemplate;
	 */
	public function addElementBetween($element){
		$this->element_between[] = $element;
		return $this;
	}
	
	
	/**
     * @brief adding data in view
     * @params $key the key name on view_data object view_data[$key]
     * @params $value the value on view_data Object view_data[$key] = $value
     * @params $type is type of value ex. jquery, smis, jquery-free, free, js
     *          jquery (default) -> $('#".$this->action."_".$value."').val();
     *          smis             -> smis_get_data('#".$this->action."_".$value."');
     *          jquery-free      -> $('#".$value."').val();
     *          free             -> '".$value."';
     *          js               -> $value
     * return $this;
     */
	public function addViewData($key,$value,$type="jquery"){
		$content="";
		if($type=="jquery") {
			$content="view_data['".$key."']=$('#".$this->action."_".$value."').val();";
		}else if($type=="smis") {
			$content="view_data['".$key."']=smis_get_data('#".$this->action."_".$value."');";
		}else if($type=="jquery-free"){
			$content="view_data['".$key."']=$('#".$value."').val();";
		}else if($type=="free"){
			$content="view_data['".$key."']='".$value."';";
		}else if($type=="js"){
			$content=$value;
		}
		$this->view_data[]=$content;
		return $this;
	}
	
	
	/**
	 * (non-PHPdoc)
	 * @see MasterTemplate::phpPreLoad()
	 */
	public function phpPreLoad(){
		echo $this->form->getHtml();
		foreach($this->element_between as $e){
			echo $e;
		}
		parent::phpPreLoad();
	} 
	/**
	 * (non-PHPdoc)
	 * @see MasterTemplate::onReady()
	 */
	public function onReady(){
		parent::onReady();
		echo $this->action.".addViewData=function(view_data){";
		foreach($this->view_data as $content){
			echo $content;
		}
		echo "return view_data;";
		echo "};";
		
		if(count($this->flag)>0){
			echo $this->action.".show_add_form=function(){";
			foreach($this->flag as $flag){
				echo "if($(\"#".$this->action."_".$flag."\").val()==\"\"){";
				echo "showWarning(\"".$this->flag_title[$flag]."\",\"".$this->flag_warning[$flag]."\");";
				echo "return;";
				echo "}";
			}
			echo "this.clear();";
			echo "this.show_form();";
			echo "};";

			if($this->flag_on_view){
				echo $this->action.".beforeview=function(){";
				foreach($this->flag as $flag){
					echo "if($(\"#".$this->action."_".$flag."\").val()==\"\"){";
					echo "showWarning(\"".$this->flag_title[$flag]."\",\"".$this->flag_warning[$flag]."\");";
					echo "return falase;";
					echo "}";
				}
				echo "return true";
				echo "};";
			}
		}

		
	}
	
	
}

?>