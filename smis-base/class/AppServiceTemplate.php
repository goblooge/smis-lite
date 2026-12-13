<?php

require_once "smis-framework/smis/database/DBTable.php";

/**
 * AppServiceTemplate is a lightweight mobile-facing scaffold builder.
 *
 * The goal is to provide a JSON contract similar in spirit to MasterTemplate:
 * - describe layout / view type
 * - describe visible fields
 * - describe standard actions
 * - optionally include data rows from DBTable
 *
 * This class does not try to replace MasterTemplate yet.
 * It is intended as the first foundation so PHP modules can expose
 * app/mobile scaffolds while iOS / Android implement the JS/UI side natively.
 */
class AppServiceTemplate
{
    const VIEW_CARD = "card";
    const VIEW_LIST = "list";
    const VIEW_TABLE = "table";
    const VIEW_DETAIL = "detail";

    const ACTION_LIST = "list";
    const ACTION_DETAIL = "detail";
    const ACTION_INSERT = "insert";
    const ACTION_UPDATE = "update";
    const ACTION_DELETE = "delete";
    const ACTION_PRINT = "print";
    const ACTION_PRINT_ROW = "print_row";
    const ACTION_PRINT_ELEMENT = "print_element";

    const ACTION_SCOPE_GLOBAL = "global";
    const ACTION_SCOPE_ROW = "row";
    const ACTION_TARGET_COLLECTION = "collection";
    const ACTION_TARGET_ROW = "row";
    const ACTION_TARGET_ELEMENT = "element";

    const FILTER_OPERATOR_EQUAL = "equal";
    const FILTER_OPERATOR_LIKE = "like";
    const FILTER_OPERATOR_FIND_IN_SET = "find_in_set";

    /**
     * Types below follow ComponentFactory::createComponent() so API scaffold can
     * describe the same UI/input semantics that are already available in web modal.
     */
    const FIELD_TYPE_TEXT = "text";
    const FIELD_TYPE_HTML = "html";
    const FIELD_TYPE_HIDDEN = "hidden";
    const FIELD_TYPE_PASSWORD = "password";
    const FIELD_TYPE_NUMBER = "number";
    const FIELD_TYPE_EMAIL = "email";
    const FIELD_TYPE_PHONE = "phone";
    const FIELD_TYPE_SELECT = "select";
    const FIELD_TYPE_SELECT2 = "select2";
    const FIELD_TYPE_MULTIPLE_SELECT = "multiple-select";
    const FIELD_TYPE_MULTIPLE_SELECT2 = "multiple-select2";
    const FIELD_TYPE_TEXTAREA = "textarea";
    const FIELD_TYPE_RADIO = "radio";
    const FIELD_TYPE_MULTIPLE_CHECKBOX = "multiple-checkbox";
    const FIELD_TYPE_SINGLE_CHECKBOX = "single-checkbox";
    const FIELD_TYPE_CHECKBOX = "checkbox";
    const FIELD_TYPE_LABEL = "label";
    const FIELD_TYPE_SUMMERNOTE = "summernote";
    const FIELD_TYPE_SUMMERNOTE_PRINT = "summernote-print";
    const FIELD_TYPE_FILE = "file";
    const FIELD_TYPE_FILE_SINGLE_IMAGE = "file-single-image";
    const FIELD_TYPE_FILE_SINGLE_CAMERA = "file-single-camera";
    const FIELD_TYPE_FILE_SINGLE_COMPRESS = "file-single-compress";
    const FIELD_TYPE_FILE_MULTIPLE_IMAGE = "file-multiple-image";
    const FIELD_TYPE_FILE_MULTIPLE_CAMERA = "file-multiple-camera";
    const FIELD_TYPE_FILE_MULTIPLE_COMPRESS = "file-multiple-compress";
    const FIELD_TYPE_FILE_MULTIPLE_VIDEO = "file-multiple-video";
    const FIELD_TYPE_FILE_MULTIPLE_AUDIO = "file-multiple-audio";
    const FIELD_TYPE_FILE_MULTIPLE_ARCHIVE = "file-multiple-archive";
    const FIELD_TYPE_FILE_MULTIPLE_CODE = "file-multiple-code";
    const FIELD_TYPE_FILE_MULTIPLE_DOCUMENT = "file-multiple-document";
    const FIELD_TYPE_FILE_MULTIPLE_PDF = "file-multiple-pdf";
    const FIELD_TYPE_FILE_MULTIPLE_ALL = "file-multiple-all";
    const FIELD_TYPE_DRAW = "draw";
    const FIELD_TYPE_GPS = "gps";
    const FIELD_TYPE_CHOOSER = "chooser";
    const FIELD_TYPE_SIGNATURE = "signature";
    const FIELD_TYPE_DATE = "date";
    const FIELD_TYPE_TIME = "time";
    const FIELD_TYPE_DATETIME = "datetime";
    const FIELD_TYPE_MONEY = "money";
    const FIELD_TYPE_FMONEY = "fmoney";
    const FIELD_TYPE_TYPEHEAD_SOURCE = "typehead-source";

    /** @var Database */
    protected $db;
    /** @var DBTable */
    protected $dbtable;
    /** @var ArrayAdapter|null */
    protected $adapter;
    /** @var string */
    protected $title;
    /** @var string */
    protected $description;
    /** @var string */
    protected $view_type;
    /** @var string */
    protected $page;
    /** @var string */
    protected $action;
    /** @var string */
    protected $service;
    /** @var string */
    protected $module;
    /** @var string */
    protected $vpath;
    /** @var array */
    protected $headers;
    /** @var array */
    protected $fields;
    /** @var array */
    protected $actions;
    /** @var array */
    protected $filters;
    /** @var array */
    protected $meta;
    /** @var bool */
    protected $include_raw_data;
    /** @var bool */
    protected $include_adapted_data;
    /** @var callable|null */
    protected $row_transformer;
    /** @var callable|null */
    protected $list_row_transformer;
    /** @var callable|null */
    protected $detail_row_transformer;

    /**
     * @param Database $db
     * @param DBTable|string $tbl
     * @param string $page
     * @param string $action
     */
    public function __construct(Database $db, $tbl, $page = "", $action = "")
    {
        $this->db = $db;
        if (is_string($tbl)) {
            $this->dbtable = new DBTable($db, $tbl);
        } else {
            $this->dbtable = $tbl;
        }

        $this->title = "";
        $this->description = "";
        $this->view_type = self::VIEW_CARD;
        $this->page = $page;
        $this->action = $action;
        $this->service = "";
        $this->module = "";
        $this->vpath = "";
        $this->headers = array();
        $this->fields = array();
        $this->actions = array();
        $this->filters = array();
        $this->meta = array();
        $this->adapter = null;
        $this->include_raw_data = true;
        $this->include_adapted_data = false;
        $this->row_transformer = null;
        $this->list_row_transformer = null;
        $this->detail_row_transformer = null;
    }

    public function getDBTable()
    {
        return $this->dbtable;
    }

    public function getFilters()
    {
        return $this->filters;
    }

    public function setAdapter($adapter)
    {
        $this->adapter = $adapter;
        return $this;
    }

    public function setTitle($title)
    {
        $this->title = trim((string) $title);
        return $this;
    }

    public function setDescription($description)
    {
        $this->description = trim((string) $description);
        return $this;
    }

    public function setViewType($viewType)
    {
        $this->view_type = trim((string) $viewType);
        return $this;
    }

    public function setPageAction($page, $action)
    {
        $this->page = trim((string) $page);
        $this->action = trim((string) $action);
        return $this;
    }

    public function setServiceMeta($service, $module = "", $vpath = "")
    {
        $this->service = trim((string) $service);
        $this->module = trim((string) $module);
        $this->vpath = trim((string) $vpath);
        return $this;
    }

    public function setIncludeRawData($enabled)
    {
        $this->include_raw_data = $enabled ? true : false;
        return $this;
    }

    public function setIncludeAdaptedData($enabled)
    {
        $this->include_adapted_data = $enabled ? true : false;
        return $this;
    }

    public function setRowTransformer($callable)
    {
        $this->row_transformer = $callable;
        $this->list_row_transformer = $callable;
        $this->detail_row_transformer = $callable;
        return $this;
    }

    public function setListRowTransformer($callable)
    {
        $this->list_row_transformer = $callable;
        return $this;
    }

    public function setDetailRowTransformer($callable)
    {
        $this->detail_row_transformer = $callable;
        return $this;
    }

    public function addMeta($name, $value)
    {
        $this->meta[$name] = $value;
        return $this;
    }

    public function addHeader($label, $field, $format = "text", $visible = true)
    {
        $this->headers[] = array(
            "label" => trim((string) $label),
            "field" => trim((string) $field),
            "format" => trim((string) $format),
            "visible" => $visible ? 1 : 0
        );
        return $this;
    }

    public static function getSupportedComponentTypes()
    {
        return array(
            self::FIELD_TYPE_TEXT,
            self::FIELD_TYPE_HTML,
            self::FIELD_TYPE_HIDDEN,
            self::FIELD_TYPE_PASSWORD,
            self::FIELD_TYPE_NUMBER,
            self::FIELD_TYPE_EMAIL,
            self::FIELD_TYPE_PHONE,
            self::FIELD_TYPE_DATE,
            self::FIELD_TYPE_TIME,
            self::FIELD_TYPE_DATETIME,
            self::FIELD_TYPE_MONEY,
            self::FIELD_TYPE_FMONEY,
            self::FIELD_TYPE_TYPEHEAD_SOURCE,
            self::FIELD_TYPE_SELECT,
            self::FIELD_TYPE_SELECT2,
            self::FIELD_TYPE_MULTIPLE_SELECT,
            self::FIELD_TYPE_MULTIPLE_SELECT2,
            self::FIELD_TYPE_TEXTAREA,
            self::FIELD_TYPE_RADIO,
            self::FIELD_TYPE_MULTIPLE_CHECKBOX,
            self::FIELD_TYPE_SINGLE_CHECKBOX,
            self::FIELD_TYPE_CHECKBOX,
            self::FIELD_TYPE_LABEL,
            self::FIELD_TYPE_SUMMERNOTE,
            self::FIELD_TYPE_SUMMERNOTE_PRINT,
            self::FIELD_TYPE_FILE,
            self::FIELD_TYPE_FILE_SINGLE_IMAGE,
            self::FIELD_TYPE_FILE_SINGLE_CAMERA,
            self::FIELD_TYPE_FILE_SINGLE_COMPRESS,
            self::FIELD_TYPE_FILE_MULTIPLE_IMAGE,
            self::FIELD_TYPE_FILE_MULTIPLE_CAMERA,
            self::FIELD_TYPE_FILE_MULTIPLE_COMPRESS,
            self::FIELD_TYPE_FILE_MULTIPLE_VIDEO,
            self::FIELD_TYPE_FILE_MULTIPLE_AUDIO,
            self::FIELD_TYPE_FILE_MULTIPLE_ARCHIVE,
            self::FIELD_TYPE_FILE_MULTIPLE_CODE,
            self::FIELD_TYPE_FILE_MULTIPLE_DOCUMENT,
            self::FIELD_TYPE_FILE_MULTIPLE_PDF,
            self::FIELD_TYPE_FILE_MULTIPLE_ALL,
            self::FIELD_TYPE_DRAW,
            self::FIELD_TYPE_GPS,
            self::FIELD_TYPE_CHOOSER,
            self::FIELD_TYPE_SIGNATURE
        );
    }

    protected function normalizeFieldDefinition($name, $label, $type, $format, $visible, $editable, $required, $options, $config = array())
    {
        $field = array(
            "name" => trim((string) $name),
            "label" => trim((string) $label),
            "type" => trim((string) $type),
            "format" => trim((string) $format),
            "visible" => $visible ? 1 : 0,
            "editable" => $editable ? 1 : 0,
            "required" => $required ? 1 : 0,
            "options" => $this->normalizeOptions($options),
            "component" => array(
                "typical" => "",
                "empty" => $required ? "n" : "y",
                "disabled" => $editable ? 0 : 1,
                "option" => null,
                "autofocus" => 0,
                "next_enter" => null,
                "placeholder" => null
            )
        );

        if (!is_array($config)) {
            return $field;
        }

        if (isset($config["component"]) && is_array($config["component"])) {
            $field["component"] = array_merge($field["component"], $config["component"]);
            unset($config["component"]);
        }

        $direct_component_keys = array("typical", "empty", "disabled", "option", "autofocus", "next_enter", "placeholder");
        foreach ($direct_component_keys as $component_key) {
            if (array_key_exists($component_key, $config)) {
                $field["component"][$component_key] = $config[$component_key];
                unset($config[$component_key]);
            }
        }

        foreach ($config as $key => $value) {
            $field[$key] = $value;
        }

        $field["component"]["disabled"] = $field["component"]["disabled"] ? 1 : 0;
        $field["component"]["autofocus"] = $field["component"]["autofocus"] ? 1 : 0;

        return $field;
    }

    protected function normalizeComponentConfig($editable, $required, $config = array())
    {
        $component = array(
            "typical" => "",
            "empty" => $required ? "n" : "y",
            "disabled" => $editable ? 0 : 1,
            "option" => null,
            "autofocus" => 0,
            "next_enter" => null,
            "placeholder" => null
        );

        if (!is_array($config)) {
            return $component;
        }

        if (isset($config["component"]) && is_array($config["component"])) {
            $component = array_merge($component, $config["component"]);
        }

        $direct_component_keys = array("typical", "empty", "disabled", "option", "autofocus", "next_enter", "placeholder");
        foreach ($direct_component_keys as $component_key) {
            if (array_key_exists($component_key, $config)) {
                $component[$component_key] = $config[$component_key];
            }
        }

        $component["disabled"] = $component["disabled"] ? 1 : 0;
        $component["autofocus"] = $component["autofocus"] ? 1 : 0;
        return $component;
    }

    protected function normalizeFilterOperator($operator)
    {
        $operator = strtolower(trim((string) $operator));
        if ($operator == "" || $operator == "=") {
            return self::FILTER_OPERATOR_EQUAL;
        }
        if ($operator == "like") {
            return self::FILTER_OPERATOR_LIKE;
        }
        if ($operator == "find_in_set" || $operator == "find-in-set" || $operator == "findinset") {
            return self::FILTER_OPERATOR_FIND_IN_SET;
        }
        return self::FILTER_OPERATOR_EQUAL;
    }

    protected function normalizeFilterDefinition($name, $label, $type, $options = null, $operator = self::FILTER_OPERATOR_EQUAL, $config = array())
    {
        if (is_array($operator)) {
            $config = $operator;
            $operator = isset($config["operator"]) ? $config["operator"] : self::FILTER_OPERATOR_EQUAL;
        }

        $filter = array(
            "name" => trim((string) $name),
            "label" => trim((string) $label),
            "type" => trim((string) $type),
            "operator" => $this->normalizeFilterOperator($operator),
            "options" => $this->normalizeOptions($options),
            "component" => $this->normalizeComponentConfig(true, false, $config)
        );

        if (is_array($config)) {
            if (isset($config["component"])) {
                unset($config["component"]);
            }

            $direct_component_keys = array("typical", "empty", "disabled", "option", "autofocus", "next_enter", "placeholder", "operator");
            foreach ($direct_component_keys as $component_key) {
                if (array_key_exists($component_key, $config)) {
                    unset($config[$component_key]);
                }
            }

            foreach ($config as $key => $value) {
                $filter[$key] = $value;
            }
        }

        return $filter;
    }

    protected function normalizeOptions($options)
    {
        if ($options == null || !is_array($options)) {
            return $options;
        }

        $normalized = array();
        foreach ($options as $key => $option) {
            if (is_array($option)) {
                $name = "";
                if (isset($option["name"])) {
                    $name = $option["name"];
                } else if (isset($option["label"])) {
                    $name = $option["label"];
                } else if (isset($option[0])) {
                    $name = $option[0];
                }

                $value = "";
                if (array_key_exists("value", $option)) {
                    $value = $option["value"];
                } else if (isset($option[1])) {
                    $value = $option[1];
                } else {
                    $value = $name;
                }

                $normalized[] = array(
                    "name" => (string) $name,
                    "value" => $value,
                    "default" => isset($option["default"]) && $option["default"] ? 1 : 0
                );
            } else {
                $normalized[] = array(
                    "name" => (string) $option,
                    "value" => (string) $option,
                    "default" => 0
                );
            }
        }

        return $normalized;
    }

    public function addField($name, $label, $type = "text", $format = "text", $visible = true, $editable = true, $required = false, $options = null)
    {
        $config = array();
        $args = func_get_args();
        if (isset($args[8]) && is_array($args[8])) {
            $config = $args[8];
        }
        $this->fields[] = $this->normalizeFieldDefinition($name, $label, $type, $format, $visible, $editable, $required, $options, $config);
        return $this;
    }

    public function addFilter($name, $label, $type = "text", $options = null, $operator = self::FILTER_OPERATOR_EQUAL)
    {
        $config = array();
        $args = func_get_args();
        if (isset($args[5]) && is_array($args[5])) {
            $config = $args[5];
        }
        $this->filters[] = $this->normalizeFilterDefinition($name, $label, $type, $options, $operator, $config);
        return $this;
    }

    public function addAction($name, $label, $icon = "", $kind = "standard", $method = "POST", $confirm = false, $scope = "", $target = "")
    {
        $name = trim((string) $name);
        $scope = trim((string) $scope);
        $target = trim((string) $target);
        if ($scope == "") {
            $scope = in_array($name, array(self::ACTION_LIST, self::ACTION_INSERT, self::ACTION_PRINT))
                ? self::ACTION_SCOPE_GLOBAL
                : self::ACTION_SCOPE_ROW;
        }
        if ($target == "") {
            if ($name == self::ACTION_PRINT_ELEMENT) {
                $target = self::ACTION_TARGET_ELEMENT;
            } else {
                $target = $scope == self::ACTION_SCOPE_GLOBAL
                    ? self::ACTION_TARGET_COLLECTION
                    : self::ACTION_TARGET_ROW;
            }
        }

        $this->actions[] = array(
            "name" => $name,
            "label" => trim((string) $label),
            "icon" => trim((string) $icon),
            "kind" => trim((string) $kind),
            "method" => strtoupper(trim((string) $method)),
            "confirm" => $confirm ? 1 : 0,
            "scope" => $scope,
            "target" => $target
        );
        return $this;
    }

    public function addStandardActions($includePrint = true)
    {
        $this->addAction(self::ACTION_LIST, "List", "fa fa-list", "standard", "GET", false, self::ACTION_SCOPE_GLOBAL, self::ACTION_TARGET_COLLECTION);
        $this->addAction(self::ACTION_INSERT, "Add", "fa fa-plus", "standard", "POST", false, self::ACTION_SCOPE_GLOBAL, self::ACTION_TARGET_COLLECTION);
        $this->addAction(self::ACTION_DETAIL, "Detail", "fa fa-eye", "standard", "GET", false, self::ACTION_SCOPE_ROW, self::ACTION_TARGET_ROW);
        $this->addAction(self::ACTION_UPDATE, "Update", "fa fa-edit", "standard", "POST", false, self::ACTION_SCOPE_ROW, self::ACTION_TARGET_ROW);
        $this->addAction(self::ACTION_DELETE, "Delete", "fa fa-trash", "standard", "POST", true, self::ACTION_SCOPE_ROW, self::ACTION_TARGET_ROW);
        if ($includePrint) {
            $this->addAction(self::ACTION_PRINT, "Print All", "fa fa-print", "standard", "GET", false, self::ACTION_SCOPE_GLOBAL, self::ACTION_TARGET_COLLECTION);
            $this->addAction(self::ACTION_PRINT_ROW, "Print", "fa fa-print", "standard", "GET", false, self::ACTION_SCOPE_ROW, self::ACTION_TARGET_ROW);
        }
        return $this;
    }

    protected function adaptRows($rows)
    {
        if ($this->adapter == null || !method_exists($this->adapter, "adapt")) {
            return array();
        }

        $result = array();
        foreach ($rows as $row) {
            $result[] = $this->adapter->adapt($row);
        }
        return $result;
    }

    protected function isMultipleChoiceType($type)
    {
        return in_array(trim((string) $type), array(
            self::FIELD_TYPE_MULTIPLE_SELECT,
            self::FIELD_TYPE_MULTIPLE_SELECT2,
            self::FIELD_TYPE_MULTIPLE_CHECKBOX,
            self::FIELD_TYPE_FILE_MULTIPLE_IMAGE,
            self::FIELD_TYPE_FILE_MULTIPLE_CAMERA,
            self::FIELD_TYPE_FILE_MULTIPLE_COMPRESS,
            self::FIELD_TYPE_FILE_MULTIPLE_VIDEO,
            self::FIELD_TYPE_FILE_MULTIPLE_AUDIO,
            self::FIELD_TYPE_FILE_MULTIPLE_ARCHIVE,
            self::FIELD_TYPE_FILE_MULTIPLE_CODE,
            self::FIELD_TYPE_FILE_MULTIPLE_DOCUMENT,
            self::FIELD_TYPE_FILE_MULTIPLE_PDF,
            self::FIELD_TYPE_FILE_MULTIPLE_ALL
        ));
    }

    protected function normalizeMultipleChoiceValue($value)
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

    protected function normalizeChoiceValuesInRow($row)
    {
        if (!is_array($row)) {
            $row = (array) $row;
        }

        foreach ($this->fields as $field) {
            if (!isset($field["name"]) || !isset($field["type"])) {
                continue;
            }
            $name = $field["name"];
            if (!array_key_exists($name, $row) || !$this->isMultipleChoiceType($field["type"])) {
                continue;
            }
            $row[$name] = $this->normalizeMultipleChoiceValue($row[$name]);
        }

        return $row;
    }

    protected function normalizeRows($rows, $mode = "list")
    {
        $transformer = $this->row_transformer;
        if ($mode == "detail" && $this->detail_row_transformer != null && is_callable($this->detail_row_transformer)) {
            $transformer = $this->detail_row_transformer;
        } else if ($mode == "list" && $this->list_row_transformer != null && is_callable($this->list_row_transformer)) {
            $transformer = $this->list_row_transformer;
        }

        if ($transformer != null && is_callable($transformer)) {
            $result = array();
            foreach ($rows as $row) {
                $result[] = $this->normalizeChoiceValuesInRow(call_user_func($transformer, $row));
            }
            return $result;
        }

        $result = array();
        foreach ($rows as $row) {
            $result[] = $this->normalizeChoiceValuesInRow((array) $row);
        }
        return $result;
    }

    public function normalizeRow($row)
    {
        if ($row == null) {
            return null;
        }
        $rows = $this->normalizeRows(array($row), "detail");
        return isset($rows[0]) ? $rows[0] : null;
    }

    public function getScaffold()
    {
        return array(
            "title" => $this->title,
            "description" => $this->description,
            "view_type" => $this->view_type,
            "page" => $this->page,
            "action" => $this->action,
            "service" => $this->service,
            "module" => $this->module,
            "vpath" => $this->vpath,
            "headers" => $this->headers,
            "fields" => $this->fields,
            "filters" => $this->filters,
            "actions" => $this->actions,
            "meta" => $this->meta
        );
    }

    public function getPayload($term = "", $page = 0, $limit = 10)
    {
        $this->dbtable->setMaximum($limit);
        $view = $this->dbtable->view($term, $page);
        $rows = isset($view["data"]) ? $view["data"] : array();
        $currentPage = isset($view["page"]) ? intval($view["page"]) : 0;
        $maxPage = isset($view["max_page"]) ? intval($view["max_page"]) : 1;
        $lastPage = $maxPage > 0 ? $maxPage - 1 : 0;
        if ($lastPage < 0) {
            $lastPage = 0;
        }

        $data = array(
            "scaffold" => $this->getScaffold(),
            "pagination" => array(
                "page" => $currentPage,
                "display_page" => $currentPage + 1,
                "max_page" => $maxPage,
                "last_page" => $lastPage,
                "limit" => $limit,
                "has_first" => $currentPage > 0 ? 1 : 0,
                "has_prev" => $currentPage > 0 ? 1 : 0,
                "has_next" => $currentPage < $lastPage ? 1 : 0,
                "has_last" => $currentPage < $lastPage ? 1 : 0,
                "first_page" => 0,
                "prev_page" => $currentPage > 0 ? $currentPage - 1 : 0,
                "next_page" => $currentPage < $lastPage ? $currentPage + 1 : $lastPage,
                "last_page_request" => "~"
            )
        );

        if ($this->include_raw_data) {
            $data["rows"] = $this->normalizeRows($rows, "list");
        }

        if ($this->include_adapted_data) {
            $data["adapted_rows"] = $this->adaptRows($rows);
        }

        return array(
            "status" => "success",
            "message" => "App service scaffold loaded successfully.",
            "data" => $data
        );
    }

    public function getScaffoldPayload()
    {
        return array(
            "status" => "success",
            "message" => "App service scaffold loaded successfully.",
            "data" => array(
                "scaffold" => $this->getScaffold()
            )
        );
    }

    public function getDetailPayload($row)
    {
        return array(
            "status" => "success",
            "message" => "App service detail loaded successfully.",
            "loaded" => $this->normalizeRow($row)
        );
    }

    public function echoJSON($term = "", $page = 0, $limit = 10)
    {
        if (!headers_sent()) {
            header("Content-Type: application/json; charset=utf-8");
        }
        echo json_encode($this->getPayload($term, $page, $limit), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
