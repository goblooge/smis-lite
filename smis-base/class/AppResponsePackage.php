<?php

/**
 * AppResponsePackage is a mobile/native counterpart of ResponsePackage.
 *
 * It standardizes API responses for AppServiceResponder and other mobile-facing
 * services. Besides carrying content/data, it can also describe follow-up UI
 * instructions such as close page, reload list, open detail, go back, or clear
 * form after a successful task.
 */
class AppResponsePackage
{
    private $status;
    private $message;
    private $content;
    private $alert;
    private $warning;
    private $splash;
    private $email;
    private $download;
    private $go_link;
    private $reload;
    private $reload_timeout;
    private $reload_element;
    private $element;
    private $append_element;
    private $hide_show_element;
    private $trigger_change;
    private $trigger_click;
    private $instruction;
    private $meta;
    private $root_data;

    public static $STATUS_OK = "ok";
    public static $STATUS_FAIL = "fail";
    public static $STATUS_UNAUTHORIZED = "unauthorized";
    public static $STATUS_FORBIDDEN = "forbidden";
    public static $STATUS_NOT_FOUND = "not-found";

    public static $ALERT_SUCCESS = "success";
    public static $ALERT_INFO = "info";
    public static $ALERT_WARNING = "warning";
    public static $ALERT_DANGER = "danger";
    public static $ALERT_INVERSE = "inverse";

    public static $WARNING_NORMAL_MODEL = "normal_model";
    public static $WARNING_HALF_MODEL = "half_model";
    public static $WARNING_HEIGHT_MODEL = "height_model";
    public static $WARNING_FULL_MODEL = "full_model";
    public static $WARNING_SCREEN_MODEL = "screen_model";

    public static $LINK_TYPE_HREF = "href";
    public static $LINK_TYPE_FORM = "form";
    public static $LINK_TYPE_POST = "post";
    public static $LINK_TYPE_TAB = "newtab";
    public static $LINK_TYPE_WINDOW = "newwindow";

    public function __construct()
    {
        $this->status = self::$STATUS_OK;
        $this->message = "";
        $this->content = array();
        $this->alert = array(
            "status" => "n",
            "title" => "",
            "content" => "",
            "color" => self::$ALERT_INFO
        );
        $this->warning = array(
            "show" => "n",
            "title" => "",
            "content" => "",
            "size" => self::$WARNING_NORMAL_MODEL,
            "is_hide_close" => false,
            "button" => array()
        );
        $this->splash = array("show" => "n", "title" => "", "content" => "");
        $this->email = array("show" => "n");
        $this->download = array("show" => "n");
        $this->go_link = array("show" => "n");
        $this->reload = "0";
        $this->reload_timeout = 0;
        $this->reload_element = null;
        $this->element = array();
        $this->append_element = array();
        $this->hide_show_element = array();
        $this->trigger_change = array();
        $this->trigger_click = array();
        $this->instruction = array(
            "close" => 0,
            "refresh" => 0,
            "reload_list" => 0,
            "reload_detail" => 0,
            "go_back" => 0,
            "reset_form" => 0,
            "dismiss_loading" => 1,
            "open" => array(
                "mode" => "",
                "id" => "",
                "service" => "",
                "params" => array()
            )
        );
        $this->meta = array();
        $this->root_data = array();
    }

    public function setStatus($status)
    {
        $this->status = trim((string) $status);
        return $this;
    }

    public function setMessage($message)
    {
        $this->message = trim((string) $message);
        return $this;
    }

    public function setContent($content)
    {
        $this->content = $content;
        return $this;
    }

    public function setAlert($show, $title, $content, $color = "info")
    {
        $this->alert = array(
            "status" => $show ? "y" : "n",
            "title" => (string) $title,
            "content" => (string) $content,
            "color" => (string) $color
        );
        return $this;
    }

    public function setAlertVisible($show)
    {
        $this->alert["status"] = $show ? "y" : "n";
        return $this;
    }

    public function setAlertContent($title, $content, $color = "info")
    {
        $this->alert["title"] = (string) $title;
        $this->alert["content"] = (string) $content;
        $this->alert["color"] = (string) $color;
        return $this;
    }

    public function setWarning($show, $title, $content, $size = "normal_model", $is_hide_close = false)
    {
        $this->warning["show"] = $show ? "y" : "n";
        $this->warning["title"] = (string) $title;
        $this->warning["content"] = (string) $content;
        $this->warning["size"] = (string) $size;
        $this->warning["is_hide_close"] = $is_hide_close ? true : false;
        return $this;
    }

    public function addWarningButton($button)
    {
        $this->warning["button"][] = $button;
        return $this;
    }

    public function setSplash($show, $title, $content)
    {
        $this->splash["show"] = $show ? "y" : "n";
        $this->splash["title"] = (string) $title;
        $this->splash["content"] = (string) $content;
        return $this;
    }

    public function setEmail($show, $content, $from, $to, $credential, $subject = "", $editable = false, $autosend = 0, $attachment = null, $cc = null, $bcc = null)
    {
        $this->email = array(
            "show" => $show ? "y" : "n",
            "content" => $content,
            "from" => $from,
            "to" => $to,
            "credential" => $credential,
            "subject" => $subject,
            "editable" => $editable ? 1 : 0,
            "autosend" => intval($autosend),
            "attachment" => $attachment,
            "cc" => $cc,
            "bcc" => $bcc
        );
        return $this;
    }

    public function setMail($array)
    {
        $this->email = is_array($array) ? $array : array();
        $this->email["show"] = "y";
        return $this;
    }

    public function setDownload($show, $path)
    {
        $this->download["show"] = $show ? "y" : "n";
        $this->download["path"] = $path;
        return $this;
    }

    public function setLink($show, $path, $data = array(), $link_type = "href", $parameters = "")
    {
        $this->go_link["show"] = $show ? "y" : "n";
        $this->go_link["path"] = $path;
        $this->go_link["data"] = $data;
        $this->go_link["type"] = $link_type;
        $this->go_link["parameters"] = $parameters;
        return $this;
    }

    public function setReload($reload, $timeout = 0, $element = null)
    {
        $this->reload = $reload ? "1" : "0";
        $this->reload_timeout = intval($timeout);
        $this->reload_element = $element;
        return $this;
    }

    public function updateElementHTML($element, $value, $html)
    {
        $this->element[] = array(
            "elm" => $element,
            "val" => $value,
            "html" => $html
        );
        return $this;
    }

    public function appendElementHTML($element, $html)
    {
        $this->append_element[] = array(
            "elm" => $element,
            "html" => $html
        );
        return $this;
    }

    public function addShowHideElement($element, $hide = false)
    {
        $this->hide_show_element[] = array(
            "elm" => $element,
            "hs" => $hide ? 0 : 1
        );
        return $this;
    }

    public function addTriggerChange($element, $delay = 1000)
    {
        $this->trigger_change[] = array(
            "elm" => $element,
            "delay" => intval($delay)
        );
        return $this;
    }

    public function addTriggerClick($element, $delay = 1000)
    {
        $this->trigger_click[] = array(
            "elm" => $element,
            "delay" => intval($delay)
        );
        return $this;
    }

    public function addMeta($name, $value)
    {
        $this->meta[$name] = $value;
        return $this;
    }

    public function addRootData($name, $value)
    {
        $name = trim((string) $name);
        if ($name != "") {
            $this->root_data[$name] = $value;
        }
        return $this;
    }

    public function setRootData($data)
    {
        $this->root_data = is_array($data) ? $data : array();
        return $this;
    }

    public function setClose($close = true)
    {
        $this->instruction["close"] = $close ? 1 : 0;
        return $this;
    }

    public function setRefresh($refresh = true)
    {
        $this->instruction["refresh"] = $refresh ? 1 : 0;
        return $this;
    }

    public function setReloadList($reload = true)
    {
        $this->instruction["reload_list"] = $reload ? 1 : 0;
        return $this;
    }

    public function setReloadDetail($reload = true)
    {
        $this->instruction["reload_detail"] = $reload ? 1 : 0;
        return $this;
    }

    public function setGoBack($goBack = true)
    {
        $this->instruction["go_back"] = $goBack ? 1 : 0;
        return $this;
    }

    public function setResetForm($reset = true)
    {
        $this->instruction["reset_form"] = $reset ? 1 : 0;
        return $this;
    }

    public function setDismissLoading($dismiss = true)
    {
        $this->instruction["dismiss_loading"] = $dismiss ? 1 : 0;
        return $this;
    }

    public function setOpen($mode, $id = "", $service = "", $params = array())
    {
        $this->instruction["open"] = array(
            "mode" => trim((string) $mode),
            "id" => (string) $id,
            "service" => trim((string) $service),
            "params" => is_array($params) ? $params : array()
        );
        return $this;
    }

    public function setOpenDetail($id, $service = "", $params = array())
    {
        return $this->setOpen("detail", $id, $service, $params);
    }

    public function setOpenList($service = "", $params = array())
    {
        return $this->setOpen("list", "", $service, $params);
    }

    public function getPackage()
    {
        global $querylog;
        global $db;

        $data = array(
            "status" => $this->status,
            "message" => $this->message,
            "content" => $this->content,
            "alert" => $this->alert,
            "warning" => $this->normalizeWarningButtons(),
            "splash" => $this->splash,
            "email" => $this->email,
            "download" => $this->download,
            "link" => $this->go_link,
            "reload" => $this->reload,
            "reload_timeout" => $this->reload_timeout,
            "reload_element" => $this->reload_element,
            "element" => $this->element,
            "append" => $this->append_element,
            "show_hide" => $this->hide_show_element,
            "tchange" => $this->trigger_change,
            "tclick" => $this->trigger_click,
            "instruction" => $this->instruction,
            "meta" => $this->meta
        );

        if (function_exists("getSettings")) {
            $data["curver"] = getSettings($db, "smis-cache-version", -1);
        } else {
            $data["curver"] = -1;
        }

        if ($querylog != null) {
            $data["log"] = $querylog->getClientLog();
        }

        if (!empty($this->root_data)) {
            foreach ($this->root_data as $key => $value) {
                $data[$key] = $value;
            }
        }

        return $data;
    }

    protected function normalizeWarningButtons()
    {
        $warning = $this->warning;
        $btn = isset($warning["button"]) ? $warning["button"] : array();
        $html = "";
        if (!empty($btn)) {
            foreach ($btn as $x) {
                if (is_string($x)) {
                    $html .= " " . $x;
                } else if (is_object($x) && method_exists($x, "getHtml")) {
                    $html .= " " . $x->getHtml();
                }
            }
        }
        $warning["button"] = $html;
        return $warning;
    }

    public function getJSON()
    {
        return json_encode($this->getPackage(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function echoJSON()
    {
        if (!headers_sent()) {
            header("Content-Type: application/json; charset=utf-8");
        }
        echo $this->getJSON();
    }
}
