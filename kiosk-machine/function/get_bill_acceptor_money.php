<?php 

/**
 * @brief Get latest kiosk machine log row
 * @param Database $db
 * @param string $machine
 * @return object|null
 */
function get_log_id(Database $db, string $machine){
    if($machine=="" && $machine==null){
        return null;
    }
    $query = "SELECT * FROM kiosk_machine_log WHERE kiosk = '".$machine."' AND prop!='del' ORDER BY id DESC LIMIT 0,1";
    return $db->get_row($query);
}


/**
 * @brief Get current inserted bill amount from machine
 * @param Database $db
 * @param string $machine
 * @return float|int
 */
function get_bill_acceptor_money(Database $db, string $machine){
    if($machine=="" && $machine==null){
        return 0;
    }
    //$row = get_log_id($db,$machine);
    $query = "SELECT SUM(money) as total FROM kiosk_money WHERE status=0 AND machine = '".$machine."' AND prop!='del' AND dtime>='".date("Y-m-d H:i:s", strtotime("-10 minutes"))."'";// AND id_access_log='".$row->id."' ";
    return  round(doubleval($db->get_var($query)),2); 
}

/**
 * @brief Took the money and bind it into token
 * @param Database $db
 * @param string $machine
 * @param string $token
 * @return null
 */
function set_bill_acceptor_token(Database $db, string $machine, string $token){
    if($machine=="" && $machine==null){
        return;
    }
    //$row = get_log_id($db,$machine);
    $query = "UPDATE kiosk_money set status=1, tax_bind='".$token."'  WHERE status=0 AND machine = '".$machine."' AND prop!='del' AND dtime>='".date("Y-m-d H:i:s", strtotime("-10 minutes"))."'";//AND id_access_log='".$row->id."' ";
    $db->query($query);
}

/**
 * @brief Get bill list based on token
 * @param Database $db
 * @param string $token
 * @return unknown
 */
function get_bill_based_token(Database $db, string $token){
    $query = "SELECT GROUP_CONCAT(money SEPARATOR ',') as list_money FROM  kiosk_money WHERE  tax_bind='".$token."'  ORDER BY money DESC";//AND id_access_log='".$row->id."' ";
    return $db->get_var($query);
}


/**
 * @brief Get latest money inserted time from machine
 * @param Database $db
 * @param string $machine
 * @return string|null
 */
function get_delay_last_money_put(Database $db, string $machine){
    if($machine=="" && $machine==null){
        return null;
    }
    $query = "SELECT dtime FROM kiosk_money WHERE status=0 AND machine = '".$machine."' AND prop!='del' ORDER BY dtime DESC";// AND id_access_log='".$row->id."' ";
    return $db->get_var($query);
}

/**
 * @brief Get inserted money grouped by currency
 * @param Database $db
 * @param string $machine
 * @return array
 */
function get_bill_acceptor_money_per_currency(Database $db, string $machine){
    if($machine=="" && $machine==null){
        return array();
    }
    //$row = get_log_id($db,$machine);
    $query = "SELECT currency, SUM(money) as total FROM kiosk_money WHERE status=0 AND machine = '".$machine."' AND prop!='del' GROUP BY currency";// AND id_access_log='".$row->id."' ";
    $result =  $db->get_result($query);
    $final = array();
    if (is_array($result)) {
        foreach($result as $r){
            $currency = strtolower($r->currency);
            if(!isset($final[$currency])){
                $final[$currency] = 0;
            }
            $final[$currency] += $r->total;
        }
    }
    return $final;

}

/**
 * @brief Get inserted money rows from machine
 * @param Database $db
 * @param string $machine
 * @return array
 */
function get_bill_acceptor_money_list(Database $db, string $machine){
    if($machine=="" && $machine==null){
        return array();
    }
    $query = "SELECT * FROM kiosk_money WHERE status=0 AND machine = '".$machine."' AND prop!='del'  AND tax_bind='' ";
    $res = $db->get_result($query);
    return is_array($res) ? $res : array();
}


/**
 * @brief Add change row into kiosk money table
 * @param Database $db
 * @param unknown $change
 * @param string $machine
 * @param string $token
 * @return null
 */
function add_bill_acceptor_change(Database $db,$change, string $machine, string $token){
    if($machine=="" && $machine==null){
        return;
    }
    //$row = get_log_id($db,$machine);
    if($change>0){
        $change= $change*-1;
    }
    $dbt = new DBTable($db,"kiosk_money");
    $change = array(
        "money"=>$change,
        "currency"=>"USD",
        "machine"=>$machine,
        "dtime"=>date("Y-m-d H:i:s"),
        "status"=>1,
        "tax_bind"=>$token,
    );
    $dbt->insert($change);
}

/**
 * @brief Get total bound money based on token
 * @param Database $db
 * @param string $token
 * @return unknown
 */
function get_bill_acceptor_token_sum(Database $db, string $token){
    if($token=="" && $token==null){
        return 0;
    }
    //$row = get_log_id($db,$machine);
    $query = "SELECT SUM(money) as total FROM  kiosk_money WHERE tax_bind='".$token."'  AND status=1  AND prop!='del' ";//AND id_access_log='".$row->id."' ";
    return $db->get_var($query);
}

/**
 * @brief Get kiosk money rows based on token
 * @param Database $db
 * @param string $token
 * @return array
 */
function get_bill_acceptor_token_list(Database $db, string $token){
    if($token=="" && $token==null){
        return array();
    }
    //$row = get_log_id($db,$machine);
    $query = "SELECT * FROM  kiosk_money WHERE tax_bind='".$token."'  AND status=1  AND prop!='del' ";//AND id_access_log='".$row->id."' ";
    $res = $db->get_result($query);
    return is_array($res) ? $res : array();
}





/**
 * @brief Clear all pending token on one machine
 * @param Database $db
 * @param string $machine
 * @return null
 */
function clear_all_token(Database $db, string $machine){
    if($machine=="" && $machine==null){
        return;
    }
    //$row = get_log_id($db,$machine);
    $query = "UPDATE kiosk_money set status=1, tax_bind='NOT SET'  WHERE status=0 AND machine = '".$machine."' AND prop!='del' ";//AND id_access_log='".$row->id."' ";
    $db->query($query);
}

/**
 * @brief Clear all pending token on all machine
 * @param Database $db
 * @param boolean $is_force
 * @return null
 */
function clear_all_token_all_machine(Database $db,$is_force=false){
    $disabled = getSettings($db,"kiosk-disabled-clear-on-load",'0')=="1";
    if(!$disabled || $is_force){
        //$row = get_log_id($db,$machine);
        $query = "UPDATE kiosk_money set status=1, tax_bind='NOTSETALL'  WHERE status=0 AND prop!='del' ";//AND id_access_log='".$row->id."' ";
        $db->query($query);
    }
}


/**
 * @brief Mark pending machine token as cancelled
 * @param Database $db
 * @param string $machine
 * @return null
 */
function clear_bill_acceptor_token(Database $db, string $machine){
    if($machine=="" && $machine==null){
        return;
    }
    //$row = get_log_id($db,$machine);
    $query = "UPDATE kiosk_money set status=-1 WHERE status=0 AND machine = '".$machine."' AND prop!='del' ";//AND id_access_log='".$row->id."' ";
    $db->query($query);
}


/**
 * @brief Get current machine acceptor name
 * @param Database $db
 * @param string $machine
 * @return string
 */
function get_machine_acceptor(Database $db, string $machine = ""){
    $posted = trim((string)$machine);
    $mthode = getSettings($db,"kiosk-machine-detection","config");
    
    if($mthode=="config"){
        $cfg = trim((string)get_machine());
        if($cfg !== ""){
            return $cfg;
        }
        if($posted !== "" && $posted !== "Machine Not Defined"){
            return $posted;
        }
        return "";
    }

    if($mthode=="posted"){
        return $posted;
    }

    // In multi-kiosk cloud setups where kiosks share the same public NAT IP,
    // if the kiosk browser explicitly sent its local machine identifier, prefer it.
    if($posted !== "" && $posted !== "Machine Not Defined"){
        return $posted;
    }

    $ipaddress = getClientIP();
    $dbtable = new DBTable($db,"kiosk_machine");
    $x = $dbtable ->select(array("ip"=>$ipaddress));
    if($x==null){
        return "Machine Not Defined";
    }else{
        return $x->name;
    }
}
