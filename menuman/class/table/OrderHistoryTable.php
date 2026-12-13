<?php 


class OrderHistoryTable extends Table{

    public function getHtmlDesktop(){
        $table_content  = "";
		$table_content .= "<div class='".$this->class."' id='print_table_".$this->name."'>";
		$table_content .= "<div id='fix_table_".$this->name."' class='fixedheader noprint fixed'></div>";
		$table_content .= "<table data-fix-header='".($this->is_fix_header?"y":"n")."' class='table table-bordered table-hover table-striped table-condensed ' id='table_".$this->name."' >";			
			$header			= "";
			$body			= $this->getBody();
			$footer			= "";
			if($this->footer_visibility){
				$footer		= "";
			}
			if(!$this->control_position) {
				$table_content .= $header.$body.$footer;
			}else{
				$table_content .= $footer.$header.$body;
			}
		$table_content .= "</table>";		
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
                $content.="<tr>";
                $content.= "<td>";
            }
			foreach($this->content as $d){
                
                $class = '';
                if(isset($d['smis-tr-class'])){
                    $class = $d['smis-tr-class'];
                }
                if(!isset($d['id'])|| $d['id']=="" || $d['id']=="0"){
                    $content.="<tr class='bottom-result'>";
                        $content.="<td colspan='20'>";
                            $content.="<div class='btitle'>".$d['Name']."</div>";    
                            $content.="<div class='bmoney'><strong>".$d['Total']."</strong></div>";    
                            $content.="<div class='btotal'><strong>".$d['Order Number']."</strong></div>";    
                        $content.="</td>";
                    $content.="</tr>";
                    continue;
                }

                $content.="<tr data-id='".$d['id']."' class='".$class."'  >";
                
                $sta = "<a class='btn btn-primary btn-right'>".($d['Status']=="" ? "New" : $d['Status'])."</a>";
                if($d['Status']=="Accept" || $d['Status']=="Accepted" || $d['Status']=="Preparing" || $d['Status']=="Ready"){
                    $sta = "<a class='btn btn-success btn-right'><i class='fa fa-check'></i> ".$d['Status']."</a>";
                }else if($d['Status']=="Reject" || $d['Status']=="Rejected" || $d['Status']=="Cancelled" || $d['Status']=="Disposed"){
                    $sta = "<a class='btn btn-danger btn-right'><i class='fa fa-trash'></i> ".$d['Status']."</a>";
                }else if($d['Status']=="Delivered"){
                    $sta = "<a class='btn btn-warning btn-right'><i class='fa fa-check'></i> Delivered</a>";
                }
                // $icon = $d['Service']=="pickup"?"<i class='fa fa-store' > Collection</i>":"<i class='fa fa-shipping-fast' > Shop</i>";
                // $desc = $d['Service']=="pickup"?$d['Pickup']:$d['Delivery'];

                $finalccontent = "<div><strong>Order No. ".$d['Order Number']."</strong> <span class='fright'><strong>".$d['Total']."</strong></span></div>";
                // $finalccontent .= "<div><strong>".$d['Name']."</strong> | ".$icon." </div>";
                $finalccontent .= "<div><strong>".$d['Name']."</strong></div>";
                // $finalccontent .= "<div><small>".$desc."</small></div>";
                // $finalccontent .= "<div><small class='btn btn-success'>".$d['Service']."</small></div>";
                // $finalccontent .= "<div><small>".$d['Note']."</small></div>";
                $delivery = '';
                if($d["Delivery"]){
                    $delivery = "<small class='btn btn-success mg-left'>at ".$d['Delivery']."</small>";
                }
                $desk = "";
                if(isset($d['Desk']) && trim($d['Desk'])!=""){
                    $desk = "<small class='btn btn-warning mg-left'>Desk ".$d['Desk']."</small>";
                }
                $finalccontent .= "<div><small class='btn btn-success'>".ucwords($d['Service'])."</small>".$delivery.$desk."".$sta."</div>";

                $content.="<td ".($this->row_action==""?"":"onClick=\"".$this->action.".".$this->row_action."('".$d['id']."')\"")." >".$d['No.']."</td>"; 
                $content.="<td  colspan='15' ".($this->row_action==""?"":"onClick=\"".$this->action.".".$this->row_action."('".$d['id']."')\"")." >".$finalccontent."</td>";

              
                $content.="</tr>";
					
				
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
}
