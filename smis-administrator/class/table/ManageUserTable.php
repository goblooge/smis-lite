<?php 

class ManageUserTable extends Table{
    public function getBodyContent($is_phone=false){
        if($is_phone && !$this->force_non_phone){
            return parent::getBodyContent($is_phone);
        }

        $content = "";
        foreach($this->body_before as $h){
            $content .= $h;
        }

        if($this->content!=NULL){
            $colspan = count($this->header) + ($this->is_action ? 1 : 0);
            foreach($this->content as $d){
                $class = isset($d['smis-tr-class']) ? $d['smis-tr-class'] : "";
                $id = isset($d['id']) ? $d['id'] : "";
                $this->current_data = $d;

                $content .= "<tr data-id='".$id."' class='manage-user-card-row ".$class."'>";
                $content .= "<td colspan='".$colspan."'>";
                $content .= $this->getUserCardHtml($d, $id);
                $content .= "</td>";
                $content .= "</tr>";
            }
        }

        foreach($this->body_after as $h){
            $content .= $h;
        }

        return $content;
    }

    protected function getUserCardHtml($data, $id){
        $profile = isset($data['Name']) ? $data['Name'] : "";
        $action = "";
        if($this->is_action && $id!=""){
            $action = $this->getContentButton($id)->getHtml();
        }

        $fields = array(
            "Username",
            "Email",
            "Authority",
            "Last IP",
            "Last Login",
            "Last Seen",
            "Last Change",
            "Allow All",
            "Access",
            "Disabled",
            "Module"
        );

        $html = "<div class='manage-user-card'>";
        $html .= "<div class='manage-user-card-profile'>".$profile."</div>";
        $html .= "<div class='manage-user-card-content'>";
        $html .= "<div class='manage-user-card-action'><span class='manage-user-card-label'>Action</span><div class='manage-user-card-action-buttons'>".$action."</div></div>";
        foreach($fields as $field){
            $value = isset($data[$field]) ? $data[$field] : "";
            $html .= $this->getUserCardFieldHtml($field, $value);
        }
        $html .= "</div>";
        $html .= "</div>";
        return $html;
    }

    protected function getUserCardFieldHtml($label, $value){
        $safeLabel = htmlspecialchars($label, ENT_QUOTES);
        return "<div class='manage-user-card-field manage-user-card-field-".strtolower(str_replace(" ", "-", $safeLabel))."'>".
                    "<span class='manage-user-card-label'>".$safeLabel."</span>".
                    "<div class='manage-user-card-value'>".$value."</div>".
                "</div>";
    }

    protected function getFooterReguler(){
        if(!$this->footer_control_visibility && count($this->footer_before)==0 && count($this->footer_after)==0 ){
			return "";
        }

        $foot = $this->control_position?"thead":"tfoot";
        $totalColumn = count($this->header);
		if($this->is_action){
			$totalColumn++;
        }
        if($this->bulk_delete_enabled){
            $totalColumn++;
        }

        $content = "<$foot class='noprint manage-user-card-footer-wrap'>";
        foreach($this->footer_before as $h){
            $content .= $h;
        }

        if($this->footer_control_visibility){
            $content .= "<tr class='inverse manage-user-card-footer-row'>";
            $content .= "<td colspan='".$totalColumn."'>";
            $content .= "<div class='manage-user-card-footer'>";
            $content .= "<div class='manage-user-card-footer-search'>".$this->getSearch()."</div>";
            $content .= "<div class='manage-user-card-footer-actions'>".$this->getHeaderGroupButton()->getHtml()."</div>";
            $content .= "<div class='manage-user-card-footer-pagination' id='".$this->name."_pagination'>";
            if($this->show_pagination){
                $content .= $this->getPagination(0, 3, 10)->getHtml();
            }
            $content .= "</div>";
            $content .= "<div class='manage-user-card-footer-limit'>";
            if($this->show_limitation){
                $content .= "<span class='manage-user-card-footer-label'>Rows</span>".$this->getNumber();
            }
            $content .= "</div>";
            $content .= "</div>";
            $content .= "</td>";
            $content .= "</tr>";
        }

        foreach($this->footer_after as $h){
            $content .= $h;
        }
        $content .= "</$foot>";
        return $content;
    }

    public function getContentButton($id){
		$bgroup	= new ButtonGroup('noprint');
		if($id=="" || $id=="0") {
			return $bgroup;
		}

		if($this->current_data['Module']!=""){
			$edit   = new Button($this->name."_edit", "","Edit");
			$edit   ->setAction($this->action.".warning_cant_edit('".$id."')")
					->setClass("btn-warning")
					->setAtribute("data-content='Edit' data-toggle='popover'")
					->setIcon("fa fa-edit")
					->setIsButton(Button::$ICONIC);
			$bgroup ->addElement($edit);

			$edit   = new Button($this->name."_edit", "","Reset");
			$edit 	 ->setIsButton(Button::$ICONIC)
					->setAction($this->action.".reset('".$id."')")
					->setIcon("fa fa-sync-alt")
					->setClass("btn-info");
			$bgroup ->addElement($edit);

			$access  = new Button("","","Access");
			$access  ->setIsButton(Button::$ICONIC)
					->setAction($this->action.".access('".$id."')")
					->setIcon("fa fa-key")
					->setClass("btn-inverse");
			$bgroup ->addElement($access);

			$event_subscribe = new Button("","","Event Subscribe");
			$event_subscribe ->setIsButton(Button::$ICONIC)
					->setAction($this->action.".event_subscribe('".$id."')")
					->setIcon("fa fa-bell")
					->setClass("btn-inverse");
			$bgroup ->addElement($event_subscribe);

			$bind_device = new Button("","","Bind Device");
			$bind_device ->setIsButton(Button::$ICONIC)
					->setAction($this->action.".bind_device('".$id."')")
					->setIcon("fa fa-mobile-alt")
					->setClass("btn-inverse");
			$bgroup ->addElement($bind_device);

			$enabled  = new Button("","","Enable");
			$enabled  ->setIsButton(Button::$ICONIC)
					->setAction($this->action.".enable_user('".$id."')")
					->setIcon("fa fa-check")
					->setClass("btn-inverse");
			$bgroup ->addElement($enabled);

			$disabled  = new Button("","","Disable");
			$disabled  ->setIsButton(Button::$ICONIC)
					->setAction($this->action.".disable_user('".$id."')")
					->setIcon("fa fa-times")
					->setClass("btn-inverse");
			$bgroup ->addElement($disabled);
			return $bgroup; 
		}

		$bgroup->setMax($this->content_button_max, $this->content_button_default);
		if($this->model==self::$EDIT || $this->model==self::$BOTH || $this->enabled_all_content_button){
			if($this->edit_button_enable && $this->current_data['Deleted']!="Deleted"){
				$edit   = new Button($this->name."_edit", "","Edit");
				$edit   ->setAction($this->action.".edit('".$id."')")
					    ->setClass("btn-warning")
					    ->setAtribute("data-content='Edit' data-toggle='popover'")
					    ->setIcon("fa fa-edit")
					    ->setIsButton(Button::$ICONIC);
				$bgroup ->addElement($edit);
			}
			
			if($this->delete_button_enable && $this->current_data['Deleted']!="Deleted" && $this->current_data['Authority']!='administrator'){
				$delete	 = new Button($this->name."_del", "","Delete");
				$delete	 ->setAction($this->action.".del('".$id."')")
						 ->setClass("btn-danger")
						 ->setAtribute("data-content='Delete' data-toggle='popover'")
						 ->setIcon("fa fa-trash")
						 ->setIsButton(Button::$ICONIC);
				$bgroup ->addElement($delete);
			}			
			if($this->print_element_button_enable && $this->current_data['Deleted']!="Deleted") {
				$print	 = new Button($this->name."_printelement", "","Print");
				$print	 ->setAction($this->action.".printelement('".$id."')")
						 ->setClass("btn-inverse")
						 ->setAtribute("data-content='Print' data-toggle='popover'")
						 ->setIcon("fa fa-print")
						 ->setIsButton(Button::$ICONIC);
				$bgroup	 ->addElement($print);
			}			
			if($this->print_element_preview_button_enable && $this->current_data['Deleted']!="Deleted") {
				$preview  = new Button($this->name."_printpreviewelement", "","Print");
				$preview  ->setAction($this->action.".print_preview('".$id."')")
						  ->setClass("btn-info")
						  ->setAtribute("data-content='Print Preview' data-toggle='popover'")
						  ->setIcon("fa fa-print")
						  ->setIsButton(Button::$ICONIC);
				$bgroup	  ->addElement($preview);
			}			
			if($this->excel_element_button_enable && $this->current_data['Deleted']!="Deleted") {
				$excel	  = new Button($this->name."_excel_element", "","Print");
				$excel	  ->setAction($this->action.".excel_element('".$id."')")
						  ->setClass("btn-succes")
						  ->setAtribute("data-content='Excel' data-toggle='popover'")
						  ->setIcon("fa fa-file-excel-o")
						  ->setIsButton(Button::$ICONIC);
				$bgroup	  ->addElement($excel);
			}
			if($this->pdf_element_button_enable && $this->current_data['Deleted']!="Deleted") {
				$pdf	  = new Button($this->name."pdf_element", "","Print");
				$pdf	  ->setAction($this->action.".pdf_element('".$id."')")
						  ->setClass("btn")
						  ->setAtribute("data-content='Excel' data-toggle='popover'")
						  ->setIcon("fa fa-file-pdf-o")
						  ->setIsButton(Button::$ICONIC);
				$bgroup	  ->addElement($pdf);
			}            
            if($this->detail_button_enable && $this->current_data['Deleted']!="Deleted" ){
				$detail	  = new Button($this->name."_detail", "","Detail");
				$detail	  ->setAction($this->action.".detail('".$id."')")
						  ->setClass("btn-info")
						  ->setAtribute("data-content='Detail' data-toggle='popover'")
						  ->setIcon("fa fa-eye")
						  ->setIsButton(Button::$ICONIC);
				$bgroup	  ->addElement($detail);
			}			
			foreach($this->content_button as  $slug=>$btn){
				if($this->current_data['Deleted']=="" && $slug=="restore"){
                    continue;
                }
                
                if($this->current_data['Deleted']=="Deleted" && ($slug=="reset" || $slug=="access" || $slug=="event_subscribe" || $slug=="bind_device" || $slug=="enable_user" || $slug=="disable_user") ){
                    continue;
                }

                $btn	  ->setAction($this->action.".".$slug."('".$id."')")
						  ->setId($this->name."_".$slug);
				$bgroup   ->addElement($btn);
			}

		}
		
		if($this->model==self::$SELECT || $this->model==self::$BOTH || $this->enabled_all_content_button){
			$btn	= new Button($this->name."_select", "","Select");
			$btn	->setAction($this->action.".select('".$id."')")
				   	->setClass("btn-info")
				   	->setAtribute("data-content='Pilih' data-toggle='popover'")
				   	->setIcon("fa fa-check")
					->setIsButton(Button::$ICONIC);
			$bgroup	->addElement($btn);
		}
		return $bgroup;
	}
}
