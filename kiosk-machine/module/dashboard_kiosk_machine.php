<?php
global $db;
global $user;

require_once "kiosk-machine/class/responder/KioskDashboardDBResponder.php";

$dashboardResponder = new KioskDashboardDBResponder(new DBTable($db, "kiosk_machine"));

if ($dashboardResponder->isSuperCommandOf("authorize")) {
    $response = ResponsePackage::getInstance();
    $response->setStatus(ResponsePackage::$STATUS_OK);
    $response->setContent($dashboardResponder->authorizeMachine(isset($_POST["machine_id"]) ? $_POST["machine_id"] : ""));
    $response->echoJSON();
    return;
}
if ($dashboardResponder->isSuperCommandOf("online_status")) {
    $response = ResponsePackage::getInstance();
    $response->setStatus(ResponsePackage::$STATUS_OK);
    $response->setContent($dashboardResponder->getOnlineSnapshot(isset($_POST["machine_id"]) ? $_POST["machine_id"] : ""));
    $response->echoJSON();
    return;
}
if ($dashboardResponder->isSuperCommandOf("clear_event_log")) {
    $response = ResponsePackage::getInstance();
    $response->setStatus(ResponsePackage::$STATUS_OK);
    $response->setContent($dashboardResponder->clearEventLog(isset($_POST["machine_id"]) ? $_POST["machine_id"] : ""));
    $response->echoJSON();
    return;
}
if ($dashboardResponder->isSuperCommandOf("set_refill_mode")) {
    $response = ResponsePackage::getInstance();
    $response->setStatus(ResponsePackage::$STATUS_OK);
    $response->setContent($dashboardResponder->setRefillMode(isset($_POST["machine_id"]) ? $_POST["machine_id"] : "", isset($_POST["refill"]) && (string)$_POST["refill"] === "1"));
    $response->echoJSON();
    return;
}

$machines = $dashboardResponder->getMachines();
$machineCount = count($machines);

echo addCSS("kiosk-machine/resource/css/dashboard_kiosk_mahcine.css", false);
?>
<style>
    .kd-online-alerts {
        display: grid;
        gap: 6px;
        padding: 0 12px 12px
    }

    .kd-online-alert {
        padding: 8px 10px;
        border-radius: 9px;
        font-size: 11px;
        background: #f4f6f8;
        color: #344154
    }

    .kd-online-alert b {
        margin-right: 4px
    }

    .kd-online-alert time {
        float: right;
        color: #687386;
        font-size: 10px
    }

    .kd-online-error {
        border: 1px solid #efb8bd;
        background: #fff0f1;
        color: #9e1d29
    }

    .kd-online-warning {
        border: 1px solid #f0dfb5;
        background: #fff8e8;
        color: #765613
    }

    .kd-online-alert.is-blink {
        animation: kd-alert-blink 1s step-end infinite
    }

    @keyframes kd-alert-blink {
        50% {
            opacity: .35
        }
    }

    .kd-page {
        font-size: 14px
    }

    .kd-grid {
        grid-auto-columns: clamp(410px, 30vw, 500px);
        gap: 20px
    }

    .kd-card {
        min-height: 760px
    }

    .kd-card-head {
        padding: 20px 18px
    }

    .kd-card-head h2 {
        font-size: 25px
    }

    .kd-card-head p {
        font-size: 14px
    }

    .kd-connection {
        padding: 8px 11px;
        font-size: 13px
    }

    .kd-endpoint {
        padding: 12px 16px;
        font-size: 14px
    }

    .kd-endpoint time {
        font-size: 12px
    }

    .kd-metrics {
        gap: 10px;
        padding: 16px
    }

    .kd-metrics div {
        padding: 13px
    }

    .kd-metrics span {
        font-size: 12px
    }

    .kd-metrics strong {
        font-size: 20px
    }

    .kd-online-summary {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 10px;
        padding: 0 16px 16px
    }

    .kd-online-summary div {
        padding: 12px;
        background: #fff8e8;
        border: 1px solid #f0dfb5;
        border-radius: 10px
    }

    .kd-online-summary span {
        display: block;
        color: #856f3d;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: .04em
    }

    .kd-online-summary strong {
        display: block;
        margin-top: 5px;
        overflow: hidden;
        text-overflow: ellipsis;
        color: #5f4816;
        font-size: 15px;
        white-space: nowrap
    }

    .kd-online-alerts {
        padding: 0 16px 16px
    }

    .kd-online-alert {
        padding: 11px 13px;
        font-size: 13px
    }

    .kd-online-alert time {
        font-size: 11px
    }

    .kd-section {
        padding: 0 16px 16px
    }

    .kd-section-title {
        margin-bottom: 10px;
        font-size: 14px
    }

    .kd-actions {
        gap: 9px
    }

    .kd-actions button {
        min-height: 44px;
        padding: 9px;
        font-size: 13px
    }

    .kd-services {
        gap: 8px
    }

    .kd-service {
        padding: 10px 11px
    }

    .kd-service-info strong {
        font-size: 13px
    }

    .kd-service-info span {
        font-size: 11px
    }

    .kd-service-actions button {
        padding: 7px 9px;
        font-size: 11px
    }

    .kd-details {
        margin: 0 16px 12px
    }

    .kd-details>summary {
        padding: 12px 13px;
        font-size: 13px
    }

    .kd-placeholder {
        padding: 22px;
        font-size: 13px
    }

    .kd-card-head h2 {
        color: #fff !important
    }

    .kd-scroll,
    .kd-card {
        scrollbar-width: none
    }

    .kd-scroll::-webkit-scrollbar,
    .kd-card::-webkit-scrollbar {
        display: none
    }

    .kd-local-only {
        display: block
    }

    .kd-refill-panel {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin: 0 16px 16px;
        padding: 12px 14px;
        border: 1px solid #dce3ec;
        border-radius: 10px;
        background: #f8fafc
    }

    .kd-refill-panel>div {
        display: flex;
        flex-direction: column;
        gap: 3px
    }

    .kd-refill-panel span,
    .kd-refill-panel b {
        font-size: 11px;
        text-transform: uppercase;
        color: #687386
    }

    .kd-refill-panel strong {
        font-size: 16px;
        color: #18212f
    }

    .kd-refill-panel small {
        font-size: 11px;
        color: #687386
    }

    .kd-refill-toggle {
        border: 0;
        border-radius: 8px;
        padding: 9px 12px;
        background: #b4232d;
        color: #fff;
        cursor: pointer;
        font-size: 12px;
        font-weight: 700
    }

    .kd-refill-toggle.is-active {
        background: #27784a
    }

    .kd-refill-summary {
        cursor: pointer;
        padding: 4px 8px;
        border-radius: 8px
    }

    .kd-refill-summary:hover {
        background: #fff0c7
    }

    .kd-online-summary {
        grid-template-columns: repeat(4, 1fr)
    }

    .kd-online-alert.is-recent time {
        color: #b31324;
        font-weight: 900;
        font-size: 12px
    }

    .kd-online-warning.is-recent time {
        color: #9a5a00
    }

    .kd-online-alert.is-recent {
        box-shadow: 0 0 0 2px rgba(190, 40, 50, .12)
    }
</style>
<div class="kd-page" data-role="kiosk-dashboard">
    <div class="kd-toolbar">
        <div>
            <div class="kd-heading">Kiosk Control Center</div>
            <div class="kd-subheading">Live local control and status for <?php echo $dashboardResponder->esc($machineCount); ?> kiosk<?php echo $machineCount == 1 ? "" : "s"; ?></div>
        </div>
        <div class="kd-toolbar-actions">
            <div class="kd-mode-toggle" role="group" aria-label="Data source" style="display:flex;gap:2px;padding:3px;background:#eef2f6;border-radius:10px">
                <button type="button" class="is-active" data-dashboard-mode="online" style="border:0;border-radius:7px;padding:7px 10px;background:#fff;color:#a51f29;cursor:pointer;font-size:11px;font-weight:800">Online</button>
                <button type="button" data-dashboard-mode="local" style="border:0;border-radius:7px;padding:7px 10px;background:transparent;color:#596579;cursor:pointer;font-size:11px;font-weight:800">Local</button>
            </div>
            <span class="kd-global-status" id="kd-global-status">Starting monitor…</span>
            <button type="button" class="kd-refresh-all" id="kd-refresh-all"><i class="fa fa-sync"></i> Refresh all</button>
        </div>
    </div>

    <?php if ($machineCount == 0): ?>
        <div class="kd-no-machines">
            <i class="fa fa-desktop"></i>
            <strong>No kiosk machines found</strong>
            <span>Add a machine and configure its IP address and code first.</span>
        </div>
    <?php else: ?>
        <div class="kd-scroll">
            <div class="kd-grid" style="--machine-count: <?php echo intval($machineCount); ?>;">
                <?php foreach ($machines as $machine): ?>
                    <?php
                    $id = $dashboardResponder->esc($machine->id);
                    $name = $dashboardResponder->esc($machine->name);
                    $description = trim((string)$machine->description) == "" ? "Kiosk machine" : $dashboardResponder->esc($machine->description);
                    $machineBaseUrl = $dashboardResponder->getBaseUrl($machine->ip);
                    $ip = $machineBaseUrl == "" ? "IP not configured" : $dashboardResponder->esc(rtrim($machineBaseUrl, "/"));
                    ?>
                    <section class="kd-card" data-machine-id="<?php echo $id; ?>" data-machine-name="<?php echo $name; ?>">
                        <header class="kd-card-head">
                            <div>
                                <h2><?php echo $name; ?></h2>
                                <p><?php echo $description; ?></p>
                            </div>
                            <span class="kd-connection is-checking"><i></i><span>Checking</span></span>
                        </header>
                        <div class="kd-endpoint">
                            <i class="fa fa-network-wired"></i>
                            <span><?php echo $ip; ?></span>
                            <time class="kd-updated">Not contacted</time>
                        </div>
                        <div class="kd-metrics">
                            <div><span>Current</span><strong data-field="money_current">—</strong></div>
                            <div><span>Session</span><strong data-field="machine_sum">—</strong></div>
                            <div><span>Machine</span><strong data-field="machine_name">—</strong></div>
                        </div>
                        <div class="kd-online-summary" aria-live="polite">
                            <div><span>Unclaimed money</span><strong data-field="pending_money">—</strong></div>
                            <div><span>Unclaimed items</span><strong data-field="pending_count">—</strong></div>
                            <div><span>Last online fetch</span><strong data-field="online_fetched">—</strong></div>
                            <div><span>Money in 48 hours</span><strong data-field="incoming_money">—</strong></div>
                        </div>
                        <div class="kd-refill-panel" aria-live="polite">
                            <div><span class="kd-refill-state">Payment mode</span><small data-field="refill_by">Refill by: —</small></div>
                            <div class="kd-refill-summary" title="Click to view refill details" role="button" tabindex="0"><b>Refill today</b><strong data-field="refill_money">—</strong><small><span data-field="refill_count">0</span> items</small></div><button type="button" class="kd-refill-toggle" data-refill-action="1" onclick="return kioskDashboardSetRefillMode(this);">Switch to refill</button>
                        </div>
                        <div class="kd-online-alerts" aria-live="polite">
                            <div class="kd-online-alert kd-online-error" data-alert="error"><b>Error:</b> <span>—</span><time></time></div>
                            <div class="kd-online-alert kd-online-warning" data-alert="warning"><b>Warning:</b> <span>—</span><time></time></div>
                        </div>
                        <div class="kd-section kd-local-only">
                            <div class="kd-section-title"><span>Quick controls</span></div>
                            <div class="kd-actions">
                                <button data-request="run_machine" class="is-success"><i class="fa fa-play"></i> Run</button>
                                <button data-request="stop_machine" data-confirm="Stop this kiosk machine?" class="is-warning"><i class="fa fa-stop"></i> Stop</button>
                                <button data-request="reset_machine" data-confirm="Reset this kiosk machine?" class="is-warning"><i class="fa fa-redo"></i> Reset</button>
                                <button data-request="clear_machine" data-confirm="Clear the current kiosk session?" class="is-danger"><i class="fa fa-eraser"></i> Clear</button>
                                <button data-request="welcome"><i class="fa fa-volume-up"></i> Welcome</button>
                                <button data-request="commit_transaction"><i class="fa fa-check"></i> Commit</button>
                            </div>
                        </div>
                        <div class="kd-section kd-local-only">
                            <div class="kd-section-title"><span>Services</span><small>Live state and controls</small></div>
                            <div class="kd-services">
                                <div class="kd-placeholder">Waiting for status…</div>
                            </div>
                        </div>
                        <details class="kd-details kd-local-only" open>
                            <summary>Subsystem status</summary>
                            <div class="kd-status-tree">
                                <div class="kd-placeholder">Waiting for status…</div>
                            </div>
                        </details>
                        <details class="kd-details kd-local-only">
                            <summary>Send command</summary>
                            <div class="kd-command-form">
                                <select class="kd-command">
                                    <option value="">Choose command…</option>
                                    <optgroup label="Application">
                                        <option value="on_desktop">Show on desktop</option>
                                        <option value="on_tray">Hide to tray</option>
                                        <option value="restart">Restart PC</option>
                                        <option value="shutdown">Shutdown PC</option>
                                    </optgroup>
                                    <optgroup label="Acceptor and payout">
                                        <option value="bnc_start">Start bill & coin</option>
                                        <option value="bnc_stop">Stop bill & coin</option>
                                        <option value="payout_run">Start payout</option>
                                        <option value="payout_stop">Stop payout</option>
                                        <option value="payout_dispense">Dispense amount</option>
                                        <option value="smarthopper">Smart hopper payout</option>
                                    </optgroup>
                                    <optgroup label="Tools">
                                        <option value="screenshot">Take screenshot</option>
                                        <option value="screenshot_telegram">Screenshot to Telegram</option>
                                        <option value="printer">Run printer</option>
                                        <option value="bat_run_once">Run batch once</option>
                                        <option value="send_log">Send dated log</option>
                                    </optgroup>
                                </select>
                                <input class="kd-command-params" type="text" placeholder="Optional parameters">
                                <button type="button" class="kd-send-command"><i class="fa fa-paper-plane"></i> Send</button>
                            </div>
                        </details>
                        <details class="kd-details kd-activity-details" open>
                            <summary>Activity <button type="button" class="kd-clear-activity">Clear</button></summary>
                            <div class="kd-activity" aria-live="polite"></div>
                        </details>
                        <button type="button" class="kd-clear-server-log" data-request="clear_event_log" data-confirm="Clear the stored event log for this kiosk?" style="margin:0 12px 12px;padding:8px;border:1px solid #efb8bd;border-radius:8px;background:#fff0f1;color:#9e1d29;cursor:pointer;font-size:11px;font-weight:700"><i class="fa fa-trash"></i> Clear kiosk log</button>
                    </section>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php echo addJS("kiosk-machine/resource/js/dashboard_kiosk_machine.js", false); ?>