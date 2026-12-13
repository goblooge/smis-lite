<?php

/**
 * this class used to manage directory access
 * for direct acces in smis framework
 * 
 * 
 * @author      : Nurul Huda
 * @since       : 25 Mei 2017
 * @license     : Apache2
 * @database    : smis_base_broker_event
 * @copyright   : goblooge@gmail.com
 * @version     : 1.0.0
 * */
class MessageBrokerManager
{
    /*@var DBTable*/
    protected $dbtable;

    /*@var Database*/
    protected $db;

    /*@var MessageBrokerManager*/
    private static $mbm;

    public static $CONFIRM_NOTICE = 0;
    public static $CONFIRM_SINGLE = 1;
    public static $CONFIRM_MULTI = 2;
    public static $CONFIRM_PROMPT = 3;


    private function __construct(DBTable $dbtable, ?Database $db = null)
    {
        $this->dbtable  = $dbtable;
        $this->db       = $db !== null ? $db : $dbtable->get_db();
        $this->checkDatabaseSchema();
    }

    /**
     * Ensures necessary schema columns exist in smis_base_broker_event and smis_base_event
     */
    protected function checkDatabaseSchema()
    {
        $wpdb = $this->db ? $this->db->getWPDB() : null;
        if ($wpdb == null) {
            return;
        }

        // 1. Ensure need_confirm exists in smis_base_broker_event
        if ($wpdb->is_exist("smis_base_broker_event")) {
            $cols = method_exists($wpdb, "get_col_info") ? $wpdb->get_col_info("smis_base_broker_event") : array();
            if (is_array($cols) && !in_array("need_confirm", $cols)) {
                $wpdb->query("ALTER TABLE `smis_base_broker_event` ADD `need_confirm` tinyint(2) DEFAULT 0");
            }
        }

        // 2. Ensure need_confirm, confirm_user, is_confirmed exist in smis_base_event
        if ($wpdb->is_exist("smis_base_event")) {
            $cols = method_exists($wpdb, "get_col_info") ? $wpdb->get_col_info("smis_base_event") : array();
            if (is_array($cols)) {
                if (!in_array("need_confirm", $cols)) {
                    $wpdb->query("ALTER TABLE `smis_base_event` ADD `need_confirm` tinyint(2) DEFAULT 0");
                }
                if (!in_array("confirm_user", $cols)) {
                    $wpdb->query("ALTER TABLE `smis_base_event` ADD `confirm_user` text");
                }
                if (!in_array("is_confirmed", $cols)) {
                    $wpdb->query("ALTER TABLE `smis_base_event` ADD `is_confirmed` tinyint(1) DEFAULT 0");
                }
            }
        }

        // 3. Ensure test events have correct event_function and need_confirm definitions
        if ($wpdb->is_exist("smis_base_broker_event")) {
            $wpdb->query("UPDATE `smis_base_broker_event` SET `event_function` = 'eventnotice', `need_confirm` = 0 WHERE `module` = 'smis-administrator' AND `event_name` = 'event-pool-notice' AND (`event_function` != 'eventnotice' OR `need_confirm` != 0)");
            $wpdb->query("UPDATE `smis_base_broker_event` SET `event_function` = 'eventest', `need_confirm` = 1 WHERE `module` = 'smis-administrator' AND `event_name` = 'event-pool-test' AND (`event_function` != 'eventest' OR `need_confirm` != 1)");
            $wpdb->query("UPDATE `smis_base_broker_event` SET `event_function` = 'eventprompt', `need_confirm` = 3 WHERE `module` = 'smis-administrator' AND `event_name` = 'event-pool-prompt' AND (`event_function` != 'eventprompt' OR `need_confirm` != 3)");
        }

        // 4. Mark any stale unreceived notice test events as received so they do not loop
        if ($wpdb->is_exist("smis_base_event")) {
            $wpdb->query("UPDATE `smis_base_event` SET `received_user` = `target_user` WHERE `event_name` = 'event-pool-notice' AND (`need_confirm` = 0 OR `need_confirm` IS NULL) AND (`received_user` IS NULL OR `received_user` = '' OR `received_user` = '[]')");
        }
    }

    /**
     * @brief singleton model access
     * @param \Database $db 
     * @return MessageBrokerManager
     */
    public static function getInstance(Database $db): self
    {
        if (self::$mbm === null) {
            $dbtable = new DBTable($db, "smis_base_broker_event");
            self::$mbm = new self($dbtable, $db);
        }

        return self::$mbm;
    }

    /**
     * Get Database instance
     * @return Database
     */
    public function getDb()
    {
        return $this->db;
    }

    /**
     * Registers or updates a broker event definition in the database.
     *
     * @param string $module            Owning module/plugin name (e.g. "boba", "smis-administrator")
     * @param string $event_name        Unique event name (e.g. "order_created", "attendance_logged")
     * @param string $event_description Description of the event's purpose for users
     * @param string $access_page       Related menu access page (e.g. "boba-order", "attendance")
     * @param string $access_action     Related menu access action (e.g. "order", "view")
     * @param string $event_js_path     JS script file path (e.g. "boba/resource/js/order.js")
     * @param string $event_function    JS function name executed on trigger (e.g. "boba.order.onCreated", "myfunc.trufunct")
     * @param int|bool $is_enabled      Active status (1 = active, 0 = disabled, default: 1)
     * @param int|bool $is_public       Public status (1 = public / all users, 0 = private / requires access, default: 0)
     * @param int $need_confirm         Confirm requirement (0 = notice / no confirm, 1 = single responder, 2 = multi responder)
     * @return array Saved data array
     */
    public function registerEventManager($module, $event_name, $event_description = "", $access_page = "", $access_action = "", $event_js_path = "", $event_function = "", $is_enabled = 1, $is_public = 0, $need_confirm = 0)
    {
        $kriteria = array(
            "module" => $module,
            "event_name" => $event_name
        );

        $data = array(
            "module" => $module,
            "event_name" => $event_name,
            "event_description" => substr(trim((string)$event_description), 0, 128),
            "access_page" => $access_page,
            "access_action" => $access_action,
            "event_js_path" => $event_js_path,
            "event_function" => $event_function,
            "is_enabled" => $is_enabled ? 1 : 0,
            "is_public" => $is_public ? 1 : 0,
            "need_confirm" => intval($need_confirm)
        );

        $wpdb = $this->db ? $this->db->getWPDB() : null;
        if ($wpdb != null) {
            $escapedMod = $wpdb->escapeString($module);
            $escapedEv = $wpdb->escapeString($event_name);
            $existing = $wpdb->get_row("SELECT id FROM smis_base_broker_event WHERE module = '" . $escapedMod . "' AND event_name = '" . $escapedEv . "' LIMIT 1");
            if ($existing != null) {
                $wpdb->query("UPDATE smis_base_broker_event SET " .
                    "event_description = '" . $wpdb->escapeString($data['event_description']) . "', " .
                    "access_page = '" . $wpdb->escapeString($access_page) . "', " .
                    "access_action = '" . $wpdb->escapeString($access_action) . "', " .
                    "event_js_path = '" . $wpdb->escapeString($event_js_path) . "', " .
                    "event_function = '" . $wpdb->escapeString($event_function) . "', " .
                    "is_enabled = " . ($is_enabled ? 1 : 0) . ", " .
                    "is_public = " . ($is_public ? 1 : 0) . ", " .
                    "need_confirm = " . intval($need_confirm) . " " .
                    "WHERE id = " . intval($existing->id));
            } else {
                $this->dbtable->insert($data);
            }
        } else {
            if ($this->dbtable->is_exist($kriteria)) {
                $this->dbtable->update($data, $kriteria);
            } else {
                $this->dbtable->insert($data);
            }
        }

        return $data;
    }

    /**
     * Short alias for registerEventManager
     */
    public function addEvent($module, $event_name, $event_description = "", $access_page = "", $access_action = "", $event_js_path = "", $event_function = "", $is_enabled = 1, $is_public = 0, $need_confirm = 0)
    {
        return $this->registerEventManager($module, $event_name, $event_description, $access_page, $access_action, $event_js_path, $event_function, $is_enabled, $is_public, $need_confirm);
    }

    /**
     * Retrieves all active events
     *
     * @param string|null $module Optional filter by module name
     * @return array
     */
    public function getActiveEvents($module = null)
    {
        $kriteria = array("is_enabled" => 1);
        if ($module !== null && $module !== "") {
            $kriteria["module"] = $module;
        }
        $this->dbtable->setShowAll(true);
        $result = $this->dbtable->view($kriteria, "0");
        return isset($result['data']) ? $result['data'] : array();
    }

    /**
     * Retrieves events by access_page and access_action
     *
     * @param string $access_page
     * @param string $access_action
     * @return array
     */
    public function getEventsByAccess($access_page, $access_action)
    {
        $kriteria = array(
            "access_page" => $access_page,
            "access_action" => $access_action,
            "is_enabled" => 1
        );
        $this->dbtable->setShowAll(true);
        $result = $this->dbtable->view($kriteria, "0");
        return isset($result['data']) ? $result['data'] : array();
    }

    /**
     * Retrieves a single event by module and event_name
     *
     * @param string $module
     * @param string $event_name
     * @return object|null
     */
    public function getEvent($module, $event_name)
    {
        $kriteria = array(
            "module" => $module,
            "event_name" => $event_name
        );
        return $this->dbtable->select($kriteria);
    }

    /**
     * Triggers an event and stores it into the smis_base_event table.
     *
     * Rules:
     * 1. If the owning module is disabled in the system, the event will NOT be stored (returns false).
     * 2. If the event is not registered in smis_base_broker_event or is_enabled = 0, the event will NOT be stored (returns false).
     * 3. If target_user is empty or null, automatically resolves all active users who subscribed to this event
     *    and have appropriate access permissions (for non-public events).
     * 4. If target_user is explicitly specified (string / array), only matching users who are subscribed
     *    and authorized will be included in target_user.
     * 5. If no active users subscribe to the event currently, the event is not stored (returns false),
     *    preventing old accumulated events from being delivered to future subscribers.
     * 6. target_user and received_user are stored as JSON arrays (e.g. ["admin", "goblooge"]).
     *
     * @param string $module Source module/plugin name
     * @param string|array $event_name Event name (or payload if argument positions are inverted)
     * @param mixed $payload Event payload data (array, object, or string)
     * @param string|array|null $target_user Specific target username(s). If null/empty, automatically resolves all subscribers
     * @param int|null $need_confirm Override need_confirm behavior (0 = notice, 1 = single responder, 2 = multi responder). Null = inherit from event definition
     * @return array|false Inserted event data including id, or false if aborted
     */
    public function addEventTrigger($module, $event_name, $payload = array(), $target_user = null, $need_confirm = null)
    {
        // Parameter flexibility if payload and event_name argument positions are swapped
        if ((is_array($event_name) || (is_object($event_name) && !is_string($event_name))) && is_string($payload)) {
            $tmp = $event_name;
            $event_name = $payload;
            $payload = $tmp;
        }

        $module = trim((string)$module);
        $event_name = trim((string)$event_name);

        if ($module === "" || $event_name === "") {
            return false;
        }

        // 1. Verify module is active in plugins / core
        require_once "smis-base/functions/smis-libs-function-base.php";
        $activePlugins = getListActivePlugins(false);
        $isModActive = in_array($module, array("smis-base", "smis-administrator")) || isset($activePlugins[$module]);
        if (!$isModActive) {
            return false;
        }

        // 2. Verify event is registered and enabled in smis_base_broker_event
        $eventDef = $this->getEvent($module, $event_name);
        if ($eventDef == null || intval($eventDef->is_enabled) !== 1) {
            return false;
        }

        $wpdb = $this->db->getWPDB();

        // 3. Resolve authorized target users who subscribed to the event
        $finalTargetUsers = array();

        if ($target_user !== null && $target_user !== "" && !(is_array($target_user) && empty($target_user))) {
            // Specific target user(s) provided
            if (is_string($target_user)) {
                $requestedUsers = preg_split('/[\s,]+/', trim($target_user), -1, PREG_SPLIT_NO_EMPTY);
            } else if (is_array($target_user)) {
                $requestedUsers = $target_user;
            } else {
                $requestedUsers = array((string)$target_user);
            }

            if (!empty($requestedUsers)) {
                $escapedUsers = array();
                foreach ($requestedUsers as $u) {
                    $uTrim = trim((string)$u);
                    if ($uTrim !== "") {
                        $escapedUsers[] = "'" . $wpdb->escapeString($uTrim) . "'";
                    }
                }

                if (!empty($escapedUsers)) {
                    $sql = "SELECT u.id, u.username, u.authority, u.allow_all, u.menu, u.event_subscribed, u.patron_id, p.event_subscribed AS patron_event_subscribed, p.menu AS patron_menu FROM smis_adm_user u LEFT JOIN smis_adm_patron p ON u.patron_id = p.id WHERE (u.is_active = 'active' OR u.is_active = '1' OR u.is_active = 'y' OR u.is_active IS NULL OR u.is_active = '') AND (u.prop != 'del' OR u.prop IS NULL) AND (u.revoke_access != 1 OR u.revoke_access IS NULL) AND u.username IN (" . implode(",", $escapedUsers) . ")";
                    $userRows = $wpdb->get_results($sql);
                    if ($userRows != null) {
                        foreach ($userRows as $uRow) {
                            if ($this->isUserSubscribedAndAuthorized($uRow, $event_name, $eventDef)) {
                                $finalTargetUsers[] = $uRow->username;
                            }
                        }
                    }
                }
            }
        } else {
            // Empty target user -> resolve all active subscribers (user-specific or via access template / patron)
            $sql = "SELECT u.id, u.username, u.authority, u.allow_all, u.menu, u.event_subscribed, u.patron_id, p.event_subscribed AS patron_event_subscribed, p.menu AS patron_menu FROM smis_adm_user u LEFT JOIN smis_adm_patron p ON u.patron_id = p.id WHERE (u.is_active = 'active' OR u.is_active = '1' OR u.is_active = 'y' OR u.is_active IS NULL OR u.is_active = '') AND (u.prop != 'del' OR u.prop IS NULL) AND (u.revoke_access != 1 OR u.revoke_access IS NULL) AND (u.event_subscribed LIKE '%\"" . $wpdb->escapeString($event_name) . "\"%' OR p.event_subscribed LIKE '%\"" . $wpdb->escapeString($event_name) . "\"%')";
            $userRows = $wpdb->get_results($sql);
            if ($userRows != null) {
                foreach ($userRows as $uRow) {
                    if ($this->isUserSubscribedAndAuthorized($uRow, $event_name, $eventDef)) {
                        $finalTargetUsers[] = $uRow->username;
                    }
                }
            }
        }

        // If no active users subscribe to this event currently, do not insert
        if (empty($finalTargetUsers)) {
            return false;
        }

        $finalTargetUsers = array_values(array_unique($finalTargetUsers));

        // 4. Encode payload as JSON string if array or object
        $payloadStr = is_string($payload) ? $payload : json_encode($payload);
        $finalNeedConfirm = ($need_confirm !== null) ? intval($need_confirm) : (isset($eventDef->need_confirm) ? intval($eventDef->need_confirm) : 0);

        // 5. Insert event into smis_base_event table
        $eventTable = new DBTable($this->db, "smis_base_event");
        $insertData = array(
            "ctime" => date("Y-m-d H:i:s"),
            "module" => $module,
            "event_name" => $event_name,
            "payload" => $payloadStr,
            "target_user" => json_encode($finalTargetUsers),
            "received_user" => json_encode(array()),
            "need_confirm" => $finalNeedConfirm,
            "confirm_user" => json_encode(array()),
            "is_confirmed" => 0
        );

        $eventTable->insert($insertData);
        $insertId = $eventTable->get_inserted_id();
        if ($insertId > 0) {
            $insertData["id"] = $insertId;
        }

        return $insertData;
    }

    /**
     * Triggers a public broadcast event intended for unauthenticated displays or public topics.
     * The target channel is strictly formatted as "public:{module}_{eventName}".
     * Public events carry need_confirm = 0 (fire-and-forget notice).
     *
     * @param string $module Source module/plugin name
     * @param string $event_name Event identifier name
     * @param mixed $payload Event payload (sanitized non-sensitive signaling metadata)
     * @return array|false Inserted event data, or false on validation failure
     */
    public function addPublicEventTrigger($module, $event_name, $payload = array())
    {
        $module = trim((string)$module);
        $event_name = trim((string)$event_name);

        if ($module === "" || $event_name === "") {
            return false;
        }

        $channel = "public:" . $module . "_" . $event_name;
        $payloadStr = is_string($payload) ? $payload : json_encode($payload);

        $eventTable = new DBTable($this->db, "smis_base_event");
        $insertData = array(
            "ctime" => date("Y-m-d H:i:s"),
            "module" => $module,
            "event_name" => $event_name,
            "payload" => $payloadStr,
            "target_user" => json_encode(array($channel)),
            "received_user" => json_encode(array()),
            "need_confirm" => 0,
            "confirm_user" => json_encode(array()),
            "is_confirmed" => 0
        );

        $eventTable->insert($insertData);
        $insertId = $eventTable->get_inserted_id();
        if ($insertId > 0) {
            $insertData["id"] = $insertId;
        }

        return $insertData;
    }

    /**
     * Fetches pending public broadcast events for WebSocket dissemination.
     * Marks retrieved public events as confirmed so they are broadcast once.
     *
     * @param int $limit Maximum public events to retrieve per cycle (default: 10)
     * @return array Formatted public events list with channel targets
     */
    public function fetchPendingPublicEvents($limit = 10)
    {
        $wpdb = $this->db->getWPDB();
        $sql = "SELECT id, ctime, module, event_name, payload, target_user FROM smis_base_event WHERE (prop IS NULL OR prop != 'del') AND is_confirmed = 0 AND target_user LIKE '%\"public:%' ORDER BY id ASC LIMIT " . intval($limit);
        $rows = $wpdb->get_results($sql);
        if (empty($rows)) {
            return array();
        }

        $events = array();
        $idsToConfirm = array();

        foreach ($rows as $row) {
            $targets = json_decode($row->target_user, true);
            if (!is_array($targets)) {
                $targets = array($row->target_user);
            }
            $channels = array();
            foreach ($targets as $t) {
                if (is_string($t) && strpos($t, "public:") === 0) {
                    $channels[] = $t;
                }
            }
            if (!empty($channels)) {
                $parsedPayload = json_decode($row->payload, true);
                $events[] = array(
                    "id" => intval($row->id),
                    "module" => $row->module,
                    "event" => $row->event_name,
                    "channels" => $channels,
                    "payload" => $parsedPayload !== null ? $parsedPayload : $row->payload
                );
                $idsToConfirm[] = intval($row->id);
            }
        }

        if (!empty($idsToConfirm)) {
            $wpdb->query("UPDATE smis_base_event SET is_confirmed = 1 WHERE id IN (" . implode(",", $idsToConfirm) . ")");
        }

        return $events;
    }

    /**
     * Helper to validate if a user is subscribed and authorized for an event
     *
     * @param object $userRow   User row from smis_adm_user
     * @param string $eventName Event identifier
     * @param object $eventDef  Event definition from smis_base_broker_event
     * @return bool
     */
    protected function isUserSubscribedAndAuthorized($userRow, $eventName, $eventDef)
    {
        $subscribed = array();
        if (isset($userRow->event_subscribed)) {
            $rawSub = is_string($userRow->event_subscribed) ? stripslashes($userRow->event_subscribed) : $userRow->event_subscribed;
            $parsed = is_array($rawSub) ? $rawSub : json_decode($rawSub, true);
            if (is_array($parsed)) {
                $subscribed = $parsed;
            }
        }

        // Also merge patron / access template subscriptions if available
        if (isset($userRow->patron_event_subscribed)) {
            $rawPatronSub = is_string($userRow->patron_event_subscribed) ? stripslashes($userRow->patron_event_subscribed) : $userRow->patron_event_subscribed;
            $parsedPatron = is_array($rawPatronSub) ? $rawPatronSub : json_decode($rawPatronSub, true);
            if (is_array($parsedPatron)) {
                $subscribed = array_values(array_unique(array_merge($subscribed, $parsedPatron)));
            }
        } elseif (!empty($userRow->patron_id)) {
            global $wpdb;
            $pSubStr = $wpdb->get_var("SELECT event_subscribed FROM smis_adm_patron WHERE id = '" . intval($userRow->patron_id) . "' LIMIT 1");
            if (!empty($pSubStr)) {
                $parsedPatron = json_decode($pSubStr, true);
                if (is_array($parsedPatron)) {
                    $subscribed = array_values(array_unique(array_merge($subscribed, $parsedPatron)));
                }
            }
        }

        if (empty($subscribed) || !in_array($eventName, $subscribed)) {
            return false;
        }

        $authority = isset($userRow->authority) ? strtolower(trim((string)$userRow->authority)) : "";

        // Check authorization
        $isAuthorized = (isset($eventDef->is_public) && intval($eventDef->is_public) === 1)
            || in_array($authority, array("administrator", "admin"))
            || (isset($userRow->allow_all) && intval($userRow->allow_all) === 1);

        if (!$isAuthorized && !empty($eventDef->access_page) && !empty($eventDef->access_action)) {
            $menu = array();
            if (isset($userRow->menu)) {
                $rawMenu = is_string($userRow->menu) ? stripslashes($userRow->menu) : $userRow->menu;
                $menu = is_array($rawMenu) ? $rawMenu : json_decode($rawMenu, true);
            }
            if ((!is_array($menu) || empty($menu)) && isset($userRow->patron_menu)) {
                $rawPMenu = is_string($userRow->patron_menu) ? stripslashes($userRow->patron_menu) : $userRow->patron_menu;
                $menu = is_array($rawPMenu) ? $rawPMenu : json_decode($rawPMenu, true);
            }
            if (is_array($menu) && isset($menu[$eventDef->access_page][$eventDef->access_action]) && intval($menu[$eventDef->access_page][$eventDef->access_action]) === 1) {
                $isAuthorized = true;
            }
        }

        return $isAuthorized;
    }

    /**
     * Fetches pending events queue (up to $limit) targeted for $username.
     * Rules:
     * - need_confirm = 0 (Notice): Mark user in received_user immediately, delivered once.
     * - need_confirm = 1 (Single responder): Pending until 1 user clears it. Once cleared by anyone, stops for everyone.
     * - need_confirm = 2 (Multi responder): Pending until each specific user clears it.
     *
     * @param string $username Recipient username
     * @param int $limit Maximum events retrieved per batch (default: 5)
     * @return array List of formatted events for realtime queue
     */
    public function fetchPendingEventsForUser($username, $limit = 5)
    {
        $username = trim((string)$username);
        if ($username === "") {
            return array();
        }

        $wpdb = $this->db->getWPDB();
        if (!$wpdb->is_exist("smis_base_event")) {
            return array();
        }

        $escapedUser = $wpdb->escapeString($username);
        $limit = max(10, intval($limit));

        // Prioritas pengambilan:
        // Prioritas 0: Notice (need_confirm = 0 atau NULL) -> non-blocking, langsung muncul seketika
        // Prioritas 1: CONFIRM_SINGLE (need_confirm = 1) -> Konfirmasi urgent single responder (selesai jika 1 orang acc)
        // Prioritas 2: CONFIRM_MULTI (need_confirm = 2) -> Konfirmasi urgent multi responder (setiap user wajib confirm)
        // Prioritas 3: CONFIRM_PROMPT (need_confirm = 3 atau 4) -> Konfirmasi prompt (sticky di sidebar sampai direspon)
        $query = "SELECT id, ctime, module, event_name, payload, target_user, received_user, need_confirm, confirm_user, is_confirmed 
                  FROM smis_base_event 
                  WHERE target_user LIKE '%\"" . $escapedUser . "\"%' 
                    AND (
                        -- Mode 0 (Notice): Not yet received by this user
                        ((need_confirm IS NULL OR need_confirm = 0) AND (received_user NOT LIKE '%\"" . $escapedUser . "\"%' OR received_user IS NULL OR received_user = ''))
                        OR
                        -- Mode 1 (Single responder): Not yet confirmed by anyone
                        (need_confirm = 1 AND (is_confirmed IS NULL OR is_confirmed = 0))
                        OR
                        -- Mode 2 (Multi responder): Not yet confirmed by this user
                        (need_confirm = 2 AND (confirm_user NOT LIKE '%\"" . $escapedUser . "\"%' OR confirm_user IS NULL OR confirm_user = ''))
                        OR
                        -- Mode 3 (Prompt): Not yet confirmed by anyone or this user
                        ((need_confirm = 3 OR need_confirm = 4) AND (is_confirmed IS NULL OR is_confirmed = 0) AND (confirm_user NOT LIKE '%\"" . $escapedUser . "\"%' OR confirm_user IS NULL OR confirm_user = ''))
                    )
                  ORDER BY (CASE 
                      WHEN need_confirm IS NULL OR need_confirm = 0 THEN 0 
                      WHEN need_confirm = 1 THEN 1 
                      WHEN need_confirm = 2 THEN 2 
                      WHEN need_confirm = 3 OR need_confirm = 4 THEN 3 
                      ELSE 4 
                  END) ASC, id ASC 
                  LIMIT " . $limit;

        $rows = $wpdb->get_results($query);
        if ($rows == null || empty($rows)) {
            return array();
        }

        $queue = array();

        foreach ($rows as $row) {
            // Confirm target_user contains username
            $targetList = json_decode($row->target_user, true);
            if (!is_array($targetList) || !in_array($username, $targetList)) {
                continue;
            }

            $needConfirm = isset($row->need_confirm) ? intval($row->need_confirm) : 0;
            $isConfirmed = isset($row->is_confirmed) ? intval($row->is_confirmed) : 0;
            $confirmList = json_decode($row->confirm_user, true);
            if (!is_array($confirmList)) {
                $confirmList = array();
            }

            $receivedList = json_decode($row->received_user, true);
            if (!is_array($receivedList)) {
                $receivedList = array();
            }

            if ($needConfirm === 0) {
                if (in_array($username, $receivedList)) {
                    continue;
                }
                // Notice is marked received immediately upon delivery
                $receivedList[] = $username;
                $receivedJson = json_encode(array_values(array_unique($receivedList)));
                $wpdb->query("UPDATE smis_base_event SET received_user = '" . $wpdb->escapeString($receivedJson) . "' WHERE id = '" . intval($row->id) . "'");
            } else {
                // Konfirmasi ditumpuk di collapsible sidebar kanan hingga user merespon / menjalankan
                if ($needConfirm === 1) {
                    if ($isConfirmed === 1) {
                        continue;
                    }
                } else if ($needConfirm === 2) {
                    if (isset($confirmList[$username])) {
                        continue;
                    }
                } else if ($needConfirm === 3 || $needConfirm === 4) {
                    if ($isConfirmed === 1 || isset($confirmList[$username])) {
                        continue;
                    }
                }
            }

            // Format payload data cleanly for client delivery
            $payloadData = json_decode($row->payload, true);
            $parsedPayload = ($payloadData !== null && (is_array($payloadData) || is_object($payloadData))) ? $payloadData : $row->payload;

            $queue[] = array(
                "id" => intval($row->id),
                "ctime" => $row->ctime,
                "module" => $row->module,
                "event_name" => $row->event_name,
                "need_confirm" => $needConfirm,
                "is_confirmed" => $isConfirmed,
                "payload" => $parsedPayload
            );
        }

        return $queue;
    }

    /**
     * Clears / confirms an event triggered by a user.
     *
     * @param int $eventId Event ID from smis_base_event
     * @param string $username User who performed the clear/confirm action
     * @param mixed $data Optional custom data/parameters provided when clearing
     * @return array Status and result data
     */
    public function confirmEvent($eventId, $username, $data = null)
    {
        $eventId = intval($eventId);
        $username = trim((string)$username);
        if ($eventId <= 0 || $username === "") {
            return array(
                "status" => "error",
                "message" => "Invalid event ID or user"
            );
        }

        $wpdb = $this->db->getWPDB();
        $row = $wpdb->get_row("SELECT * FROM smis_base_event WHERE id = " . $eventId);
        if ($row == null) {
            return array(
                "status" => "error",
                "message" => "Event not found"
            );
        }

        $needConfirm = isset($row->need_confirm) ? intval($row->need_confirm) : 0;
        $isConfirmed = isset($row->is_confirmed) ? intval($row->is_confirmed) : 0;

        $confirmList = json_decode($row->confirm_user, true);
        if (!is_array($confirmList)) {
            $confirmList = array();
        }

        // Mode 1: Single responder (1 user clears for all) OR Mode 3: Prompt
        if ($needConfirm === 1 || $needConfirm === 3 || $needConfirm === 4) {
            if ($isConfirmed === 1) {
                // Already cleared by someone else
                $firstClearedBy = "";
                foreach ($confirmList as $u => $info) {
                    $firstClearedBy = is_string($u) ? $u : (isset($info['user']) ? $info['user'] : "");
                    break;
                }
                if ($firstClearedBy === "") {
                    $firstClearedBy = "user lain";
                }
                return array(
                    "status" => "already_cleared",
                    "message" => "Event sudah diselesaikan oleh " . $firstClearedBy,
                    "cleared_by" => $firstClearedBy,
                    "is_cleared" => 1,
                    "confirm_user" => $confirmList
                );
            }

            // Mark as confirmed and update received_user
            $confirmList[$username] = array(
                "user" => $username,
                "ctime" => date("Y-m-d H:i:s"),
                "data" => $data
            );
            $confirmJson = json_encode($confirmList);
            $receivedList = json_decode($row->received_user, true);
            if (!is_array($receivedList)) {
                $receivedList = array();
            }
            if (!in_array($username, $receivedList)) {
                $receivedList[] = $username;
            }
            $receivedJson = json_encode(array_values(array_unique($receivedList)));
            $wpdb->query("UPDATE smis_base_event SET is_confirmed = 1, confirm_user = '" . $wpdb->escapeString($confirmJson) . "', received_user = '" . $wpdb->escapeString($receivedJson) . "' WHERE id = " . $eventId);

            return array(
                "status" => "success",
                "message" => "Event berhasil diselesaikan",
                "cleared_by" => $username,
                "is_cleared" => 1,
                "confirm_user" => $confirmList
            );
        }

        // Mode 2: Multi responder (Per user)
        if ($needConfirm === 2) {
            $confirmList[$username] = array(
                "user" => $username,
                "ctime" => date("Y-m-d H:i:s"),
                "data" => $data
            );

            // Check if all targets have cleared
            $targetList = json_decode($row->target_user, true);
            $allDone = true;
            if (is_array($targetList)) {
                foreach ($targetList as $tUser) {
                    if (!isset($confirmList[$tUser])) {
                        $allDone = false;
                        break;
                    }
                }
            }
            $isConfirmed = $allDone ? 1 : 0;
            $confirmJson = json_encode($confirmList);
            $receivedList = json_decode($row->received_user, true);
            if (!is_array($receivedList)) {
                $receivedList = array();
            }
            if (!in_array($username, $receivedList)) {
                $receivedList[] = $username;
            }
            $receivedJson = json_encode(array_values(array_unique($receivedList)));
            $wpdb->query("UPDATE smis_base_event SET is_confirmed = " . $isConfirmed . ", confirm_user = '" . $wpdb->escapeString($confirmJson) . "', received_user = '" . $wpdb->escapeString($receivedJson) . "' WHERE id = " . $eventId);

            return array(
                "status" => "success",
                "message" => "Event berhasil diselesaikan untuk user " . $username,
                "cleared_by" => $username,
                "is_cleared" => 1,
                "all_completed" => $allDone,
                "confirm_user" => $confirmList
            );
        }

        // Default Mode 0 (Notice)
        return array(
            "status" => "success",
            "message" => "Event notice selesai",
            "cleared_by" => $username,
            "is_cleared" => 1
        );
    }
}
