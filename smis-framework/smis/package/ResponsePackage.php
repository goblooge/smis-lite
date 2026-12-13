<?php

class ResponsePackage
{
	private $alert;
	private $content;
	private $status;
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
	private $smis_invoker;

	/**@var  ResponsePackage*/
	private static $instance;

	public static $TIPE_DANGER			= "alert-danger";
	public static $TIPE_SUCCESS			= "alert-success";
	public static $TIPE_WARNING			= "alert-warning";
	public static $TIPE_INFO			= "alert-info";

	public static $STATUS_UNAHTORIZED	= "unauthorized";
	public static $STATUS_LOGOUT		= "logout";
	public static $STATUS_NOT_INSTALLED	= "no-install";
	public static $STATUS_NO_COMMAND	= "no-command";
	public static $STATUS_FAIL			= "fail";
	public static $STATUS_OK			= "ok";

	public static $WARNING_NORMAL_MODEL	= "normal_model";
	public static $WARNING_HALF_MODEL   = "half_model";
	public static $WARNING_HEIGHT_MODEL = "height_model";
	public static $WARNING_FULL_MODEL	= "full_model";
	public static $WARNING_SCREEN_MODEL	= "screen_model";

	public static $LINK_TYPE_HREF		= "href";
	public static $LINK_TYPE_FORM		= "form";
	public static $LINK_TYPE_POST		= "post";
	public static $LINK_TYPE_TAB		= "newtab";
	public static $LINK_TYPE_WINDOW		= "newwindow";

	/**
	 * @brief get instantiation of ResponsePackage
	 * @return ResponsePackage
	 */
	public static function getInstance()
	{
		if (self::$instance == null) {
			self::$instance = new ResponsePackage();
		}
		return self::$instance;
	}

	public function __construct()
	{
		$this->alert	= array("status" => "n");
		$this->content	= "";
		$this->status	= "ok";
		$this->warning	= array("show" => "n", "button" => array());
		$this->splash	= array("show" => "n");
		$this->email	= array("show" => "n");
		$this->download	= array("show" => "n");
		$this->go_link  = array("show" => "n");
		$this->reload   = "0";
		$this->reload_timeout   = 0;
		$this->reload_element = null;

		$this->element  = array();
		$this->append_element = array();
		$this->hide_show_element = array();
		$this->trigger_change = array();
		$this->trigger_click = array();
		$this->smis_invoker = array();
		self::$instance = $this;
	}

	/**
	 * Mendaftarkan pemanggilan fungsi JavaScript di browser secara dinamis
	 * saat AJAX response diterima dan diproses oleh getContent() di smis-base.js.
	 *
	 * Mendukung path hierarkis/dot-notation (misal: "myfunc.trufunct", "app.ui.refreshTable")
	 * yang akan dieksekusi via SmisInvoker() di client-side.
	 *
	 * @param string $name  Path nama fungsi JavaScript (misal: "myfunc.trufunct")
	 * @param mixed  $value Parameter yang diteruskan ke fungsi (array/object/string/number)
	 * @return $this
	 */
	public function addSmisInvoker($name, $value)
	{
		$this->smis_invoker[] = array("name" => $name, "value" => $value);
		return $this;
	}

	public function getMail()
	{
		return $this->email;
	}

	public function addTriggerChange($element, $delay = 1000)
	{
		$this->trigger_change[]		= array("elm" => $element, "delay" => $delay);
		return $this;
	}

	public function addTriggerClick($element, $delay = 1000)
	{
		$this->trigger_click[]		= array("elm" => $element, "delay" => $delay);
		return $this;
	}

	public function setWarning($show, $title, $content, $size = "normal_model", $is_hide_close = false)
	{
		if ($show) {
			$show = "y";
		} else {
			$show = "n";
		}
		$this->warning["show"]			= $show;
		$this->warning['title']			= $title;
		$this->warning['content']		= $content;
		$this->warning['size']	    	= $size;
		$this->warning['is_hide_close']	= $is_hide_close;
		return $this;
	}

	public function setReload($reload, $timeout = 0, $element = null)
	{
		$this->reload = $reload ? "1" : "0";
		$this->reload_timeout = $timeout;
		$this->reload_element = $element;
	}

	public function addWarningButton($b)
	{
		if (!is_array($this->warning['button'])) {
			$this->warning['button'] = array();
		};
		$this->warning['button'][] = $b;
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

	public function setEmail($show, $content, $from, $to, $credential, $subject = "", $editable = false, $autosend = 0)
	{
		if ($show) {
			$show = "y";
		} else {
			$show = "n";
		}
		$this->email["show"]		 = $show;
		$this->email['to']		 = $to;
		$this->email['from']		 = $from;
		$this->email['credential'] = $credential;
		$this->email['content']	 = $content;
		$this->email['editable']	 = $editable ? 1 : 0;
		$this->email['subject']	 = $subject;
		$this->email['autosend']	 = $autosend;
		return $this;
	}

	public function setMail($array)
	{
		$this->email         = $array;
		$this->email["show"] = "y";
	}

	public function setDownload($show, $path)
	{
		if ($show) {
			$show = "y";
		} else {
			$show = "n";
		}
		$this->download["show"]		  = $show;
		$this->download['path']		  = $path;
		return $this;
	}

	/**set link to travers on system
	 * @brief add link to travers after post done
	 * @param $show is boolean to show or did not
	 * @param $path is the url
	 * @param $data is the array data that want to added
	 * @param $link_type is type of the link handle there 3 model
	 * 			$LINK_TYPE_HREF -> it will used location.href to go to the link. this is default
	 * 			$LINK_TYPE_FORM -> it will fake form submit to handle 
	 * 			$LINK_TYPE_POST -> it will use ajax form
	 * @param $newtabwin_paramter, this is for only $LINK_TYPE_WINDOW or $LINK_TYPE_TAB ex. 'toolbar=no,scrollbars=yes,resizable=no,top=100,left=100,width=300,height=500'
	 */
	public function setLink($show, $path, $data, $link_type = "href", $newtabwin_paramter = "")
	{
		if ($show) {
			$show = "y";
		} else {
			$show = "n";
		}
		$this->go_link["show"]		  = $show;
		$this->go_link['path']		  = $path;
		$this->go_link['data']        = $data;
		$this->go_link['type']        = $link_type;
		$this->go_link['parameters']  = $newtabwin_paramter;
		return $this;
	}

	public function setSplash($show, $title, $content)
	{
		if ($show) {
			$show = "y";
		} else {
			$show = "n";
		}
		$this->splash["show"]		= $show;
		$this->splash['title']		= $title;
		$this->splash['content']	= $content;
		return $this;
	}

	public function setAlertContent($title, $content, $type = "alert-info")
	{
		global $db;
		$this->alert['title']	= getLanguage($db, $title);
		$this->alert['content']	= getLanguage($db, $content);
		$this->alert['color']	= $type;
		return $this;
	}

	public function setAlert($visible, $title, $content, $type = "alert-info")
	{
		$this->setAlertVisible($visible);
		$this->setAlertContent($title, $content, $type);
		return $this;
	}

	public function setAlertVisible($visible)
	{
		if ($visible) {
			$this->alert['status'] = "y";
		} else {
			$this->alert['status'] = "n";
		}
		return $this;
	}

	public function updateElementHTML($element, $value, $html)
	{
		$this->element[] = array(
			"elm"  => $element,
			"val"  => $value,
			"html" => $html
		);
		return $this;
	}

	public function appendElementHTML($element, $html)
	{
		$this->append_element[] = array(
			"elm"  => $element,
			"html" => $html
		);
		return $this;
	}

	public function setStatus($status)
	{
		$this->status = $status;
		return $this;
	}

	public function setContent($content)
	{
		$this->content = $content;
		return $this;
	}

	public function getContent()
	{
		return $this->content;
	}

	public function getJSON()
	{
		return json_encode($this->getPackage());
	}

	public function echoJSON()
	{
		echo json_encode($this->getPackage());
	}

	public function getPackage()
	{
		global $querylog;
		global $db;
		$btn = $this->warning['button'];
		$html = "";
		if (!empty($btn)) {
			foreach ($btn as $x) {
				if (is_string($x)) {
					$html .= " " . $x;
				} else {
					$html .= " " . $x->getHtml();
				}
			}
		}
		$this->warning['button'] = $html;

		$data			  			= array();
		$data['content']  			= $this->content;
		$data['status']	  			= $this->status;
		$data['alert']	  			= $this->alert;
		$data['warning']  			= $this->warning;
		$data['email'] 	  			= $this->email;
		$data['download'] 			= $this->download;
		$data['link']     			= $this->go_link;
		$data['reload']   			= $this->reload;
		$data['reload_timeout']   	= $this->reload_timeout;
		$data['reload_element']   	= $this->reload_element;
		$data['element']  			= $this->element;
		$data['append']  			= $this->append_element;
		$data['show_hide']  		= $this->hide_show_element;
		$data['tchange']  			= $this->trigger_change;
		$data['tclick']  			= $this->trigger_click;
		$data['smis_invoker']  		= $this->smis_invoker;

		if (function_exists("getSettings")) {
			$data['curver']  			= getSettings($db, "smis-cache-version", -1);
		} else {
			$data['curver']  			= -1;
		}

		if ($querylog != null) {
			$data['log']  				= $querylog->getClientLog();
		}
		return $data;
	}
}
