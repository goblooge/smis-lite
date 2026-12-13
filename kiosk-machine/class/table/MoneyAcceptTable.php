<?php
class MoneyAcceptTable extends Table{

    public function getPrintedElement($p,$f){
        global $db; 
        $dbtable = new DBTable($db,"kiosk_money_log");
        $log = $dbtable ->select(array("id"=>$p->id_access_log));
        $table   = new TablePrint("");
        $table->setDefaultBootrapClass(true);
        $table->setMaxWidth(true);

        $table->addColumn("DETAIL DATA",2,1);
        $table->commit("title");
        
        $table->addColumn("Time",1,1);
        $table->addColumn(ArrayAdapter::format("date d M Y H:i:s",$log->c_time),1,1);
        $table->commit("body");
        $table->addColumn("Menu",1,1);
        $table->addColumn($log->menu,1,1);
        $table->commit("body");
        $table->addColumn("Machine",1,1);
        $table->addColumn($log->kiosk,1,1);
        $table->commit("body");
        
        if($log->photo!="" && file_exists("smis-temp/".$log->photo)){
            $table->addColumn("<strong>PHOTO</strong>",2,1);
            $table->commit("body");
            $table->addColumn("<img src='".get_base_url()."smis-temp/".$log->photo."' style='width:100%;height:auto;max-width:400px;'>",2,1);            
            $table->commit("body");
        }
        return $table->getHtml();

    }

}