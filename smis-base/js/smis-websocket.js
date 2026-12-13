(function (global) {
    "use strict";

    function encodeQuery(params) {
        var parts = [];
        var key;
        for (key in params) {
            if (!Object.prototype.hasOwnProperty.call(params, key)) {
                continue;
            }
            if (params[key] === null || typeof params[key] === "undefined" || params[key] === "") {
                continue;
            }
            parts.push(encodeURIComponent(key) + "=" + encodeURIComponent(String(params[key])));
        }
        return parts.join("&");
    }

    function appendQuery(url, params) {
        var qs = encodeQuery(params);
        if (qs === "") {
            return url;
        }
        return url + (url.indexOf("?") === -1 ? "?" : "&") + qs;
    }

    function toArray(value) {
        if (Object.prototype.toString.call(value) === "[object Array]") {
            return value;
        }
        return [];
    }

    function normalizeProtocols(protocols) {
        var clean = [];
        var i;

        if (protocols === null || typeof protocols === "undefined" || protocols === "") {
            return undefined;
        }

        if (typeof protocols === "string") {
            protocols = protocols.trim();
            return protocols === "" ? undefined : protocols;
        }

        if (Object.prototype.toString.call(protocols) === "[object Array]") {
            for (i = 0; i < protocols.length; i++) {
                if (typeof protocols[i] === "string" && protocols[i].trim() !== "") {
                    clean.push(protocols[i].trim());
                }
            }
            return clean.length > 0 ? clean : undefined;
        }

        return undefined;
    }

    function noop() { }

    function parseSMISPacket(raw) {
        if (typeof raw === "string") {
            try {
                raw = JSON.parse(raw);
            } catch (error) {
                return {
                    raw: raw,
                    packet: null,
                    content: {
                        type: "raw",
                        raw: raw
                    }
                };
            }
        }

        if (raw && typeof raw.status !== "undefined" && typeof raw.content !== "undefined") {
            return {
                raw: raw,
                packet: raw,
                content: (raw.content !== null && typeof raw.content !== "undefined") ? raw.content : raw
            };
        }

        return {
            raw: raw,
            packet: null,
            content: raw
        };
    }

    function SMISWebSocketClient(options) {
        if (typeof options === "string") {
            options = { url: options };
        }
        options = options || {};
        var fallbackSessionId = "";
        var fallbackUsername = "";
        if (typeof jQuery !== "undefined") {
            fallbackSessionId = jQuery("#smis-ws-session-id").val() || "";
            fallbackUsername = jQuery("#smis-ws-username").val() || "";
        }
        this.options = {
            url: options.url || "",
            access: options.access || (options.username || fallbackUsername ? "user" : "guest"),
            kioskToken: options.kioskToken || "",
            sessionId: options.sessionId || fallbackSessionId,
            username: options.username || fallbackUsername,
            autoReconnect: options.autoReconnect !== false,
            reconnectDelay: typeof options.reconnectDelay === "number" ? options.reconnectDelay : 3000,
            debug: options.debug === true,
            protocols: normalizeProtocols(options.protocols),
            onOpen: typeof options.onOpen === "function" ? options.onOpen : noop,
            onClose: typeof options.onClose === "function" ? options.onClose : noop,
            onError: typeof options.onError === "function" ? options.onError : noop,
            onMessage: typeof options.onMessage === "function" ? options.onMessage : noop,
            onWelcome: typeof options.onWelcome === "function" ? options.onWelcome : noop,
            onNotification: typeof options.onNotification === "function" ? options.onNotification : noop,
            onAuthState: typeof options.onAuthState === "function" ? options.onAuthState : noop
        };

        this.socket = null;
        this.connected = false;
        this.reconnectTimer = null;
        this.manualClose = false;
        this.subscriptions = {};
        this.lastWelcome = null;
        this.lastPacket = null;
    }

    SMISWebSocketClient.prototype.log = function () {
        if (!this.options.debug || typeof console === "undefined" || typeof console.log !== "function") {
            return;
        }
        var args = Array.prototype.slice.call(arguments);
        args.unshift("[SMIS-WS]");
        console.log.apply(console, args);
    };

    SMISWebSocketClient.prototype.buildUrl = function () {
        return appendQuery(this.options.url, {
            access: this.options.access,
            kiosk_token: this.options.kioskToken,
            session_id: this.options.sessionId,
            username: this.options.username
        });
    };

    SMISWebSocketClient.prototype.connect = function () {
        var self = this;
        var url;

        if (typeof WebSocket === "undefined") {
            this.log("Browser does not support WebSocket");
            if (typeof window.schedule_next_poll === "function") {
                window.schedule_next_poll(30000);
            }
            return false;
        }

        if (!this.options.url) {
            this.log("WebSocket url is empty");
            if (typeof window.schedule_next_poll === "function") {
                window.schedule_next_poll(30000);
            }
            return false;
        }

        this.manualClose = false;
        url = this.buildUrl();
        this.log("Connecting to", url);

        try {
            if (typeof window.smis_update_wss_status === "function") {
                window.smis_update_wss_status("connecting");
            }
            this.socket = this.options.protocols ? new WebSocket(url, this.options.protocols) : new WebSocket(url);
        } catch (error) {
            this.connected = false;
            this.socket = null;
            this.log("WebSocket constructor failed", error);
            if (typeof window.smis_update_wss_status === "function") {
                window.smis_update_wss_status("disconnected");
            }
            if (typeof window.schedule_next_poll === "function") {
                window.schedule_next_poll(30000);
            }
            this.options.onError(error, this);
            if (!this.manualClose && this.options.autoReconnect) {
                this.scheduleReconnect();
            }
            return false;
        }

        this.socket.onopen = function (event) {
            self.connected = true;
            self.clearReconnect();
            self.log("Connected");
            if (typeof window.smis_update_wss_status === "function") {
                window.smis_update_wss_status("connected");
            }

            // Perform initial handshake if session ID or username is known
            if (self.options.sessionId || self.options.username) {
                self.send("handshake", {
                    session_id: self.options.sessionId || "",
                    username: self.options.username || ""
                });
            }

            // Immediately cancel HTTP polling timer when WSS connects; WSS completely takes over
            if (typeof window.SMIS_REALTIME_TIMER !== "undefined" && window.SMIS_REALTIME_TIMER) {
                clearTimeout(window.SMIS_REALTIME_TIMER);
                window.SMIS_REALTIME_TIMER = null;
            }
            console.log("[Realtime] WSS connected. HTTP polling is disabled and replaced by WSS.");

            // Start heartbeat ping every 25 seconds to maintain proxy connection and touch user activity
            if (self.heartbeatTimer) {
                clearInterval(self.heartbeatTimer);
            }
            self.heartbeatTimer = setInterval(function () {
                if (self.isSocketConnected()) {
                    self.ping();
                }
            }, 25000);

            // Always dismiss any stuck loading overlay when WSS connects/reconnects
            if (typeof window.dismissLoading === "function") {
                window.dismissLoading(true);
            }

            if (typeof window.jQuery !== "undefined") {
                window.jQuery(window).trigger("smis_ws_connected", [self]);
            }

            self.options.onOpen(event, self);
        };

        this.socket.onclose = function (event) {
            self.connected = false;
            self.log("Closed", event);
            if (self.heartbeatTimer) {
                clearInterval(self.heartbeatTimer);
                self.heartbeatTimer = null;
            }

            // If session was rejected or marked dead, do NOT auto-reconnect!
            if (self.isDead || event.code === 4401) {
                self.isDead = true;
                self.manualClose = true;
                self.clearReconnect();
                if (typeof window.smis_update_wss_status === "function") {
                    window.smis_update_wss_status("dead");
                }
                if (typeof window.schedule_next_poll === "function") {
                    console.log("[Realtime] WSS is dead. Continuing on HTTP polling fallback.");
                    window.schedule_next_poll(30000);
                }
                return;
            }

            if (typeof window.smis_update_wss_status === "function") {
                window.smis_update_wss_status("disconnected");
            }

            // Clear any pending requests and dismiss loading so UI is never blocked
            if (self.pendingCallbacks) {
                var pendingIds = Object.keys(self.pendingCallbacks);
                for (var pi = 0; pi < pendingIds.length; pi++) {
                    delete self.pendingCallbacks[pendingIds[pi]];
                }
            }
            if (typeof window.dismissLoading === "function") {
                window.dismissLoading(true);
            }

            if (typeof window.jQuery !== "undefined") {
                window.jQuery(window).trigger("smis_ws_disconnected", [self]);
            }

            // Failover: if WSS closes/disconnects, resume HTTP polling fallback (super computer 30s minimum)
            if (typeof window.schedule_next_poll === "function") {
                console.log("[Realtime] WSS disconnected. Resuming HTTP polling fallback.");
                window.schedule_next_poll(30000);
            }

            self.options.onClose(event, self);
            if (!self.manualClose && self.options.autoReconnect) {
                self.scheduleReconnect();
            }
        };

        this.socket.onerror = function (event) {
            self.log("Error", event);
            if (typeof window.smis_update_wss_status === "function") {
                window.smis_update_wss_status("disconnected");
            }
            if (typeof window.dismissLoading === "function") {
                window.dismissLoading(true);
            }
            self.options.onError(event, self);
        };

        this.socket.onmessage = function (event) {
            self.handleMessage(event);
        };

        return true;
    };

    SMISWebSocketClient.prototype.disconnect = function () {
        this.manualClose = true;
        this.clearReconnect();
        if (this.heartbeatTimer) {
            clearInterval(this.heartbeatTimer);
            this.heartbeatTimer = null;
        }
        if (this.socket) {
            this.socket.close();
        }
    };

    SMISWebSocketClient.prototype.isSocketConnected = function () {
        return this.socket !== null && this.socket.readyState === 1 && this.connected === true;
    };

    SMISWebSocketClient.prototype.scheduleReconnect = function () {
        var self = this;
        this.clearReconnect();
        if (typeof window.smis_update_wss_status === "function") {
            window.smis_update_wss_status("connecting");
        }
        this.reconnectTimer = setTimeout(function () {
            self.connect();
        }, this.options.reconnectDelay);
    };

    SMISWebSocketClient.prototype.clearReconnect = function () {
        if (this.reconnectTimer) {
            clearTimeout(this.reconnectTimer);
            this.reconnectTimer = null;
        }
    };

    SMISWebSocketClient.prototype.sendRaw = function (payload) {
        if (!this.socket || this.socket.readyState !== 1) {
            this.log("Socket is not open");
            return false;
        }
        if (typeof payload !== "string") {
            payload = JSON.stringify(payload);
        }
        if (typeof window.smis_update_wss_status === "function") {
            window.smis_update_wss_status("transferring");
        }
        this.socket.send(payload);
        return true;
    };

    SMISWebSocketClient.prototype.send = function (type, data) {
        var payload = data || {};
        payload.type = type;
        return this.sendRaw(payload);
    };

    SMISWebSocketClient.prototype.subscribe = function (channel) {
        if (!channel) {
            return false;
        }
        if (Array.isArray(channel)) {
            return this.subscribeMany(channel);
        }
        channel = String(channel).trim();
        if (channel === "") {
            return false;
        }
        this.subscriptions[channel] = true;
        return this.send("subscribe", { channel: channel });
    };

    SMISWebSocketClient.prototype.subscribeMany = function (channels) {
        var list = toArray(channels);
        var i;
        for (i = 0; i < list.length; i++) {
            this.subscribe(list[i]);
        }
    };

    SMISWebSocketClient.prototype.notify = function (channel, message, payload) {
        return this.send("notify", {
            channel: channel || "public",
            message: message || "",
            payload: payload || {}
        });
    };

    SMISWebSocketClient.prototype.sendURL = function (url, data, callback) {
        if (typeof data === "function") {
            callback = data;
            data = {};
        }
        var reqId = "reqid_" + Date.now() + "_" + Math.floor(Math.random() * 1000000);
        if (typeof callback === "function") {
            this.pendingCallbacks = this.pendingCallbacks || {};
            this.pendingCallbacks[reqId] = callback;

            var self = this;
            setTimeout(function () {
                if (self.pendingCallbacks && self.pendingCallbacks[reqId]) {
                    delete self.pendingCallbacks[reqId];
                    if (typeof window.dismissLoading === "function") {
                        window.dismissLoading();
                    }
                }
            }, 30000);
        }
        return this.send("post", {
            reqid: reqId,
            url: url || "",
            data: data || {}
        });
    };

    SMISWebSocketClient.prototype.post = function (url, data, callback) {
        return this.sendURL(url, data, callback);
    };

    SMISWebSocketClient.prototype.ping = function () {
        return this.send("ping", {});
    };

    SMISWebSocketClient.prototype.whoami = function () {
        return this.send("whoami", {});
    };

    SMISWebSocketClient.prototype.handleMessage = function (event) {
        if (typeof window.smis_update_wss_status === "function") {
            window.smis_update_wss_status("transferring");
        }
        var data = event.data;
        var parsed = null;
        var parsedInfo = null;
        var packet = null;
        var content = null;
        var type = "";
        var self = this;

        // If SMIS getContent is available, invoke it to unpack ResponsePackage alerts/warnings/content
        var unpackedContent = null;
        if (typeof window.getContent === "function") {
            try {
                unpackedContent = window.getContent(data);
            } catch (err) {
                unpackedContent = null;
            }
        }

        parsedInfo = parseSMISPacket(data);
        parsed = parsedInfo.raw;
        packet = parsedInfo.packet;
        content = (unpackedContent !== null && typeof unpackedContent === "object") ? unpackedContent : parsedInfo.content;
        this.lastPacket = packet;
        type = content && content.type ? content.type : "";

        // Check if server rejected authentication / session is dead
        if (type === "auth_error" || (content && content.status === "dead")) {
            console.warn("[Realtime] WSS session rejected by server (dead):", content);
            this.isDead = true;
            this.manualClose = true;
            this.clearReconnect();
            if (this.socket) {
                try {
                    this.socket.close(4401, "Session dead");
                } catch (e) {}
            }
            if (typeof window.smis_update_wss_status === "function") {
                window.smis_update_wss_status("dead");
            }
            if (typeof window.schedule_next_poll === "function") {
                window.schedule_next_poll(30000);
            }
            return;
        }

        // Check if message carries realtime data (notifications or broker event queue)
        if (content && (content.type === "realtime" || content.event_queue || typeof content.notification !== "undefined")) {
            if (typeof window.process_realtime_content === "function") {
                window.process_realtime_content(content);
            }
        }

        // Check if message fulfills a pending $.post or sendURL request
        var incomingReqId = (content && content.reqid) || (packet && packet.reqid) || (parsed && parsed.reqid) || null;

        if (incomingReqId && this.pendingCallbacks && typeof this.pendingCallbacks[incomingReqId] === "function") {
            var pendingCb = this.pendingCallbacks[incomingReqId];
            delete this.pendingCallbacks[incomingReqId];
            var responseData = (typeof content.response !== "undefined") ? content.response : ((typeof content.result !== "undefined") ? content.result : content);
            pendingCb(responseData, packet, this);
        }

        if (type === "welcome") {
            this.lastWelcome = content;
            setTimeout(function () {
                var channels = Object.keys(self.subscriptions);
                if (typeof EventPooler !== "undefined" && typeof EventPooler.getInstance === "function") {
                    var pooler = EventPooler.getInstance();
                    if (pooler.publicSubscriptions && pooler.publicSubscriptions.length > 0) {
                        for (var i = 0; i < pooler.publicSubscriptions.length; i++) {
                            var ch = pooler.publicSubscriptions[i];
                            if (channels.indexOf(ch) === -1) {
                                channels.push(ch);
                            }
                        }
                    }
                }
                if (channels.length > 0) {
                    self.subscribeMany(channels);
                }
            }, 20);
            this.options.onWelcome(content, packet, this);
        } else if (type === "notification") {
            if (typeof EventPooler !== "undefined" && typeof EventPooler.getInstance === "function") {
                EventPooler.getInstance().handleIncomingPublicNotice(content);
            }
            this.options.onNotification(content, packet, this);
        } else if (type === "chat_message") {
            if (typeof this.options.onChatMessage === "function") {
                this.options.onChatMessage(content, packet, this);
            }
            if (typeof window.on_smis_chat_message === "function") {
                window.on_smis_chat_message(content, packet);
            }
        } else if (type === "auth_state") {
            this.options.onAuthState(content, packet, this);
        } else if (type === "wiwik_peers_response" || type === "wiwik_stream") {
            if (typeof window.on_wiwik_message === "function") {
                window.on_wiwik_message(content);
            }
        }

        this.options.onMessage(content, packet, event, this);
    };

    global.WEB_WS_CLIENT = global.WEB_WS_CLIENT || null;

    global.initializedSMISWebWS = function () {
        var webWsUrl = "";
        var currentUrl = "";

        if (typeof global.jQuery !== "undefined" && global.jQuery("#smis-web-ws-url").length > 0) {
            webWsUrl = global.jQuery("#smis-web-ws-url").val();
        } else {
            var input = global.document ? global.document.getElementById("smis-web-ws-url") : null;
            webWsUrl = input ? input.value : "";
        }

        webWsUrl = webWsUrl || "";
        if (typeof console !== "undefined" && typeof console.log === "function") {
            console.log("INITIALIZE WS..." + webWsUrl);
        }

        if (webWsUrl === "") {
            if (typeof console !== "undefined" && typeof console.log === "function") {
                console.log("URL WEB WS is empty or undefined or null..." + webWsUrl);
            }
            return false;
        }

        var sessId = "";
        var username = "";
        if (typeof global.jQuery !== "undefined") {
            sessId = global.jQuery("#smis-ws-session-id").val() || "";
            username = global.jQuery("#smis-ws-username").val() || "";
        } else {
            var sInput = global.document ? global.document.getElementById("smis-ws-session-id") : null;
            var uInput = global.document ? global.document.getElementById("smis-ws-username") : null;
            sessId = sInput ? sInput.value : "";
            username = uInput ? uInput.value : "";
        }

        var wsOptions = {
            url: webWsUrl,
            access: username ? "user" : "guest",
            sessionId: sessId,
            username: username
        };

        if (global.WEB_WS_CLIENT === null) {
            global.WEB_WS_CLIENT = new SMISWebSocketClient(wsOptions);
            if (typeof console !== "undefined" && typeof console.log === "function") {
                console.log("WEB_WS_CLIENT just initialized...." + webWsUrl);
            }
        } else {
            currentUrl = global.WEB_WS_CLIENT.options ? global.WEB_WS_CLIENT.options.url : "";
            if (currentUrl !== webWsUrl) {
                global.WEB_WS_CLIENT.disconnect();
                global.WEB_WS_CLIENT = new SMISWebSocketClient(wsOptions);
                if (typeof console !== "undefined" && typeof console.log === "function") {
                    console.log("WEB_WS_CLIENT reinitialized with new url...." + webWsUrl);
                }
            } else if (typeof console !== "undefined" && typeof console.log === "function") {
                console.log("WEB_WS_CLIENT already initialized...." + webWsUrl);
            }
        }

        if (!global.WEB_WS_CLIENT.isSocketConnected()) {
            global.WEB_WS_CLIENT.connect();
            if (typeof console !== "undefined" && typeof console.log === "function") {
                console.log("WEB_WS_CLIENT connect requested...." + webWsUrl);
            }
        } else {
            if (typeof console !== "undefined" && typeof console.log === "function") {
                console.log("WEB_WS_CLIENT already connected...." + webWsUrl);
            }
            if (typeof global.smis_update_wss_status === "function") {
                global.smis_update_wss_status("connected");
            }
        }

        return true;
    };

    global.SMISWebSocketClient = SMISWebSocketClient;

    // Realtime WSS Status Indicator
    var _smis_wss_transfer_timer = null;
    var _smis_wss_connecting_timer = null;
    var _smis_wss_current_state = "disconnected";

    global.smis_update_wss_status = function (state) {
        var icon = document.getElementById("smis_wss_status_icon");
        var btn = icon ? icon.closest("a") : document.getElementById("smis_wss_status_btn");
        if (!icon) return;

        if (state === "transferring") {
            icon.className = "fa fa-sync-alt fa-spin";
            icon.style.color = "#3498db"; // Blue
            if (btn) btn.setAttribute("title", "WSS: Sedang transfer data...");

            if (_smis_wss_transfer_timer) {
                clearTimeout(_smis_wss_transfer_timer);
            }
            _smis_wss_transfer_timer = setTimeout(function () {
                var isConn = (global.WEB_WS_CLIENT && typeof global.WEB_WS_CLIENT.isSocketConnected === "function" && global.WEB_WS_CLIENT.isSocketConnected());
                global.smis_update_wss_status(isConn ? "connected" : "disconnected");
            }, 600);
            return;
        }

        _smis_wss_current_state = state;
        if (_smis_wss_transfer_timer) {
            clearTimeout(_smis_wss_transfer_timer);
            _smis_wss_transfer_timer = null;
        }
        if (_smis_wss_connecting_timer) {
            clearTimeout(_smis_wss_connecting_timer);
            _smis_wss_connecting_timer = null;
        }

        if (state === "dead") {
            icon.className = "fa fa-skull";
            icon.style.color = "#e74c3c"; // Red
            if (btn) btn.setAttribute("title", "WSS: Sesi Mati / Ditolak (Dead - Menggunakan HTTP Polling)");
        } else if (state === "connected") {
            icon.className = "fa fa-link";
            icon.style.color = "#2ecc71"; // Green
            if (btn) btn.setAttribute("title", "WSS: Terhubung (Online)");
        } else if (state === "connecting") {
            icon.className = "fa fa-sync-alt fa-spin";
            icon.style.color = "#f39c12"; // Orange / Yellow
            if (btn) btn.setAttribute("title", "WSS: Sedang menghubungkan...");

            // Safety timeout: auto-check and restore state if connecting finishes or hangs
            _smis_wss_connecting_timer = setTimeout(function () {
                var isConn = (global.WEB_WS_CLIENT && typeof global.WEB_WS_CLIENT.isSocketConnected === "function" && global.WEB_WS_CLIENT.isSocketConnected());
                global.smis_update_wss_status(isConn ? "connected" : "disconnected");
            }, 3000);
        } else { // disconnected
            icon.className = "fa fa-unlink";
            icon.style.color = "#e74c3c"; // Red
            if (btn) btn.setAttribute("title", "WSS: Terputus / Non-aktif (Klik untuk Reconnect)");
        }
    };

    global.smis_wss_reconnect = function () {
        console.log("[smis-websocket.js - smis_wss_reconnect] Manual WSS reconnect triggered");
        var currentSess = (typeof jQuery !== "undefined" ? jQuery("#smis-ws-session-id").val() : "") || "";
        var currentUsr = (typeof jQuery !== "undefined" ? jQuery("#smis-ws-username").val() : "") || "";

        if (global.WEB_WS_CLIENT) {
            if (currentSess) global.WEB_WS_CLIENT.options.sessionId = currentSess;
            if (currentUsr) {
                global.WEB_WS_CLIENT.options.username = currentUsr;
                global.WEB_WS_CLIENT.options.access = "user";
            }
            // Reset dead state on intentional manual reconnect attempt
            global.WEB_WS_CLIENT.isDead = false;
        }

        // If already connected, briefly blink transfer/ping to verify and restore green connected state immediately
        if (global.WEB_WS_CLIENT && typeof global.WEB_WS_CLIENT.isSocketConnected === "function" && global.WEB_WS_CLIENT.isSocketConnected()) {
            if (typeof global.smis_update_wss_status === "function") {
                global.smis_update_wss_status("transferring");
            }
            if (typeof global.WEB_WS_CLIENT.ping === "function") {
                global.WEB_WS_CLIENT.ping();
            }
            setTimeout(function () {
                var isConn = (global.WEB_WS_CLIENT && typeof global.WEB_WS_CLIENT.isSocketConnected === "function" && global.WEB_WS_CLIENT.isSocketConnected());
                if (typeof global.smis_update_wss_status === "function") {
                    global.smis_update_wss_status(isConn ? "connected" : "disconnected");
                }
            }, 300);
            return;
        }

        if (typeof global.smis_update_wss_status === "function") {
            global.smis_update_wss_status("connecting");
        }
        if (typeof global.initializedSMISWebWS === "function") {
            global.initializedSMISWebWS();
        } else if (global.WEB_WS_CLIENT) {
            global.WEB_WS_CLIENT.connect();
        }
    };

    // Auto update status on DOM ready
    if (typeof document !== "undefined") {
        var initCheck = function () {
            var isConn = (global.WEB_WS_CLIENT && typeof global.WEB_WS_CLIENT.isSocketConnected === "function" && global.WEB_WS_CLIENT.isSocketConnected());
            global.smis_update_wss_status(isConn ? "connected" : "disconnected");
        };
        if (document.readyState === "loading") {
            document.addEventListener("DOMContentLoaded", initCheck);
        } else {
            setTimeout(initCheck, 500);
        }
    }
})(window);
