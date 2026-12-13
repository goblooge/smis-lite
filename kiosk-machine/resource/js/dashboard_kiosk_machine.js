var dashboard;

function kioskDashboardConfirm(message, callback) {
    if (typeof bootbox !== "undefined" && bootbox && typeof bootbox.confirm === "function") {
        bootbox.confirm(message, function (ok) {
            callback(!!ok);
        });
        return;
    }
    callback(window.confirm(message));
}

function kioskDashboardSetRefillMode(button) {
    if (!dashboard || !button) {
        return false;
    }
    var card = button.closest(".kd-card");
    if (!card) {
        return false;
    }
    var refillAction = button.dataset.refillAction || "1";
    kioskDashboardConfirm(refillAction === "1" ? "Activate refill mode for this kiosk?" : "Return this kiosk to payment mode?", function (ok) {
        if (!ok) {
            return;
        }
        button.disabled = true;
        dashboard.serverCommand(card, "set_refill_mode", { refill: refillAction }).then(function (data) {
            dashboard.addActivity(card, "mode", data.message || "Mode updated", false);
            dashboard.refreshCard(card, true);
        }).catch(function (error) {
            dashboard.addActivity(card, "error", error.message, true);
        }).finally(function () {
            button.disabled = false;
        });
    });
    return false;
}

$(document).ready(function () {
    if (typeof TableAction !== "function") {
        return;
    }

    var bobaEmbedded = $(".bwd-page[data-boba-embedded='1']").length > 0;
    dashboard = new TableAction("kdashboard", "kiosk-machine", "dashboard_kiosk_machine", []);
    dashboard.setSuperCommand("authorize");

    dashboard.root = $(".kd-page");
    if (!dashboard.root.length) {
        return;
    }

    dashboard.cards = Array.prototype.slice.call(document.querySelectorAll(".kd-card"));
    dashboard.refreshTimer = null;
    dashboard.refreshInterval = 15000;
    dashboard.mode = "online";
    dashboard.documentTitleBase = document.title;
    dashboard.notificationPermissionRequested = false;
    dashboard.audioContext = null;

    dashboard.normalize = function (value) {
        if (value === null || typeof value === "undefined" || value === "") {
            return "—";
        }
        return String(value);
    };

    dashboard.setGlobalStatus = function (text) {
        var el = document.getElementById("kd-global-status");
        if (el) {
            el.textContent = text;
        }
    };

    dashboard.nowTime = function () {
        return new Date().toLocaleTimeString([], { hour: "2-digit", minute: "2-digit", second: "2-digit" });
    };

    dashboard.addActivity = function (card, type, message, isError) {
        var log = card.querySelector(".kd-activity");
        if (!log) {
            return;
        }
        var row = document.createElement("div");
        row.className = "kd-event" + (isError ? " is-error" : "");
        var time = document.createElement("time");
        time.textContent = dashboard.nowTime();
        var kind = document.createElement("b");
        kind.textContent = type;
        var content = document.createElement("span");
        content.textContent = message;
        row.appendChild(time);
        row.appendChild(kind);
        row.appendChild(content);
        log.insertBefore(row, log.firstChild);
        while (log.children.length > 60) {
            log.removeChild(log.lastChild);
        }
    };

    dashboard.setConnection = function (card, state, label) {
        var badge = card.querySelector(".kd-connection");
        if (!badge) {
            return;
        }
        badge.className = "kd-connection is-" + state;
        var span = badge.querySelector("span");
        if (span) {
            span.textContent = label;
        }
    };

    dashboard.displayValue = function (value) {
        if (value === null || typeof value === "undefined" || value === "") {
            return "—";
        }
        if (typeof value === "object") {
            return JSON.stringify(value);
        }
        return String(value);
    };

    dashboard.post = function (url, data, parser) {
        return new Promise(function (resolve, reject) {
            try {
                $.post(url, data, function (response) {
                    try {
                        resolve(parser ? parser(response) : response);
                    } catch (parseError) {
                        reject(parseError);
                    }
                });
            } catch (error) {
                reject(error);
            }
        });
    };

    dashboard.parseDashboardResponse = function (response, fallbackMessage) {
        var json = typeof getContent === "function" ? getContent(response) : response;
        if (typeof json === "string") { json = $.parseJSON(json); }
        if (json && json.content && typeof json.success === "undefined") { json = json.content; }
        if (!json || String(json.success || "0") !== "1") { throw new Error(json && json.message ? json.message : fallbackMessage); }
        return json;
    };

    dashboard.renderServices = function (card, services) {
        var target = card.querySelector(".kd-services");
        if (!target) {
            return;
        }
        target.innerHTML = "";
        if (!Array.isArray(services) || services.length === 0) {
            target.innerHTML = "<div class='kd-placeholder'>No services reported</div>";
            return;
        }
        services.forEach(function (service) {
            var item = document.createElement("div");
            var running = String(service.running) === "1";
            item.className = "kd-service" + (running ? " is-running" : "");
            item.innerHTML = "<i class='kd-service-state'></i><div class='kd-service-info'><strong></strong><span></span></div><div class='kd-service-actions'><button data-service-action='start'>Start</button><button data-service-action='stop'>Stop</button></div>";
            item.querySelector("strong").textContent = service.title || service.service || "Service";
            item.querySelector("span").textContent = service.state || (running ? "running" : "stopped");
            Array.prototype.forEach.call(item.querySelectorAll("button"), function (button) {
                button.dataset.service = service.service || "";
                button.dataset.available = String(service.available);
                button.disabled = String(service.available) === "0" || (running && button.dataset.serviceAction === "start") || (!running && button.dataset.serviceAction === "stop");
            });
            target.appendChild(item);
        });
    };

    dashboard.renderTree = function (card, status) {
        var target = card.querySelector(".kd-status-tree");
        if (!target) {
            return;
        }
        target.innerHTML = "";
        var skip = { services: true, machine_name: true, ip_address: true };
        function collectPairs(value, prefix, pairs) {
            Object.keys(value || {}).forEach(function (key) {
                var item = value[key];
                var path = prefix ? prefix + " / " + key : key;
                if (item !== null && typeof item === "object") {
                    collectPairs(item, path, pairs);
                } else {
                    pairs.push({ key: path, value: item });
                }
            });
        }
        Object.keys(status || {}).forEach(function (groupName) {
            if (skip[groupName] || typeof status[groupName] !== "object" || status[groupName] === null) {
                return;
            }
            var group = document.createElement("div");
            group.className = "kd-status-group";
            var title = document.createElement("h4");
            title.textContent = groupName.replace(/_/g, " ");
            group.appendChild(title);
            var pairs = [];
            collectPairs(status[groupName], "", pairs);
            pairs.forEach(function (pair) {
                var row = document.createElement("div");
                row.className = "kd-kv";
                var label = document.createElement("span");
                label.textContent = pair.key.replace(/_/g, " ");
                var strong = document.createElement("strong");
                strong.textContent = dashboard.displayValue(pair.value);
                strong.title = dashboard.displayValue(pair.value);
                row.appendChild(label);
                row.appendChild(strong);
                group.appendChild(row);
            });
            target.appendChild(group);
        });
        if (!target.children.length) {
            target.innerHTML = "<div class='kd-placeholder'>No subsystem data reported</div>";
        }
    };

    dashboard.renderStatus = function (card, data) {
        var status = data.kiosk_status || {};
        card.querySelector("[data-field='money_current']").textContent = dashboard.displayValue(data.money_current);
        card.querySelector("[data-field='machine_sum']").textContent = dashboard.displayValue(data.machine_sum);
        card.querySelector("[data-field='machine_name']").textContent = dashboard.displayValue(status.machine_name || data.machine);
        card.querySelector(".kd-updated").textContent = "Updated " + dashboard.nowTime();
        dashboard.renderServices(card, status.services || []);
        dashboard.renderTree(card, status);
        dashboard.setConnection(card, "online", "Online");
    };

    dashboard.onlineCall = function (card) {
        var requestData = dashboard.getRegulerData();
        requestData.machine_id = card.dataset.machineId;
        requestData.super_command = "online_status";
        return dashboard.post("", requestData, function (response) {
            return dashboard.parseDashboardResponse(response, "Online status request failed");
        });
    };
    dashboard.serverCommand = function (card, command, extra) {
        var requestData = dashboard.getRegulerData();
        requestData.machine_id = card.dataset.machineId;
        requestData.super_command = command;
        Object.keys(extra || {}).forEach(function (key) { requestData[key] = extra[key]; });
        return dashboard.post("", requestData, function (response) {
            return dashboard.parseDashboardResponse(response, "Command failed");
        });
    };

    dashboard.renderOnline = function (card, data) {
        card.__onlineData = data;
        card.querySelector("[data-field='pending_money']").textContent = dashboard.displayValue(data.pending_money);
        card.querySelector("[data-field='pending_count']").textContent = dashboard.displayValue(data.pending_count);
        var pendingBreakdown = card.querySelector("[data-field='pending_breakdown']");
        if (pendingBreakdown) {
            pendingBreakdown.innerHTML = "";
            (data.pending_breakdown || []).forEach(function (item) {
                var amount = Number(item.money || 0).toFixed(2);
                var currency = item.currency ? item.currency + " " : "$";
                var part = document.createElement("span");
                part.textContent = currency + amount;
                pendingBreakdown.appendChild(part);
            });
            if (!pendingBreakdown.children.length) { pendingBreakdown.textContent = "No deposits in last 10 minutes"; }
        }
        card.querySelector("[data-field='incoming_money']").textContent = dashboard.displayValue(data.incoming_money);
        card.querySelector("[data-field='online_fetched']").textContent = dashboard.displayValue(data.fetched_at);
        card.querySelector("[data-field='refill_money']").textContent = dashboard.displayValue(data.refill_money);
        card.querySelector("[data-field='refill_count']").textContent = dashboard.displayValue(data.refill_count);
        card.querySelector("[data-field='refill_by']").textContent = data.refill_by ? "Refill by: " + data.refill_by : "Refill by: —";
        var refillState = card.querySelector(".kd-refill-state");
        var refillButton = card.querySelector(".kd-refill-toggle");
        if (refillState) { refillState.textContent = data.refill ? "Refill mode active" : "Payment mode"; }
        if (refillButton) { refillButton.textContent = data.refill ? "Switch to payment" : "Switch to refill"; refillButton.dataset.refillAction = data.refill ? "0" : "1"; refillButton.classList.toggle("is-active", !!data.refill); }
        card.querySelector(".kd-updated").textContent = "Updated " + dashboard.nowTime();
        ["error", "warning"].forEach(function (kind) {
            var box = card.querySelector("[data-alert='" + kind + "']");
            var event = data[kind];
            if (!box) { return; }
            box.classList.remove("is-blink");
            box.classList.remove("is-recent");
            if (!event) { box.querySelector("span").textContent = "—"; box.querySelector("time").textContent = ""; return; }
            box.querySelector("span").textContent = (event.title ? event.title + ": " : "") + event.message;
            box.querySelector("time").textContent = event.time || "";
            if (event.time) {
                var eventAge = Date.now() - new Date(event.time.replace(" ", "T")).getTime();
                if (eventAge >= 0 && eventAge < 900000) { box.classList.add("is-recent"); }
                if (kind === "error" && eventAge >= 0 && eventAge < 600000) { box.classList.add("is-blink"); }
            }
        });
        dashboard.setConnection(card, "online", "Online");
    };

    dashboard.localCall = function (card, request, params) {
        params = params || {};
        return dashboard.authorize(card).then(function (auth) {
            var query = new URLSearchParams({ request: request, authdate: auth.authdate, authtoken: auth.authtoken });
            Object.keys(params).forEach(function (key) {
                query.append(key, params[key]);
            });
            var url = auth.base_url + "?" + query.toString();
            return dashboard.post(url, {}, function (response) {
                if (response !== null && typeof response === "object") {
                    return response;
                }
                try {
                    return $.parseJSON(response);
                } catch (ignore) {
                    throw new Error("Invalid kiosk response: " + String(response).slice(0, 120));
                }
            });
        });
    };

    dashboard.authorize = function (card) {
        var requestData = dashboard.getRegulerData();
        requestData.machine_id = card.dataset.machineId;
        requestData.super_command = "authorize";
        return dashboard.post("", requestData, function (response) {
            return dashboard.parseDashboardResponse(response, "Authorization failed");
        });
    };

    dashboard.refreshCard = function (card, quiet) {
        if (card.dataset.busy === "1") {
            card.__pendingRefresh = true;
            return Promise.resolve();
        }
        card.dataset.busy = "1";
        card.__pendingRefresh = false;
        if (!quiet) {
            dashboard.addActivity(card, "status", "Refreshing kiosk status", false);
        }
        var request = dashboard.mode === "online" ? dashboard.onlineCall(card) : dashboard.localCall(card, "fetch_status");
        return request.then(function (data) {
            if (dashboard.mode === "online") {
                dashboard.renderOnline(card, data);
                if (!quiet) { dashboard.addActivity(card, "online", "Online data updated", false); }
                return;
            }
            if (data.status !== "success" || String(data.result) === "0") {
                throw new Error(data.message || "Kiosk status request failed");
            }
            dashboard.renderStatus(card, data);
            if (!quiet) {
                dashboard.addActivity(card, "status", data.message || "Status updated", false);
            }
        }).catch(function (error) {
            dashboard.setConnection(card, "offline", "Offline");
            card.querySelector(".kd-updated").textContent = "Failed " + dashboard.nowTime();
            dashboard.addActivity(card, "error", error.message, true);
        }).finally(function () {
            card.dataset.busy = "0";
            if (card.__pendingRefresh && document.body.contains(card)) {
                card.__pendingRefresh = false;
                dashboard.refreshCard(card, true);
            }
        });
    };

    dashboard.setCardButtons = function (card, disabled) {
        Array.prototype.forEach.call(card.querySelectorAll("button"), function (button) {
            if (button.classList.contains("kd-clear-activity")) {
                return;
            }
            if (button.dataset.refillAction) {
                button.disabled = !!disabled;
                return;
            }
            if (disabled) {
                button.disabled = true;
                return;
            }
            if (button.dataset.serviceAction) {
                var serviceRow = button.closest(".kd-service");
                var isRunning = serviceRow && serviceRow.classList.contains("is-running");
                button.disabled = button.dataset.available === "0" || (isRunning && button.dataset.serviceAction === "start") || (!isRunning && button.dataset.serviceAction === "stop");
            } else {
                button.disabled = false;
            }
        });
    };

    dashboard.execute = function (card, request, params, label) {
        dashboard.setCardButtons(card, true);
        dashboard.addActivity(card, "send", label || request, false);
        var call = request === "clear_event_log" ? dashboard.serverCommand(card, request) : dashboard.localCall(card, request, params);
        return call.then(function (data) {
            var failed = data.status !== "success" || String(data.result) === "0";
            dashboard.addActivity(card, failed ? "rejected" : "success", data.message || JSON.stringify(data), failed);
            if (failed) {
                dashboard.setConnection(card, "online", "Online");
                return;
            }
            return new Promise(function (resolve) {
                setTimeout(resolve, 700);
            }).then(function () {
                return dashboard.refreshCard(card, true);
            });
        }).catch(function (error) {
            dashboard.setConnection(card, "offline", "Check connection");
            dashboard.addActivity(card, "error", error.message + (location.protocol === "https:" ? " (the browser may be blocking HTTP from this HTTPS page)" : ""), true);
        }).finally(function () {
            dashboard.setCardButtons(card, false);
            dashboard.updateModeControls();
        });
    };

    dashboard.bindCard = function (card) {
        card.addEventListener("click", function (event) {
            var refillSummary = event.target.closest(".kd-refill-summary");
            if (refillSummary) {
                var items = (card.__onlineData && card.__onlineData.refill_items) || [];
                var esc = function (value) { return String(value === null || typeof value === "undefined" ? "" : value).replace(/[&<>\"']/g, function (c) { return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#039;" }[c]; }); };
                var refillBy = card.__onlineData && card.__onlineData.refill_by ? card.__onlineData.refill_by : "—";
                var body = "<div style='margin-bottom:14px;font-size:14px'><strong>Current refill by:</strong> " + esc(refillBy) + "</div>" + (items.length ? "<table style='width:100%;font-size:13px'><thead><tr><th style='text-align:left'>Money</th><th style='text-align:left'>Time</th><th style='text-align:left'>Refill by</th></tr></thead><tbody>" + items.map(function (item) { return "<tr><td>" + esc(item.currency) + " " + Number(item.money).toFixed(2) + "</td><td>" + esc(item.time) + "</td><td>" + esc(item.by || "—") + "</td></tr>"; }).join("") + "</tbody></table>" : "<p>No refill money recorded in the last 24 hours.</p>");
                if (typeof showFullWarning === "function") { showFullWarning("Refill details - " + esc(card.dataset.machineName), body, "half_model", "<a href='#' onclick='hideWarning();return false;' class='btn btn-secondary'>Close</a>", false); }
                return;
            }
            var button = event.target.closest("button");
            if (!button) {
                return;
            }
            if (button.classList.contains("kd-refill-toggle")) {
                return;
            }
            if (button.classList.contains("kd-clear-activity")) {
                event.preventDefault();
                event.stopPropagation();
                card.querySelector(".kd-activity").innerHTML = "";
                return;
            }
            if (button.dataset.request) {
                var params = button.dataset.request === "stop_machine" ? { comment: "Dashboard operator stop" } : {};
                if (button.dataset.confirm) {
                    kioskDashboardConfirm(button.dataset.confirm, function (ok) {
                        if (!ok) { return; }
                        dashboard.execute(card, button.dataset.request, params, button.textContent.trim());
                    });
                    return;
                }
                dashboard.execute(card, button.dataset.request, params, button.textContent.trim());
            } else if (button.dataset.serviceAction) {
                dashboard.execute(card, "service", { service: button.dataset.service, action: button.dataset.serviceAction }, button.dataset.serviceAction + " " + button.dataset.service);
            } else if (button.classList.contains("kd-send-command")) {
                var command = card.querySelector(".kd-command").value;
                var commandParams = card.querySelector(".kd-command-params").value;
                if (!command) {
                    dashboard.addActivity(card, "error", "Choose a command first", true);
                    return;
                }
                if (command === "restart" || command === "shutdown") {
                    kioskDashboardConfirm("Send " + command + " to " + card.dataset.machineName + "?", function (ok) {
                        if (!ok) { return; }
                        dashboard.execute(card, "command", { command: command, params: commandParams }, command + (commandParams ? " (" + commandParams + ")" : ""));
                    });
                    return;
                }
                dashboard.execute(card, "command", { command: command, params: commandParams }, command + (commandParams ? " (" + commandParams + ")" : ""));
            }
        });
    };

    dashboard.refreshAll = function (quiet) {
        dashboard.setGlobalStatus("Refreshing " + dashboard.cards.length + " kiosk" + (dashboard.cards.length === 1 ? "" : "s") + "…");
        return Promise.all(dashboard.cards.map(function (card, index) {
            return new Promise(function (resolve) {
                setTimeout(resolve, index * 250);
            }).then(function () {
                return dashboard.refreshCard(card, quiet);
            });
        })).finally(function () {
            dashboard.setGlobalStatus("Auto-refresh every " + (dashboard.refreshInterval / 1000) + " seconds");
        });
    };

    dashboard.cards.forEach(dashboard.bindCard);

    dashboard.updateModeControls = function () {
        dashboard.cards.forEach(function (card) {
            Array.prototype.forEach.call(card.querySelectorAll(".kd-local-only"), function (item) {
                item.style.display = dashboard.mode === "local" ? "" : "none";
            });
            Array.prototype.forEach.call(card.querySelectorAll("[data-request], [data-service-action], .kd-send-command"), function (button) {
                button.disabled = dashboard.mode === "online" && !button.classList.contains("kd-clear-server-log");
                button.title = dashboard.mode === "online" ? "Switch to Local mode to control this kiosk" : "";
            });
        });
    };
    dashboard.updateModeControls();

    Array.prototype.forEach.call(document.querySelectorAll("[data-dashboard-mode]"), function (button) {
        button.addEventListener("click", function () {
            dashboard.mode = button.dataset.dashboardMode;
            Array.prototype.forEach.call(document.querySelectorAll("[data-dashboard-mode]"), function (item) { item.classList.toggle("is-active", item === button); });
            dashboard.updateModeControls();
            dashboard.setGlobalStatus("Switching to " + dashboard.mode + " mode…");
            dashboard.refreshAll(false);
        });
    });

    var refreshButton = document.getElementById("kd-refresh-all");
    if (refreshButton) {
        refreshButton.addEventListener("click", function () {
            dashboard.refreshAll(false);
        });
    }

    dashboard.scheduleWssRefresh = function (card) {
        if (!card || dashboard.mode !== "online") {
            return;
        }
        if (card.__wssRefreshTimer) {
            clearTimeout(card.__wssRefreshTimer);
        }
        // Debounce rapid coin bursts, then run one trailing check so throttled tail coins settle promptly.
        card.__wssRefreshTimer = setTimeout(function () {
            card.__wssRefreshTimer = null;
            if (dashboard.mode === "online" && document.body.contains(card)) {
                dashboard.refreshCard(card, true);
            }
        }, 350);
        if (card.__wssSettleTimer) {
            clearTimeout(card.__wssSettleTimer);
        }
        card.__wssSettleTimer = setTimeout(function () {
            card.__wssSettleTimer = null;
            if (dashboard.mode === "online" && document.body.contains(card)) {
                dashboard.refreshCard(card, true);
            }
        }, 2100);
    };

    dashboard.initWssRefillMonitor = function () {
        if (typeof EventPooler === "undefined" || typeof EventPooler.getInstance !== "function") {
            return;
        }
        var wsInput = document.getElementById("smis-web-ws-url");
        if (wsInput && wsInput.value && typeof initializedSMISWebWS === "function") {
            var connected = window.WEB_WS_CLIENT && typeof window.WEB_WS_CLIENT.isSocketConnected === "function" && window.WEB_WS_CLIENT.isSocketConnected();
            if (!connected) {
                try {
                    initializedSMISWebWS();
                } catch (e) {
                }
            }
        }
        var pooler = EventPooler.getInstance();
        if (typeof pooler.addPublicPoolEvent !== "function") {
            return;
        }
        dashboard.cards.forEach(function (card) {
            var machineName = (card.dataset.machineName || "").trim();
            if (!machineName) {
                return;
            }
            var onMachineCashOrRefill = function () {
                dashboard.scheduleWssRefresh(card);
            };
            pooler.addPublicPoolEvent("kiosk-machine", "refill-updated-" + machineName, onMachineCashOrRefill);
            pooler.addPublicPoolEvent("kiosk-machine", "cash-inserted-" + machineName, onMachineCashOrRefill);
        });
    };

    if (dashboard.cards.length) {
        dashboard.initWssRefillMonitor();
        dashboard.refreshAll(false);
        dashboard.refreshTimer = window.setInterval(function () {
            if (!document.hidden) {
                dashboard.refreshAll(true);
            }
        }, dashboard.refreshInterval);
    } else {
        var globalStatus = document.getElementById("kd-global-status");
        if (globalStatus) {
            globalStatus.textContent = "No machines configured";
        }
    }
});
