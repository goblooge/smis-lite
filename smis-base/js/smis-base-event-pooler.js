/**
 * EventPooler
 *
 * Client-side event pool manager in JavaScript for SMIS Message Broker & Invoker.
 * Manages registration of callback functions grouped by module and event name,
 * which will be invoked when the corresponding event is triggered by the system/server.
 *
 * @author Nurul Huda <goblooge@gmail.com>
 * @license LGPL v2
 */
class EventPooler {
    constructor() {
        /**
         * Internal event pool storage
         * Structure: { [module]: { [eventName]: Array<Function|string> } }
         * @type {Object.<string, Object.<string, Array<Function|string>>>}
         */
        this.pools = {};
        /**
         * History of loaded script files to prevent duplicate loading
         * @type {Array<string>}
         */
        this.loadedScripts = [];
        /**
         * List of event definitions currently subscribed to by the user
         * @type {Array<Object>}
         */
        this.subscribedEvents = [];
        /**
         * Fetch request state to prevent parallel duplicate calls
         * @type {boolean}
         */
        this.isFetching = false;
        /**
         * Queue of pending events that require sequential processing / user action
         * @type {Array<Object>}
         */
        this.queue = [];
        /**
         * The currently active event being displayed/handled
         * @type {Object|null}
         */
        this.currentEvent = null;
        /**
         * History of active or queued event IDs to prevent duplicate queuing
         * @type {Array<number|string>}
         */
        this.activeEventIds = [];
        /**
         * History of handled/processed/dismissed event IDs in the current session
         * to prevent duplicate execution from continuous WSS/polling streams
         * @type {Array<number|string>}
         */
        this.handledEventIds = [];
        /**
         * Buffer for incoming events whose script handlers have not yet finished loading
         * @type {Array<Object>}
         */
        this.pendingQueue = [];
        /**
         * List of public channels subscribed to for guest / unauthenticated display topics
         * @type {Array<string>}
         */
        this.publicSubscriptions = [];
        /**
         * Stack of confirmation events (Single, Multi, Prompt) waiting in the right collapsible sidebar
         * @type {Array<Object>}
         */
        this.confirmEvents = [];
        /**
         * Whether the right event sidebar is currently open/expanded
         * @type {boolean}
         */
        this.isSidebarOpen = false;
        /**
         * Whether the sidebar DOM elements and event listeners have been initialized
         * @type {boolean}
         */
        this.sidebarInitialized = false;
    }

    /**
     * Checks if current page is frontpage or customer-facing page where confirmations should never appear.
     * @returns {boolean}
     */
    isFrontpage() {
        if (typeof $ === "undefined") {
            return false;
        }

        // 1. Check hidden input if output by server
        const $fp = $("#smis-is-frontpage");
        if ($fp.length > 0 && ($fp.val() === "1" || $fp.val() === 1)) {
            return true;
        }

        // 2. Check frontpage root element in DOM
        if ($("#frontpage").length > 0 || $(".frontpage").length > 0) {
            return true;
        }

        // 3. Boba or customer frontpage container checks
        if ($("#fp-orders").length > 0 || $("#fp-weclose").length > 0 || $("#fp-non-orders").length > 0 || $(".fcontainer").length > 0 || $(".ifp-menu").length > 0 || $(".ifooter-logo").length > 0) {
            return true;
        }

        // 4. URL query check
        if (typeof window !== "undefined" && window.location) {
            const search = window.location.search || "";
            if (search.includes("smis-frontpage=1") || search.includes("smis-land=")) {
                return true;
            }
        }

        return false;
    }

    /**
     * Checks if the current session is an authorized backend SMIS user.
     * @returns {boolean}
     */
    isAuthorized() {
        if (typeof $ === "undefined") {
            return false;
        }

        // 1. Check server-emitted authorization flag
        const $auth = $("#smis-is-authorized");
        if ($auth.length > 0) {
            return ($auth.val() === "1" || $auth.val() === 1);
        }

        // 2. Frontpage or login elements indicate non-authorized / customer state
        if (this.isFrontpage()) {
            return false;
        }

        if ($("#login_username").length > 0 || $("#smis_login").length > 0 || $("#one-username").length > 0 || $(".login-page-custom").length > 0) {
            return false;
        }

        // 3. Backend SMIS top navigation bar #navigator is present ONLY for authorized users
        return $("#navigator").length > 0;
    }

    /**
     * Checks if the user is currently logged in.
     * Quick initial check verifies login username input elements in the DOM.
     * If no login elements exist in the DOM (e.g. on frontpage override),
     * verification is performed against the server via smis-login-page command is_login.
     *
     * @param {Function} callback Callback with boolean argument (isLoggedIn)
     */
    checkIsLogin(callback) {
        if (typeof callback !== "function") {
            return;
        }

        if (typeof $ === "undefined") {
            return callback(false);
        }

        // Frontpage customers are never logged in
        if (this.isFrontpage()) {
            return callback(false);
        }

        // 1. Quick DOM check: if login form username inputs exist, user is not logged in
        if ($("#login_username").length > 0 || $("#smis_login").length > 0 || $("#one-username").length > 0 || $(".login-page-custom").length > 0) {
            return callback(false);
        }

        // 2. If no login elements in DOM (e.g. override frontpage), verify with server
        $.post("", { page: "smis-base", action: "smis-login-page", command: "is_login" }, function (res) {
            try {
                let parsed = typeof res === "string" ? JSON.parse(res) : res;
                let isLogin = parsed && (parsed.content === 1 || parsed.content === "1");
                callback(!!isLogin);
            } catch (e) {
                callback(false);
            }
        }).fail(function () {
            callback(false);
        });
    }

    /**
     * Unpacks subscriber fetch response independently without using getContent().
     * Specifically designed for fetchJsSubscribed so that if user is not logged in or response is logout,
     * it will not trigger smis_reload() or any side effects from getContent().
     *
     * @param {*} res Server response
     * @returns {Object|null} Content object { scripts, events } on OK status, or null on failure/not logged in
     */
    unpackFetchResponse(res) {
        if (!res) {
            return null;
        }
        let json = null;
        try {
            json = typeof res === "string" ? JSON.parse(res) : res;
        } catch (e) {
            return null;
        }

        // If response is not "ok" (e.g. "logout", "unauthorized", etc.), return null
        if (!json || json.status !== "ok") {
            return null;
        }

        return json.content || null;
    }

    /**
     * Fetches the list of JS script files subscribed to by the user
     * and dynamically loads them into the browser page.
     *
     * @param {Function} [callback=null] Callback invoked after all scripts are loaded
     */
    fetchJsSubscribed(callback = null) {
        const self = this;
        if (self.isFetching) {
            return;
        }

        if (typeof $ === "undefined") {
            if (typeof callback === "function") callback([], []);
            return;
        }

        // 1. Quick check: if on frontpage or user is not logged in, no need to fetch
        if (self.isFrontpage() || !self.isAuthorized() || $("#login_username").length > 0 || $("#smis_login").length > 0 || $("#one-username").length > 0 || $(".login-page-custom").length > 0) {
            if (typeof callback === "function") {
                callback([], []);
            }
            return;
        }

        self.isFetching = true;

        const reg_data = {
            page: "smis-administrator",
            action: "event-pooler-subscriber",
            super_command: "",
            prototype_name: "",
            prototype_slug: "",
            prototype_implement: ""
        };

        $.post("", reg_data, function (res) {
            self.isFetching = false;

            // 2. Unpack response independently without calling getContent()
            // If user is not logged in, server returns logout status -> safely ignored without triggering reload
            const result = self.unpackFetchResponse(res);
            if (!result) {
                if (typeof callback === "function") {
                    callback([], []);
                }
                return;
            }

            let scripts = [];
            let events = [];
            let pendingEvents = [];

            if (Array.isArray(result)) {
                scripts = result;
            } else if (result && typeof result === "object") {
                scripts = Array.isArray(result.scripts) ? result.scripts : [];
                events = Array.isArray(result.events) ? result.events : [];
                pendingEvents = Array.isArray(result.pending_events) ? result.pending_events : [];
            }

            // Ensure unique scripts list so multiple events sharing the same JS file only fetch once
            scripts = Array.from(new Set(scripts));

            self.subscribedEvents = events;

            // Auto-register functions if event has event_function defined in the database
            if (events.length > 0) {
                events.forEach(function (ev) {
                    if (ev.module && ev.event_name && ev.event_function) {
                        self.addPoolEvent(ev.module, ev.event_name, ev.event_function);
                    }
                });
            }

            const onScriptsDone = function () {
                self.drainPendingQueue();
                if (pendingEvents.length > 0) {
                    // Urutkan pendingEvents berdasarkan prioritas: Notice (0) > Single (1) > Multi (2) > Prompt (3/4)
                    pendingEvents.sort(function (a, b) {
                        const pA = (a.need_confirm === undefined || a.need_confirm === null) ? 0 : Number(a.need_confirm);
                        const pB = (b.need_confirm === undefined || b.need_confirm === null) ? 0 : Number(b.need_confirm);
                        const prioA = (pA === 0) ? 0 : ((pA === 1) ? 1 : ((pA === 2) ? 2 : 3));
                        const prioB = (pB === 0) ? 0 : ((pB === 1) ? 1 : ((pB === 2) ? 2 : 3));
                        if (prioA !== prioB) {
                            return prioA - prioB;
                        }
                        return (a.id || 0) - (b.id || 0);
                    });
                    pendingEvents.forEach(function (pEv) {
                        self.enqueue(pEv);
                    });
                }
            };

            if (scripts.length > 0) {
                const promises = scripts.map(function (scriptPath) {
                    return self.loadScript(scriptPath);
                });

                Promise.all(promises)
                    .then(function (loaded) {
                        onScriptsDone();
                        if (typeof callback === "function") {
                            callback(loaded, events);
                        }
                    })
                    .catch(function (err) {
                        console.error("[smis-base-event-pooler.js - fetchPendingEvents] Gagal memuat beberapa script subscriber:", err);
                        onScriptsDone();
                        if (typeof callback === "function") {
                            callback(self.loadedScripts, events);
                        }
                    });
            } else {
                onScriptsDone();
                if (typeof callback === "function") {
                    callback([], events);
                }
            }
        }).fail(function () {
            self.isFetching = false;
            if (typeof callback === "function") {
                callback([], []);
            }
        });
    }

    /**
     * Dynamically loads a JavaScript file into the document <head>.
     * Prevents duplicate loading if the script has already been loaded.
     *
     * @param {string} src - JavaScript file path
     * @returns {Promise<string>}
     */
    loadScript(src) {
        const self = this;
        return new Promise(function (resolve, reject) {
            if (!src || typeof src !== "string") {
                return resolve(null);
            }

            const cleanSrc = src.trim();
            if (cleanSrc === "") {
                return resolve(null);
            }

            let fullSrc = cleanSrc;
            const burl = (typeof $ !== "undefined" && $("#smis-base-url").length) ? $("#smis-base-url").val() : "";
            if (burl && !cleanSrc.startsWith("http://") && !cleanSrc.startsWith("https://") && !cleanSrc.startsWith("/")) {
                fullSrc = (burl.endsWith("/") ? burl : burl + "/") + cleanSrc;
            }

            // Check if script has already been tracked or exists in DOM
            if (self.loadedScripts.indexOf(cleanSrc) !== -1 || self.loadedScripts.indexOf(fullSrc) !== -1) {
                return resolve(cleanSrc);
            }

            const querySelectorStr = 'script[src="' + cleanSrc + '"], script[src="' + fullSrc + '"], script[src$="' + cleanSrc + '"]';
            if (document.querySelector(querySelectorStr)) {
                if (self.loadedScripts.indexOf(cleanSrc) === -1) {
                    self.loadedScripts.push(cleanSrc);
                }
                return resolve(cleanSrc);
            }

            const script = document.createElement("script");
            script.type = "text/javascript";
            script.src = fullSrc;
            script.async = true;

            script.onload = function () {
                if (self.loadedScripts.indexOf(cleanSrc) === -1) {
                    self.loadedScripts.push(cleanSrc);
                }
                console.log("[smis-base-event-pooler.js - loadScript] Berhasil memuat script subscriber:", cleanSrc);
                resolve(cleanSrc);
            };

            script.onerror = function (err) {
                console.error("[smis-base-event-pooler.js - loadScript] Gagal memuat script subscriber:", cleanSrc, err);
                reject(err);
            };

            document.head.appendChild(script);
        });
    }

    /**
     * Singleton instance pattern for convenient global access
     * @returns {EventPooler}
     */
    static getInstance() {
        if (!EventPooler.instance) {
            EventPooler.instance = new EventPooler();
        }
        return EventPooler.instance;
    }

    /**
     * Adds / registers an event listener into the pool
     *
     * @param {string} module - Owning module name (e.g. "boba", "order", "smis-administrator")
     * @param {string} eventName - Unique event name identifier (e.g. "order_created", "attendance_logged")
     * @param {Function|string} fn - JS callback function or dot-notation function path string (e.g. "boba.order.onCreated")
     * @returns {EventPooler}
     */
    addPoolEvent(module, eventName, fn) {
        if (!module || typeof module !== "string") {
            console.error("[smis-base-event-pooler.js - addPoolEvent] Module harus berupa string yang valid.");
            return this;
        }

        if (!eventName || typeof eventName !== "string") {
            console.error("[smis-base-event-pooler.js - addPoolEvent] Event name harus berupa string yang valid.");
            return this;
        }

        if (typeof fn !== "function" && typeof fn !== "string") {
            console.error("[smis-base-event-pooler.js - addPoolEvent] Function handler harus berupa Function atau string path fungsi.");
            return this;
        }

        const modKey = module.trim();
        const evKey = eventName.trim();

        if (!this.pools[modKey]) {
            this.pools[modKey] = {};
        }

        if (!this.pools[modKey][evKey]) {
            this.pools[modKey][evKey] = [];
        }

        // Prevent duplicate registration of the exact same handler
        if (!this.pools[modKey][evKey].includes(fn)) {
            if (typeof fn === "function" && fn.name) {
                const strIdx = this.pools[modKey][evKey].indexOf(fn.name);
                if (strIdx !== -1) {
                    this.pools[modKey][evKey][strIdx] = fn;
                    this.drainPendingQueue();
                    return this;
                }
            }
            this.pools[modKey][evKey].push(fn);
        }

        this.drainPendingQueue();
        return this;
    }

    /**
     * Registers a public topic listener for unauthenticated displays or guest monitors.
     * Automatically subscribes the client to the underlying public channel (e.g. "public:module_eventName")
     * via WebSocket without requiring user login or credentials.
     *
     * @param {string} module - Owning module name (e.g. "boba", "queue")
     * @param {string} eventName - Public event name identifier (e.g. "order_shout", "ticket_called")
     * @param {Function|string} fn - Handler function executed upon receiving the public notice
     * @returns {EventPooler}
     */
    addPublicPoolEvent(module, eventName, fn) {
        this.addPoolEvent(module, eventName, fn);
        const modKey = (module || "").trim();
        const evKey = (eventName || "").trim();
        const channel = "public:" + modKey + "_" + evKey;

        if (!this.publicSubscriptions) {
            this.publicSubscriptions = [];
        }
        if (!this.publicSubscriptions.includes(channel)) {
            this.publicSubscriptions.push(channel);
        }

        if (typeof window !== "undefined" && window.WEB_WS_CLIENT && typeof window.WEB_WS_CLIENT.subscribe === "function") {
            try {
                window.WEB_WS_CLIENT.subscribe(channel);
            } catch (e) {
                // Socket may not be ready yet; will be subscribed on welcome
            }
        }

        return this;
    }

    /**
     * Processes an incoming public notification packet received over WebSocket.
     *
     * @param {Object} content - Incoming notification content
     */
    handleIncomingPublicNotice(content) {
        if (!content || !content.channel) {
            return;
        }

        const channel = String(content.channel);
        if (channel.indexOf("public:") !== 0) {
            return;
        }

        let mod = content.module;
        let ev = content.event;

        if (!mod || !ev) {
            const sub = channel.substring(7); // strip "public:"
            const idx = sub.indexOf("_");
            if (idx !== -1) {
                mod = sub.substring(0, idx);
                ev = sub.substring(idx + 1);
            }
        }

        if (mod && ev) {
            const payload = content.payload !== undefined ? content.payload : content;
            this.invoke(mod, ev, payload, content);
        }
    }

    /**
     * Drains any buffered events that arrived before their script handlers were loaded into the DOM
     */
    drainPendingQueue() {
        if (!this.pendingQueue || this.pendingQueue.length === 0) {
            return;
        }

        // Urutkan pendingQueue berdasarkan prioritas: Notice (0) > Single (1) > Multi (2) > Prompt (3/4)
        this.pendingQueue.sort(function (a, b) {
            const pA = (a.need_confirm === undefined || a.need_confirm === null) ? 0 : Number(a.need_confirm);
            const pB = (b.need_confirm === undefined || b.need_confirm === null) ? 0 : Number(b.need_confirm);
            const prioA = (pA === 0) ? 0 : ((pA === 1) ? 1 : ((pA === 2) ? 2 : 3));
            const prioB = (pB === 0) ? 0 : ((pB === 1) ? 1 : ((pB === 2) ? 2 : 3));
            if (prioA !== prioB) {
                return prioA - prioB;
            }
            return (a.id || 0) - (b.id || 0);
        });

        const toProcess = this.pendingQueue.slice();
        this.pendingQueue = [];
        const self = this;
        toProcess.forEach(function (item) {
            self.enqueue(item);
        });
    }

    /**
     * Executes / invokes all registered function handlers for a given module and event
     *
     * @param {string} module - Module name
     * @param {string} eventName - Event name
     * @param {any} [payload=null] - Parameters/data dispatched to the handler function
     * @returns {Array<any>} Array of return values from each executed handler
     */
    invoke(module, eventName, payload = null) {
        const modKey = (module || "").trim();
        const evKey = (eventName || "").trim();

        if (!this.pools[modKey] || !this.pools[modKey][evKey] || this.pools[modKey][evKey].length === 0) {
            console.warn(`[smis-base-event-pooler.js - invoke] Tidak ada event yang terdaftar untuk modul '${modKey}' dengan event '${evKey}'.`);
            return [];
        }

        const handlers = this.pools[modKey][evKey];
        const results = [];

        handlers.forEach((handler) => {
            try {
                if (typeof handler === "function") {
                    // Direct function handler
                    if (Array.isArray(payload) && handler.length > 1) {
                        results.push(handler.apply(null, payload));
                    } else {
                        results.push(handler.call(null, payload));
                    }
                } else if (typeof handler === "string") {
                    // Dot-notation function path string (call via SmisInvoker)
                    if (typeof SmisInvoker === "function") {
                        results.push(SmisInvoker(handler, payload));
                    } else {
                        console.error(`[smis-base-event-pooler.js - invoke] SmisInvoker tidak ditemukan saat memanggil '${handler}'.`);
                    }
                }
            } catch (err) {
                console.error(`[smis-base-event-pooler.js - invoke] Terjadi error saat memanggil handler untuk event '${modKey}.${evKey}':`, err);
            }
        });

        return results;
    }

    /**
     * Alias for invoke method
     */
    trigger(module, eventName, payload = null) {
        return this.invoke(module, eventName, payload);
    }

    /**
     * Initializes the Right Collapsible Event Sidebar DOM elements and binds event listeners.
     */
    initSidebar() {
        // Confirmation event sidebar MUST NEVER appear on frontpage or for unauthenticated customers
        if (this.isFrontpage() || !this.isAuthorized()) {
            if (typeof $ !== "undefined") {
                $("#smis-event-sidebar-container").remove();
            }
            return;
        }

        if (this.sidebarInitialized) {
            return;
        }

        if (typeof $ === "undefined" || !document.body) {
            return;
        }

        if ($("#smis-event-sidebar-container").length === 0) {
            const containerHtml = 
                '<div id="smis-event-sidebar-container">' +
                    '<div id="smis-event-sidebar-trigger" class="smis-event-sidebar-trigger" title="Confirmation Events">' +
                        '<i class="fa fa-bell smis-event-trigger-icon"></i>' +
                        '<span class="smis-event-badge" id="smis-event-badge" style="display:none;">0</span>' +
                    '</div>' +
                    '<div id="smis-event-sidebar" class="smis-event-sidebar closed">' +
                        '<div id="smis-event-sidebar-header" class="smis-event-sidebar-header">' +
                            '<div class="smis-event-sidebar-title">' +
                                '<i class="fa fa-bell"></i>' +
                                '<span>Confirmation Events</span>' +
                                '<span class="label label-danger smis-event-header-count" id="smis-event-header-count">0</span>' +
                            '</div>' +
                            '<button type="button" class="smis-event-sidebar-close" id="smis-event-sidebar-close" title="Close / Collapse">' +
                                '<i class="fa fa-chevron-right"></i>' +
                            '</button>' +
                        '</div>' +
                        '<div class="smis-event-sidebar-body" id="smis-event-sidebar-body">' +
                            '<div class="smis-event-empty-state" id="smis-event-empty-state">' +
                                '<i class="fa fa-check-circle-o"></i>' +
                                '<p>No pending confirmation events at this time.</p>' +
                            '</div>' +
                            '<div class="smis-event-list" id="smis-event-list"></div>' +
                        '</div>' +
                        '<div class="smis-event-sidebar-footer">' +
                            '<i class="fa fa-info-circle"></i> Click an event to respond to the confirmation.' +
                        '</div>' +
                    '</div>' +
                '</div>';
            $("body").append(containerHtml);

            // Adapt header & trigger background to match theme navbar if present
            try {
                const navbar = document.querySelector("#navigator .navbar .navbar-inner");
                if (navbar) {
                    const computed = window.getComputedStyle(navbar);
                    const bgColor = computed.backgroundColor;
                    if (bgColor && bgColor !== "rgba(0, 0, 0, 0)" && bgColor !== "transparent") {
                        $("#smis-event-sidebar-header, #smis-event-sidebar-trigger").css("background-color", bgColor);
                    }
                }
            } catch (e) {
                // Ignore styling lookup errors
            }
        }

        const self = this;
        $(document).on("click", "#smis-event-sidebar-trigger", function (e) {
            e.stopPropagation();
            self.toggleSidebar();
        });

        $(document).on("click", "#smis-event-sidebar-close", function (e) {
            e.stopPropagation();
            self.closeSidebar();
        });

        $(document).on("click", ".smis-event-card", function (e) {
            const eventId = $(this).data("event-id");
            if (eventId) {
                self.executeConfirmEvent(eventId);
            }
        });

        this.sidebarInitialized = true;
    }

    /**
     * Opens / expands the right collapsible event sidebar
     */
    openSidebar() {
        if (this.isFrontpage() || !this.isAuthorized()) {
            if (typeof $ !== "undefined") {
                $("#smis-event-sidebar-container").remove();
            }
            return;
        }
        this.initSidebar();
        this.isSidebarOpen = true;
        if (typeof $ !== "undefined") {
            $("#smis-event-sidebar").removeClass("closed").addClass("open");
        }
    }

    /**
     * Closes / collapses the right event sidebar
     */
    closeSidebar() {
        this.isSidebarOpen = false;
        if (typeof $ !== "undefined") {
            $("#smis-event-sidebar").removeClass("open").addClass("closed");
        }
    }

    /**
     * Toggles the right event sidebar between open and closed state
     */
    toggleSidebar() {
        if (this.isFrontpage() || !this.isAuthorized()) {
            if (typeof $ !== "undefined") {
                $("#smis-event-sidebar-container").remove();
            }
            return;
        }
        if (this.isSidebarOpen) {
            this.closeSidebar();
        } else {
            this.openSidebar();
        }
    }

    /**
     * Renders or refreshes the event cards inside the right sidebar
     */
    renderSidebar() {
        if (this.isFrontpage() || !this.isAuthorized()) {
            if (typeof $ !== "undefined") {
                $("#smis-event-sidebar-container").remove();
            }
            return;
        }
        this.initSidebar();
        if (typeof $ === "undefined") {
            return;
        }

        const count = this.confirmEvents.length;
        const $trigger = $("#smis-event-sidebar-trigger");
        const $badge = $("#smis-event-badge");
        const $headerCount = $("#smis-event-header-count");
        const $emptyState = $("#smis-event-empty-state");
        const $list = $("#smis-event-list");

        $badge.text(count);
        $headerCount.text(count);

        if (count > 0) {
            $trigger.addClass("has-events");
            $badge.show();
            $emptyState.hide();
            $list.empty();

            const self = this;
            this.confirmEvents.forEach(function (ev) {
                const needConfirm = ev.need_confirm ? Number(ev.need_confirm) : 1;
                const isActive = (self.currentEvent && self.currentEvent.id == ev.id);

                let modeLabel = "Single Urgent";
                let modeBadgeClass = "label-danger";
                if (needConfirm === 1) {
                    modeLabel = "Single Urgent";
                    modeBadgeClass = "label-danger";
                } else if (needConfirm === 2) {
                    modeLabel = "Multi Urgent";
                    modeBadgeClass = "label-warning";
                } else if (needConfirm === 3 || needConfirm === 4) {
                    modeLabel = "Prompt";
                    modeBadgeClass = "label-info";
                }

                let title = ev.event_name;
                let message = "";
                if (typeof ev.payload === "object" && ev.payload !== null) {
                    if (ev.payload.title) {
                        title = ev.payload.title;
                    }
                    if (ev.payload.message) {
                        message = ev.payload.message;
                    } else if (ev.payload.msg) {
                        message = ev.payload.msg;
                    }
                } else if (typeof ev.payload === "string" && ev.payload !== "") {
                    message = ev.payload;
                }

                const activeTag = isActive
                    ? '<span class="label label-success pull-right"><i class="fa fa-spinner fa-spin"></i> Active</span>'
                    : '';

                const timeStr = ev.ctime && ev.ctime.length >= 16 ? ev.ctime.substring(11, 16) : '';

                const cardHtml =
                    '<div class="smis-event-card mode-' + needConfirm + (isActive ? ' is-active' : '') + '" data-event-id="' + ev.id + '">' +
                        '<div class="smis-event-card-top">' +
                            '<span class="smis-event-card-module">' + (ev.module || "SYSTEM") + '</span>' +
                            '<span class="smis-event-card-time">' + timeStr + '</span>' +
                        '</div>' +
                        '<div class="smis-event-card-title">' + title + ' ' + activeTag + '</div>' +
                        (message ? '<div class="smis-event-card-message">' + message + '</div>' : '') +
                        '<div class="smis-event-card-footer">' +
                            '<span class="label ' + modeBadgeClass + ' smis-event-card-mode-badge">' + modeLabel + '</span>' +
                            '<button type="button" class="btn btn-xs ' + (isActive ? 'btn-success' : 'btn-primary') + ' smis-event-btn-action">' +
                                '<i class="fa ' + (isActive ? 'fa-eye' : 'fa-play') + '"></i> ' + (isActive ? 'View' : 'Open') +
                            '</button>' +
                        '</div>' +
                    '</div>';

                $list.append(cardHtml);
            });
        } else {
            $trigger.removeClass("has-events");
            $badge.hide();
            $emptyState.show();
            $list.empty();
        }
    }

    /**
     * Executes / opens a specific confirmation event from the sidebar upon user click
     *
     * @param {number|string} eventId ID of the event to execute
     * @returns {EventPooler}
     */
    executeConfirmEvent(eventId) {
        const ev = this.confirmEvents.find(function (item) { return item.id == eventId; });
        if (!ev) {
            return this;
        }

        // Set as active currentEvent
        this.currentEvent = ev;
        this.renderSidebar();

        const modKey = (ev.module || "").trim();
        const evKey = (ev.event_name || "").trim();
        const hasHandler = (this.pools[modKey] && this.pools[modKey][evKey] && this.pools[modKey][evKey].length > 0);

        if (!hasHandler) {
            console.log("[smis-base-event-pooler.js - executeConfirmEvent] Script handler untuk '" + modKey + "." + evKey + "' belum terdaftar. Menunggu script termuat...");
            const self = this;
            this.fetchJsSubscribed(function () {
                self.invoke(ev.module, ev.event_name, ev.payload, ev);
            });
            return this;
        }

        console.log("[smis-base-event-pooler.js - executeConfirmEvent] Membuka event konfirmasi via klik user -> ID: " + ev.id + " (" + modKey + "." + evKey + ")");
        try {
            this.invoke(ev.module, ev.event_name, ev.payload, ev);
        } catch (e) {
            console.error("[smis-base-event-pooler.js - executeConfirmEvent] Error saat menjalankan event:", ev, e);
        }

        return this;
    }

    /**
     * Enqueues an event received from server (WSS or HTTP Polling).
     * - Notice events (need_confirm == 0): Sifatnya hanya notice, langsung dipanggil seketika tanpa masuk sidebar.
     * - Confirmation events (need_confirm > 0): Masuk ke collapsible sidebar kanan sebagai sticky notification
     *   dan sidebar otomatis dimunculkan karena butuh dibuka oleh user.
     *
     * @param {Object} eventItem Event item containing { id, module, event_name, payload, need_confirm, ... }
     * @returns {EventPooler}
     */
    enqueue(eventItem) {
        if (!eventItem || !eventItem.module || !eventItem.event_name) {
            return this;
        }

        const needConfirm = eventItem.need_confirm ? Number(eventItem.need_confirm) : 0;
        const eventId = (eventItem.id !== undefined && eventItem.id !== null) ? Number(eventItem.id) : null;

        // Mode 0: Notice only -> Sifatnya hanya notice biasa, langsung dipanggil dan selesai!
        if (needConfirm === 0) {
            if (eventId) {
                if (this.handledEventIds.indexOf(eventId) !== -1) {
                    return this;
                }
                this.handledEventIds.push(eventId);
            }
            try {
                this.invoke(eventItem.module, eventItem.event_name, eventItem.payload, eventItem);
            } catch (e) {
                console.error("[smis-base-event-pooler.js - enqueue] Terjadi error saat memanggil notice event:", eventItem, e);
            }
            return this;
        }

        // Mode 1, 2, 3: Need Confirm (Single, Multi, Prompt)
        // Di frontpage tidak ada confirm karena customer tidak login.
        if (this.isFrontpage() || !this.isAuthorized()) {
            console.log("[smis-base-event-pooler.js - enqueue] Event confirm diabaikan di frontpage/customer -> ID: " + eventItem.id + " (" + eventItem.module + "." + eventItem.event_name + ")");
            return this;
        }

        // Ditumpuk di sebelah sidebar kanan agar tidak berbenturan modal,
        // dan otomatis sidebar dimunculkan agar user mengetahui ada event butuh konfirmasi.
        const existingIdx = this.confirmEvents.findIndex(function (item) { return item.id == eventItem.id; });
        if (existingIdx === -1) {
            this.confirmEvents.push(eventItem);
            console.log("[smis-base-event-pooler.js - enqueue] Event konfirmasi masuk ke sidebar kanan -> ID: " + eventItem.id + " (" + eventItem.module + "." + eventItem.event_name + ", mode: " + needConfirm + ")");
        } else {
            this.confirmEvents[existingIdx] = Object.assign({}, this.confirmEvents[existingIdx], eventItem);
        }

        this.initSidebar();
        this.renderSidebar();

        // Otomatis buka sidebar saat ada event konfirmasi
        this.openSidebar();

        return this;
    }

    /**
     * Clears and confirms a specific event by ID on the server and removes it from the sidebar.
     *
     * @param {number|string} eventId Event ID from smis_base_event
     * @param {any} [data=null] Optional parameters (e.g. { action: "ACC" }, custom payload)
     * @param {Function} [callback=null] Optional callback
     * @returns {EventPooler}
     */
    clearConfirmEvent(eventId, data = null, callback = null) {
        const ev = this.confirmEvents.find(function (item) { return item.id == eventId; }) || this.currentEvent;
        const self = this;

        if (ev && ev.id) {
            const needConfirm = ev.need_confirm ? Number(ev.need_confirm) : 1;
            const postData = {
                page: "smis-base",
                action: "smis-event-confirm",
                event_id: ev.id,
                data: data
            };

            if (typeof $ !== "undefined" && typeof $.post === "function") {
                $.post("", postData, function (res) {
                    let json = null;
                    try {
                        json = typeof res === "string" ? JSON.parse(res) : res;
                    } catch (e) {
                        json = res;
                    }

                    console.log("[smis-base-event-pooler.js - clearConfirmEvent] Berhasil confirm ke server -> ID: " + ev.id + " (" + ev.module + "." + ev.event_name + ", mode: " + needConfirm + ")", json);

                    // Hapus dari daftar confirmEvents di sidebar
                    self.confirmEvents = self.confirmEvents.filter(function (item) { return item.id != ev.id; });
                    if (self.currentEvent && self.currentEvent.id == ev.id) {
                        self.currentEvent = null;
                    }
                    self.renderSidebar();

                    // Jika semua event sudah selesai, sidebar perlahan tertutup otomatis
                    if (self.confirmEvents.length === 0) {
                        setTimeout(function () {
                            if (self.confirmEvents.length === 0 && self.isSidebarOpen) {
                                self.closeSidebar();
                            }
                        }, 1500);
                    }

                    if (typeof callback === "function") {
                        try {
                            callback(json, ev);
                        } catch (err) {
                            console.error("[smis-base-event-pooler.js - clearConfirmEvent] Error pada callback:", err);
                        }
                    }
                }).fail(function (xhr, status, err) {
                    console.error("[smis-base-event-pooler.js - clearConfirmEvent] Gagal confirm ke server (ID: " + ev.id + "):", err);
                    if (typeof callback === "function") {
                        callback({ status: "error", message: "Network error" }, ev);
                    }
                });
            } else {
                self.confirmEvents = self.confirmEvents.filter(function (item) { return item.id != ev.id; });
                if (self.currentEvent && self.currentEvent.id == ev.id) {
                    self.currentEvent = null;
                }
                self.renderSidebar();
                if (typeof callback === "function") {
                    callback({ status: "ok" }, ev);
                }
            }
        } else {
            if (typeof callback === "function") {
                callback({ status: "ok", message: "No active event" });
            }
        }

        // Trigger realtime poll to synchronize state
        if (typeof window.realtime === "function") {
            setTimeout(function () {
                window.realtime();
            }, 300);
        }

        return this;
    }

    /**
     * Marks the currently active event as finished/cleared.
     * Alias pointing to clearConfirmEvent for backwards compatibility with existing event handlers.
     *
     * @param {any} [data=null] Optional data/parameters
     * @param {Function} [callback=null] Optional callback
     * @returns {EventPooler}
     */
    clearCurrent(data = null, callback = null) {
        if (this.currentEvent !== null) {
            return this.clearConfirmEvent(this.currentEvent.id, data, callback);
        }

        if (this.confirmEvents.length > 0) {
            return this.clearConfirmEvent(this.confirmEvents[0].id, data, callback);
        }

        if (typeof callback === "function") {
            callback({ status: "ok", message: "No active event" });
        }
        return this;
    }

    /**
     * Dismisses the current active modal without removing the event from the sidebar.
     * The event remains in the sidebar as a sticky notification so the user can open it again anytime.
     *
     * @returns {EventPooler}
     */
    dismissCurrent() {
        if (this.currentEvent === null) {
            return this;
        }

        const ev = this.currentEvent;
        console.log("[smis-base-event-pooler.js - dismissCurrent] Modal ditutup oleh user, event tetap sticky di sidebar -> ID: " + ev.id + " (" + ev.module + "." + ev.event_name + ")");
        this.currentEvent = null;
        this.renderSidebar();
        return this;
    }

    /**
     * Legacy queue processor for sequential handling if invoked manually
     */
    processQueue() {
        this.renderSidebar();
    }

    /**
     * Retrieves the currently active event (or null if none)
     * @returns {Object|null}
     */
    getCurrent() {
        return this.currentEvent;
    }

    /**
     * Retrieves the list of all currently pending confirmation events in the sidebar
     * @returns {Array<Object>}
     */
    getConfirmEvents() {
        return this.confirmEvents;
    }

    /**
     * Checks if any handlers are registered for a given module and event
     *
     * @param {string} module - Module name
     * @param {string} eventName - Event name
     * @returns {boolean}
     */
    hasEvent(module, eventName) {
        const modKey = (module || "").trim();
        const evKey = (eventName || "").trim();
        return !!(this.pools[modKey] && this.pools[modKey][evKey] && this.pools[modKey][evKey].length > 0);
    }

    /**
     * Removes a specific handler or all handlers for a given event from the pool
     *
     * @param {string} module - Module name
     * @param {string} eventName - Event name
     * @param {Function|string} [fn=null] - Specific handler to remove. If null, all handlers for this event are removed.
     * @returns {EventPooler}
     */
    removePoolEvent(module, eventName, fn = null) {
        const modKey = (module || "").trim();
        const evKey = (eventName || "").trim();

        if (!this.pools[modKey] || !this.pools[modKey][evKey]) {
            return this;
        }

        if (fn === null) {
            delete this.pools[modKey][evKey];
        } else {
            this.pools[modKey][evKey] = this.pools[modKey][evKey].filter((item) => item !== fn);
        }

        return this;
    }

    /**
     * Retrieves all currently registered events across all modules
     * @returns {Object}
     */
    getAllEvents() {
        return this.pools;
    }

    /**
     * Retrieves the list of events currently subscribed to by the active user
     * @returns {Array<Object>}
     */
    getSubscribedEvents() {
        return this.subscribedEvents;
    }

    /**
     * Clears event pools
     * @param {string} [module=null] If specified, only clears that module's pool
     * @returns {EventPooler}
     */
    clear(module = null) {
        if (module) {
            delete this.pools[module.trim()];
        } else {
            this.pools = {};
        }
        return this;
    }
}

// Global default instance initialization for window / global scope
const eventPooler = EventPooler.getInstance();

// Static helper methods for convenient direct access
EventPooler.clearCurrent = function (data = null, callback = null) {
    return EventPooler.getInstance().clearCurrent(data, callback);
};
EventPooler.ClearCurrent = EventPooler.clearCurrent;

EventPooler.dismissCurrent = function () {
    return EventPooler.getInstance().dismissCurrent();
};
EventPooler.DismissCurrent = EventPooler.dismissCurrent;

EventPooler.getCurrent = function () {
    return EventPooler.getInstance().getCurrent();
};
EventPooler.getCurrentEvent = EventPooler.getCurrent;

EventPooler.enqueue = function (eventItem) {
    return EventPooler.getInstance().enqueue(eventItem);
};

EventPooler.openSidebar = function () {
    return EventPooler.getInstance().openSidebar();
};
EventPooler.closeSidebar = function () {
    return EventPooler.getInstance().closeSidebar();
};
EventPooler.toggleSidebar = function () {
    return EventPooler.getInstance().toggleSidebar();
};
EventPooler.executeConfirmEvent = function (eventId) {
    return EventPooler.getInstance().executeConfirmEvent(eventId);
};
EventPooler.clearConfirmEvent = function (eventId, data = null, callback = null) {
    return EventPooler.getInstance().clearConfirmEvent(eventId, data, callback);
};
EventPooler.getConfirmEvents = function () {
    return EventPooler.getInstance().getConfirmEvents();
};

if (typeof window !== "undefined") {
    window.EventPooler = EventPooler;
    window.eventPooler = eventPooler;
} else if (typeof globalThis !== "undefined") {
    globalThis.EventPooler = EventPooler;
    globalThis.eventPooler = eventPooler;
}

// Automatically fetch subscribed events and initialize sidebar on DOM ready if user is logged in
if (typeof $ !== "undefined") {
    $(document).ready(function () {
        if (typeof eventPooler !== "undefined") {
            // Frontpage or unauthenticated customers must NEVER show confirmation event sidebar
            if (eventPooler.isFrontpage() || !eventPooler.isAuthorized()) {
                $("#smis-event-sidebar-container").remove();
                return;
            }

            // Quick check: if login elements exist, user is not logged in
            if ($("#login_username").length > 0 || $("#smis_login").length > 0 || $("#one-username").length > 0 || $(".login-page-custom").length > 0) {
                $("#smis-event-sidebar-container").remove();
                return;
            }

            if (typeof eventPooler.initSidebar === "function") {
                eventPooler.initSidebar();
            }
            if (typeof eventPooler.fetchJsSubscribed === "function") {
                eventPooler.fetchJsSubscribed();
            }
        }
    });
}

