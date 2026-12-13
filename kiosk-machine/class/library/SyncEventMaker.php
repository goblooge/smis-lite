<?php 


class SyncEventMaker{
    /**@var SyncEventMaker */
    public static $instance;
    /**@var DBTable*/
    private $kiosk_command;

    private function __construct(Database $db){
        $this->kiosk_command = new DBTable($db,"kiosk_command");
    }

    public static  function getInstance(Database $db){
        if(self::$instance==null){
            self::$instance = new SyncEventMaker($db);
        }
        return self::$instance;
    }

    public function addCommand($machine,$command,$params,$viaWss=true){
        global $user;
        $data = array();
        $data["c_time"] = date("Y-m-d H:i:s");
        $data["command"] = $command;
        $data["params"] = $params;
        $data["user"] = is_object($user) ? $user->getUsername() : "system";
        $data["machine"] = $machine;
        $data["is_taken"] = 0;
        $this->kiosk_command->insert($data);

        // Dispatch real-time WebSocket event notice if requested
        if ($viaWss) {
            try {
                require_once "smis-base/class/MessageBrokerManager.php";
                $mbm = MessageBrokerManager::getInstance($this->kiosk_command->get_db());
                $eventName = "machine-event-" . $machine;
                $mbm->addEvent("kiosk-machine", $eventName, "Kiosk real-time event channel for " . $machine, "", "", "", "", 1, 0, 0);
                $mbm->addEventTrigger(
                    "kiosk-machine",
                    $eventName,
                    array(
                        "command" => $command,
                        "params"  => $params,
                        "machine" => $machine,
                        "user"    => is_object($user) ? $user->getUsername() : "system",
                        "time"    => date("Y-m-d H:i:s")
                    ),
                    $machine,
                    0
                );
            } catch (Exception $e) {
            }
        }
    }


}