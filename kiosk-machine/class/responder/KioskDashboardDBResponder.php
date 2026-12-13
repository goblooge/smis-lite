<?php

class KioskDashboardDBResponder extends DBResponder
{
    public function __construct(DBTable $dbtable)
    {
        parent::__construct($dbtable, null, null);
        $this->getDBTable()->setShowAll(true);
    }

    public function esc($value)
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
    }

    public function getMachineTable()
    {
        $table = new DBTable($this->getDB(), "kiosk_machine");
        $table->setShowAll(true);
        if ($this->getUserPatron() === "Kiosk Owner") {
            $table->addCustomKriteria(" owner ", " = '" . $this->getUserName() . "' ");
        }
        return $table;
    }

    public function getMachines()
    {
        return $this->getMachineTable()->getData();
    }

    public function findMachine($id)
    {
        $machines = $this->getMachines();
        foreach ($machines as $machine) {
            if ((string)$machine->id === (string)$id) {
                return $machine;
            }
        }
        return null;
    }

    public function getBaseUrl($ip)
    {
        $ip = trim((string)$ip);
        if ($ip === "") {
            return "";
        }
        if (!preg_match('/^https?:\/\//i', $ip)) {
            $ip = "http://" . $ip;
        }
        $parts = @parse_url($ip);
        if (!is_array($parts) || !isset($parts['host'])) {
            return "";
        }
        $scheme = isset($parts['scheme']) && strtolower($parts['scheme']) === "https" ? "https" : "http";
        $host = $parts['host'];
        if (!filter_var($host, FILTER_VALIDATE_IP) && !preg_match('/^[a-z0-9.-]+$/i', $host)) {
            return "";
        }
        $port = isset($parts['port']) ? intval($parts['port']) : 8082;
        if ($port < 1 || $port > 65535) {
            return "";
        }
        return $scheme . "://" . $host . ":" . $port . "/";
    }

    public function authorizeMachine($machineId)
    {
        $machine = $this->findMachine($machineId);
        if ($machine == null) {
            return array("success" => 0, "message" => "Machine not found or access denied");
        }

        $baseUrl = $this->getBaseUrl($machine->ip);
        if ($baseUrl === "" || trim((string)$machine->code) === "") {
            return array("success" => 0, "message" => "Machine IP or code is not configured");
        }

        $authDate = date("Y-m-d H:i:s");
        return array(
            "success" => 1,
            "machine_id" => (string)$machine->id,
            "base_url" => $baseUrl,
            "authdate" => $authDate,
            "authtoken" => md5($authDate . "#" . $machine->code)
        );
    }

    /** Return the bounded database-backed snapshot used by the Online dashboard mode. */
    public function getOnlineSnapshot($machineId)
    {
        $machine = $this->findMachine($machineId);
        if ($machine == null) {
            return array("success" => 0, "message" => "Machine not found or access denied");
        }
        require_once "kiosk-machine/function/kiosk_refill_helper.php";
        $db = $this->getDB();
        $name = (string)$machine->name;
        $escapedName = kiosk_sql_escape($db, $name);

        $pendingTotal = 0.0;
        $pendingCount = 0;
        $pendingBreakdown = array();
        $incomingTotal = 0.0;
        $refillTotal = 0.0;
        $refillCount = 0;
        $refillItems = array();
        $moneySinceTs = time() - (48 * 60 * 60);
        $refillSinceTs = time() - (24 * 60 * 60);
        $pendingBreakdownCutoff = time() - (10 * 60);
        $moneySinceSql = date("Y-m-d H:i:s", $moneySinceTs);

        $moneyRows = $db->get_result(
            "SELECT id, money, currency, dtime, status, tax_bind
             FROM kiosk_money
             WHERE machine = '" . $escapedName . "'
               AND (prop IS NULL OR prop != 'del')
               AND dtime >= '" . $moneySinceSql . "'
             ORDER BY id DESC"
        );
        if (is_array($moneyRows)) {
            foreach ($moneyRows as $row) {
                $moneyTime = isset($row->dtime) ? strtotime((string)$row->dtime) : false;
                $incomingTotal += (float)$row->money;
                $taxBind = trim((string)$row->tax_bind);
                $isRefill = (string)$row->status === "1" && stripos($taxBind, "Refill By ") === 0 && ($moneyTime === false || $moneyTime >= $refillSinceTs);
                if ($isRefill) {
                    $refillTotal += (float)$row->money;
                    $refillCount++;
                    $refillItems[] = array("money" => (float)$row->money, "currency" => (string)$row->currency, "time" => (string)$row->dtime, "status" => (string)$row->status, "by" => trim(substr($taxBind, 10)));
                    continue;
                }
                if ((string)$row->status !== "0") {
                    continue;
                }
                $pendingTotal += (float)$row->money;
                $pendingCount++;
                if ($moneyTime !== false && $moneyTime >= $pendingBreakdownCutoff) {
                    $pendingBreakdown[] = array(
                        "id" => isset($row->id) ? (string)$row->id : "",
                        "money" => (float)$row->money,
                        "currency" => (string)$row->currency,
                        "time" => (string)$row->dtime
                    );
                }
            }
        }

        $latestError = null;
        $latestWarning = null;
        $eventRows = $db->get_result(
            "SELECT ctime, title, status, message
             FROM kiosk_event_log
             WHERE machine = '" . $escapedName . "'
               AND (prop IS NULL OR prop != 'del')
             ORDER BY ctime DESC, id DESC
             LIMIT 500"
        );
        if (is_array($eventRows)) {
            foreach ($eventRows as $row) {
                $title = (string)$row->title;
                $message = (string)$row->message;
                if (preg_match('/\b(exit|system exit)\b/i', $title . " " . $message)) {
                    continue;
                }
                $status = strtolower(trim((string)$row->status));
                $isError = $status === "error";
                $isWarning = in_array($status, array("warning", "danger"), true) || (stripos($message, "dispensed") !== false && trim($message) !== "Dispensed OK") || stripos($message, "can't pay exact amount") !== false;
                $event = array("time" => (string)$row->ctime, "title" => $title, "status" => $status, "message" => $message);
                if ($isError && ($latestError === null || strcmp($event["time"], $latestError["time"]) > 0)) { $latestError = $event; }
                if ($isWarning && ($latestWarning === null || strcmp($event["time"], $latestWarning["time"]) > 0)) { $latestWarning = $event; }
                if ($latestError !== null && $latestWarning !== null) {
                    break;
                }
            }
        }
        usort($refillItems, function ($a, $b) { return strcmp($b["time"], $a["time"]); });
        usort($pendingBreakdown, function ($a, $b) { return intval($a["id"]) <=> intval($b["id"]); });
        return array("success" => 1, "machine" => $name, "refill" => (string)$machine->refill === "1", "refill_by" => (string)$machine->refill_by, "refill_money" => ArrayAdapter::format("money-only", number_format($refillTotal, 2, ".", "")), "refill_count" => $refillCount, "refill_items" => $refillItems, "incoming_money" => ArrayAdapter::format("money-only", number_format($incomingTotal, 2, ".", "")), "pending_money" => ArrayAdapter::format("money-only", number_format($pendingTotal, 2, ".", "")), "pending_count" => $pendingCount, "pending_breakdown" => $pendingBreakdown, "error" => $latestError, "warning" => $latestWarning, "fetched_at" => date("Y-m-d H:i:s"));
    }

    public function setRefillMode($machineId, $enabled)
    {
        $machine = $this->findMachine($machineId);
        if ($machine == null) { return array("success" => 0, "message" => "Machine not found or access denied"); }
        global $user;
        $enabled = (bool)$enabled;
        require_once "kiosk-machine/function/kiosk_refill_helper.php";
        kiosk_apply_refill_mode_transition($this->getDB(), $this->getDBTable(), $machine, $enabled, is_object($user) ? $user->getUsername() : "");
        return array("success" => 1, "refill" => $enabled, "message" => $enabled ? "Refill mode activated" : "Payment mode activated");
    }

    public function clearEventLog($machineId)
    {
        $machine = $this->findMachine($machineId);
        if ($machine == null) {
            return array("success" => 0, "message" => "Machine not found or access denied");
        }
        $name = $this->getDB()->escaped_string((string)$machine->name);
        $result = $this->getDB()->query("DELETE FROM kiosk_event_log WHERE machine='" . $name . "'");
        if ($result === false) {
            return array("success" => 0, "message" => "Unable to clear kiosk event log");
        }
        return array("success" => 1, "message" => "Event log cleared for " . (string)$machine->name);
    }

    private function getUserPatron()
    {
        global $user;
        return $user ? $user->getPatron() : "";
    }

    private function getUserName()
    {
        global $user;
        return $user ? $user->getUsername() : "";
    }
}
