<?php 
/**
 * this class used for
 * factory or bulder to create an html 
 * tag or element
 * 
 * @author      : Nurul Huda
 * @license     : LGPLv3
 * @copyright   : goblooge@gmail.com
 * @since       : 21 July 2014
 * @version     : 1.1.2
 * 
 * */
class ComponentFactory{
	/**
	 * this function is used for adding element to Modal
	 * @param string $type the HTML element tag of this element : text, textarea, select,checkbox, label , file, chooser, summernote etc
	 * @param string $value the default value of this element
	 * @param string $name name of this element (aka Label) that will show o user
	 * @param string $column the column name in the database that use to save this element
	 * @param string $tipical for type text only the tipical of this value. it could be free, numeric, alphanumeric, money and date . it will trigger warning or error user not insert according to this tipical
	 * @param string $empty could it be emty ? if not, warning would trigger if user leave it blank
	 * @param string $disabled should it disabled when it printed
	 * @param string $option if not null, there will be an button that appear in side of the element that riggering more_option.
	 */
	
	public static function createComponent($id,$parent_id,$column,$title,$type,$value,$name,$tipical="",$empty="y",$disabled=false,$option=null,$autofocus=false,$next_enter=NULL,$placeholder=null){
		if(strpos($type, "fmoney") === 0 ){
			$tipical = str_replace("fmoney ","",$type);
			$type 	 = "fmoney";
		}
		$c=$id;
		$element=null;
		if($type=='html'){
			$element=new HTML($c, $name, $value);
			$element->setInputClass("input-".$parent_id);
		}else if($type=='hidden'){
			$element=new Hidden($c, $name, $value);
			$element->setInputClass("input-".$parent_id);
			$element->setEmpty($empty);
		}else if($type=='password'){
            $element=new Password($c, $name, $value);
            $element->setPlaceHolder($placeholder);
			$element->setTypical($tipical);
			$element->setInputClass("input-".$parent_id);
		}else if($type=="number"){
			$element=new Text($c, $name, $value);
            $element->setModel($type);
            $element->setPlaceHolder($placeholder);
			$element->setElementType("number");
			$element->setInputClass("input-".$parent_id);
		}else if($type=="email"){
			$element=new Email($c, $name, $value);
            $element->setPlaceHolder($placeholder);
			$element->setInputClass("input-".$parent_id);
		}else if($type=="phone"){
			$element=new Phone($c, $name, $value);
            $element->setPlaceHolder($placeholder);
			$element->setInputClass("input-".$parent_id);
		}else if(in_array($type, Text::$ARRAY_MODEL)){
			$element=new Text($c, $name, $value);
            $element->setModel($type);
            $element->setPlaceHolder($placeholder);
			$element->setInputClass("input-".$parent_id);
		}else if(strpos($type,"typehead-source")!==false){
			$source  = str_replace("typehead-source-","",$type);
			$scr = explode("-",$source);
            $element = new Text($c, $name, $value);
            $element->setPlaceHolder($placeholder);
			$element->setModel(Text::$TYPEHEAD_SOURCE);
			$element->addAtribute(" data-source='".$scr[0]."' ");
			$element->addAtribute(" data-value='".$scr[1]."' ");
			$element->setInputClass("input-".$parent_id);
		}else if($type=='multiple-select'){
			$element=new Select($c, $name, $value);
			$element->setMultiple(true);
			$element->setInputClass("input-".$parent_id);
		}else if($type=='select'){
			$element=new Select($c, $name, $value);
			$element->setInputClass("input-".$parent_id);
		}else if($type=='multiple-select2'){
			$element=new Select($c, $name, $value);
            $element->setMultiple(true);
            $element->addClass("select2");
			$element->setInputClass("input-".$parent_id);
		}else if($type=='select2'){
			$element=new Select($c, $name, $value);
            $element->addClass("select2");
			$element->setInputClass("input-".$parent_id);
		}else if($type=='textarea'){
            $element=new TextArea($c, $name, $value);
            $element->setPlaceHolder($placeholder);
			$element->setInputClass("input-".$parent_id);
		}else if($type=='radio'){
            $element=new RadioButton($c, $name, $value);
            $element->setEmpty($empty);
			$element->setInputClass("input-".$parent_id);
		}else if($type=='multiple-checkbox'){
            $element=new MultipleCheckbox($c, $name, $value);
            $element->setEmpty($empty);
			$element->setInputClass("input-".$parent_id);
		}else if($type=='single-checkbox'){
            $element=new MultipleCheckbox($c, $name, $value,false);
            $element->setEmpty($empty);
			$element->setInputClass("input-".$parent_id);
		}else if(strpos($type,'checkbox') !== false){
			$element=new CheckBox($c, $name, $value);
			$element->setInputClass("input-".$parent_id);
		}else if($type=='label'){
			$element = new Label($c, $name, $value);
		}else if($type=='summernote'){
			$btn=new Button($title."_edit_".$column,"", "Write");
			$btn->setAction("smis_summernote_write('".$title."','".$c."','".$parent_id."')");
			$btn->setIsButton(Button::$ICONIC);
			$btn->setIcon("icon-black ".Button::$icon_pencil);
				
			$btns=new Button($title."_show_".$column,"", "Show");
			$btns->setClass("btn-inverse");
			$btns->setAction("smis_summernote_show('".$title."','".$c."','".$parent_id."')");
			$btns->setIsButton(Button::$ICONIC);
			$btns->setIcon("icon-white ".Button::$icon_eye_open);		
				
			$inp=new TextArea($c, $name, $value);
			$inp->setClass("hide");
			$inp->setInputClass("input-".$parent_id);
			$element=new ButtonGroup("summernote-buton-group noprint");
			$element->addButton($btn);
			$element->addElement($inp);
			$element->addButton($btns);
			
		}else if($type=='summernote-print'){
			$btn=new Button($title."_edit_".$column,"", "Write");
			$btn->setAction("smis_summernote_write('".$title."','".$c."','".$parent_id."')");
			$btn->setIsButton(Button::$ICONIC);
			$btn->setClass("btn-warning");
			$btn->setIcon("icon-black ".Button::$icon_pencil);
				
			$btns=new Button($title."_show_".$column,"", "Show");
			$btns->setClass("btn-inverse");
			$btns->setAction("smis_summernote_show('".$title."','".$c."','".$parent_id."')");
			$btns->setIsButton(Button::$ICONIC);
			$btns->setIcon("icon-white ".Button::$icon_eye_open);
		
			$print=new Button($title."_print_".$column,"", "Print");
			$print->setClass("btn-info");
			$print->setAction("smis_summernote_print('".$title."','".$c."','".$parent_id."')");
			$print->setIsButton(Button::$ICONIC);
			$print->setIcon("icon-white ".Button::$icon_print);		
				
			$inp=new TextArea($c, $name, $value);
			$inp->setClass("hide");
			$inp->setInputClass("input-".$parent_id);

			$element=new ButtonGroup("summernote-buton-group noprint");
			$element->addButton($btn);
			$element->addElement($inp);
			$element->addButton($btns);
			$element->addButton($print);
			$element->setMax(1000, "");
		}else if(startsWith($type,'file') !== false){
			if(startsWith($type,'file-single-image') || startsWith($type,'file-single-camera')){
				$cmm = startsWith($type,'file-single-camera') ? "camera" : "image";
				$crop_ratio = "";
				$matches = array();
				if(preg_match('/^file-single-(image|camera)(?:-([1-9][0-9]*)x([1-9][0-9]*))?$/', $type, $matches)){
					$cmm = $matches[1];
					if(isset($matches[2], $matches[3])){
						$crop_ratio = $matches[2]."x".$matches[3];
					}
				}
				$action = "uploadfile(".json_encode($title).",".json_encode($c).",'single',".json_encode($cmm).",".json_encode($crop_ratio).")";
				$upload_value = $value;
				$image_source = self::resolveImageSource($value);
				$image  = new Img($c, $name, $image_source);
				$image  ->addClass(" image-uploader ");
				$image  ->setAction($action);
				$image  ->addAtribute(" data-upload-value", htmlspecialchars((string)$upload_value, ENT_QUOTES, 'UTF-8'));
				$image  ->addAtribute(" data-crop-ratio", htmlspecialchars($crop_ratio, ENT_QUOTES, 'UTF-8'));
				$image->setInputClass("input-".$parent_id);

				$element =  $image;
			}else if(startsWith($type,'file-single-compress')){
				$action = "uploadfile('".$title."','".$c."','single','compress')";
				if($value==""){
					$value = "smis-framework/smis/image/upload-image.png";
				}else{
					$value = "smis-upload/".$value;
				}
				$image  = new Img($c, $name, $value);
				$image  ->addClass(" image-uploader ");
				$image  ->setAction($action);
				$image->setInputClass("input-".$parent_id);
				$element =  $image;
			}else if(self::parseSecretType($type) !== null){
				$btn=new Button("","", "");
				$action = "uploadfile("
					.htmlspecialchars(json_encode($title), ENT_QUOTES, 'UTF-8').","
					.htmlspecialchars(json_encode($c), ENT_QUOTES, 'UTF-8').","
					."'single','secret','',"
					.htmlspecialchars(json_encode($type), ENT_QUOTES, 'UTF-8')
					.")";
				$btn->setAction($action);
				$btn->setClass("btn-warning");
				$btn->setIsButton(Button::$ICONIC);
				$btn->addAtribute("data-content", "Upload Secret File (Single, Non-Script)");
				$btn->addAtribute("data-toggle", "popover");
				$btn->addAtribute("data-placement", "top");
				$btn->setIcon("fa fa-lock");

				$inp = new Text($c, $name, $value);
				$inp->setPlaceHolder($placeholder);
				$inp->setDisabled($disabled);
				$inp->setClass("smis-one-option-input");
				$inp->setInputClass("input-".$parent_id);

				$element=new InputGroup("");
				$element->addComponent($inp);
				$element->addComponent($btn);
			}else{
				$model		= 'multiple';
				$filetype	= "all";
				$split		= explode("-",$type);
				if(isset($split[1])){
					$model	= $split[1];
				}
				if(isset($split[1])){
					$filetype = $split[2];
				}
				$btn=new Button("","", "");
				$btn->setAction("uploadfile('".$title."','".$c."','".$model."','".$filetype."')");
					
				if($model=='multiple') $btn->setClass("btn-primary");
				else $btn->setClass("btn-info");
				$btn->setIsButton(Button::$ICONIC);
					
				$icon="fa ";
				switch ($filetype){
					case "image" : $icon.="fa-file-image"; break;
					case "video" : $icon.="fa-file-video"; break;
					case "audio" : $icon.="fa-file-audio"; break;
					case "archive" : $icon.="fa-file-archive"; break;
					case "code" : $icon.="fa-file-code"; break;
					case "document" : $icon.="fa-file-pdf"; break;
					default : $icon.="fa-file"; break;
				}
					
				$content = "Upload ".$model.($model=="single"?" File":" Files")." of ".($filetype=="all"?"any ":ucfirst($filetype))." filetype";
				$btn->addAtribute("data-content", $content);
				$btn->addAtribute("data-toggle", "popover");
				$btn->addAtribute("data-placement", "top");
				$btn->setIcon($icon);
                $inp = new Text($c, $name, $value);
                $inp ->setPlaceHolder($placeholder);
				$inp->setDisabled($disabled);
				$inp->setClass("smis-one-option-input");
				$inp->setInputClass("input-".$parent_id);
					
				$element=new InputGroup("");
				$element->addComponent($inp);
				$element->addComponent($btn);
			}
		}else if(startsWith($type,'draw') !== false){
			$split=explode("-",$type);
			if($split[1]=="component"){
                		$idx         = substr($type,15);
                		$action_name = "_sdraw.showDrawingID('#".$idx."','#".$c."');";
            }else{
                $filename    = substr($type,9);
                $action_name = "_sdraw.showDrawing('".$filename."','#".$c."');";
            }
            
			$btn = new Button("","",$name);
			$btn->setIsButton(Button::$ICONIC_TEXT);
			$btn->setAction($action_name);
			$btn->addAtribute("data-content", "Image Editor");
			$btn->addAtribute("data-toggle", "popover");
			$btn->addAtribute("data-placement", "top");
			$btn->setIcon("fa fa-paint-brush");
            		$btn->setClass("btn-primary");
			$inp = new Hidden($c, $name, $value);
			$inp->setInputClass("input-".$parent_id);
			$inp->setDisabled($disabled);
            		$element = new InputGroup("");
			$element ->addComponent($inp);
			$element ->addComponent($btn);
		}else if(startsWith($type,'gps') !== false){
			$split 		 = explode("|",$type);
			$action      = $split[1];
			$lat   		 = $split[2];
			$lon   		 = $split[3];
			
			$action_name = "_sgps.show(".$action.",".$lat.",".$lon.",'".$c."');";
			
			
			$btn = new Button("","","");
			$btn->setIsButton(Button::$ICONIC_TEXT);
            $btn->setAction($action_name);
			$btn->addAtribute("data-content", "GPS Picker");
			$btn->addAtribute("data-toggle", "popover");
			$btn->addAtribute("data-placement", "top");
			$btn->setIcon("fa fa-map-marker");
			$btn->setClass("btn-primary btn-gps");
            $element = $btn;
            

            $inp=new Text($c, $name, $value);
			$inp->setInputClass("input-".$parent_id);
            $inp->setPlaceHolder($placeholder);
			$inp->setDisabled($disabled);
			$inp->setClass("smis-one-option-input");
            $inp->setEmpty($empty);
			if(!isset($split[4]) || $split[4]!="no"){
				$inp->addAtribute("onClick",$action_name);
			}
            if($next_enter!=NULL ) {
				$inp->addAtribute("data-next-enter",$next_enter);
			}
			if($autofocus ) {
				$inp->addAtribute("autofocus");
			}
			$element=new InputGroup("");
			$element->addComponent($inp);
			$element->addComponent($btn);	
		}else if(strpos($type,'chooser') !== false){
			$split	= explode("-",$type);
			$action	= "";
			$param	= "";
            $judul	= "";
            $size   = "normal_model";
			if(isset($split[1])){
				$action=$split[1];
			}
			if(isset($split[2])){
				$param = $split[2];
				$judul = $param;
			}
			
			if(isset($split[3])){
				$judul=$split[3];
            }
            
            if(isset($split[4])){
				$size=$split[4];
			}
			
			$btn=new Button($title."_chooser_".$column,"", "");
			$btn->setClass("btn-primary");
			$btn->setIsButton(Button::$ICONIC);
			$btn->setIcon("fa fa-list-alt");
			$btn->setAction($action.".chooser('".$title."','".$c."','".$param."',".$param.",'".$judul."','".$size."')");
            $inp=new Text($c, $name, $value);
			$inp->setInputClass("input-".$parent_id);
            $inp->setPlaceHolder($placeholder);
			$inp->setDisabled($disabled);
			$inp->setClass("smis-one-option-input");
			$inp->setEmpty($empty);
			if($next_enter!=NULL ) {
				$inp->addAtribute("data-next-enter",$next_enter);
			}
			if($autofocus ) {
				$inp->addAtribute("autofocus");
			}
			$element=new InputGroup("");
			$element->addComponent($inp);
			$element->addComponent($btn);			
		}else if(strpos($type,'signature') !== false ){
			global $db;
			$str = explode("-",$type);
			$width = isset($str[1])?$str[1]:200;
			$height = isset($str[2])?$str[2]:100;
			$str = isset($str[3])?$str[3]:"Reset";
			
			$html = '<div  class="sigPad signature-pad">';
				$html .= '<ul class="sigNav" style="display: block;" >';
					$html .= '<li class="clearButton" style="display: list-item;  " ><a href="#clear">'.getLanguage($db,$str).'</a></li>';
				$html .= '</ul>';
				$html .= '<div class="sig sigWrapper current" style="display: block;  width:'.$width.'px; height:'.$height.'px;" >';
					$html .= '<canvas class="pad input-'.$parent_id.' " name="'.$name.'" id="'.$c.'" '.($empty==null?'empty="y"':'empty="'.$empty.'"').' width="'.$width.'px" height="'.$height.'px"></canvas>';
					$html .= '<input type="hidden" id="'.$c.'_output" name="'.$c.'_output" class="output">';
				$html .= '</div>';
			$html .= '</div>';
			$element = new Html($c,$name,$html);
		}
		
		if(($type=='text' || $type=='textarea' || $type=='date' || $type=='time' || $type=='datetime' || $type=='hidden' || $type=='money' || $type=='fmoney') && $tipical!=null){
            $element->setTypical($tipical);
            $element->setPlaceHolder($placeholder);
		}
		if($empty!=null && ($type=='text' || $type=='textarea' || $type=='datetime' || $type=='date' || $type=='time' || $type=='select' || $type=='money' || $type=='fmoney' ) ){
			$element->setEmpty($empty);
		}
		$element->setDisabled($disabled);
		
		if($option!=null) {
			$opt = explode("|",$option);

			$btn_more = new Button("", "", "");
			$btn_more->setIsButton(Button::$ICONIC);
			$btn_more->setIcon(isset($opt[1])?$opt[1]:"fa fa-share");
			$btn_more->setAction($opt[0].".more_option('".$c."')");
			$btn_more->setClass(" btn btn-primary");
			if(is_a($element, "InputGroup")){
				$elmt=$element->getElement(0);
				$elmt->setClass("smis-two-option-input");
				$element->addComponent($btn_more);
			}else{
				$telement=$element;
				$telement->addClass("smis-one-option-input");
				$element=new InputGroup("");
				$element->addComponent($telement);
				$element->addComponent($btn_more);
			}
		}
		if($autofocus && is_a($element, 'HTML')) {
			$element->addAtribute("autofocus");
		}
		if($next_enter!=NULL && is_a($element, 'HTML')) {
			$element->addAtribute("data-next-enter",$next_enter);
		}	
		return $element;
	}

	private static function resolveImageSource($value){
		$value = trim((string)$value);
		if($value === ""){
			return "smis-framework/smis/image/upload-image.png";
		}
		if(preg_match('#^(https?:)?//#i', $value)
			|| preg_match('#^data:image/(?:png|jpeg|gif|webp);base64,#i', $value)
			|| substr($value, 0, 1) === "/"
			|| (strpos($value, "/") !== false && strpos($value, "../") === false)
			|| strpos($value, "smis-upload/") === 0){
			return $value;
		}
		return "smis-upload/".$value;
	}

	private static function parseSecretType($type){
		if(!function_exists("smis_secret_parse_type")){
			$secretLib = __DIR__ . "/../../../smis-base/functions/smis-libs-function-secret.php";
			if(is_file($secretLib)){
				require_once $secretLib;
			}
		}
		if(function_exists("smis_secret_parse_type")){
			return smis_secret_parse_type($type);
		}
		return null;
	}
}
