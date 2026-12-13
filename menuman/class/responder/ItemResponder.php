<?php 
class ItemResponder extends DBResponder{

    public function command($command){
        if($command=="save" && $_POST['clone']=="1"){
            $this->response_pack = ResponsePackage::getInstance();
            $content		 = null;
            $content		 = $this->cloning($_POST['id']);
			$this->response_pack->setContent($content);
			$this->response_pack->setStatus(ResponsePackage::$STATUS_OK);
			if($content['success']==0){
                $this->response_pack->setAlertVisible(true);
                $this->response_pack->setAlertContent("Saving Fail", "Clone Process Fail.. See Log to Trace Error", ResponsePackage::$TIPE_WARNING);
            }else{
                $this->response_pack->setAlertVisible(true);
                $this->response_pack->setAlertContent("Data Saved", "Clone Success", ResponsePackage::$TIPE_INFO);                
            }
            return $this->response_pack->getPackage();
        }else{
            return parent::command($command);
        }
    }

    // public function view(){
	// 	$number				 = (isset($_POST['number']) && $_POST['number']!="")?$_POST['number']:0;
	// 	$max				 = isset($_POST['max'])?$_POST['max']:"10";
		
	// 	if(!$this->dbtable->isOrder() && isset($_POST['sorter']) && count($_POST['sorter'])>0 ){
	// 		$this->dbtable->setOrder(implode(" , ",$_POST['sorter']),true);
	// 	}
	// 	$kriteria = "";
	// 	if(isset($_POST['filter']) && count($_POST['filter'])>0 ){
	// 		foreach($_POST['filter'] as $f){
	// 			$col = $f['column'];
	// 			$template = $f['template'];
	// 			$value = $f['value'];
	// 			$template = str_replace("#",$value,$template);
	// 			$this->dbtable->addCustomKriteria(NULL," $col $template ");
	// 		}
	// 	}else{
	// 		$kriteria			 = isset($_POST['kriteria'])?$_POST['kriteria']:""; 
	// 		$kriteria			 = $this->dbtable->escaped_string($kriteria);
	// 	}
	// 	// if(!$this->dbtable->isShowAll())
	// 	$this->dbtable->setMaximum($max);		
	// 	$d					 = $this->dbtable->view($kriteria,$number);
	// 	$page				 = $d['page'];
	// 	$data				 = $d['data'];
	// 	$max_page			 = $d['max_page'];
	// 	$this->adapter->setResponsePackage($this->response_pack);
	// 	$this->adapter->setNumber($page*$max);
	// 	$uidata				 = $this->adapter->getContent($data);
		
	// 	$this->uitable->setContent($uidata);
	// 	$list				 = $this->uitable->getBodyContent(getUserDevice()=="phone");
	// 	$pagination			 = $this->uitable->getPagination($page,3,$max_page);		
	// 	$json['list']		 = $list;
	// 	if(!$this->debug) {
	// 		unset($d['custom_kriteria']);
	// 		unset($d['query']);
	// 	}
	// 	$json['debug']		 = $this->debug;
	// 	$json['dbtable']	 = $d;
	// 	if($this->include_adapter_data){
	// 		$json['adapter'] = $uidata;
	// 	}
	// 	if($this->include_raw_data){
	// 		$json['raw']	 = $data;
	// 	}
	// 	$json['pagination']	 = $pagination->getHtml();
	// 	$json['number']		 = $page;
	// 	$json['number_p']	 = $number;
	// 	$this->afterView();
	// 	return $json;
	// }

    public function cloning($id){
        global $db;
        $data = $this->postToArray();
        unset($data['id']);
        $this->getDBTable()->insert($data);
        $id_item = $this->getDBTable()->get_inserted_id();
        
        $krvariant = new DBTable($db,"mm_variant");
        $krvarmod = new DBTable($db,"mm_variant_modifier");

        $krvariant->addCustomKriteria("id_item","='".$id."' ");
        $krvariant->setShowAll(true);
        $variant = $krvariant->getData();
        foreach($variant as $v){
            $var = (array) $v;
            unset($var['id']);
            $var['id_item']   = $id_item;
            $krvariant->insert($var);
            $id_variant = $krvariant->get_inserted_id();

            $krvarmod->addCustomKriteria("id_variant","='".$v->id."' ");
            $krvarmod->setShowAll(true);
            $varmod = $krvarmod->getData();

            //loop variant modifier
            foreach($varmod as $vm){
                $varmod = (array) $vm;
                unset($varmod['id']);
                $varmod['id_variant'] = $id_variant;
                $varmod['id_item']    = $id_item;
                $krvarmod->insert($varmod);
            }
        }
        return array("success"=>1,"id"=>$id);
    }



}