<?php

/**
 * this class was used as based 
 * table in smis system 
 * the table will be generated 
 * and it's contains will be create 
 * as based of smis table
 * 
 * @since       : 14 Januari 2014
 * @version     : 5.0.1
 * @license     : Apache V3
 * @copyright   : goblooge@gmail.com
 * @author      : Nurul Huda
 * 
 * */
 
class Table{
	protected $id;
	protected $title;
	protected $header;
	protected $header_before;
	protected $header_after;
	protected $footer_before;
	protected $footer_after;
	protected $body_before;
	protected $body_after;
	protected $add_button_enable;
	protected $print_button_enable;
	protected $clone_button_enable;
	protected $edit_button_enable;
	protected $detail_button_enable;
	protected $sorter;
	protected $filter;

	protected $truncate_button_enable;
	protected $print_selected_button_enable;
	protected $print_element_button_enable;
	protected $print_element_preview_button_enable;
    protected $reload_button_enable;
    protected $mail_element_button_enable;
    protected $mail_button_enable;
	protected $excel_element_button_enable;
	protected $excel_button_enable;
	protected $pdf_element_button_enable;
	protected $pdf_button_enable;
	protected $clipboard_button_enable;	
	protected $help_button_enable;
	protected $help_button_page;
	protected $help_button_action;	
	protected $help_button_slug;
	protected $help_button_name;
	protected $help_button_implement;
	protected $delete_button_enable;
	protected $enabled_header_button_on_select;
	protected $header_button;
	protected $footer_button;
	protected $enabled_all_content_button;
	protected $caption;
	protected $content;
	protected $is_action;
	protected $action;
	protected $name;
	protected $class;	
	protected $modal_column;
	protected $modal_type;
	protected $modal_name;
	protected $modal_value;
	protected $modal_empty;
	protected $modal_typical;
	protected $modal_disable;
	protected $modal_option;
	protected $modal_autofocus;
    protected $modal_next_enter;
    protected $modal_place_holder;
	protected $model;
	protected $control_position;
	protected $is_activate_responsive;
	protected $width_activate_responsive;
	protected $current_data;
	protected $content_button_max;
	protected $content_button_default;	
	protected $header_button_max;
	protected $header_button_default;	
	protected $is_modal_save_button_enable;
	protected $is_fix_header;
	protected $is_upload_button_enable;
	protected $type_upload_button;
	protected $is_multi_upload_button;
	
	protected $footer_visibility;
    protected $footer_control_visibility;
    protected $show_pagination;
    protected $show_limitation;
    protected $limit_number;
    protected $force_non_phone;
    protected $bulk_delete_enabled;
	protected $content_button_custom_enable;
    
    
	protected $header_visibility;	
    protected $content_button;
    protected $content_button_unlisted;
	protected $save_button_name;
	protected $is_search_visible = true;
	public static $EDIT		= 'edit';
	public static $SELECT	= 'select';
	public static $BOTH		= 'both';
	public static $NONE		= 'none';	
	public static $CONTROL_TOP		= true;
	public static $CONTROL_BOTTOM	= false;
    protected $content_button_custom_enabled;
    protected $footer_mini = false;
    protected $row_action = "";
	protected static $BUTTON_MODE = 3; //Button::$ICONIC_TEXT
	
	public static $FILTER_EQUAL = "='#'";
	public static $FILTER_MORE_THAN_EQUAL = ">='#'";
	public static $FILTER_LESS_THAN_EQUAL = "<='#'";
	public static $FILTER_LIKE_MIDDLE = " LIKE '%#%' ";
	public static $FILTER_LIKE_END = " LIKE '%#' ";
	public static $FILTER_LIKE_START = " LIKE '#%' ";
	public static $FILTER_LIKE_IN_JSON = " LIKE '%\"#\"%' ";
    
    private static $BUTTON = array();
    private static $BUTTON_GROUP = null;

    protected static function getButtonGroup(){
        if(self::$BUTTON_GROUP==null){
            $BUTTON_GROUP = new ButtonGroup();
        }
        return $BUTTON_GROUP;
    }

	public static function setButtonMode($mode){
		self::$BUTTON_MODE = $mode;
	}
    
    protected static function getButton($name){
        if(isset(self::$BUTTON[$name])){
            return self::$BUTTON[$name];
        }else{
            if($name=="edit"){
                $edit   = new Button("edit", "","Edit");
				$edit   ->setClass("btn-warning")
					    ->setAtribute("data-content='Edit' data-toggle='popover'")
					    ->setIcon("fa fa-edit")
                        ->setIsButton(self::$BUTTON_MODE);
                self::$BUTTON[$name] = $edit;
                return $edit;	
            }

            if($name=="delete"){
                $delete	 = new Button("del", "","Delete");
				$delete	 ->setClass("btn-danger")
					     ->setAtribute("data-content='Delete' data-toggle='popover'")
					     ->setIcon("fa fa-trash")
                         ->setIsButton(self::$BUTTON_MODE);
                self::$BUTTON[$name] = $delete;
                return $delete;
            }

            if($name=="printelement"){
                $print	 = new Button("printelement", "","Print");
				$print	 ->setClass("btn-inverse")
                         ->setAtribute("data-content='Print' data-toggle='popover'")
                         ->setIcon("fa fa-print")
                         ->setIsButton(self::$BUTTON_MODE);
                self::$BUTTON[$name] = $print;
                return $print;
            }

            if($name=="print_preview"){
                $preview  = new Button("printpreviewelement", "","Preview");
				$preview  ->setClass("btn-info")
					      ->setAtribute("data-content='Print Preview' data-toggle='popover'")
					      ->setIcon("fa fa-scroll")
					      ->setIsButton(self::$BUTTON_MODE);
                          self::$BUTTON[$name] = $preview;
                return $preview;
            }

            if($name=="excel"){
                $excel	  = new Button("excel_element", "","Excel");
				$excel	  ->setClass("btn-success")
					      ->setAtribute("data-content='Excel' data-toggle='popover'")
					      ->setIcon("fa fa-file-excel")
                          ->setIsButton(self::$BUTTON_MODE);
                self::$BUTTON[$name] = $excel;
                return $excel;
            }

            if($name=="mail"){
                $excel	  = new Button("mail_element", "","Email");
				$excel	  ->setClass("btn-special")
					      ->setAtribute("data-content='Email' data-toggle='popover'")
					      ->setIcon("fa fa-envelope-open")
                          ->setIsButton(self::$BUTTON_MODE);
                self::$BUTTON[$name] = $excel;
                return $excel;
            }

            if($name=="pdf"){
                $pdf	  = new Button("pdf_element", "","PDF");
				$pdf	  ->setClass("btn-succes")
                          ->setAtribute("data-content='Print' data-toggle='popover'")
                          ->setIcon("fa fa-file-pdf")
                          ->setIsButton(self::$BUTTON_MODE);
                self::$BUTTON[$name] = $pdf;
                return $pdf;
            }

            if($name=="detail"){
                $detail	  = new Button("detail", "","Detail");
				$detail	  ->setClass("btn-info")
                          ->setAtribute("data-content='Detail' data-toggle='popover'")
                          ->setIcon("fa fa-eye")
                          ->setIsButton(self::$BUTTON_MODE);
                self::$BUTTON[$name] = $detail;
                return $detail;
            }

            if($name=="clone"){
                $clone	  = new Button("clone", "","Copy");
				$clone	  ->setClass("btn-info")
                          ->setAtribute("data-content='Clone' data-toggle='popover'")
                          ->setIcon("fa fa-copy")
                          ->setIsButton(self::$BUTTON_MODE);
                self::$BUTTON[$name] = $clone;
                return $clone;
            }
        }
    }
	
	public function __construct($header=null,$title="",$content=NULL,$action=true){
		global $db;
		if($header==null){
			$header=array();
		}
		$this->setHeader($header);
		$this->header_before			= array();
		$this->header_after			= array();
		$this->footer_before			= array();
		$this->footer_after			= array();
		$this->body_before			= array();
		$this->body_after				= array();
		$this->caption				= $this->isLanguageEnabled()?getLanguage($db,$title):$title;
		$this->content				= $content;
		$this->is_action				= $action;
		$this->model				= self::$EDIT;
		$this->footer_visibility			= true;
		$this->header_visibility			= true;
		$this->class				= "";
		$this->add_button_enable			= true;
		$this->print_button_enable			= true;
		$this->delete_button_enable		= true;
		$this->edit_button_enable			= true;
        $this->reload_button_enable		= false;
        $this->clone_button_enable		= false;        
		$this->control_position			= self::$CONTROL_BOTTOM;
		$this->enabled_header_button_on_select	= false;
		$this->header_button			= array();
        $this->footer_button			= array();
        $this->footer_mini			= false;
        $this->limit_number         = 50;
        $this->force_non_phone = false;
        
		$this->enabled_all_content_button		= false;
		$this->print_element_button_enable		= false;
		$this->print_selected_button_enable		= false;
		
		$this->print_element_preview_button_enable	= false;
		$this->content_button			= array();
		$this->content_button_max			= 4;
		$this->content_button_default		= "Action";
		$this->header_button_max			= 4;
		$this->header_button_default		=  "Action";
		$this->modal_autofocus			= array();
		$this->modal_next_enter			= array();
		$this->is_modal_save_button_enable		= true;
		$this->is_activate_responsive		= false;
		$this->width_activate_responsive		= 768;
		$this->is_fix_header			= false;
		$this->footer_control_visibility		= true;	
		$this->help_button_enable			= false;	
		$this->help_button_page			= "";
		$this->help_button_action			= "";
		$this->help_button_slug			= "";
		$this->help_button_name			= "";
		$this->help_button_implement		= "";
		$this->excel_button_enable			= false;
		$this->excel_element_button_enable		= false;
		$this->pdf_button_enable			= false;
		$this->pdf_element_button_enable		= false;
		$this->clipboard_button_enable		= false;
		$this->detail_button_enable		= false;
		$this->save_button_name		= "";
        $this->content_button_custom_enable = true;
        $this->show_pagination = true;
        $this->show_limitation = true;
        $this->mail_button_enable			= false;
        $this->mail_element_button_enable		= false;
        $this->content_button_unlisted = array();
        $this->bulk_delete_enabled = false;
		$this->truncate_button_enable = false;
        
		$this->is_upload_button_enable = false;
		$this->type_upload_button = "all";
		$this->is_multi_upload_button = "single";
		$this->sorter = array();
		$this->filter = array();
        
    }

	public function getName(){
		return $this->name;
	}

	/**
	 * @brief adding filter function
	 * @param $header_column is string header column
	 * @param $db_column is column on the database
	 * @param $filter_template is template or filtering, for example
	 * 			- LIKE '%#%' would be compile to $db_column LIKE '%$_POST['filter_value']%'
	 * 			- = '#' would be compile to $db_column = '$_POST['filter_value']'
	 * 		  the hashtag will be change into the column name, default is ='#'
	 * @param $type is the filter type (text, textarea, select, date, datetime, money) default is text 
	 * @param $value is the default value of the filter and default is empty string
	 */
	public function addFilter($header_column,$db_column,$type="text",$value="",$filter_template=" ='#' "){
		$this->filter[$header_column] = array("column"=>$db_column,"template"=>$filter_template,"type"=>$type,"value"=>$value);
		return $this;
	}

	/**
	 * @brief adding sorter function
	 * @param $header_column is string header column
	 * @param $db_column is column on the database
	 */
	public function addSorter($header_column,$db_column){
		$this->sorter[$header_column] = $db_column;
		return $this;
	}


	/**
	 * @brief clear the sorter item
	 */
	public function clearSorter(){
		$this->sorter = array();
	}

	/**
	 * @brief clear the filter item
	 */
	public function clearFilter(){
		$this->filter = array();
	}

    /**
     * @brief if it enabled it will force to used reguler table in phone or tablet mode
     * @param $force tru or false
     * @return $this
     */
    public function setForceToNonPhone($force){
        $this->force_non_phone = $force;
        return $this;
    }

	public function setTruncateEnable($enabled){
        $this->truncate_button_enable = $enabled;
        return $this;
    }

    public function setBulkDeleteEnable($enabled){
        $this->bulk_delete_enabled = $enabled;
        return $this;
    }

    public function setDefaultLimitNumber($number){
        $this->limit_number = $number;
        return $this;
    }

    public function setRowAction($action){
        $this->row_action = $action;
        return $this;
    }

    public function setFooterMini($mini){
		$this->footer_mini		= $mini;
		return $this;
	}
    
    public function setPaginationVisible($visible){
		$this->show_pagination		= $visible;
		return $this;
	}

    public function setLimitationVisible($visible){
		$this->show_limitation		= $visible;
		return $this;
	}

	public function setContentCustomContentButtonEnable($enabled){
		$this->content_button_custom_enable		= $enabled;
		return $this;
	}

	public function setSaveButtonName($name){
		$this->save_button_name		= $name;
		return $this;
	}

	/**
	 * enabling button excell in header of content
	 * @param boolean $enabled
	 */
	public function setSearchVisible($enabled){
		$this->is_search_visible = $enabled;
		return $this;
	}
    
	/**
	 * enabling detail button header of content
	 * @param boolean $enabled
	 */
	public function setDetailButtonEnable($enabled){
		$this->detail_button_enable	= $enabled;
		return $this;
	}
	
	/**
	 * enabling button excell in header of content
	 * @param boolean $enabled
	 */
	public function setExcelElementButtonEnable($enabled){
		$this->excel_element_button_enable = $enabled;
		return $this;
    }
    
    public function setMailElementButtonEnable($enabled){
		$this->mail_element_button_enable = $enabled;
		return $this;
	}
	
	/**
	 * enabled disabled excell in each element
	 * @param boolean $enabled
	 */
	public function setExcelButtonEnable($enabled){
		$this->excel_button_enable		= $enabled;
		return $this;
    }
    
    public function setMailButtonEnable($enabled){
		$this->mail_button_enable		= $enabled;
		return $this;
	}

	/**
	 * enabling button pdf in header of content
	 * @param boolean $enabled
	 */
	public function setPDFElementButtonEnable($enabled){
		$this->pdf_element_button_enable = $enabled;
		return $this;
	}
	
	/**
	 * enabled disabled pdf in each element
	 * @param boolean $enabled
	 */
	public function setPDFButtonEnable($enabled){
		$this->pdf_button_enable	= $enabled;
		return $this;
	}
	
	/**
	 * activated responsive table
	 * @param boolean $activate, true if activate
	 * @param int $width, base width that activated the table
	 */
	public function setActivatedResponsiveTable($activate,$width){
		$this->is_activate_responsive	= $activate;
		$this->width_activate_responsive	= $width;
		return $this;
	}
	
	/**
	 * set the header fix when it's scroll
	 * @param boolean $fix;
	 */
	public function setFixHeaderOnScroll($fix){
		$this->is_fix_header = $fix;
	}
	
	
	/**
	 * for enable or disabled Save Button in Modal
	 * @param boolean $enable
	 */
	public function setModalSaveButtonEnable($enable){
		$this->is_modal_save_button_enable = $enable;
		return $this;
	}

	/**
	 * for enable or disabled Save Button in Modal
	 * @param boolean $enable
	 * @param String $is_multiple  single or multiple
	 * @param String $type image, document, etc
	 */
	public function setUploadButtonEnabled($enable,$is_multiple,$type){
		$this->is_upload_button_enable = $enable;
		$this->is_multi_upload_button = $is_multiple;
		$this->type_upload_button = $type;
		return $this;
	}
	
	public function setTitle($title){
		global $db;
		$this->caption		= $this->isLanguageEnabled()?getLanguage($db,$title):$title;;
		return $this;
	}
	
	public function addContentButton($action,$button,$unlisted=false){
        if($unlisted){
            $this->content_button_unlisted[$action] = $button;
        }else{
            $this->content_button[$action] = $button;
        }
		return $this;
	}

	public function addContentButtonItem($id,$name,$value,$action,$class,$atribute,$icon='fa fa-cog'){
        $button=new Button($id, $name, $value);
		$button->setIcon($icon);
		$button->setIsButton(Button::$ICONIC_TEXT);
		$button->setClass($class);
		$button->setAtribute($atribute);
		$this->addContentButton($action,$button);
		return $this;
	}
	
	public function setClass($class){
		$this->class	 = $class;
		return $this;
	}

	public function addClass($class){
		$this->class	.= " ". $class;
		return $this;
	}
	
	public function setControlPosition($position){
		$this->control_position		= $position;
		return $this;
	}


	
	public function addHeader($place,$header){
		if($place=="before"){
			$this->header_before[]	= $header;
		}else{
			$this->header_after[]	= $header;
		}
		return $this;
	}
	
	public function addBody($place,$body){
		if($place=="before"){
			$this->body_before[]	= $body;
		}else{
			$this->body_after[]	= $body;
		}
		return $this;
	}
	
	public function addFooter($place,$footer){
		if($place=="before"){
			$this->footer_before[] = $footer;
		}else{
			$this->footer_after[]  = $footer;
		}
		return $this;
	}
	
	public function setHeader($header){
		$this->header		= $header;
		return $this;
	}

	public function getHeaderArray(){
		return $this->header;
	}
	
	public function addHeaderElement($name){
		if($this->header==null){
			$this->header	= array();
		}
		$this->header[]		= $name;
		return $this;
	}
	
	public function setModel($model){
		$this->model		= $model;
		return $this;
	}
	
	public function setName($name){
		$this->name		= $name;
		$this->action		= $name;
		$this->id = $name;
		return $this;
	}
	
	public function setActionName($action){
		$this->action		= $action;
		return $this;
	}
	
	public function setModal($column=null,$type=null,$name=null,$value=null,$empty=null,$typical=null,$disable=null,$option=null,$autofocus=null,$next_enter=NULL){
		$this->modal_column	= $column;
		$this->modal_type		= $type;
		$this->modal_value	= $value;
		$this->modal_name		= $name;
		$this->modal_empty	= $empty;
		$this->modal_typical	= $typical;
		$this->modal_disable	= $disable;
		$this->modal_option	= $option;
		$this->modal_autofocus	= $autofocus;
		$this->modal_next_enter	= $next_enter;
		return $this;
	}
	/**
	 * this function to reset the 
	 * content of modal that already save
	 * @return Table
	 */
	public function clearContent(){
		$this->modal_column	= array();
		$this->modal_type		= array();
		$this->modal_value	= array();
		$this->modal_name		= array();
		$this->modal_empty	= array();
		$this->modal_typical	= array();
		$this->modal_disable	= array();
		$this->modal_option	= array();
		$this->modal_autofocus	= array();
        $this->modal_next_enter	= array();
        $this->modal_place_holder	= array();
		return $this;
	}
	
	/**
	 * @brief this function used to add some current data form into certain part  
	 * @param $column is the column name in database
	 * @param $type is the userinterface type,, text, textarea, checkbox, etc
	 * @param $name is the human readable name
	 * @param $default_value is the column name
	 * @param $empty is allow to empty (y/n)
	 * @param $typical is contraint type of data weather is date, datetime, numeric, alphabeth, alphanumeric
	 * @param $disable is the column disabled or not (tru/false)
	 * @param $option is the option name
	 * @param $autofocus is the with is will get autofocus when system loaded
	 * @param $next_enter is set then after enter the next focus it will be the next enter
	 * 
	 */
	public function addModal($column,$type,$name="",$default_value="",$empty='y',$typical=null,$disable=false,$option=null,$autofocus=false,$next_enter=NULL,$placeholder=null){
		$this->modal_column[]		= $column;
		$this->modal_type[]			= $type;
		$this->modal_value[]		= $default_value;
		$this->modal_name[]			= $name;
		$this->modal_empty[]		= $empty;
		$this->modal_typical[]		= $typical;
		$this->modal_disable[]		= $disable;
		$this->modal_option[]		= $option;
		$this->modal_autofocus[]	= $autofocus;	
        $this->modal_next_enter[]	= $next_enter;
        $this->modal_place_holder[]	= $placeholder;        
		return $this;
	}

	/**
	 * @brief this function used to get component from this table, but instead it will get the component object 
	 * @param $column is the column name in database
	 * @param $type is the userinterface type,, text, textarea, checkbox, etc
	 * @param $name is the human readable name
	 * @param $default_value is the column name
	 * @param $empty is allow to empty (y/n)
	 * @param $typical is contraint type of data weather is date, datetime, numeric, alphabeth, alphanumeric
	 * @param $disable is the column disabled or not (tru/false)
	 * @param $option is the option name
	 * @param $autofocus is the with is will get autofocus when system loaded
	 * @param $next_enter is set then after enter the next focus it will be the next enter
	 * 
	 */
	public function getModalComponentHtml($column,$type,$name="",$value="",$empty='y',$typical=null,$disable=false,$option=null,$autofocus=false,$next_enter=NULL,$placeholder=null){
		$c=$this->name."_".$column;
		return ComponentFactory::createComponent($c,$this->id,$column,$this->title,$type,$value,$name,$typical,$empty,$disable,$option,$autofocus,$next_enter,$placeholder);
	}
	
	
	public function getModal(){
		$modal = new Modal($this->name."_add_form", "smis_form_container",$this->name);
		$this->setModalComponent($modal);
		if($this->is_modal_save_button_enable){
			$button  = new Button($this->name."_save", "", $this->save_button_name);
			$button  ->setClass("btn-primary")
				->setIsButton(Button::$ICONIC_TEXT)
				->setIcon("fa fa-save")
				->setAction($this->action.".save()");
			$modal	->addFooter($button);
		}
		return $modal;
	}
	
	protected function setModalComponent(Modal $modal){
		$number		 		= 0;
		if($this->modal_column==null){
			return;
		}
		foreach ($this->modal_column as $column){
			$type	 		= $this->modal_type[$number];
			$value	 		= $this->modal_value[$number];
			$name	 		= $this->modal_name[$number];
			$tipical 		= null;
			if($this->modal_typical!=null){
				$tipical	= $this->modal_typical[$number];
			}
			$empty			= null;
			if($this->modal_empty!=null){
				$empty		= $this->modal_empty[$number];
			}
			$disable		= false;
			if($this->modal_disable!=null){
				$disable	= $this->modal_disable[$number];
			}
			$option			= false;
			if($this->modal_option!=null){
				$option		= $this->modal_option[$number];
			}			
			$autofocus		= false;
			if($this->modal_autofocus!=null){
				$autofocus	= $this->modal_autofocus[$number];
			}
			$next_enter		= NULL;
			if($this->modal_next_enter!=null){
				$next_enter	= $this->modal_next_enter[$number];
            }

            $placeholder = null;
            if($this->modal_place_holder!=null){
				$placeholder	= $this->modal_place_holder[$number];
			}
			$modal->addModalElement($type, $value, $name, $column, $tipical, $empty,$disable,$option,$autofocus,$next_enter,$placeholder);
			$number++;
		}
		return $this;
	}
	
	/**
	 * $pure mean the raw data exactly come from database
	 * $formatted is data that already got from adapter
	 * @param unknown $pure
	 * @param unknown $formatted
	 * @return string
	 */
	public function getPrintedElement($pure,$formatted){
		return "Override Table.getPrintedElement(pure,formatted) Methode";
	}
	
	/**
	 * $pure mean the raw data exactly come from database
	 * $formatted is data that already got from adapter
	 * @param unknown $pure
	 * @param unknown $formatted
	 * @return string
	 */
	public function getPrinted($pure,$formatted,$slug){
		return "Override Table.getPrinted(pure,formatted,slug) Methode";
    }
    
    public function getMailElement($x){
		$email['to']		 = "-";
		$email['from']		 = "-";
		$email['credential'] = "-";
		$email['content']	 = "Override Table.getMailElement(x) Methode </br> set array with element : to , from, credential, content, and editable </br> <pre>".json_encode($x)."</pre>";
		$email['editable']	 = 0;
		$email['subject']	 = "Mail ELement Example";
		$email['attachment']	 = array();
		$email['cc']	 = array();
		$email['bcc']	 = array();
		return $email;
    }
    
    public function getMail($pure,$formatted,$slug){
        $email['to']		 = "-";
		$email['from']		 = "-";
		$email['credential'] = "";
		$email['content']	 = "Override Table.getMail(pure,formatted,slug)  Methode </br> set array with element : to , from, credential, content, and editable </br> this use ".$slug." </br> ".json_encode($pure)."</br>".json_encode($formatted);
		$email['editable']	 = 0;
		$email['subject']	 = "Mail Example";
		$email['attachment']	 = array();
		$email['cc']	 = array();
		$email['bcc']	 = array();
		return $email;
	}
	
	/**
	 * true or false should print the action
	 * @param boolean $action
	 */
	public function setAction($action){
		$this->is_action	= $action;
		return $this;
	}
	
	public function setActionEnable($action){
		$this->is_action	= $action;
		return $this;
	}
	
	public function setContent($content){
		$this->content	= $content;
		return $this;
	}
	
	public function getHeader($is_phone=false){
        if($is_phone){
            $content="<thead>";
                foreach($this->header_before as $h){
                    $content.=$h;
                }
                if($this->header_visibility){
                    $content.="<tr  class=' inverse ".$this->name."_header_normal'>";
                        if($this->is_action){
                            $content.="<th class='noprint'>".$this->getHeaderButton()."</th>";		
                        }	
                    $content.="</tr>";
                }
                foreach($this->header_after as $h){
                    $content.=$h;
                }
            $content.="</thead>";
        }else{
			global $db;
			$is_lang = $this->isLanguageEnabled();
            $content="<thead>";
                foreach($this->header_before as $h){
                    $content.=$h;
                }
                if($this->header_visibility){
					//generate sorter for system
					if(count($this->sorter)>0){
						$content.="<tr  class='hide noprint ".$this->name."_header_normal'>";
						foreach($this->header as $h){							
							if(isset($this->sorter[$h])){
								$content.= "<td><select id='s_".$this->action."_".$this->sorter[$h]."' onchange='".$this->name.".view()' class='sorter sorter_".$this->name."' data-column='".$this->sorter[$h]."' ><option value=''> - - ".getLanguage($db,"Sort")." - -</option> <option value='ASC'>Ascending</option> <option value='DESC'>Descending</option> </select></td>";
							}else{
								$content.= "<td></td>";
							}
                        }
						if($this->bulk_delete_enabled){
							$content.= "<td></td>";
						}
						if($this->is_action){
							$content.= "<td></td>";
						}
						$content.="</tr>";	
					}

					//generate filter for system
					if(count($this->filter)>0){
						$content.= "<tr class='noprint'>";
						foreach($this->header as $h){							
							if(isset($this->filter[$h])){
								if($this->filter[$h]['type']==null){
									$content.= "<td>".$this->filter[$h]['value']."</td>";
									continue;
								}
								$c = $this->getModalComponentHtml("f_".$this->filter[$h]['column'],$this->filter[$h]['type'],"",$this->filter[$h]['value'],"y",null,false,null,false,null," - - ".getLanguage($db,"Filter")." - -");
								$c->addClass("filter filter_".$this->name);
								$c->addAtribute("data-column",$this->filter[$h]['column']);
								$c->addAtribute("data-template",htmlspecialchars($this->filter[$h]['template']));
								if($this->filter[$h]['type']=="text"){
									$c->addClass($this->action."_keyup");
								}
								$content.= "<td>".$c->getHtml()."</td>";
							}else{
								$content.= "<td></td>";
							}
						}
						if($this->bulk_delete_enabled){
							$content.= "<td class='noprint'></td>";
						}
						if($this->is_action){
							$btn		 = new Button($this->name."_search_button", "", "Search");
							$btn		 ->setClass("btn-primary")
										->setIcon("fa fa-search")
										->setIsButton(Button::$ICONIC_TEXT)
										->setAction("".$this->action.".view(false,this)");
							$content.= "<td class='noprint'>".$btn->getHtml()."</td>";
						}
						$content.= "</tr>";
					}
                    $content.="<tr  class=' ".$this->name."_header_normal'>";
                        foreach($this->header as $h){
							$sorter = "";
							if(isset($this->sorter[$h])){
								$sorter = "<a href='javascript:;' style='text-decoration:none;'><i class='fa fa-minus' style='cursor:pointer;' onclick='".$this->action.".change_filter(this)' data-id='s_".$this->action."_".$this->sorter[$h]."'></i> &nbsp;&nbsp;&nbsp;</a>";
							}							
							$h=$is_lang?getLanguage($db,$h):$h;
							$content.="<th>".$sorter.$h."</th>";
                        }
                        if($this->bulk_delete_enabled){
                            $checkbox = new CheckBox($this->name."_bulk_delete","","");
                            $checkbox->setToggle(false);
                            $checkbox ->setAction($this->name.".check_all_bulk_delete()");
                            $content.="<th class='noprint'>".$checkbox->getHtml()."</th>";
                        }
                        if($this->is_action){
                            $content.="<th class='noprint'>".$this->getHeaderButton()."</th>";		
                        }	
                    $content.="</tr>";
					


                }
                foreach($this->header_after as $h){
                    $content.=$h;
                }
            $content.="</thead>";
        }
		
		return $content;
    }

    public function getHtmlPhone(){
		global $db;



        $table_content  = "";
		$table_content .= "<div class='".$this->class."' id='print_table_".$this->name."'>";
		$table_content .= "<div id='fix_table_".$this->name."' class='fixedheader noprint fixed'></div>";
		$table_content .= "<div id='container_table_".$this->name."'>";
			$table_content .= "<table data-fix-header='".($this->is_fix_header?"y":"n")."' class='table table-bordered table-hover table-striped table-condensed ' id='table_".$this->name."' >";
				$table_content .= "<caption>".$this->caption."</caption>";			
				$header			= $this->getHeader(true);
				$body			= $this->getBody(true);
				$footer			= "";
				if($this->footer_visibility){
					$footer		= $this->getFooter(true);
				}
				if(!$this->control_position) {
					$table_content .= $header.$body.$footer;
				}else{
					$table_content .= $footer.$header.$body;
				}
			$table_content .= "</table>";
		$table_content .= "</div>";
		$table_content .= "</div>";
		$content		= $table_content;
		
		if($this->model==self::$EDIT){
				$content = "<div class='smis-table-container'>";
					$content .= $table_content;
				$content .= "</div>";
		}
		if($this->is_activate_responsive) 
			$content   .= $this->getCSSActivated();
		return $content;
    }
    
    public function getHtmlDesktop(){
        $table_content  = "";
		$table_content .= "<div class='".$this->class."' id='print_table_".$this->name."'>";
		$table_content .= "<div id='fix_table_".$this->name."' class='fixedheader noprint fixed'></div>";
		$table_content .= "<div id='container_table_".$this->name."'>";
			$table_content .= "<table data-fix-header='".($this->is_fix_header?"y":"n")."' class='table table-bordered table-hover table-striped table-condensed ' id='table_".$this->name."' >";
				$table_content .= "<caption>".$this->caption."</caption>";			
				$header			= $this->getHeader();
				$body			= $this->getBody();
				$footer			= "";
				if($this->footer_visibility){
					$footer		= $this->getFooter();
				}
				if(!$this->control_position) {
					$table_content .= $header.$body.$footer;
				}else{
					$table_content .= $footer.$header.$body;
				}
			$table_content .= "</table>";		
		$table_content .= "</div>";		
		$table_content .= "</div>";
		$content		= $table_content;
		
		if($this->model==self::$EDIT){
				$content = "<div class='smis-table-container'>";
					$content .= $table_content;
				$content .= "</div>";
		}
		if($this->is_activate_responsive) 
			$content   .= $this->getCSSActivated();
		return $content;
    }
	
	
	public function getHtml(){
		if(getUserDevice()=="phone" && !$this->force_non_phone){
            return $this->getHtmlPhone();
        }else{
            return $this->getHtmlDesktop();
        }
	}
	
	public function getBody($is_phone=false){
		$content	= "<tbody id='".$this->name."_list'>";
			$content	.= $this->getBodyContent($is_phone);
		$content	.= "</tbody>";
		return $content;
	}
	
	public function getBodyContent($is_phone=false){
		$content		= "";
		foreach($this->body_before as $h){
			$content   .= $h;
        }
        $panel    = new Panel("","","");
        $panel ->setClass("panel-default");
        $checkbox = new CheckBox("","","");
        $checkbox ->setToggle(false);
        $checkbox ->addClass($this->name."_bulk_checkbox");
        
		if($this->content!=NULL){
            if($is_phone && !$this->force_non_phone){
                $content.="<tr class='transparent'>";
                $content.= "<td >";
            }
			foreach($this->content as $d){
                
                $class = '';
                if(isset($d['smis-tr-class'])){
                    $class = $d['smis-tr-class'];
                }

               

                    if($is_phone && !$this->force_non_phone){
                        $pctx = "";
                        foreach($this->header as $h){
                            $pctx .= "<div class='panel-ctx-title'> <i class='fa fa-circle'></i> ".$h."</div>";
                            $pctx .= "<div class='panel-ctx-value' >".(isset($d[$h])?$d[$h]:"&nbsp;")."</div>";
                        }

                        if($this->is_action){
                            $ctx="";
                            if(isset($d['id'])){
                                $this->current_data=$d;
								$this->setMaxContentButton(0,"");
                                $ctx=$this->getContentButton($d['id'])->getHtml();
                            }
                            if($this->bulk_delete_enabled && isset($d['id']) ){
                                $checkbox->setAtribute(" data-id = '".$d['id']."' ");
                                $ctx .= "&nbsp; &nbsp; ".$checkbox->getHtml();
                            }
                           
                        }

						$content.= "<div>
										<div class='hide'>".$ctx."</div>
										<div class='mini-content'  onclick='".$this->action.".minibutton(this)' >".$pctx."</div>
									</div>";
                        
                    }else{
                        $content.="<tr data-id='".$d['id']."' class='".$class."'  >";
                        foreach($this->header as $h){
                            $content.="<td  ".($this->row_action==""?"":"onClick=\"".$this->action.".".$this->row_action."('".$d['id']."')\"")." >".(isset($d[$h])?$d[$h]:"")."</td>";
                        }
                        if($this->bulk_delete_enabled){
                            if(isset($d['id'])){
                                $checkbox->setAtribute(" data-id = '".$d['id']."' ");
                                $content.="<td class='noprint' >".$checkbox->getHtml()."</td>";    
                            }else{
                                $content.="<td class='noprint'></td>";
                            }
                        }
                        if($this->is_action){
                            $ctx="";
                            if(isset($d['id'])){
                                $this->current_data=$d;
                                $ctx=$this->getContentButton($d['id'])->getHtml();
                            }
                            
                            $content.="<td class='noprint'>".$ctx."</td>";
                        }
                        $content.="</tr>";
                    }
					
				
            }
            if($is_phone && !$this->force_non_phone){
                $content.="</td>";
                $content.= "</tr>";
            }
		}
		foreach($this->body_after as $h){
			$content.=$h;
		}
		return $content;
	}
	
	/**this used to set how many content button 
	 * would become select if the button was too much
	 * @param int $max is maximum integer  
	 * @param $default is the text that would appear as button
	 * return $this;
	 */
	public function setMaxContentButton($max,$default){
		$this->content_button_max		= $max;
		$this->content_button_default	= $default;
		return $this;
	}

	/**this used to set how many header button 
	 * would become select if the button was too much
	 * @param int $max is maximum integer  
	 * @param $default is the text that would appear as button
	 * return $this;
	 */
	public function setMaxHeaderButton($max,$default){
		$this->header_button_max		= $max;
		$this->header_button_default	= $default;
		return $this;
	}

	public function getContentButton($id){
        $bgroup	= self::getButtonGroup();
        $bgroup ->clearContent();
        
		if($id=="" || $id=="0") {
			return $bgroup;
		}
		$bgroup->setMax($this->content_button_max, $this->content_button_default);
		if($this->model==self::$EDIT || $this->model==self::$BOTH || $this->enabled_all_content_button){
			if($this->edit_button_enable){
                $btn = self::getButton("edit");
                $btn ->setId($this->name."_edit");
                $btn ->setAction($this->action.".edit('".$id."')");
                $btn ->addAtribute(" data-id ",$id);
				$bgroup ->addElement($btn);
			}			
			if($this->delete_button_enable){
                $btn = self::getButton("delete");
                $btn ->setId($this->name."_del");
                $btn ->setAction($this->action.".del('".$id."')");
                $btn ->addAtribute(" data-id ",$id);
				$bgroup ->addElement($btn);
			}			
			if($this->print_element_button_enable) {
				$btn = self::getButton("printelement");
                $btn ->setId($this->name."_printelement");
                $btn ->setAction($this->action.".printelement('".$id."')");
                $btn ->addAtribute(" data-id ",$id);
				$bgroup ->addElement($btn);
			}
			
			if($this->print_element_preview_button_enable) {
				$btn = self::getButton("print_preview");
                $btn ->setId($this->name."_printpreviewelement");
                $btn ->setAction($this->action.".print_preview('".$id."')");
				$btn ->addAtribute(" data-id ",$id);
				$bgroup ->addElement($btn);
			}	
			if($this->excel_element_button_enable) {
				$btn = self::getButton("excel");
                $btn ->setId($this->name."_excel_element");
                $btn ->setAction($this->action.".excel_element('".$id."')");
				$btn ->addAtribute(" data-id ",$id);
				$bgroup ->addElement($btn);
			}
			if($this->pdf_element_button_enable) {
				$btn = self::getButton("pdf");
                $btn ->setId($this->name."_pdf_element");
                $btn ->setAction($this->action.".pdf_element('".$id."')");
				$btn ->addAtribute(" data-id ",$id);
				$bgroup ->addElement($btn);
            }
            if($this->mail_element_button_enable) {
				$btn = self::getButton("mail");
                $btn ->setId($this->name."_mail_element");
                $btn ->setAction($this->action.".mail_element('".$id."')");
				$btn ->addAtribute(" data-id ",$id);
				$bgroup ->addElement($btn);
			}        
            if($this->detail_button_enable){
				$btn = self::getButton("detail");
                $btn ->setId($this->name."_detail");
                $btn ->setAction($this->action.".detail('".$id."')");
				$btn ->addAtribute(" data-id ",$id);
				$bgroup ->addElement($btn);
            }
            if($this->clone_button_enable) {
				$btn = self::getButton("clone");
                $btn ->setId($this->name."_clone");
                $btn ->setAction($this->action.".clone('".$id."')");
				$btn ->addAtribute(" data-id ",$id);
				$bgroup ->addElement($btn);
			}	
			
			if($this->content_button_custom_enable){
				foreach($this->content_button as  $slug=>$btn){
					$btn	->setAction($this->action.".".$slug."('".$id."')")
						    ->setId($this->name."_".$slug);
                    $btn ->addAtribute(" data-id ",$id);
                    $bgroup ->addElement($btn);
                }
                
                foreach($this->content_button_unlisted as  $slug=>$btn){
					$btn	->setAction($this->action.".".$slug."('".$id."')")
						    ->setId($this->name."_".$slug);
                    $btn ->addAtribute(" data-id ",$id);
                    $bgroup ->addElement($btn,true);
                }
			}
		}
		
		if($this->model==self::$SELECT || $this->model==self::$BOTH || $this->enabled_all_content_button){
			$btn	= new Button($this->name."_select", "","Select");
			$btn	->setAction($this->action.".select('".$id."')")
				->setClass("btn-info")
				->setAtribute("data-content='Select' data-toggle='popover'")
				->setIcon("fa fa-check")
                ->setIsButton(Button::$ICONIC);
            $btn ->addAtribute(" data-id ",$id);
			$bgroup	->addElement($btn);
		}
		return $bgroup;
	}
	
	public function enabledAllContentButton($enable){
		$this->enabled_all_content_button	= $enable;
		return $this;
    }
    
    public function setCloneButtonEnable($enable){
		$this->clone_button_enable		= $enable;
		return $this;
	}
	
	public function setAddButtonEnable($enable){
		$this->add_button_enable		= $enable;
		return $this;
	}
	
	public function setEditButtonEnable($enable){
		$this->edit_button_enable		= $enable;
		return $this;
	}
	
	public function setReloadButtonEnable($enable){
		$this->reload_button_enable	= $enable;
		return $this;
	}
	
	public function setDelButtonEnable($enable){
		$this->delete_button_enable	= $enable;
		return $this;
	}
	
	public function setClipboardButtonEnable($enable){
		$this->clipboard_button_enable	= $enable;
		return $this;
	}
	
	public function setPrintButtonEnable($enable){
		$this->print_button_enable		= $enable;
		return $this;
	}

	public function setPrintSelectedEnable($enable){
		$this->print_selected_button_enable	= $enable;
		return $this;
	}
	
	public function setPrintElementButtonEnable($enable){
		$this->print_element_button_enable	= $enable;
		return $this;
	}
	
	public function setPrintPreviewElementButtonEnable($enable){
		$this->print_element_preview_button_enable	= $enable;
		return $this;
	}
	
	public function setEnableHeaderButtonOnSelect($enable){
		$this->enabled_header_button_on_select	= $enable;
		return $this;
	}
	
	public function setHelpButtonEnabled($enabled,$page,$action=null,$slug="",$name="",$implement=""){
		$this->help_button_slug		= $slug;
		$this->help_button_name		= $name;
		$this->help_button_implement	= $implement;
		$this->help_button_enable		= $enabled;
		$this->help_button_page		= $page;
		$this->help_button_action		= $action==null?$this->action:$action;
		return $this;
	}

	public function addHeaderButtonItem($id,$name,$value,$action,$class,$atribute,$icon='fa fa-cog'){
        $button=new Button($id, $name, $value);
		$button->setIcon($icon);
		$button->setIsButton(Button::$ICONIC_TEXT);
		$button->setClass($class);
		$button->setAtribute($atribute);
		$button->setAction($this->name.".".$action);
		$this->addHeaderButton($button);
		return $this;
	}
	
	public function addHeaderButton($btn){
		$this->header_button[]		= $btn;
		return $this;
	}
	
	public function addFooterButton($btn){
		$this->footer_button[]		= $btn;
		return $this;
	}
    
    protected function getHeaderGroupButton(){
        if($this->model==self::$EDIT || $this->model==self::$BOTH || $this->enabled_header_button_on_select){
			$bgroup 	= new ButtonGroup('noprint');
			if($this->add_button_enable) {
				$add 	= new Button($this->name."_add", "","Add New");
				$add 	->setAction($this->action.".show_add_form()")
					->setClass("btn-primary")
					->setAtribute("data-content='Add New Item' data-toggle='popover'")
					->setIcon("fa fa-plus")
					->setIsButton(Button::$ICONIC_TEXT);
				$bgroup 	->addElement($add);
			}	

			if($this->print_selected_button_enable) {
				$print	= new Button($this->name."_printselected", "","Print Selected");
				$print	->setAction($this->action.".printSelected()")
					->setClass("btn-primary")
					->setAtribute("data-content='Print Selected' data-toggle='popover'")
					->setIcon("fa fa-print")
					->setIsButton(Button::$ICONIC_TEXT);
				$bgroup 	->addElement($print);
			}				
			if($this->print_button_enable) {
				$print	= new Button($this->name."_print", "","Print");
				$print	->setAction($this->action.".print()")
					->setClass("btn-primary")
					->setAtribute("data-content='Print' data-toggle='popover'")
					->setIcon("fa fa-print")
					->setIsButton(Button::$ICONIC_TEXT);
				$bgroup 	->addElement($print);
			}			
			if($this->reload_button_enable) {
				$reload	= new Button($this->name."_reload", "","Reload");
				$reload	->setAction($this->action.".view()")
					->setClass("btn-primary")
					->setAtribute("data-content='Reload' data-toggle='popover'")
					->setIcon("fa fa-sync-alt")
					->setIsButton(Button::$ICONIC_TEXT);
				$bgroup 	->addElement($reload);
			}			
			if($this->help_button_enable) {
				$help	= new Button($this->name."_help", "","Help");
				$help	->setAction("helptable('".$this->help_button_page."','".$this->help_button_action."','".$this->help_button_slug."','".$this->help_button_name."','".$this->help_button_implement."')")
					->setClass("btn-primary")
					->setAtribute("data-content='Help' data-toggle='popover'")
					->setIcon("fa fa-question-circle")
					->setIsButton(Button::$ICONIC_TEXT);
				$bgroup	->addElement($help);
			}			
			if($this->excel_button_enable) {
				$excel	= new Button($this->name."_excel", "","Excel");
				$excel	->setAction($this->action.".excel()")
					->setClass("btn-primary")
					->setAtribute("data-content='Excel' data-toggle='popover'")
					->setIcon("fa fa-file-excel")
					->setIsButton(Button::$ICONIC_TEXT);
				$bgroup	->addElement($excel);
            }
            if($this->mail_button_enable) {
				$excel	= new Button($this->name."_mail", "","Mail");
				$excel	->setAction($this->action.".mail()")
					->setClass("btn-special")
					->setAtribute("data-content='Mail' data-toggle='popover'")
					->setIcon("fa fa-envelope-open")
					->setIsButton(Button::$ICONIC_TEXT);
				$bgroup	->addElement($excel);
			}
			if($this->pdf_button_enable) {
				$pdf	= new Button($this->name."_pdf", "","PDF");
				$pdf	->setAction($this->action.".pdf()")
					->setClass("btn")
					->setAtribute("data-content='PDF' data-toggle='popover'")
					->setIcon("fa fa-file-pdf-o")
					->setIsButton(Button::$ICONIC_TEXT);
				$bgroup	->addElement($pdf);
			}		
			if($this->clipboard_button_enable) {
				$clip	= new Button($this->name."_clipboard", "","Clipboard");
				$clip	->setAction($this->action.".clipboard()")
					->setClass("btn-inverse")
					->setAtribute("data-content='Clipboard' data-toggle='popover'")
					->setIcon("fa fa-clipboard")
					->setIsButton(Button::$ICONIC_TEXT);
				$bgroup	->addElement($clip);
            }
            if($this->bulk_delete_enabled) {
				$bulk	= new Button($this->name."_del", "","Delete");
				$bulk	->setAction($this->action.".delete_bulk()")
					->setClass("btn-danger")
					->setAtribute("data-content='Delete all Checked' data-toggle='popover'")
					->setIcon("fa fa-trash")
					->setIsButton(Button::$ICONIC_TEXT);
				$bgroup	->addElement($bulk);
			}
			if($this->is_upload_button_enable) {
				$upload	= new Button($this->name."_upload", "","Upload");
				$upload	->setAction($this->action.".upload('".$this->is_multi_upload_button."','".$this->type_upload_button."')")
					->setClass("btn-primary")
					->setAtribute("data-content='Upload' data-toggle='popover'")
					->setIcon("fa fa-upload")
					->setIsButton(Button::$ICONIC_TEXT);
				$bgroup 	->addElement($upload);
			}	
			if($this->truncate_button_enable) {
				$print	= new Button($this->name."_truncate", "","Clear");
				$print	->setAction($this->action.".truncate()")
					->setClass("btn-danger")
					->setAtribute("data-content='Clear' data-toggle='popover'")
					->setIcon("fa fa-burn")
					->setIsButton(Button::$ICONIC_TEXT);
				$bgroup 	->addElement($print);
			}
            		
			foreach ($this->header_button as $btn){
				$bgroup	->addElement($btn);
			}
			return $bgroup;
		}
		return null;
    }
	
	public function getHeaderButton(){
		$btngrup=$this->getHeaderGroupButton();
         	if($btngrup!=null){
				$btngrup->setMax($this->header_button_max,$this->header_button_default);
				return $btngrup->getHtml();
         	}
		return "";		
	}
	
	public function setFooterVisible($visible){
		$this->footer_visibility=$visible;
		return $this;
	}
	
	public function setFooterControlVisible($visible){
		$this->footer_control_visibility=$visible;
		return $this;
	}
	
	public function setHeaderVisible($visible){
		$this->header_visibility=$visible;
		return $this;
	}
	
	public function getFooter($is_phone=false){
        if($is_phone){
            return $this->getFooterMini($is_phone);
        }
        $foot="";
        if( ($this->model==self::$EDIT || $this->model==self::$BOTH) && !$this->footer_mini){
            $foot.=$this->getFooterReguler();
        }else if($this->model==self::$SELECT || $this->footer_mini){
            $foot.=$this->getFooterMini();
        }
		return $foot;
	}
	
	/**
	 * this is used for mini footer that needed for select function
	 * if we used input for selection chooser
	 * there will be 1 single column but in three row
	 * first row contain search box and button,
	 * second row contain pagination
	 * and the third contain selector for number 'row per page' 
	 */
	private function getFooterMini($is_phone=false){
		global $db;
        if(!$this->footer_control_visibility && count($this->footer_before)==0 && count($this->footer_after)==0 ){
			return "";
        }

		$total_column	= count($this->header);
		$foot		= $this->control_position?"thead":"tfoot";		
		if($this->is_action){
			$total_column++;
        }
        if($this->bulk_delete_enabled){
            $total_column++;
        }
        
        $content="<$foot class='noprint'>";
            foreach($this->footer_before as $h){
                $content.=$h;
            }
            if($this->footer_control_visibility){
                $content.="<tr class='inverse ".($this->is_search_visible?"":"hide")." '>";
                    if(!$is_phone){
                        $content.="<td><label><strong>".getLanguage($db,"Searching")."</strong></label></td>";
                    }
                    $content.="<td colspan='".$total_column."' >";
                            $content.=$this->getSearch();
                    $content.="</td>";
                $content.="</tr>";
                
                if($this->show_pagination){
                    $content.="<tr class='inverse'>";
                        if(!$is_phone){
                            $content.="<td><label><strong>".getLanguage($db,"Page")." </strong></label></td>";
                        }
                        $content.="<td colspan='".$total_column."' class='pagination-left' id='".$this->name."_pagination'>";
                            $content.=$this->getPagination(0, 3, 10)->getHtml();
                        $content.="</td>";
                    $content.="</tr>";
                }
                
                if($this->show_limitation){
                    $content.="<tr class='inverse'>";
                        if(!$is_phone){
                            $content.="<td><label><strong>No.</strong></label></td>";
                        }
                        $content.="<td colspan='".$total_column."' >";
                            $content.=$this->getNumber();
                        $content.="</td>";
                    $content.="</tr>";
                }
            }
			foreach($this->footer_after as $h){
                $content.=$h;
            }
		$content.="</$foot>";
		return $content;
	}
	
	/**
	 * this is reguler footer for widescreen
	 * or default table in system. it's will have 3 cell in 1 row
	 * first cell contain search box and button,
	 * second cell contain pagination
	 * and the third contain selector for number 'row per page' 
	 */
	protected function getFooterReguler(){
        if(!$this->footer_control_visibility && count($this->footer_before)==0 && count($this->footer_after)==0 ){
			return "";
        }
		$foot		= $this->control_position?"thead":"tfoot";
		$total_column	= count($this->header);
		if($this->is_action){
			$total_column++;
        }
        if($this->bulk_delete_enabled){
            $total_column++;
        }
		$colspan1	= floor($total_column/3);
        $colspan2	= $total_column-2*$colspan1;
        
        $content 	= "<$foot class='noprint'>";
                        foreach($this->footer_before as $h){
                            $content.=$h;
                        }
						
                        if($this->footer_control_visibility){
                            $content 	.= "<tr class='inverse'>";
                                $content 	.= "<td colspan='".$colspan1."'>";
                                    $content 	.= $this->getSearch();
                                $content 	.= "</td>";
                                $content 	.= "<td colspan='".$colspan2."'  class='pagination-center' id='".$this->name."_pagination'>";
                                    if($this->show_pagination){
                                        $content 	.= $this->getPagination(0, 3, 10)->getHtml();
                                    }
                                $content 	.= "</td>";
                                $content 	.= "<td colspan='".$colspan1."'>";
                                    if($this->show_limitation){
                                        $content 	.= $this->getNumber();
                                    }
                                $content 	.= "</td>";
                            $content 	.= "</tr>";
                        }

                        foreach($this->footer_after as $h){
                            $content.=$h;
                        }
		$content 	.= "</$foot>";
		return $content;
	}
	
	public function getPagination($active,$total,$max){
		$pagination = new Pagination('','', $active, 3, $this->action.".paginate(this)", $max);
		return $pagination;
	}
	
	public function getNumber(){
		$max = getMaxTableList();
		$opt = new OptionBuilder();
		if($max>=5) $opt->addSingle("5",$this->limit_number==5?"1":"0");
		if($max>=10) $opt->addSingle("10",$this->limit_number==10?"1":"0");
		if($max>=50) $opt->addSingle("50",$this->limit_number==50?"1":"0");
		if($max>=100) $opt->addSingle("100",$this->limit_number==100?"1":"0");
		if($max>=250) $opt->addSingle("250",$this->limit_number==250?"1":"0");
		if($max>=500) $opt->addSingle("500",$this->limit_number==500?"1":"0");
		if($max>=1000) $opt->addSingle("1000",$this->limit_number==1000?"1":"0");
		if($max>=5000) $opt->addSingle("5000",$this->limit_number==5000?"1":"0");
		if($max>=10000) $opt->addSingle("10000",$this->limit_number==10000?"1":"0");

		$value  = $opt->getContent();
		$select = new Select($this->name."_max", $this->name."_max", $value);
		$select ->setAction($this->action.".view()")
				->setClass("number_select");
		return $select->getHtml();
	}
	
	public function getCSSActivated(){
		$result 	 = "<style type='text/css'>";
		$result 	.= "@media only screen and (max-width: ".$this->width_activate_responsive."px)";
		$result 	.= "{";
			$result .="table#table_".$this->name.",table#table_".$this->name." thead ".",table#table_".$this->name." tbody ".",table#table_".$this->name." tfoot ".",table#table_".$this->name." tr ".",table#table_".$this->name." td ".",table#table_".$this->name." th ";
			$result .="{ display:block;}";
		$result 	.= "table#table_".$this->name." thead tr { position: absolute; top: -9999px; left: -9999px; } ";
		$result 	.= "table#table_".$this->name." tr { border: 1px solid #ccc; } ";
		$result 	.= "table#table_".$this->name." td, table#table_".$this->name." th { border: none; border-bottom: 1px solid #eee; position: relative; padding-left: 50%; } ";
		$result 	.= "table#table_".$this->name." td:before, table#table_".$this->name." th:before  { position: absolute; top: 6px; left: 6px; width: 45%; padding-right: 10px; white-space: nowrap; } ";
		$num		 = 0;
		foreach($this->header as $name){
			$num++;
			$result .= "table#table_".$this->name." td:nth-of-type(".$num."):before, table#table_".$this->name." th:nth-of-type(".$num."):before  { content: \"".$name."\"; } ";
		}
		$result 	.= "}";
		$result 	.= "</style>";
		return $result;
	}
	
	public function getSearch(){
		//if($this->is_search_visible==-2){
		//	$hidden		 = new Hidden($this->name."_number", $this->name."_number",'0');
		//	return $hidden->getHtml();
		//}

		$button_grup = $this->getSearchElement();
		if(getUserDevice()=="phone" && !$this->force_non_phone ){
			return "<span style='margin-right:35px;' class='input-append  ".($this->is_search_visible?"":"hide")." '>".$button_grup->getHtml()."</span>";	
		}else{
			return "<span class='input-append  ".($this->is_search_visible?"":"hide")." '>".$button_grup->getHtml()."</span>";	
		}

	}

	public function getSearchElement(){
		$button_grup = new ButtonGroup("");
		$hidden		 = new Hidden($this->name."_number", $this->name."_number",'0');
		if(count($this->filter)==0){
			/**only appear if search per item did not activate */
			
			$search		 = new Text($this->name."_kriteria", "", "");
			$search		 ->setAction("".$this->action.".search(event)")
						 ->addClass("search_text");
			$btn		 = new Button($this->name."_search_button", "", "Search");
			$btn		 ->setClass("btn-primary")
						->setIcon("fa fa-search")
						->setIsButton(Button::$ICONIC)
						->setAction("".$this->action.".view(false,this)");
			$button_grup ->addElement($search)
						 ->addElement($btn)
						 ->setMax(10, "");
		}else{
			if(!$this->is_action){
				$btn		 = new Button($this->name."_search_button", "", "Search");
				$btn		 ->setClass("btn-primary")
							->setIcon("fa fa-search")
							->setIsButton(Button::$ICONIC_TEXT);
				$button_grup ->addElement($btn);
			}
		}
		$button_grup->addElement($hidden);
		foreach($this->footer_button as $b){
			$button_grup->addElement($b);
		}
		return $button_grup;
	}

	public function isLanguageEnabled(){
		if(defined("SMIS_LANGUAGE")){
			return SMIS_LANGUAGE==1;
		}
		return false;
	}

	public static function apply($tpl, $json):string{
        global $db;
        $result = $tpl;

        // First pass: translate static language tokens [[Text]]
        $result = preg_replace_callback('/\[\[(.*?)\]\]/s', function ($matches) use ($db) {
            $text = trim($matches[1]);
            if ($text === '') {
                return '';
            }
            if (function_exists('getLanguage')) {
                return getLanguage($db, $text);
            }
            return $text;
        }, $result);

        // First pass: lists
        foreach ($json as $key => $val) {
            if (is_array($val)) {
                while (($start = strpos($result, "{{#".$key."}}")) !== false) {
                    $end = strpos($result, "{{".$key."#}}");
                    $middle = substr($result, $start + strlen($key) + 5, $end - ($start + strlen($key) + 5));
                    $newmiddle = "";
                    foreach ($val as $item) {
                        $newmiddle .= self::apply($middle, $item);
                    }
                    $replace = "{{#".$key."}}" . $middle . "{{".$key."#}}";
                    $result = str_replace($replace, $newmiddle, $result);
                }
            }
        }

        // Final pass: single variables
        foreach ($json as $k => $v) {
            if (!is_array($v)) {
                $result = str_replace("{{" . $k . "}}", $v, $result);
            }
        }

        return $result;
    }

}
