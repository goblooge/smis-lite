<?php 


class OrderHIstoryMiniTable extends Table{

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
		if(($this->content!=NULL && $this->content!="") || count($this->content)>0 ){
			foreach($this->content as $d){
                $click = $this->action.".set_focus(".$d['id'].",".($d['Status']==""?1:0).",this)";
                $cls = (trim($d['Status'])==""?"new-order":"");
                $content.="<tr class='bottom-result btitle ".$cls."'  >";
                    $content.="<td  width='15%'>";
                        $content.="<div style='padding:10px; font-weight:800; border-bottom:solid 1px black' onclick='".$click."'>".$d['Order Number']."</div>";                        
                    $content.="</td>";
                    $content.="<td width='70%' >";
                        $desk = "";
                        if(isset($d['Desk']) && trim($d['Desk'])!=""){
                            $desk = "<br><small>Desk ".$d['Desk']."</small>";
                        }
                        $content.="<div style='padding:10px; font-weight:800;text-align:center; border-bottom:solid 1px black' onclick='".$click."'>".$d['Name'].$desk."</div>";                        
                    $content.="</td>";
                    $content.="<td width='15%'>";
                        $content.="<div style='padding:10px; font-weight:800;text-align:center; border-bottom:solid 1px black'  onclick='".$click."'>".$d['Order Type']."</div>";                        
                    $content.="</td>";
                $content.="</tr>";
            }
		}else{
            $content.="<tr class='bottom-result'>";
                    $content.="<td colspan='20'>";
                        $content.="<div class='btitle'><h2>No Order</h2></div>";  
                    $content.="</td>";
                $content.="</tr>";
        }
		return $content;
	}
}
