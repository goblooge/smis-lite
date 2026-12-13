<?php 
class MachineResponder extends DBResponder{

    public function save(){
        $wasRefill = false;
        if(isset($_POST['id']) && $_POST['id']!="" && $_POST['id']!="0"){
            $old = $this->getDBTable()->select($_POST['id']);
            $wasRefill = $old!=null && (string)(is_array($old)?$old['refill']:$old->refill)==="1";
        }
        if($_POST['refill']=="1"){
            global $user;
            $_POST['refill_by'] = $user->getUsername();
        }else{
            $_POST['refill_by'] = "";
        }
        $saved = parent::save();
        if(isset($_POST['id']) && $_POST['id']!="" && $_POST['id']!="0"){
            if($_POST['refill']=="1"){
                $this->getDBTable()->update(array("refill_last_by"=>$_POST['refill_by']),array("id"=>$_POST['id']));
            }else if($wasRefill){
                /** remember when refill ended so late refill reports are not given to the next customer */
                $this->getDBTable()->update(array("refill_off_time"=>date("Y-m-d H:i:s")),array("id"=>$_POST['id']));
            }
        }
        if (isset($_POST['name']) && trim($_POST['name']) != "") {
            $machineName = trim($_POST['name']);
            try {
                require_once "smis-base/class/MessageBrokerManager.php";
                $mbm = MessageBrokerManager::getInstance($this->getDB());
                $mbm->addEvent("kiosk-machine", "machine-event-" . $machineName, "Kiosk real-time event channel for " . $machineName, "", "", "", "", 1, 0, 0);
                $mbm->addEvent("kiosk-machine", "cash-inserted-" . $machineName, "Kiosk cash inserted event channel for " . $machineName, "", "", "", "", 1, 1, 0);
                $mbm->addEvent("kiosk-machine", "refill-updated-" . $machineName, "Kiosk refill updated event channel for " . $machineName, "", "", "", "", 1, 1, 0);
            } catch (Exception $e) {
            }
        }
        return $saved;
    }
    
    /* get the data detail */
    public function detail(){

        $tabulator = new Tabulator("","",Tabulator::$POTRAIT);
        

        $this->getDBTable()->setFetchMethode(DBTable::$ARRAY_FETCH);
        $x		= $this->select();
        $id		= $_POST['id'];
        $machine = $this->getDBTable()->select($id);
        $table	= new TablePrint("");
        $table	->setDefaultBootrapClass(true);
        $table	->addColumn("<h3>".$x['name']."</h3>",7,1,"title");
        $table	->setMaxWidth(false);
        foreach($this->column_detail as $name=>$ctx){
            $db_column = $ctx['column'];
            $db_value  = $x[$db_column];
            $format	   = $ctx['format'];
            if($format!="text"){
                $db_value = ArrayAdapter::format($format,$db_value);
            }
            if($name=="Last Money Inserted"){
                $query = "SELECT ctime FROM kiosk_event_log WHERE `message` LIKE '%Note Stacked By BILL_ACC%' AND machine = '$machine->name' ORDER by id DESC";
                $time = $this->getDB()->get_var($query);
                if($time!=null){
                    $this->getDBTable()->update(array("last_money_inserted"=>$time),array("id"=>$id));
                    $db_value = ArrayAdapter::format($format,$time);
                }
            }
            $table ->addColumn($name,3,1)
                ->addColumn($db_value,4,1)
                ->commit("body");
        }
        $tabulator->add("detail_x","Status",$table->getHtml(),"html","fa fa-list-alt");


        $table	= new TablePrint("");
        $btngrup    = new ButtonGroup("","","");
        if(getUserDevice()=="phone"){
            $btngrup->setMax(2,"Command");
        }else{
            $btngrup->setMax(10,"Command");
        }
        $runinvoker = $btngrup->add("","","Run Invoker","machine.add_command('".$x['id']."','invoker')","btn-primary","","fa fa-play");

        $btngrup->clearContent();
        $btngrup->add("","","Restart","machine.add_command('".$x['id']."','restart')","btn-warning","","fa fa-sync-alt");
        $btngrup->add("","","Shutdown","machine.add_command('".$x['id']."','shutdown')","btn-danger","","fa fa-power-off");
        
        $machineNameEsc = htmlspecialchars($x['name'], ENT_QUOTES, 'UTF-8');
        $eventNameEsc = "machine-event-" . $machineNameEsc;
        $controlHeader = "<div style='display:flex; justify-content:space-between; align-items:center; background:#f4f6f9; padding:10px 14px; border:1px solid #e2e8f0; border-radius:6px; margin:4px 0 12px 0;'>"
            . "<div>"
            . "<h4 style='margin:0 0 3px 0; font-size:15px; color:#1a202c;'><i class='fa fa-cogs'></i> Control Panel &mdash; <strong style='color:#0284c7;'>" . $machineNameEsc . "</strong></h4>"
            . "<span style='font-size:11px; color:#64748b;'>Real-time remote command dispatching and hardware control</span>"
            . "</div>"
            . "<div style='display:flex; align-items:center; gap:8px;'>"
            . "<span class='label label-info' style='font-size:11px; padding:4px 8px; border-radius:3px;' title='Dedicated WebSocket Broker Event Channel'>"
            . "<i class='fa fa-bolt'></i> " . $eventNameEsc
            . "</span>"
            . "<span style='margin-left:8px; font-size:12px; color:#475569;'><i class='fa fa-paper-plane'></i> Mode:</span>"
            . "<select id='kiosk_dispatch_mode' style='margin:0; width:auto; height:26px; padding:2px 6px; font-size:12px; line-height:20px; display:inline-block;'>"
            . "<option value='ask' selected>❓ Always Ask (WSS / Polling)</option>"
            . "<option value='wss'>⚡ Always WSS (Real-Time Event)</option>"
            . "<option value='http'>⏱️ Always Standard (HTTP Polling)</option>"
            . "</select>"
            . "</div>"
            . "</div>";

        $table	->addColumn($controlHeader,7,1,"body");
        $table	->commit("body");

        $table	->addColumn("<span style='font-weight:600;'><i class='fa fa-power-off text-danger'></i> Power Control</span>",1,1);
        $table	->addColumn($btngrup->getHtml(),6,1);
        $table	->commit("body");

        $btngrup->clearContent();
        $btngrup->add("","","On Tray","machine.add_command('".$x['id']."','on_tray')","btn-success","","fa fa-window-minimize");
        $btngrup->add("","","On Desktop","machine.add_command('".$x['id']."','on_desktop')","btn-success","","fa fa-desktop");  
        $table	->addColumn("<span style='font-weight:600;'><i class='fa fa-desktop text-success'></i> Controller</span>",1,1);
        $table	->addColumn($btngrup->getHtml(),6,1);
        $table	->commit("body");
        
        $table	->addColumn("<span style='font-weight:600;'><i class='fa fa-play text-primary'></i> Invoker</span>",1,1);
        $table	->addColumn($runinvoker->getHtml(),6,1);
        $table	->commit("body");

        $btngrup->clearContent();
        $btngrup->add("","","Run Printer Once","machine.add_command('".$x['id']."','printer')","btn-inverse","","fa fa-print");
        $btngrup->add("","","Start Printer Service","machine.add_command('".$x['id']."','printer_start')","btn-inverse","","fa fa-play");
        $btngrup->add("","","Stop Printer Service","machine.add_command('".$x['id']."','printer_stop')","btn-inverse","","fa fa-stop");
        $table	->addColumn("<span style='font-weight:600;'><i class='fa fa-print'></i> Printer</span>",1,1);
        $table	->addColumn($btngrup->getHtml(),6,1);
        $table	->commit("body");

        $btngrup->clearContent();
        $btngrup->add("","","Start Robot","machine.add_command('".$x['id']."','start_robot')","btn-warning","","fa fa-robot");
        $btngrup->add("","","Stop Robot","machine.add_command('".$x['id']."','stop_robot')","btn-inverse","","fa fa-robot");
        $table	->addColumn("<span style='font-weight:600;'><i class='fa fa-robot text-warning'></i> Bot Controller</span>",1,1);
        $table	->addColumn($btngrup->getHtml(),6,1);
        $table	->commit("body");

        $btngrup->clearContent();
        $btngrup->add("","","Shell Start","machine.add_command('".$x['id']."','bat_start')","btn-warning","","fa fa-terminal");
        $btngrup->add("","","Shell Stop","machine.add_command('".$x['id']."','bat_stop')","btn-warning","","fa fa-terminal");
        $btngrup->add("","","Shell Run Once","machine.add_command('".$x['id']."','bat_run_once')","btn-warning","","fa fa-terminal");
        $table	->addColumn("<span style='font-weight:600;'><i class='fa fa-terminal text-warning'></i> Shell Controller</span>",1,1);
        $table	->addColumn($btngrup->getHtml(),6,1);
        $table	->commit("body");

        $btngrup->clearContent();
        $btngrup->add("","","Server Start","machine.add_command('".$x['id']."','server_start')","btn-success","","fa fa-terminal");
        $btngrup->add("","","Server Stop","machine.add_command('".$x['id']."','server_stop')","btn-danger","","fa fa-terminal");
        $table	->addColumn("<span style='font-weight:600;'><i class='fa fa-server text-success'></i> Server Listener</span>",1,1);
        $table	->addColumn($btngrup->getHtml(),6,1);
        $table	->commit("body");
        
        if($x['type']=="Smart Payout"){
            $btngrup->clearContent();
            $btngrup->add("","","Run Payout","machine.add_command('".$x['id']."','payout_run')","btn-info","","fa fa-play");
            $btngrup->add("","","Stop Payout","machine.add_command('".$x['id']."','payout_stop')","btn-danger","","fa fa-stop");
            $btngrup->add("","","Dispense","machine.add_command_asking_param('".$x['id']."','payout_dispense','How Much Dispense?')","btn-success","","fa fa-money-bill-alt");
            $table	->addColumn("<span style='font-weight:600;'><i class='fa fa-money-bill-alt text-info'></i> Smart Payout</span>",1,1);
            $table	->addColumn($btngrup->getHtml(),6,1);
            $table	->commit("body");
      
            $btngrup->clearContent();
            $btngrup->add("","","SPO Enabled","machine.add_command('".$x['id']."','spo_enable')","btn-info","","fa fa-cogs");
            $btngrup->add("","","SPO Disabled","machine.add_command('".$x['id']."','spo_disable')","btn-info","","fa fa-cogs");
            $btngrup->add("","","SPO to Cash","machine.add_command('".$x['id']."','spo_to_cash')","btn-info","","fa fa-cogs");
            $btngrup->add("","","SPO to Payout","machine.add_command('".$x['id']."','spo_to_payout')","btn-info","","fa fa-cogs");
            $btngrup->add("","","SPO Inhibit","machine.add_command('".$x['id']."','spo_inhibit')","btn-info","","fa fa-cogs");
            $btngrup->add("","","SPO Un Inhibit","machine.add_command('".$x['id']."','spo_unhibit')","btn-info","","fa fa-cogs");

            $table	->addColumn("<span style='font-weight:600;'><i class='fa fa-coins text-warning'></i> Coin Controller</span>",1,1);
            $table	->addColumn($btngrup->getHtml(),6,1);
            $table	->commit("body");    
            
            $btngrup->clearContent();
            $btngrup->add("","","SCS Enabled","machine.add_command('".$x['id']."','scs_enable')","btn-info","","fa fa-cogs");
            $btngrup->add("","","SCS Disabled","machine.add_command('".$x['id']."','scs_disable')","btn-info","","fa fa-cogs");
            $btngrup->add("","","SCS to Cash","machine.add_command('".$x['id']."','scs_to_cash')","btn-info","","fa fa-cogs");
            $btngrup->add("","","SCS to Payout","machine.add_command('".$x['id']."','scs_to_payout')","btn-info","","fa fa-cogs");
            $btngrup->add("","","SCS Inhibit","machine.add_command('".$x['id']."','scs_inhibit')","btn-info","","fa fa-cogs");
            $btngrup->add("","","SCS Un Inhibit","machine.add_command('".$x['id']."','scs_unhibit')","btn-info","","fa fa-cogs");

            $table	->addColumn("<span style='font-weight:600;'><i class='fa fa-money-bill text-success'></i> Note Controller</span>",1,1);
            $table	->addColumn($btngrup->getHtml(),6,1);
            $table	->commit("body");
            

            $btngrup->clearContent();
            $btngrup->add("","","Refill Mode","machine.refill('".$x['id']."')","btn-danger","","fa fa-download");
            $btngrup->add("","","Payment Mode","machine.payment('".$x['id']."')","btn-info","","fa fa-money-bill-alt");
            $table	->addColumn("<span style='font-weight:600;'>Mode</span>",1,1);
            $table	->addColumn($btngrup->getHtml(),6,1);
            $table	->commit("body");

            
            /**show cash box status */
            $old_command = $_POST;            
            unset($_POST['command']);
            ob_start();
            require_once "kiosk-machine/resource/php/machine/kiosk_box.php";
            $after = ob_get_clean();
            $_POST = $old_command;
            $tabulator->add("detail_wxyz","Cash Box",$after,"html","fa fa-money-bill-alt");

        }else{
            $btngrup->clearContent();
            $btngrup->add("","","3 Mins","machine.add_command('".$x['id']."','ThreeMinutes')","btn-info","","fa fa-clock");
            $btngrup->add("","","6 Mins","machine.add_command('".$x['id']."','SixMinutes')","btn-info","","fa fa-clock");
            $btngrup->add("","","8 Mins","machine.add_command('".$x['id']."','EightMinutes')","btn-info","","fa fa-clock");
            $btngrup->add("","","10 Mins","machine.add_command('".$x['id']."','TenMinutes')","btn-info","","fa fa-clock");
            $btngrup->add("","","15 Mins","machine.add_command('".$x['id']."','FiveteenMinutes')","btn-info","","fa fa-clock");

            $table	->addColumn("<span style='font-weight:600;'><i class='fa fa-clock text-info'></i> File Writer</span>",1,1);
            $table	->addColumn($btngrup->getHtml(),6,1);
            $table	->commit("body");

            $btngrup->clearContent();
            $btngrup->add("","","Clear Cash Box","machine.clear_cashbox('".$x['id']."')","btn-special","","fa fa-broom");
            $btngrup->add("","","Acceptor Start","machine.add_command('".$x['id']."','bnc_start')","btn-success","","fa fa-play");
            $btngrup->add("","","Acceptor Stop","machine.add_command('".$x['id']."','bnc_stop')","btn-success","","fa fa-stop");

            $table	->addColumn("<span style='font-weight:600;'><i class='fa fa-money-bill-alt text-success'></i> Bill &amp; Coin</span>",1,1);
            $table	->addColumn($btngrup->getHtml(),6,1);
            $table	->commit("body");

        }


        $btngrup->clearContent();
        $btngrup->add("","","Screenshot","machine.add_command('".$x['id']."','screenshot_telegram')","btn-special","","fa fa-camera");
       
        $table	->addColumn("<span style='font-weight:600;'><i class='fa fa-paper-plane text-primary'></i> Telegram</span>",1,1);
        $table	->addColumn($btngrup->getHtml(),6,1);
        $table	->commit("body");

        $btngrup->clearContent();
        $btngrup->add("","","Set Settings","machine.add_command_id_param_html('".$x['id']."','set_settings','kiosk_settings')","btn-inverse","","fa fa-upload");
        $btngrup->add("","","Get Settings","machine.add_command('".$x['id']."','get_settings')","btn-special","","fa fa-download");
        $btngrup->add("","","Reset Settings","machine.add_command('".$x['id']."','reset_settings')","btn-warning","","fa fa-cogs");
        $btngrup->add("","","See Settings","machine.see_settings()","btn","","fa fa-eye");
        
        $table	->addColumn("<span style='font-weight:600;'><i class='fa fa-cogs'></i> Settings</span>",1,1);
        $table	->addColumn($btngrup->getHtml(),6,1);
        $table	->commit("body");
        $table	->addColumn("<div id='setting_see' class='hide' style='margin-top:8px;'><div style='padding:5px 10px; background:#e2e8f0; font-size:12px; font-weight:600;'><i class='fa fa-code'></i> Machine Settings</div><pre id='kiosk_settings' style='text-align:left; background:#1e293b; color:#f8fafc; padding:10px; max-height:260px; overflow-y:auto;' contenteditable='true'>".htmlspecialchars($x['machine_settings'], ENT_QUOTES, 'UTF-8')."</pre></div>",7,1,"body");
        $table	->commit("body");
        $hide = new Hidden("machine_name_active","machine_name_active",$x['name']);

        $tabulator->add("detail_control","Control",$table->getHtml() . $hide->getHtml(),"html","fa fa-cogs");
        

        //if($x['type']=="Smart Payout"){
            $table	= new TablePrint("");
            $old_command = $_POST;            
            unset($_POST['command']);
            ob_start();
            require_once "kiosk-machine/resource/php/machine/kiosk_log.php";
            $after = ob_get_clean();
           

            $table	->addColumn("&nbsp;",7,1,"body");
            $table	->addColumn($after,7,1);
            $table	->commit("body");
        //}
        $tabulator->add("detail_log","Log",$table->getHtml(),"html","fa fa-file");

        $table	= new TablePrint(""); 
        ob_start();
        require_once "kiosk-machine/resource/php/machine/kiosk_command.php";
        $after = ob_get_clean();
        
        $table	->addColumn("&nbsp;",7,1,"body");
        $table	->addColumn($after,7,1);
        $table	->commit("body");
        $tabulator->add("detail_command","Command",$table->getHtml(),"html","fa fa-file");
        
        $_POST = $old_command;
        return $tabulator->getHtml().$hide->getHtml();
    }
}