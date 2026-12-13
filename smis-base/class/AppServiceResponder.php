<?php

require_once "smis-base/class/AppServiceTemplate.php";
require_once "smis-base/class/AppResponsePackage.php";

/**
 * AppServiceResponder is a lightweight controller/helper for mobile-facing API
 * services that use AppServiceTemplate as scaffold contract.
 *
 * It provides standard handling for:
 * - scaffold
 * - list
 * - detail
 * - simple login / administrator guard
 *
 * This class intentionally returns plain JSON payloads instead of
 * ResponsePackage because it is intended for service_return = api.
 */
class AppServiceResponder
{
    /** @var Database */
    protected $db;
    /** @var AppServiceTemplate */
    protected $service;
    /** @var mixed */
    protected $user;
    /** @var bool */
    protected $require_login;
    /** @var bool */
    protected $require_administrator;
    /** @var string */
    protected $command_param_name;
    /** @var string */
    protected $id_param_name;
    /** @var string */
    protected $search_param_name;
    /** @var string */
    protected $page_param_name;
    /** @var string */
    protected $limit_param_name;
    /** @var int */
    protected $default_limit;
    /** @var int */
    protected $max_limit;
    /** @var AppResponsePackage|null */
    protected $response_pack;

    public function __construct(Database $db, AppServiceTemplate $service, $user = null)
    {
        $this->db = $db;
        $this->service = $service;
        $this->user = $user;
        $this->require_login = false;
        $this->require_administrator = false;
        $this->command_param_name = "command";
        $this->id_param_name = "id";
        $this->search_param_name = "kriteria";
        $this->page_param_name = "number";
        $this->limit_param_name = "max";
        $this->default_limit = 10;
        $this->max_limit = 100;
        $this->response_pack = null;
    }

    public function setRequireLogin($enabled = true)
    {
        $this->require_login = $enabled ? true : false;
        return $this;
    }

    public function setRequireAdministrator($enabled = true)
    {
        $this->require_administrator = $enabled ? true : false;
        return $this;
    }

    public function setCommandParamName($name)
    {
        $this->command_param_name = trim((string) $name);
        return $this;
    }

    public function setIDParamName($name)
    {
        $this->id_param_name = trim((string) $name);
        return $this;
    }

    public function setSearchParamName($name)
    {
        $this->search_param_name = trim((string) $name);
        return $this;
    }

    public function setPageParamName($name)
    {
        $this->page_param_name = trim((string) $name);
        return $this;
    }

    public function setLimitParamName($name)
    {
        $this->limit_param_name = trim((string) $name);
        return $this;
    }

    public function setDefaultLimit($limit)
    {
        $this->default_limit = intval($limit) > 0 ? intval($limit) : 10;
        return $this;
    }

    public function setMaxLimit($limit)
    {
        $this->max_limit = intval($limit) > 0 ? intval($limit) : 100;
        return $this;
    }

    protected function getRequestValue($name, $default = null)
    {
        if (isset($_POST[$name])) {
            return $_POST[$name];
        }
        if (isset($_GET[$name])) {
            return $_GET[$name];
        }
        return $default;
    }

    protected function getCommand()
    {
        $command = trim((string) $this->getRequestValue($this->command_param_name, ""));
        if ($command == "") {
            $command = trim((string) $this->getRequestValue("service_action", ""));
        }
        if ($command == "") {
            $command = "list";
        }
        return strtolower($command);
    }

    protected function getSearchTerm()
    {
        return trim((string) $this->getRequestValue($this->search_param_name, ""));
    }

    protected function getPage()
    {
        $rawPage = trim((string) $this->getRequestValue($this->page_param_name, 0));
        if ($rawPage == "~") {
            return "~";
        }

        $page = intval($rawPage);
        return $page < 0 ? 0 : $page;
    }

    protected function getLimit()
    {
        $limit = intval($this->getRequestValue($this->limit_param_name, $this->default_limit));
        if ($limit <= 0) {
            $limit = $this->default_limit;
        }
        if ($limit > $this->max_limit) {
            $limit = $this->max_limit;
        }
        return $limit;
    }

    protected function getID()
    {
        return $this->getRequestValue($this->id_param_name, "");
    }

    protected function sanitizeLogValue($value)
    {
        if (is_array($value)) {
            $clean = array();
            foreach ($value as $key => $item) {
                $keyString = strtolower((string) $key);
                if (in_array($keyString, array("password", "token", "bearer", "pin", "authorization"))) {
                    $clean[$key] = "***";
                } else {
                    $clean[$key] = $this->sanitizeLogValue($item);
                }
            }
            return $clean;
        }
        return $value;
    }

    protected function logMutation($stage, $type, $context = array())
    {
        global $querylog;
        if (!isset($querylog) || $querylog == null || !method_exists($querylog, "addMessage")) {
            return;
        }

        if (!is_array($context)) {
            $context = array("value" => $context);
        }

        $context["stage"] = $stage;
        $context["type"] = $type;
        $context["service"] = $this->service->getScaffold();
        if (isset($context["service"]["fields"])) {
            unset($context["service"]["fields"]);
        }
        if (isset($context["service"]["headers"])) {
            unset($context["service"]["headers"]);
        }
        if (isset($context["service"]["filters"])) {
            unset($context["service"]["filters"]);
        }
        if (isset($context["service"]["actions"])) {
            unset($context["service"]["actions"]);
        }

        if (method_exists($this->db, "getLastQuery")) {
            $lastQuery = $this->db->getLastQuery();
            if (trim((string) $lastQuery) != "") {
                $context["last_query"] = $lastQuery;
            }
        }
        if (method_exists($this->db, "getLastError")) {
            $lastError = $this->db->getLastError();
            if (trim((string) $lastError) != "") {
                $context["last_error"] = $lastError;
            }
        }

        $querylog->addMessage("[AppServiceResponder] " . json_encode($this->sanitizeLogValue($context), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    protected function getDBTrace()
    {
        $trace = array();
        if (method_exists($this->db, "getLastQuery")) {
            $trace["last_query"] = $this->db->getLastQuery();
        }
        if (method_exists($this->db, "getLastError")) {
            $trace["last_error"] = $this->db->getLastError();
        }
        return $trace;
    }

    protected function getEditableFields()
    {
        $scaffold = $this->service->getScaffold();
        if (!isset($scaffold["fields"]) || !is_array($scaffold["fields"])) {
            return array();
        }
        return $scaffold["fields"];
    }

    protected function isMultipleChoiceField($field)
    {
        if (!isset($field["type"])) {
            return false;
        }
        return in_array(trim((string) $field["type"]), array(
            AppServiceTemplate::FIELD_TYPE_MULTIPLE_SELECT,
            AppServiceTemplate::FIELD_TYPE_MULTIPLE_SELECT2,
            AppServiceTemplate::FIELD_TYPE_MULTIPLE_CHECKBOX,
            AppServiceTemplate::FIELD_TYPE_FILE_MULTIPLE_IMAGE,
            AppServiceTemplate::FIELD_TYPE_FILE_MULTIPLE_CAMERA,
            AppServiceTemplate::FIELD_TYPE_FILE_MULTIPLE_COMPRESS,
            AppServiceTemplate::FIELD_TYPE_FILE_MULTIPLE_VIDEO,
            AppServiceTemplate::FIELD_TYPE_FILE_MULTIPLE_AUDIO,
            AppServiceTemplate::FIELD_TYPE_FILE_MULTIPLE_ARCHIVE,
            AppServiceTemplate::FIELD_TYPE_FILE_MULTIPLE_CODE,
            AppServiceTemplate::FIELD_TYPE_FILE_MULTIPLE_DOCUMENT,
            AppServiceTemplate::FIELD_TYPE_FILE_MULTIPLE_PDF,
            AppServiceTemplate::FIELD_TYPE_FILE_MULTIPLE_ALL
        ));
    }

    protected function normalizeMultipleRequestValue($value)
    {
        if (is_array($value)) {
            return array_values(array_map("strval", $value));
        }

        $value = trim((string) $value);
        if ($value == "") {
            return array();
        }

        $decoded = json_decode($value, true);
        if (is_array($decoded)) {
            return array_values(array_map("strval", $decoded));
        }

        if (strpos($value, ",") !== false) {
            $parts = explode(",", $value);
            $clean = array();
            foreach ($parts as $part) {
                $part = trim($part);
                if ($part !== "") {
                    $clean[] = (string) $part;
                }
            }
            return $clean;
        }

        return array((string) $value);
    }

    protected function formatMultipleMutationValue($name, $values, $field)
    {
        return json_encode(array_values($values), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    protected function getMutationData($is_insert = true)
    {
        $data = array();
        $missing = array();
        $fields = $this->getEditableFields();

        foreach ($fields as $field) {
            if (!isset($field["name"])) {
                continue;
            }

            $name = trim((string) $field["name"]);
            if ($name == "" || $name == "id") {
                continue;
            }

            $editable = !isset($field["editable"]) || intval($field["editable"]) == 1;
            if (!$editable) {
                continue;
            }

            $value = $this->getRequestValue($name, null);
            $required = isset($field["required"]) && intval($field["required"]) == 1;
            if ($this->isMultipleChoiceField($field) && $value !== null) {
                $value = $this->normalizeMultipleRequestValue($value);
            }

            $isEmptyValue = $value === null || (is_array($value) ? count($value) == 0 : trim((string) $value) === "");
            if ($is_insert && $required && $isEmptyValue) {
                $missing[] = isset($field["label"]) && trim((string) $field["label"]) != "" ? $field["label"] : $name;
            }

            if ($value !== null) {
                $data[$name] = $this->isMultipleChoiceField($field)
                    ? $this->formatMultipleMutationValue($name, $value, $field)
                    : $value;
            }
        }

        return array($data, $missing);
    }

    protected function respondMutationSuccess($message, $type, $id, $row = null)
    {
        $pack = new AppResponsePackage();
        $content = array(
            "type" => $type,
            "id" => $id
        );
        if ($row != null) {
            $content["row"] = $this->service->normalizeRow($row);
        }

        $pack->setStatus(AppResponsePackage::$STATUS_OK)
            ->setMessage($message)
            ->setContent($content)
            ->setAlert(true, "Success", $message, AppResponsePackage::$ALERT_SUCCESS)
            ->setReloadList(true)
            ->setResetForm($type == "insert")
            ->setDismissLoading(true);

        return $this->respond($pack, 200);
    }

    protected function handleInsert()
    {
        list($data, $missing) = $this->getMutationData(true);
        if (count($missing) > 0) {
            $this->respondError("Missing required field: " . implode(", ", $missing), 400);
            return;
        }
        if (count($data) == 0) {
            $this->respondError("No insert data was provided.", 400);
            return;
        }

        $this->logMutation("before", "insert", array("data" => $data));
        $result = $this->service->getDBTable()->insert($data);
        $id = $this->service->getDBTable()->get_inserted_id();
        $trace = $this->getDBTrace();
        $this->logMutation("after", "insert", array("id" => $id, "result" => $result === false ? "false" : "true", "mutation_trace" => $trace));
        if ($result === false || intval($id) <= 0) {
            $this->logMutation("failed", "insert", array("id" => $id, "data" => $data, "mutation_trace" => $trace));
            $this->respondError("Insert failed.", 500, array("data" => $data));
            return;
        }

        $row = $this->service->getDBTable()->select($id, false, true);
        $this->respondMutationSuccess("Data inserted successfully.", "insert", $id, $row);
    }

    protected function handleUpdate()
    {
        $id = $this->getID();
        if ($id === "" || $id === null) {
            $this->respondError("Missing update identifier.", 400);
            return;
        }
        if (!$this->service->getDBTable()->is_exist(array("id" => $id), true)) {
            $this->respondError("Requested data was not found.", 404);
            return;
        }

        list($data, $missing) = $this->getMutationData(false);
        if (count($missing) > 0) {
            $this->respondError("Missing required field: " . implode(", ", $missing), 400);
            return;
        }
        if (count($data) == 0) {
            $this->respondError("No update data was provided.", 400);
            return;
        }

        $before = $this->service->getDBTable()->select($id, false, true);
        $this->logMutation("before", "update", array("id" => $id, "data" => $data, "before" => $before));
        $result = $this->service->getDBTable()->update($data, array("id" => $id));
        $trace = $this->getDBTrace();
        if ($result === false) {
            $this->logMutation("failed", "update", array("id" => $id, "data" => $data, "mutation_trace" => $trace));
            $this->respondError("Update failed.", 500, array("id" => $id, "data" => $data));
            return;
        }

        $after = $this->service->getDBTable()->select($id, false, true);
        $this->logMutation("after", "update", array("id" => $id, "result" => "true", "mutation_trace" => $trace, "after" => $after));
        $row = $after;
        $this->respondMutationSuccess("Data updated successfully.", "update", $id, $row);
    }

    protected function handleDelete()
    {
        $id = $this->getID();
        if ($id === "" || $id === null) {
            $this->respondError("Missing delete identifier.", 400);
            return;
        }
        if (!$this->service->getDBTable()->is_exist(array("id" => $id), true)) {
            $this->respondError("Requested data was not found.", 404);
            return;
        }

        $before = $this->service->getDBTable()->select($id, false, true);
        $this->logMutation("before", "delete", array("id" => $id, "before" => $before));
        $result = $this->service->getDBTable()->update(array("prop" => "del"), array("id" => $id));
        $trace = $this->getDBTrace();
        if ($result === false) {
            $this->logMutation("failed", "delete", array("id" => $id, "mutation_trace" => $trace));
            $this->respondError("Delete failed.", 500, array("id" => $id));
            return;
        }

        $after = $this->service->getDBTable()->select($id, false, true);
        $this->logMutation("after", "delete", array("id" => $id, "result" => "true", "mutation_trace" => $trace, "after" => $after));
        $this->respondMutationSuccess("Data deleted successfully.", "delete", $id);
    }

    protected function applyFilters()
    {
        if (!method_exists($this->service, "getFilters")) {
            return;
        }

        $filters = $this->service->getFilters();
        if (!is_array($filters)) {
            return;
        }

        $dbtable = $this->service->getDBTable();
        foreach ($filters as $filter) {
            if (!isset($filter["name"])) {
                continue;
            }

            $name = trim((string) $filter["name"]);
            if ($name == "" || $name == $this->search_param_name) {
                continue;
            }

            $values = $this->normalizeFilterRequestValues($this->getRequestValue($name, null));
            if (count($values) == 0) {
                continue;
            }

            $operator = isset($filter["operator"]) ? strtolower(trim((string) $filter["operator"])) : AppServiceTemplate::FILTER_OPERATOR_EQUAL;
            $this->applyFilterValues($dbtable, $name, $operator, $values);
        }
    }

    protected function normalizeFilterRequestValues($value)
    {
        if ($value === null) {
            return array();
        }

        if (!is_array($value)) {
            $value = trim((string) $value);
            if ($value == "") {
                return array();
            }

            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                $value = $decoded;
            } else {
                return array($value);
            }
        }

        $result = array();
        foreach ($value as $item) {
            if (is_array($item)) {
                foreach ($this->normalizeFilterRequestValues($item) as $nested) {
                    $result[] = $nested;
                }
                continue;
            }

            $item = trim((string) $item);
            if ($item === "[]" || $item === "{}" || strtolower($item) === "null") {
                continue;
            }
            if ($item !== "" && ($item[0] === "[" || $item[0] === "{")) {
                $decoded = json_decode($item, true);
                if (is_array($decoded)) {
                    foreach ($this->normalizeFilterRequestValues($decoded) as $nested) {
                        $result[] = $nested;
                    }
                    continue;
                }
            }
            if ($item !== "") {
                $result[] = $item;
            }
        }

        return array_values(array_unique($result));
    }

    protected function applyFilterValues($dbtable, $name, $operator, $values)
    {
        if (count($values) == 0) {
            return;
        }

        $criteria = array();
        foreach ($values as $value) {
            $value = addslashes(trim((string) $value));
            if ($value == "") {
                continue;
            }

            if ($operator == AppServiceTemplate::FILTER_OPERATOR_LIKE) {
                $criteria[] = " " . $name . " LIKE '%" . $value . "%'";
            } else if ($operator == AppServiceTemplate::FILTER_OPERATOR_FIND_IN_SET) {
                $criteria[] = " FIND_IN_SET('" . $value . "', " . $name . ")";
            } else {
                $criteria[] = " " . $name . "='" . $value . "'";
            }
        }

        if (count($criteria) == 0) {
            return;
        }

        if (count($criteria) == 1 && $operator == AppServiceTemplate::FILTER_OPERATOR_EQUAL) {
            $dbtable->addCustomKriteria($name, "='" . addslashes(trim((string) $values[0])) . "'");
            return;
        }

        $dbtable->addCustomKriteria(NULL, " (" . implode(" OR ", $criteria) . ")");
    }

    protected function readHeader($name)
    {
        $serverKey = "HTTP_" . strtoupper(str_replace("-", "_", $name));
        if (isset($_SERVER[$serverKey])) {
            return trim((string) $_SERVER[$serverKey]);
        }

        if (function_exists("apache_request_headers")) {
            $headers = apache_request_headers();
            foreach ($headers as $key => $value) {
                if (strcasecmp($key, $name) == 0) {
                    return trim((string) $value);
                }
            }
        }

        return "";
    }

    protected function getBearerToken()
    {
        if (function_exists("smis_direct_get_bearer_token")) {
            return smis_direct_get_bearer_token();
        }

        $authorization = $this->readHeader("Authorization");
        if ($authorization != "" && stripos($authorization, "Bearer ") === 0) {
            return trim(substr($authorization, 7));
        }

        return trim((string) $this->getRequestValue("bearer", ""));
    }

    protected function getBearerDeviceId()
    {
        if (function_exists("smis_direct_get_device_id")) {
            return smis_direct_get_device_id();
        }

        $deviceId = trim((string) $this->getRequestValue("device_id", ""));
        if ($deviceId != "") {
            return $deviceId;
        }

        $deviceId = trim((string) $this->getRequestValue("mac_address", ""));
        if ($deviceId != "") {
            return $deviceId;
        }

        return $this->readHeader("X-Device-Id");
    }

    protected function getBearerUtcTimestamp()
    {
        if (function_exists("smis_direct_get_utc_timestamp")) {
            return smis_direct_get_utc_timestamp();
        }

        $timestamp = $this->getRequestValue("utc_timestamp", "");
        if ($timestamp !== "") {
            return $timestamp;
        }

        $timestamp = $this->getRequestValue("timestamp", "");
        if ($timestamp !== "") {
            return $timestamp;
        }

        return $this->readHeader("X-SMIS-UTC-Timestamp");
    }

    protected function getBearerDeviceName()
    {
        if (function_exists("smis_direct_get_device_name")) {
            return smis_direct_get_device_name();
        }

        $deviceName = trim((string) $this->getRequestValue("device_name", ""));
        if ($deviceName != "") {
            return $deviceName;
        }

        return $this->readHeader("X-Device-Name");
    }

    protected function tryBearerLogin(&$message)
    {
        global $user;

        require_once "smis-administrator/class/UserAuthManager.php";

        $manager = new UserAuthManager($this->db);
        $validated = $manager->validateBearerAccess(
            $this->getBearerDeviceId(),
            $this->getBearerUtcTimestamp(),
            $this->getBearerToken()
        );

        if (!$validated["status"]) {
            $message = $validated["message"];
            return false;
        }

        $auth = $validated["auth"];
        $authUser = new User();
        $authUser->setAutonomous(getSettings($this->db, "smis_autonomous_id", ""));
        if (!$authUser->loginByUsername($auth->username)) {
            $message = "User for this bearer is no longer available.";
            return false;
        }

        $authUser->login(1);
        $manager->touchLogin($auth->id, getClientIP(), $this->getBearerDeviceName());
        $this->user = $authUser;
        $user = $authUser;
        return true;
    }

    protected function respond($payload, $http_status = 200)
    {
        if ($payload instanceof AppResponsePackage) {
            if (!headers_sent()) {
                header("Content-Type: application/json; charset=utf-8");
                if ($http_status != 200) {
                    header("HTTP/1.1 " . $http_status);
                }
            }
            echo $payload->getJSON();
            return $payload->getPackage();
        }

        $pack = new AppResponsePackage();
        $status = isset($payload["status"]) ? trim((string) $payload["status"]) : "success";
        $message = isset($payload["message"]) ? $payload["message"] : "";
        $content = isset($payload["data"]) ? $payload["data"] : $payload;

        if ($status == "success" || $status == AppResponsePackage::$STATUS_OK) {
            $pack->setStatus(AppResponsePackage::$STATUS_OK);
        } else if ($status == "unauthorized") {
            $pack->setStatus(AppResponsePackage::$STATUS_UNAUTHORIZED);
        } else if ($status == "forbidden") {
            $pack->setStatus(AppResponsePackage::$STATUS_FORBIDDEN);
        } else if ($status == "not-found") {
            $pack->setStatus(AppResponsePackage::$STATUS_NOT_FOUND);
        } else {
            $pack->setStatus(AppResponsePackage::$STATUS_FAIL);
        }
        if (isset($payload["loaded"])) {
            $pack->addRootData("loaded", $payload["loaded"]);
            $content = isset($payload["data"]) ? $payload["data"] : array();
        }

        $pack->setMessage($message)->setContent($content);

        if (!headers_sent()) {
            header("Content-Type: application/json; charset=utf-8");
            if ($http_status != 200) {
                header("HTTP/1.1 " . $http_status);
            }
        }
        echo $pack->getJSON();
        return $pack->getPackage();
    }

    public function respondError($message, $http_status = 400, $data = array())
    {
        $pack = new AppResponsePackage();
        $status = AppResponsePackage::$STATUS_FAIL;
        if ($http_status == 401) {
            $status = AppResponsePackage::$STATUS_UNAUTHORIZED;
        } else if ($http_status == 403) {
            $status = AppResponsePackage::$STATUS_FORBIDDEN;
        } else if ($http_status == 404) {
            $status = AppResponsePackage::$STATUS_NOT_FOUND;
        }
        $pack->setStatus($status)
            ->setMessage($message)
            ->setContent($data)
            ->setAlert(true, "Error", $message, AppResponsePackage::$ALERT_DANGER)
            ->setDismissLoading(true);
        return $this->respond($pack, $http_status);
    }

    public function respondSuccess($message, $data = array(), $http_status = 200)
    {
        $pack = new AppResponsePackage();
        $pack->setStatus(AppResponsePackage::$STATUS_OK)
            ->setMessage($message)
            ->setContent($data)
            ->setDismissLoading(true);
        return $this->respond($pack, $http_status);
    }

    public function getResponsePackage()
    {
        if ($this->response_pack == null) {
            $this->response_pack = new AppResponsePackage();
        }
        return $this->response_pack;
    }

    protected function validateAccess()
    {
        if ($this->require_login) {
            if ($this->user == null || !method_exists($this->user, "isLogin") || !$this->user->isLogin()) {
                $message = "User authentication required.";
                if (!$this->tryBearerLogin($message)) {
                    $this->respondError($message, 401);
                    return false;
                }
            }

            if (method_exists($this->user, "getUsername") && trim((string) $this->user->getUsername()) == "") {
                $message = "User authentication required.";
                if (!$this->tryBearerLogin($message)) {
                    $this->respondError($message, 401);
                    return false;
                }
            }
        }

        if ($this->require_administrator) {
            if ($this->user == null || !method_exists($this->user, "isAdministrator") || !$this->user->isAdministrator()) {
                $this->respondError("Administrator access required.", 403);
                return false;
            }
        }

        return true;
    }

    public function handle()
    {
        if (!$this->validateAccess()) {
            return;
        }

        $command = $this->getCommand();

        if ($command == "scaffold" || $command == "meta") {
            $this->respond($this->service->getScaffoldPayload());
            return;
        }

        if ($command == "detail" || $command == "view") {
            $id = $this->getID();
            if ($id === "" || $id === null) {
                $this->respondError("Missing detail identifier.", 400);
                return;
            }

            $row = $this->service->getDBTable()->select($id, false, true);
            if ($row == null) {
                $this->respondError("Requested data was not found.", 404);
                return;
            }

            $this->respond($this->service->getDetailPayload($row));
            return;
        }

        if ($command == "insert" || $command == "add" || $command == "save") {
            $this->handleInsert();
            return;
        }

        if ($command == "update" || $command == "edit") {
            $this->handleUpdate();
            return;
        }

        if ($command == "delete" || $command == "del" || $command == "remove") {
            $this->handleDelete();
            return;
        }

        $term = $this->getSearchTerm();
        $page = $this->getPage();
        $limit = $this->getLimit();
        $this->applyFilters();
        $this->respond($this->service->getPayload($term, $page, $limit));
    }
}
