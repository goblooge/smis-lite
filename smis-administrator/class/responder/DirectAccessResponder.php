<?php 

class DirectAccessResponder extends DBResponder{
    public function detail(){
        $this->getDBTable()->setFetchMethode(DBTable::$ARRAY_FETCH);
        $x		= $this->select();
        $id		= $_POST['id'];
        
        $table	= new TablePrint("");
        $table	->setDefaultBootrapClass(true);
        $table	->setMaxWidth(false);

        $table ->addColumn("Provider",1,1)
                ->addColumn($x['provider'],1,1)
                ->commit("body");
        $table ->addColumn("Seervice",1,1)
                ->addColumn($x['service'],1,1)
                ->commit("body");
        $table ->addColumn("Password",1,1)
                ->addColumn($x['password'],1,1)
                ->commit("body");
        $table ->addColumn("Autonomous",1,1)
                ->addColumn($x['autonomous'],1,1)
                ->commit("body");
        $table ->addColumn("Access",1,1)
                ->addColumn((isset($x['is_secret']) && $x['is_secret']*1==1)?"Private / Require Login":"Public",1,1)
                ->commit("body");
        $table ->addColumn("Status",1,1)
                ->addColumn((isset($x['is_disable']) && $x['is_disable']*1==1)?"Disabled":"Enabled",1,1)
                ->commit("body");
        $table ->addColumn("VPath",1,1)
                ->addColumn($x['vpath'],1,1)
                ->commit("body");

        $base_url = get_base_url();
        if($base_url==""){
            $base_url=curPageURLNoParam();
        }

        $base_no_index = $base_url;

        global $db;
        if(getSettings($db,"smis-pwa-enabled","0")=="1"){
                if(substr($base_url, -1)=="/"){
                        $base_url .= "index.php";   
                } else{
                        $base_url .= "/index.php";
                }
        }

        
        $tiny = "?smis_direct=".urlencode($x['service'])."&sdp=".urlencode($x['password'])."&sda=".urlencode($x['autonomous']);
        $tiny = $base_url.$tiny;
        $table  ->addColumn("URL",1,1)
                ->addColumn("<pre>".$tiny."</pre>",1,1)
                ->commit("body");

        $btn = new Button("","","Test Link");
        $btn ->setIsButton(Button::$ICONIC_TEXT);
        $btn ->setIcon("fa fa-link");
        $btn ->setClass("btn btn-special");
        $btn ->setHRef(" ".$tiny." ");
        $btn ->addAtribute(" target ","_blank");
        
        $table  ->addColumn("",1,1)
                ->addColumn($btn->getHtml(),1,1)
                ->commit("body");
        
        $base_no_index = str_replace("index.php","",$base_no_index);
        $tiny = "/".$x['vpath'];
        $tiny = $base_no_index."/".$tiny;
        $tiny = preg_replace('#(?<!:)/{2,}#', '/', $tiny);
        $table  ->addColumn("VPath",1,1)
                ->addColumn("<pre>".$tiny."</pre>",1,1)
                ->commit("body");

        $btn = new Button("","","Test VPath");
        $btn ->setIsButton(Button::$ICONIC_TEXT);
        $btn ->setIcon("fa fa-link");
        $btn ->setClass("btn btn-special");
        $btn ->setHRef(" ".$tiny." ");
        $btn ->addAtribute(" target ","_blank");

        $table  ->addColumn("",1,1)
                ->addColumn($btn->getHtml(),1,1)
                ->commit("body");
        return $table->getHtml();
     }
}
