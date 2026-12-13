<?php

/**
 * Shared helpers for high-throughput kiosk refill processing, box route command
 * deduplication, incremental machine total updates, and dashboard notifications.
 */

/**
 * Escapes a value cleanly against the active SMIS database connector.
 *
 * @param Database $db
 * @param mixed $value
 * @return string
 */
function kiosk_sql_escape(Database $db, $value)
{
    $str = (string)$value;
    if (method_exists($db, "escaped_string")) {
        return $db->escaped_string($str);
    }
    $wpdb = method_exists($db, "getWPDB") ? $db->getWPDB() : null;
    if (is_object($wpdb) && method_exists($wpdb, "escapeString")) {
        return $wpdb->escapeString($str);
    }
    return addslashes($str);
}

/**
 * Returns a temp file path scoped to a kiosk machine and purpose.
 *
 * @param string $prefix
 * @param string $machine
 * @return string
 */
function kiosk_machine_state_path(string $prefix, string $machine)
{
    $dir = sys_get_temp_dir();
    if (!is_string($dir) || $dir === "" || !is_writable($dir)) {
        $dir = "smis-temp";
    }
    return rtrim($dir, "/\\") . "/" . $prefix . "_" . md5($machine) . ".txt";
}

/**
 * Records the start timestamp of an active refill session on disk so the exit
 * summary covers all coins/notes added in that refill run without schema changes.
 *
 * @param string $machine
 * @return void
 */
function kiosk_mark_refill_started(string $machine)
{
    $machine = trim($machine);
    if ($machine === "") {
        return;
    }
    @file_put_contents(kiosk_machine_state_path("smis_kiosk_refill_start", $machine), date("Y-m-d H:i:s"));
}

/**
 * Consumes and returns the recorded refill start time (defaulting to 2 hours ago).
 *
 * @param string $machine
 * @param int $fallbackSeconds
 * @return string
 */
function kiosk_consume_refill_start_time(string $machine, int $fallbackSeconds = 7200)
{
    $fallback = date("Y-m-d H:i:s", time() - max(60, $fallbackSeconds));
    $machine = trim($machine);
    if ($machine === "") {
        return $fallback;
    }
    $path = kiosk_machine_state_path("smis_kiosk_refill_start", $machine);
    if (!@is_file($path)) {
        return $fallback;
    }
    $raw = trim((string)@file_get_contents($path));
    @unlink($path);
    $ts = $raw !== "" ? strtotime($raw) : false;
    if ($ts === false || $ts > time()) {
        return $fallback;
    }
    return date("Y-m-d H:i:s", $ts);
}

/**
 * Rate-limits real-time refill WSS broadcasts per machine during rapid coin dumps.
 *
 * @param string $machine
 * @param int $minIntervalSeconds
 * @return bool
 */
function kiosk_should_emit_refill_wss(string $machine, int $minIntervalSeconds = 2)
{
    $machine = trim($machine);
    if ($machine === "") {
        return false;
    }
    $path = kiosk_machine_state_path("smis_kiosk_refill_wss", $machine);
    $now = time();
    if (@is_file($path)) {
        $last = @filemtime($path);
        if ($last !== false && ($now - $last) < max(1, $minIntervalSeconds)) {
            return false;
        }
    }
    @touch($path, $now);
    return true;
}

/**
 * Recomputes daily/yesterday/weekly/monthly/yearly totals for a machine using a
 * single range-bounded conditional aggregate query and updates kiosk_machine.
 *
 * @param Database $db
 * @param object $kiosk
 * @param string $now
 * @param float $cashBoxDelta
 * @return void
 */
function kiosk_recalculate_machine_totals(Database $db, $kiosk, string $now, float $cashBoxDelta = 0.0)
{
    if (!is_object($kiosk) || empty($kiosk->id) || empty($kiosk->name)) {
        return;
    }
    $ts = strtotime($now);
    if ($ts === false) {
        $ts = time();
        $now = date("Y-m-d H:i:s", $ts);
    }

    $todayStr = date("Y-m-d", $ts);
    $monday = date("D", $ts) === "Monday" ? $todayStr : date("Y-m-d", strtotime("last Monday", $ts));
    $year = intval(date("Y", $ts));
    $month = intval(date("m", $ts));
    $day = intval(date("d", $ts));

    $todayStart = $todayStr . " 00:00:00";
    $tomorrowStart = date("Y-m-d 00:00:00", strtotime("+1 day", strtotime($todayStr)));
    $yesterdayStart = date("Y-m-d 00:00:00", strtotime("-1 day", strtotime($todayStr)));
    $weekStart = $monday . " 00:00:00";
    $monthStart = date("Y-m-01 00:00:00", $ts);
    $nextMonthStart = date("Y-m-01 00:00:00", strtotime("+1 month", strtotime(date("Y-m-01", $ts))));
    $yearStart = date("Y-01-01 00:00:00", $ts);
    $nextYearStart = date("Y-01-01 00:00:00", strtotime("+1 year", strtotime(date("Y-01-01", $ts))));
    $minStart = min($yearStart, $yesterdayStart, $weekStart);

    $escapedMachine = kiosk_sql_escape($db, $kiosk->name);
    $summarySql = "SELECT
            COALESCE(SUM(CASE WHEN dtime >= '" . $yearStart . "' AND dtime < '" . $nextYearStart . "' THEN money ELSE 0 END), 0) AS yearly_total,
            COALESCE(SUM(CASE WHEN dtime >= '" . $monthStart . "' AND dtime < '" . $nextMonthStart . "' THEN money ELSE 0 END), 0) AS monthly_total,
            COALESCE(SUM(CASE WHEN dtime >= '" . $weekStart . "' THEN money ELSE 0 END), 0) AS weekly_total,
            COALESCE(SUM(CASE WHEN dtime >= '" . $todayStart . "' AND dtime < '" . $tomorrowStart . "' THEN money ELSE 0 END), 0) AS daily_total,
            COALESCE(SUM(CASE WHEN dtime >= '" . $yesterdayStart . "' AND dtime < '" . $todayStart . "' THEN money ELSE 0 END), 0) AS yesterday_total
        FROM kiosk_money
        WHERE machine = '" . $escapedMachine . "'
          AND (prop IS NULL OR prop != 'del')
          AND dtime >= '" . $minStart . "'";

    $totals = $db->get_row($summarySql);
    $daily = is_object($totals) ? (float)$totals->daily_total : 0.0;
    $yesterday = is_object($totals) ? (float)$totals->yesterday_total : 0.0;
    $weekly = is_object($totals) ? (float)$totals->weekly_total : 0.0;
    $monthly = is_object($totals) ? (float)$totals->monthly_total : 0.0;
    $yearly = is_object($totals) ? (float)$totals->yearly_total : 0.0;

    $setParts = array(
        "cur_day = '" . $day . "'",
        "this_day = '" . number_format($daily, 6, ".", "") . "'",
        "this_yesterday = '" . number_format($yesterday, 6, ".", "") . "'",
        "cur_week = '" . $monday . "'",
        "this_week = '" . number_format($weekly, 6, ".", "") . "'",
        "cur_month = '" . $month . "'",
        "this_month = '" . number_format($monthly, 6, ".", "") . "'",
        "cur_year = '" . $year . "'",
        "this_year = '" . number_format($yearly, 6, ".", "") . "'",
    );
    if ($cashBoxDelta != 0.0) {
        $setParts[] = "last_money_inserted = '" . kiosk_sql_escape($db, $now) . "'";
        $setParts[] = "cash_box = COALESCE(cash_box, 0) + " . number_format($cashBoxDelta, 6, ".", "");
    }

    $query = "UPDATE kiosk_machine SET " . implode(", ", $setParts) . " WHERE id = " . intval($kiosk->id);
    $db->query($query);
}

/**
 * Updates cached machine counters in O(1) via atomic increment during the same
 * day/week/month/year, falling back to a single range aggregate on period rollover.
 *
 * @param Database $db
 * @param object $kiosk
 * @param float $money
 * @param string $now
 * @return void
 */
function kiosk_update_machine_totals(Database $db, $kiosk, float $money, string $now)
{
    if (!is_object($kiosk) || empty($kiosk->id)) {
        return;
    }
    $ts = strtotime($now);
    if ($ts === false) {
        $ts = time();
        $now = date("Y-m-d H:i:s", $ts);
    }

    $todayStr = date("Y-m-d", $ts);
    $monday = date("D", $ts) === "Monday" ? $todayStr : date("Y-m-d", strtotime("last Monday", $ts));
    $year = intval(date("Y", $ts));
    $month = intval(date("m", $ts));
    $day = intval(date("d", $ts));

    $samePeriod = isset($kiosk->cur_day, $kiosk->cur_week, $kiosk->cur_month, $kiosk->cur_year)
        && intval($kiosk->cur_day) === $day
        && trim((string)$kiosk->cur_week) === $monday
        && intval($kiosk->cur_month) === $month
        && intval($kiosk->cur_year) === $year;

    if ($samePeriod) {
        $delta = number_format($money, 6, ".", "");
        $query = "UPDATE kiosk_machine SET
                last_money_inserted = '" . kiosk_sql_escape($db, $now) . "',
                this_day = COALESCE(this_day, 0) + " . $delta . ",
                this_week = COALESCE(this_week, 0) + " . $delta . ",
                this_month = COALESCE(this_month, 0) + " . $delta . ",
                this_year = COALESCE(this_year, 0) + " . $delta . ",
                cash_box = COALESCE(cash_box, 0) + " . $delta . "
            WHERE id = " . intval($kiosk->id);
        $db->query($query);
        return;
    }

    kiosk_recalculate_machine_totals($db, $kiosk, $now, $money);
}

/**
 * Enqueues box route adjustments (`coin_to_cashbox`, `note_to_cashbox`, `coin_to_payout`,
 * `note_to_payout`) without inserting duplicates when an identical untaken command
 * is already waiting in kiosk_command.
 *
 * @param Database $db
 * @param string $machine
 * @param string $username
 * @return void
 */
function kiosk_sync_box_route_commands(Database $db, string $machine, string $username = "system")
{
    $machine = trim($machine);
    if ($machine === "") {
        return;
    }
    $escapedMachine = kiosk_sql_escape($db, $machine);
    $pendingMap = array();
    $openCommands = $db->get_result("SELECT command, params FROM kiosk_command WHERE machine='" . $escapedMachine . "' AND is_taken=0");
    if (is_array($openCommands)) {
        foreach ($openCommands as $openCmd) {
            $key = (string)$openCmd->command . "\0" . (string)$openCmd->params;
            $pendingMap[$key] = true;
        }
    }

    $commandTable = new DBTable($db, "kiosk_command");
    $now = date("Y-m-d H:i:s");

    $queueIfNeeded = function ($rows, $routeTarget) use ($commandTable, &$pendingMap, $now, $username, $machine) {
        if (!is_array($rows)) {
            return;
        }
        foreach ($rows as $row) {
            $cmdName = $routeTarget === "cashbox"
                ? ((string)$row->type === "coin" ? "coin_to_cashbox" : "note_to_cashbox")
                : ((string)$row->type === "coin" ? "coin_to_payout" : "note_to_payout");
            $paramVal = (string)$row->money;
            $mapKey = $cmdName . "\0" . $paramVal;
            if (isset($pendingMap[$mapKey])) {
                continue;
            }
            $pendingMap[$mapKey] = true;
            $commandTable->insert(array(
                "c_time" => $now,
                "command" => $cmdName,
                "params" => $paramVal,
                "user" => $username,
                "machine" => $machine,
                "is_taken" => 0
            ));
        }
    };

    $toCashbox = $db->get_result("SELECT type, money FROM kiosk_money_box WHERE prop!='del' AND machine='" . $escapedMachine . "' AND stored_box>=max_item AND route='payout' AND max_item!=0");
    $queueIfNeeded($toCashbox, "cashbox");

    $toPayout = $db->get_result("SELECT type, money FROM kiosk_money_box WHERE prop!='del' AND machine='" . $escapedMachine . "' AND stored_box<max_item AND route='cashbox' AND max_item!=0");
    $queueIfNeeded($toPayout, "payout");
}

/**
 * Clears superseded untaken refill/payment mode toggle commands so stale commands
 * cannot block or reverse a newer switch when polled over HTTP.
 *
 * @param Database $db
 * @param string $machine
 * @return void
 */
function kiosk_clear_pending_mode_commands(Database $db, string $machine)
{
    $machine = trim($machine);
    if ($machine === "") {
        return;
    }
    $escapedMachine = kiosk_sql_escape($db, $machine);
    $db->query("UPDATE kiosk_command SET is_taken=1 WHERE machine='" . $escapedMachine . "' AND is_taken=0 AND command IN ('spo_scs_enable', 'spo_scs_disable')");
}

/**
 * Emits a lightweight public WebSocket notification for admin refill monitoring.
 * Kept separate from cash-inserted-* so customer checkout screens do not poll during refill.
 *
 * @param Database $db
 * @param string $machine
 * @param float $money
 * @param string $currency
 * @return void
 */
function kiosk_emit_refill_wss(Database $db, string $machine, float $money = 0.0, string $currency = "USD")
{
    $machine = trim($machine);
    if ($machine === "") {
        return;
    }
    try {
        require_once "smis-base/class/MessageBrokerManager.php";
        $mbm = MessageBrokerManager::getInstance($db);
        if (method_exists($mbm, "addPublicEventTrigger")) {
            $payload = array(
                "machine" => $machine,
                "money" => $money,
                "currency" => $currency,
                "mode" => "refill",
                "timestamp" => time()
            );
            $mbm->addPublicEventTrigger("kiosk-machine", "refill-updated-" . $machine, $payload);
            $mbm->addPublicEventTrigger("kiosk-machine", "refill_updated", $payload);
        }
    } catch (\Throwable $e) {
        // Never allow WSS trigger errors to fail cash or mode transitions.
    }
}

/**
 * Sends one consolidated Telegram summary when exiting Refill Mode instead of one
 * blocking API request per coin inserted.
 *
 * @param Database $db
 * @param object $machineRow
 * @param string $completedBy
 * @return void
 */
function kiosk_send_refill_summary_telegram(Database $db, $machineRow, string $completedBy = "")
{
    if (!is_object($machineRow) || empty($machineRow->name)) {
        return;
    }
    $machineName = trim((string)$machineRow->name);
    $since = kiosk_consume_refill_start_time($machineName);

    try {
        if (!file_exists("lib-telegram/function/telegram_send_text.php")) {
            return;
        }
        $escapedMachine = kiosk_sql_escape($db, $machineName);
        $summary = $db->get_row(
            "SELECT COUNT(*) AS item_count, COALESCE(SUM(money), 0) AS total_money, MAX(currency) AS currency
             FROM kiosk_money
             WHERE machine = '" . $escapedMachine . "'
               AND status = 1
               AND tax_bind LIKE 'Refill By %'
               AND (prop IS NULL OR prop != 'del')
               AND dtime >= '" . kiosk_sql_escape($db, $since) . "'"
        );
        $count = is_object($summary) ? intval($summary->item_count) : 0;
        if ($count <= 0) {
            return;
        }
        $total = is_object($summary) ? (float)$summary->total_money : 0.0;
        $currency = (is_object($summary) && trim((string)$summary->currency) !== "")
            ? trim((string)$summary->currency)
            : (trim((string)($machineRow->machine_currency ?? "")) ?: "USD");
        $actor = trim($completedBy) !== "" ? trim($completedBy) : trim((string)($machineRow->refill_by ?? ""));
        if ($actor === "") {
            $actor = "system";
        }
        $channel = trim((string)($machineRow->channel_telegram ?? ""));
        if ($channel === "") {
            $channel = "kiosk-machine";
        }

        require_once "lib-telegram/function/telegram_send_text.php";
        $msg = "Refill Completed on " . $machineName . " by " . $actor
            . " (" . $count . " items, Total " . $currency . " " . number_format($total, 2, ".", "") . ")"
            . " from " . $since . " to " . date("Y-m-d H:i:s");
        telegram_send_text($db, $msg, $channel);
    } catch (\Throwable $e) {
        // Suppress Telegram failures so switching back to payment mode always succeeds.
    }
}

/**
 * Transitions a kiosk machine between refill and payment modes consistently:
 * updates DB state, clears superseded spo_scs_* commands, records refill session
 * start or reconciles totals + sends one consolidated Telegram summary on exit,
 * queues the controller command, and notifies dashboard observers via WSS.
 *
 * @param Database $db
 * @param DBTable $machineTable
 * @param object $machineRow
 * @param bool $enabled
 * @param string $username
 * @return void
 */
function kiosk_apply_refill_mode_transition(Database $db, DBTable $machineTable, $machineRow, bool $enabled, string $username = "")
{
    if (!is_object($machineRow) || empty($machineRow->id) || empty($machineRow->name)) {
        return;
    }
    $machineId = $machineRow->id;
    $machineName = trim((string)$machineRow->name);
    $wasRefill = ((string)($machineRow->refill ?? "0") === "1");
    $actor = trim($username);

    require_once "kiosk-machine/function/kiosk_refill_mode.php";
    kiosk_set_refill_mode($db, $machineId, $enabled, $actor);

    kiosk_clear_pending_mode_commands($db, $machineName);

    if ($enabled) {
        kiosk_mark_refill_started($machineName);
    } else {
        kiosk_recalculate_machine_totals($db, $machineRow, date("Y-m-d H:i:s"), 0.0);
        if ($wasRefill) {
            kiosk_send_refill_summary_telegram($db, $machineRow, $actor);
        }
    }

    require_once "kiosk-machine/class/library/SyncEventMaker.php";
    SyncEventMaker::getInstance($db)->addCommand($machineName, $enabled ? "spo_scs_enable" : "spo_scs_disable", "");
    kiosk_emit_refill_wss($db, $machineName, 0.0, trim((string)($machineRow->machine_currency ?? "")) ?: "USD");
}
