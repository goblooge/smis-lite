<?php
/**
 * this class used to adapt data from database 
 * that wanted to show to user 
 * 
 * @author : Nurul Huda
 * @since : 12 Januari 2014
 * @version : 1.0.0
 * @license : Apache2
 * @copyright : goblooge@gmail.com
 * */
abstract class ArrayAdapter
{
	/* @var int*/
	protected $number;
	/* @var boolean*/
	protected $is_use_remove_zero;
	/* @var Array*/
	protected $array_remove_zero;
	/**@var ResponsePackage */
	protected $response_package;
	/**@var Array */
	protected $multigrup;
	/**@var Array */
	protected static $CUR_MULTI_GROUP;


	public function __construct()
	{
		$this->number				= 0;
		$this->is_use_remove_zero	= false;
		$this->array_remove_zero	= null;
		$this->multigrup			= array();
	}

	public function addMultiGroup($grup, $id, $value)
	{
		$this->multigrup[$grup][$id] = $value;
	}

	public function setMultiGroup($grup, $array)
	{
		$this->multigrup[$grup] = $array;
	}

	public function setResponsePackage(ResponsePackage $rp)
	{
		$this->response_package = $rp;
	}

	/* =========================================
	FORMATTER MAP
	========================================= */

	private static $PREFIX3 = [
		"amp" => "ampmFormat",
		"arr" => "arrayFormat",
		"bac" => "backFormat",
		"bad" => "badgeDispatch",
		"cut" => "cutFormat",
		"dat" => "dateFormat",
		"dig" => "digitFormat",
		"fil" => "fileFormat",
		"flo" => "floatFormat",
		"fro" => "frontFormat",
		"fun" => "functionDispatch",
		"ima" => "imageFormat",
		"jso" => "jsonFormat",
		"mon" => "moneyFormat",
		"mul" => "multiGroupFormat",
		"rou" => "roundFormat",
		"sin" => "singleGroupFormat",
		"slu" => "slugFormat",
		"sub" => "subFormat",
		"tex" => "textFormat",
		"uns" => "unSlugFormat",
		"uni" => "unitFormat"
	];

	private static $EXACT_FORMATTERS = [
		"link"          => "linkFormat",
		"icon-link"     => "iconLinkFormat",
		"phone"         => "phoneFormat",
		"unixtimestamp" => "unixTimestampFormat",
		"microsecond"   => "microsecondFormat",
		"epoch"         => "epochFormat",
		"fix"           => "fixFormat",
		"strtolower"    => "lowerFormat",
		"strtoupper"    => "upperFormat",
		"ucfirst"       => "ucfirstFormat",
		"ucword"        => "ucwordFormat",
		"number"        => "numberFormatHtml",
		"month-id"      => "monthIdFormat",
		"download"      => "downloadFormat",
		"secret"        => "secretFormat"
	];


	/**
	 * @brief Central formatter dispatcher for transforming raw values based on a format tag.
	 *
	 * The formatter works in three stages:
	 *
	 * 1. PIPELINE FORMAT
	 *    If the tag contains the pipe character "|", the tag is split and each
	 *    formatter is executed sequentially. The output of the previous formatter
	 *    becomes the input of the next one.
	 *
	 *      Example:
	 *          digit4|text-right
	 *          money|text-right
	 *
	 * 2. EXACT FORMATTERS
	 *    If the tag exactly matches a key in $EXACT_FORMATTERS, the corresponding
	 *    handler is executed immediately. This is the fastest path and is used for
	 *    frequently used fixed formatters.
	 *
	 * 3. PREFIX FORMATTERS
	 *    If no exact match is found, the first 3 characters of the tag are used
	 *    as a prefix index lookup in $PREFIX3 to support dynamic formatters such as:
	 *
	 *      round-2
	 *      cut5
	 *      frontRp
	 *      backkg
	 *      multigroup-status
	 *
	 * If no formatter matches, the original value is returned unchanged.
	 *
	 * @param string $tag   Formatting instruction tag
	 * @param mixed  $value Raw value to be formatted
	 * @return mixed Formatted value
	 */
	public static function format($tag,$value){
		if($tag==null) return $value;
		if(strpos($tag,"trivial")!==false){
			$tg			= str_replace("trivial_","",$tag);
			$th_tag		= explode("_", $tg);
            $total_data = count($th_tag);
            for($i=0;$i<$total_data-2;$i=$i+2){
                if($value==$th_tag[$i]){
                    return $th_tag[$i+1];
                }
            }
            return $th_tag[$total_data-1];
		}

		if(strpos($tag,"|")!==false) foreach(explode("|",$tag) as $t) $value=self::format(trim($t),$value);
		if(strpos($tag,"|")!==false) return $value;
		if(isset(self::$EXACT_FORMATTERS[$tag])) $h=self::$EXACT_FORMATTERS[$tag];
		if(isset($h) && method_exists(self::class,$h)) return self::$h($value);
		$prefix=substr($tag,0,3);
		if(isset(self::$PREFIX3[$prefix])) $h=self::$PREFIX3[$prefix];
		if(isset($h) && method_exists(self::class,$h)) return self::$h($tag,$value);
		return $value;
	}



	/* ======================================
	EXACT FORMATTER IMPLEMENTATION
	====================================== */
	private static function linkFormat($value)
	{
		if ($value == "") return "";
		return "<a href='$value' target='_blank'>$value</a>";
	}

	private static function iconLinkFormat($value)
	{
		if ($value == "") return "";
		return "<a href='$value' target='_blank'><i class='fa fa-external-link-alt'></i></a>";
	}

	private static function phoneFormat($value)
	{
		return self::formatUSPhoneNumber($value);
	}

	private static function unixTimestampFormat($value)
	{
		return strtotime($value);
	}

	private static function microsecondFormat($value)
	{
		$thetime = strtotime($value);
		$utctime = gmdate("Y-m-d H:i:s", $thetime);
		return strtotime($utctime) . "000";
	}

	private static function epochFormat($value)
	{
		return date("r", intval($value));
	}

	private static function fixFormat($value)
	{
		return $value;
	}

	private static function lowerFormat($value)
	{
		return strtolower($value);
	}

	private static function upperFormat($value)
	{
		return strtoupper($value);
	}

	private static function ucfirstFormat($value)
	{
		return ucfirst($value);
	}

	private static function ucwordFormat($value)
	{
		return ucwords($value);
	}

	private static function numberFormatHtml($value)
	{
		return "<div class='right'>" . number_format(floatval($value), 0, ',', '.') . "</div>";
	}

	private static function monthIdFormat($value)
	{
		loadLibrary("smis-libs-function-time");
		return enid_month($value);
	}

	private static function downloadFormat($value)
	{
		if ($value == "") return "";
		if (is_file_exist($value)) {
			return "<a href='javascript:;' class='btn btn-primary' onclick=\"download_file('" .
				$value .
				"');\"><i class='fa fa-download'></i></a>";
		}
	}

	private static function secretFormat($value)
	{
		$id = trim((string)$value);
		if ($id === "" || !ctype_digit($id) || intval($id) <= 0) return "";
		return "<a href='index.php?fisec=" . intval($id) . "' class='btn btn-primary' title='Download Secret File'><i class='fa fa-download'></i></a>";
	}


	/* ======================================
	PREFIX FORMATTER IMPLEMENTATION
	====================================== */
	private static function roundFormat($tag, $value)
	{
		$grup = str_replace("round-", "", $tag);
		return round($value, intval($grup));
	}

	private static function multiGroupFormat($tag, $value)
	{
		$grup = str_replace("multigroup-", "", $tag);
		return self::getMultiGroup($grup, $value);
	}

	private static function singleGroupFormat($tag, $value)
	{
		$grup = str_replace("singlegroup-", "", $tag);
		return self::getSingleGroup($grup, $value);
	}

	private static function cutFormat($tag, $value)
	{
		$total = intval(str_replace("cut", "", $tag));
		return substr($value, $total);
	}

	private static function subFormat($tag, $value)
	{
		$total = intval(str_replace("sub", "", $tag));
		return substr($value, 0, $total);
	}

	private static function frontFormat($tag, $value)
	{
		$b = str_replace("front", "", $tag);
		return $b . $value;
	}

	private static function backFormat($tag, $value)
	{
		if (strpos($tag, "decimal") !== false) {
			$b = str_replace("back-decimal", "", $tag);
			$value = self::number_format($value, $b);
		} else {
			$b = str_replace("back", "", $tag);
		}
		return $value . $b;
	}

	private static function floatFormat($tag, $value)
	{
		$b = str_replace("float", "", $tag);
		return self::number_format($value, $b);
	}

	private static function unitFormat($tag, $value)
	{
		$unit = str_replace("unit", "", $tag);
		return "<div class='right'>" .
			number_format(floatval($value), 0, ',', '.') .
			" " . $unit .
			"</div>";
	}

	private static function badgeDispatch($tag, $value)
	{
		return self::badgeFormat($tag, $value);
	}

	private static function functionDispatch($tag, $value)
	{
		$fungsi = str_replace("function-", "", $tag);
		return call_user_func($fungsi, $value);
	}



	/**
	 * @brief when enabled the zero value would remove and change to empty string
	 * @param boolean $enabled 
	 * @param array $array, the column that wanted to affect, null will determine as all column
	 * @return  this
	 */
	public function setRemoveZeroEnable($enabled, $array = null)
	{
		$this->is_use_remove_zero	= $enabled;
		$this->array_remove_zero	= $array;
		return $this;
	}

	/**
	 * @brief set the begining number for numbering the data
	 * @param int $number is the start number 
	 * @return  this
	 */
	public function setNumber($number)
	{
		$this->number	= $number;
		return $this;
	}

	/**
	 * @brief process to remove zero value
	 * @param array $gdata 
	 * @return  array that zero value was remove in certain column
	 */
	public function removeZero($gdata)
	{
		$hasil = [];
		foreach ($gdata as $onedata) {
			$one_hasil = [];
			foreach ($onedata as $name => $value) {
				if ($this->array_remove_zero == null || in_array($name, $this->array_remove_zero)) {
					if ($value == "0" || (is_int($value) && $value == 0))
						$one_hasil[$name] = "";
					else
						$one_hasil[$name] = $value;
				} else {
					$one_hasil[$name] = $value;
				}
			}
			$hasil[] = $one_hasil;
		}
		return $hasil;
	}

	/**
	 * @brief the adaptation process
	 * @param array/object $onerow 
	 * @return  array
	 */
	abstract public function adapt($onerow);

	public static function number_format($value)
	{
		$thousand = ".";
		if (defined("SMIS_THOUSAND_SEPARATOR")) {
			$thousand = SMIS_THOUSAND_SEPARATOR;
		}
		$decimal = ",";
		if (defined("SMIS_DECIMAL_SEPARATOR")) {
			$decimal = SMIS_DECIMAL_SEPARATOR;
		}
		$precision = 2;
		if (defined("SMIS_CURRENCY_PRECISION")) {
			$precision = SMIS_CURRENCY_PRECISION;
		}
		if ($value == 0) {
			$pres = intval($precision);
			if ($pres == 0) {
				return "0";
			}
			$numer = "0" . $decimal;
			while ($pres > 0) {
				$numer .= "0";
				$pres--;
			}
			return $numer;
		}
		return number_format(floatval($value), $precision, $decimal, $thousand);
	}

	public static function formatUSPhoneNumber($phone)
	{
		// Remove everything except digits and plus sign
		$clean = preg_replace('/[^0-9+]/', '', $phone);

		// Check for +1 format
		if (substr($clean, 0, 2) === '+1') {
			$digits = substr($clean, 2); // remove +1
			$digits = substr($digits, -10); // keep last 10

			return "+1 (" . substr($digits, 0, 3) . ") " .
				substr($digits, 3, 3) . "-" .
				substr($digits, 6, 4);
		}

		// Otherwise treat as normal U.S. number
		$digits = preg_replace('/[^0-9]/', '', $clean);
		$digits = substr($digits, -10); // only keep last 10

		return "(" . substr($digits, 0, 3) . ") " .
			substr($digits, 3, 3) . "-" .
			substr($digits, 6, 4);
	}

	/**
	 * @brief Money formatter that converts numeric values into currency display
	 *        based on tag modifiers. The tag must start with "money" followed
	 *        by optional formatting options and currency code.
	 *
	 *        Supported modifiers:
	 *        - money                : default currency format with left currency and right value
	 *        - moneyUSD             : use specific currency code
	 *        - money-onlyUSD        : display currency and value inline
	 *        - money-no-currency    : display number only
	 *        - money-zero           : display even if value is zero
	 *        - money-nonzero        : hide value if zero
	 *        - money-non-leading    : format number without leading decimals
	 *
	 *        Currency will fallback to get_currency() when not specified.
	 *
	 * @param string $tag   Formatter tag that defines the money display rule.
	 * @param mixed  $value Numeric value to be formatted.
	 * @return string       HTML formatted currency output or empty string.
	 */
	public static function moneyFormat($tag, $value){
		/* remove money prefix */
		$opt = substr($tag, 5);

		if ($opt === "-no-currency") {
			return self::number_format($value);
		}
		/* detect modifier */
		$mode = "";
		$currency = "";

		if (startsWith($opt, "-only")) {
			$mode = "only";
			$currency = substr($opt, 5);
		} else if (startsWith($opt, "-non-leading")) {
			$mode = "non-leading";
			$currency = substr($opt, 12);
		} else if (startsWith($opt, "-nonzero")) {
			$mode = "nonzero";
			$currency = substr($opt, 8);
		} else if (startsWith($opt, "-zero")) {
			$mode = "zero";
			$currency = substr($opt, 5);
		} else {
			$mode = "normal";
			$currency = $opt;
		}
		$currency = trim($currency);
		if ($currency === "") {
			$currency = get_currency();
		}
		if ($mode !== "zero" && ($value === NULL || $value === "")) {
			return "";
		}
		if ($mode === "nonzero" && $value * 1 == 0) {
			return "";
		}
		$number = ($mode === "non-leading")
			? self::number_format($value, 0)
			: self::number_format($value);
		if ($mode === "only") {
			return $currency . " " . $number;
		}
		return "<div class='left money-currency'>{$currency}</div><div class='right money-value'>{$number}</div>";
	}


	/**
	 * @brief Date formatter that converts MySQL date/time values into
	 *        various display formats based on the formatter tag.
	 *
	 *        The formatter interprets tags that begin with "date" and applies
	 *        additional modifiers to control how the date should be rendered.
	 *        Internally the value is converted into a Unix timestamp using
	 *        strtotime(), then formatted using PHP date() and optional
	 *        localization helpers.
	 *
	 *        Supported tag formats:
	 *
	 *        - date {php_format}
	 *            Default formatter. Converts the date and applies
	 *            id_date_format() for Indonesian style formatting.
	 *
	 *        - date-php {php_format}
	 *            Returns the raw PHP date() formatted output without
	 *            additional localization.
	 *
	 *        - date-mini {php_format}
	 *            Uses id_date_format() with mini format enabled.
	 *
	 *        - date-indonesian {php_format}
	 *            Converts the date using indonesian_date_format().
	 *
	 *        - date-rome {php_format}
	 *            Converts the date using rom_date_format() where the
	 *            month is represented in Roman numerals.
	 *
	 *        Example usage:
	 *
	 *        date Y-m-d
	 *        date-php d/m/Y
	 *        date-mini Y-m-d
	 *        date-indonesian d F Y
	 *        date-rome Y-m-d
	 *
	 *        Invalid or empty dates such as:
	 *        - "0000-00-00"
	 *        - "0000-00-00 00:00:00"
	 *        - "00:00:00"
	 *        - ""
	 *        will return an empty string.
	 *
	 * @param string $tag
	 *        Formatter tag that determines the output format and modifier.
	 *
	 * @param string $value
	 *        Input date value, typically a MySQL DATE or DATETIME string.
	 *
	 * @return string
	 *        Formatted date string according to the specified formatter rule,
	 *        or an empty string if the input value is invalid.
	 */
	public static function dateFormat($tag, $value){
		/* invalid date guard */
		if (
			$value == "" ||
			$value == "0000-00-00" ||
			$value == "0000-00-00 00:00:00" ||
			$value == "00:00:00"
		) {
			return "";
		}

		loadLibrary("smis-libs-function-time");
		$phpdate = strtotime($value);
		/* remove prefix 'date' */
		$opt = substr($tag, 4);
		$mode = "default";
		$form = "";
		if (startsWith($opt, "-php")) {
			$mode = "php";
			$form = trim(substr($opt, 4));
		}else if (startsWith($opt, "-mini")) {
			$mode = "mini";
			$form = trim(substr($opt, 5));
		}else if (startsWith($opt, "-indonesian")) {
			$mode = "indonesian";
			$form = trim(substr($opt, 10));
		}else if (startsWith($opt, "-rome")) {
			$mode = "rome";
			$form = trim(substr($opt, 5));
		}else {
			$form = trim($opt);
		}
		$mysqldate = date($form, $phpdate);
		switch ($mode) {
			case "php":return $mysqldate;
			case "mini":return id_date_format($mysqldate, true);
			case "indonesian":return indonesian_date_format($mysqldate);
			case "rome": return rom_date_format($mysqldate);
			default: return id_date_format($mysqldate);
		}
	}

	public static function arrayFormat($tag, $value){
		if (strpos($tag, "array-money") !== false) {
			$currency	 = str_replace("array-money", "", $tag);
			$number		 = 0;
			$result		 = "";
			foreach ($value as $k => $v) {
				$result .= "<div class='strip " . ($number == 0 ? 'strip-odd' : 'strip-even') . " '>" . $k . " : " . $currency . " " . number_format(floatval($v), 2, ',', '.') . "</div>";
				$number++;
				$number	 = $number % 2;
			}
			return "<div class='strip-list'>" . $result . "</div>";
		} else if ($tag == "array") {
			$val		 = $value;
			if ($val == null || $val == "" || !is_array($val)) return "";
			$result		 = "";
			$number		 = 0;
			foreach ($val as $k => $v) {
				if (is_array($v)) {
					$v	 = json_encode($v);
				}
				$result	.= "<div class='strip " . ($number == 0 ? 'strip-odd' : 'strip-even') . "'><font class='array-name'>" . $k . "</font> : <font class='array-value'>" . $v . "</font></div>";
				$number++;
				$number	 = $number % 2;
			}
			return "<div class='strip-list'>" . $result . "</div>";
		} else if ($tag == "array-bold") {
			$val		 = $value;
			if ($val == null || $val == "" || !is_array($val)) return "";
			$result		 = "";
			$number		 = 0;
			foreach ($val as $k => $v) {
				if (is_array($v)) {
					$v	 = json_encode($v);
				}
				$result	.= "<div class='strip " . ($number == 0 ? 'strip-odd' : 'strip-even') . " '><strong>" . $k . "</strong> : " . $v . "</div>";
				$number++;
				$number	 = $number % 2;
			}
			return "<div class='strip-list'>" . $result . "</div>";
		} else if ($tag == "array-bold-trim") {
			$val		 = $value;
			if ($val == null || $val == "" || !is_array($val)) return "";
			$result		 = "";
			$number		 = 0;
			foreach ($val as $k => $v) {
				if (is_array($v)) {
					$v	 = json_encode($v);
				}
				$result	.= "<div class='strip " . ($number == 0 ? 'strip-odd' : 'strip-even') . " '><strong class='array-bold-trim'>" . $k . "</strong> : " . $v . "</div>";
				$number++;
				$number	 = $number % 2;
			}
			return "<div class='strip-list'>" . $result . "</div>";
		} else if ($tag == "array-val") {
			$val		 = $value;
			if ($val == null || $val == "" || !is_array($val)) return "";
			$result		 = "";
			$number		 = 0;
			foreach ($val as $k => $v) {
				if (is_array($v)) {
					$v	 = json_encode($v);
				}
				$result	.= "<div class='strip " . ($number == 0 ? 'strip-odd' : 'strip-even') . " '>" . $v . "</div>";
				$number++;
				$number	 = $number % 2;
			}
			return "<div class='strip-list'>" . $result . "</div>";
		}
	}

	public static function ampmFormat($tag, $value){
		$hour = intval($value);
		$ampm = ($hour < 12) ? "AM" : "PM";
		if ($hour > 12) {
			$hour -= 12;
		}
		return sprintf("%02d %s", $hour, $ampm);
	}

	public static function slugFormat($tag, $value){
		return strtolower(str_replace(["-", " "], "_", $value));
	}

	public static function unSlugFormat($tag, $value){
		switch ($tag) {
			case "unslug": return strtoupper(str_replace("_", " ", $value));
			case "unslug-ucword": return ucwords(str_replace("_", " ", $value));
			case "unslug-clean": $str = str_replace(["-", "_"], " ", $value);return ucwords($str);
		}
		return $value;
	}

	public static function textFormat($tag, $value){
		if ($tag == "text-pre") return "<pre>".$value."</pre>";
		if (strpos($tag,"text-") === 0) { $cls = substr($tag,5); return "<div class='".$cls."'>".$value."</div>"; }
		return $value;
	}

	public static function jsonFormat($tag, $value){
		$val = json_decode($value, true);
		if (!is_array($val)) return "";
		if (count($val)==0) return "";
		switch ($tag) {
			case "json":
			case "json-val":
				$result = "";
				$odd = true;
				foreach ($val as $k => $v) {
					if (is_array($v)) $v = json_encode($v);
					$class = $odd ? "strip-odd" : "strip-even";
					$content = ($tag === "json") ? $k . " : " . $v : $v;
					$result .= "<div class='strip ".$class."'>".$content."</div>";
					$odd = !$odd;
				}
				return "<div class='strip-list'>".$result."</div>";
			case "json-comma":
				return implode(", ", $val);
		}
		return "";
	}

	public static function digitFormat($tag, $value){
		$value = trim($value);
		if (!is_numeric($value)) return $value;
		if (strncmp($tag, "digit-only", 10) === 0) {
			$num = substr($tag, 10);
			return sprintf("%0".$num."d", $value);
		}
		if (strncmp($tag, "digit", 5) === 0) {
			$num = substr($tag, 5);
			$val = sprintf("%0".$num."d", $value);
			return "<div class='left'>".$val."</div>";
		}
		return $value;
	}

	public static function imageFormat($tag, $value){
		if ($value == "") return;
		$tag = str_replace("image-", "", $tag);
		$src = get_fileurl($value);
		if (strpos($tag, "single-class-noclick-") === 0) { $class = substr($tag, 21); return "<img class='".$class."' src='".$src."'>"; }
		if (strpos($tag, "single-style-") === 0) { $style = substr($tag, 13); return "<img style='".$style."' class='smis_img_style' src='".$src."' onclick=\"showImage('".$src."')\">"; }
		if (strpos($tag, "single-class-") === 0) { $class = substr($tag, 13); return "<img class='".$class."' src='".$src."' onclick=\"showImage('".$src."')\">"; }
		if (strpos($tag, "single-url-") === 0) { $class = substr($tag, 11); $src = $value; return "<img class='".$class."' src='".$src."' onclick=\"showImage('".$src."')\">"; }
	}

	public static function fileFormat($tag, $value){
		if ($value == "" || (!is_file_exist($value) && $tag != "files-image-show")) return "";
		$tag = str_replace(["file-","files-"], "", $tag);
		if (strpos($tag,"audio-play") === 0) { $src = get_fileurl($value); if (!$src) return ""; return '<audio src="'.$src.'" type="audio/ogg" controls></audio>'; }
		if (strpos($tag,"video-play") === 0) { $src = get_fileurl($value); return "<video src='".$src."' controls style='max-width:100px;'></video>"; }
		if (strpos($tag,"image-show") === 0) { $src = get_fileurl($value); return "<kbd><a href='#' onclick=\"showImage('".$src."')\">Image #1</a></kbd>"; }
		if (strpos($tag,"image-show") !== false && substr($tag,0,1)=="s") {
			$json = json_decode($value);
			if (!is_array($json) && !is_object($json)) return "";
			$image = ""; $num = 1; $total = count($json);
			foreach ($json as $one) { $src = get_fileurl($one); $image .= "<kbd><a href='#' onclick=\"showImage('".$src."')\">File_#".$num."</a></kbd>".($num<$total?"<br/>":""); $num++; }
			return $image;
		}
		if ($tag == "name-upload") { loadLibrary("smis-libs-function-string"); return file_name_upload($value); }
		if ($tag == "name-link") { loadLibrary("smis-libs-function-string"); $name = file_name_upload($value); return "<a href='smis-upload/".$value."' target='_blank'>".$name."</a>"; }
		return "";
	}

	public static function badgeFormat($tag, $value){
		$list = json_decode($value);
		$result = "";
		foreach ($list as $v) {
			$result .= " <font class='badge badge-inverse'>" . $v . "</font>";
		}
		return $result;
	}

	public static function getMultiGroup($grup, $value){
		$grup = trim($grup);
		if (is_string($value)) $value = trim($value);
		if (is_string($value)) $json = json_decode($value, true);
		if (!is_string($value)) $json = $value;
		if (!is_array($json)) $json = (strpos($value,",")!==false) ? explode(",",$value) : array($value);
		$resg = array();
		foreach ($json as $l)
			if (isset(self::$CUR_MULTI_GROUP[$grup][$l]))
				$resg[] = self::$CUR_MULTI_GROUP[$grup][$l];
		return implode(", ", $resg);
	}

	public static function  getSingleGroup($grup, $value){
		$value = trim($value);
		$grup = trim($grup);
		return self::$CUR_MULTI_GROUP[$grup][$value];
	}

	public function compare($original, $eddited, $showall = true){
		$ori = json_decode($original, true);
		$edt = json_decode($eddited, true);
		if (!is_array($edt)) return "";
		$rsl = array();
		foreach ($edt as $k => $v)
			if (!isset($ori[$k]) || $v != $ori[$k])
				$rsl[$k] = array("original" => $ori[$k] ?? "", "update" => "<font class='diff'>".$v."</font>");
			else if ($showall)
				$rsl[$k] = array("original" => $ori[$k], "update" => $v);
		return $rsl;
	}
	/**
	 * @brief a process to convert data raw from the database
	 *          to the data that ready for viewing in user
	 * @param array $data is the 2 dimesional array of raw data from database
	 * @return  array $result is the 2 dimensional array of formatted data
	 */
	public function getContent($data)
	{
		self::$CUR_MULTI_GROUP = $this->multigrup;
		$content		= array();
		foreach ($data as $d) {
			$adapt		= $this->adapt($d);
			if ($adapt != null) {
				$content[]	= $adapt;
			}
		}
		if ($this->is_use_remove_zero) {
			$content	= $this->removeZero($content);
		}
		return $content;
	}

	public function setThisMultiGroup()
	{
		self::$CUR_MULTI_GROUP = $this->multigrup;
	}
}
