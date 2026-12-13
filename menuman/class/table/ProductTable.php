<?php 

class ProductTable extends Table{
    protected $span=1;
    protected $image_name;
    protected $name_item;
    protected $price_item;
    protected $description_item;
    protected $discount;
    protected $enabled_merchant_select;
    
    public function __construct($title,$span=1,$action=true){
        parent::__construct(array(),$title,null,$action);
        $this->enabled_merchant_select = true;
        $this->span=$span;
    }

    public function setMerchantSelect($enabled){
        $this->enabled_merchant_select = $enabled;
        return $this;
    }


    public function setSpan($span){
        $this->span = $span;
        return $this;
    }

    public function setProperty($image_name,$item_name,$price,$discount,$descrition){
        $this->image_name = $image_name;
        $this->name_item = $item_name;
        $this->price_item = $price;
        $this->discount = $discount;
        $this->description_item = $descrition;
        return $this;
    }

    public function getBodyContent($is_phone = false){
        $result = "";
        if($this->content!=null){
            foreach($this->content as $x){
                $ctx = "";
                if(isset($x['id'])){
                    $this->current_data=$x;
                    $ctx=$this->getContentButton($x['id'])->getHtml();
                }
                $result .= "<div class='product_span span".$this->span."' data-id='".$x['id']."'>";
                    $result .= "<div class='product'>";
                        if($this->name_item!=null)              $result .= "<div class='name'>".$x[$this->name_item]."</div>";
                        if($this->image_name!=null)             $result .= "<div class='image'>".$x[$this->image_name]."</div>";
                        if($this->description_item!=null)       $result .= "<div class='description'>".$x[$this->description_item]."</div>";                                    
                        
                        if($this->discount!=null){
                            if($this->price_item!=null)             $result .= "<div class='price'> <strike>".$x[$this->price_item]."</strike></div>";
                            if($this->discount!=null)               $result .= "<div class='discount'>".$x[$this->discount]."</div>";
                        }else{
                            if($this->price_item!=null)             $result .= "<div class='price'>".$x[$this->price_item]."</div>";
                        }                        
                        $result .= "<div class='action-btn'>".$ctx."</div>";
                    $result .= "</div>";
                $result .= "</div>";
            }
        }
        return $result;
    }

    public function getContentButton($id){
        $this->content_button_custom_enable = false;
        $bgroup = parent::getContentButton($id);

        foreach($this->content_button as  $slug=>$btn){
            if($slug=="out_of_stock" && $this->current_data['out_of_stock']=="0" || $slug=="available" && $this->current_data['out_of_stock']=="1" || $slug=="cloning" || $slug=="editing" || $slug=="del" || $slug=="handle" ){
                $btn	->setAction($this->action.".".$slug."('".$id."')")
                        ->setId($this->name."_".$slug);
                $btn    ->addAtribute(" data-id ",$id);
                $btn    ->setIsButton(Button::$ICONIC_TEXT);
                $bgroup ->addElement($btn);
            }
        }
		return $bgroup;
    }

    public function getSearch(){
        global $db;
        global $user;
        $cur_domain = getSession("kr-subdomain-login");//getSession("kr-current-item-subdomain");
        $cur_category = getSession("kr-current-item-category");

        require_once "smis-base/class/HelperData.php";
        $val = HelperData::getSelector($db,"mm_owner","subdomain","subdomain",$cur_domain,null,array("category","modifier"),array("subdomain"=>" ='".$cur_domain."'"));
        //if($cur_domain==null){
        //    $val[0]['default']=1;
        //}
        //$val[] = array("name"=>"","value"=>"","default"=>1);
        $select = new Select("s_subdomain","",$val);
        $select->setAction("myview()");
        $select->addClass("hide");

        //if($user->getPatron()=="Restaurant Owner"){
            //$kriteria = array("subdomain"=>" ='".getSession("kr-subdomain-login")."'");
            $category = HelperData::getSelector($db,"mm_category","name","id",$cur_category,null,array("subdomain"),null);
        //}else{
        //    $category = HelperData::getSelector($db,"mm_category","name","id",$cur_category,null,array("subdomain"));
        //    $kriteria = array(" id_child"=>" = 0 ");
        //}
        $category[] = array("name"=>"- - Select Category - -","value"=>"","default"=>$cur_category==""?1:0);

        $select_cat = new Select("s_category","",$category);
        $select_cat->setAction("myview()");

        $add 	= new Button($this->name."_add", "","Quick Add");
        $add 	->setAction($this->action.".show_add_form()")
            ->setClass("btn-primary")
            ->setAtribute("data-content='Add New Item' data-toggle='popover'")
            ->setIcon("fa fa-plus")
            ->setIsButton(Button::$ICONIC_TEXT);
		//$button_grup = $this->getSearchElement();
        $button_grup = new InputGroup();
        

        //$bg = new ButtonGroup();
        if($user->isAdministrator() && $this->enabled_merchant_select){
            $button_grup->addComponent($select);
        }
        $button_grup->addComponent($select_cat);
        $button_grup->addComponent($add);
		return "<span class='input-append '></span> </br> <span class='input-append  ".($this->is_search_visible?"":"hide")." '>  ".$button_grup->getHtml()."</span>";
	}

    public function getHtml(){
        $result = $this->getSearch();
		$result .= '<div class="row-fluid" id="'.$this->name.'_list" >';
            $result .= $this->getBodyContent();
		$result .= '</div>';
        if($this->footer_visibility){
            $elm = $this->getPagination(0,3,1);
            $result .= "<div class='".$this->name."_pagination'>".$elm->getHtml()."</div>";
        }
        $hidden		 = new Hidden($this->name."_number", $this->name."_number",'0');
        $max		 = new Hidden($this->name."_max", $this->name."_max",'10');
        $result .= $hidden->getHtml().$max->getHtml();
        return $result;
	}

    public function getPagination($active,$total,$max){
        if($active>=$max){
            return new Hidden("","","");
        }else{
            $but = new Button("load-more-btn","");
            $but->setIsButton(Button::$ICONIC);
            $but->setIcon("fa fa-angle-double-down");
            $but->addAtribute("val",($active*1+1));
            $but->setClass("btn");
            $but->setAction($this->name.".paginate(this)");
            return $but;
        }
	}
}