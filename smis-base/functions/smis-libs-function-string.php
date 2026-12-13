<?php 

function endsWith($haystack, $needle){
	$length = strlen($needle);
	if ($length == 0) {
		return true;
	}
	return (substr($haystack, -$length) === $needle);
}

function startsWith($haystack, $needle){
	return $needle === "" || strpos($haystack, $needle) === 0;
}


function decodeUntilArray($json){
	$decode=json_decode($json,true);
	if($decode==null) return $json;
	if(is_string($decode)) return decodeUntilArray($decode);
	if(is_array($decode)) return json_encode($decode,JSON_PRETTY_PRINT);
}

/*UPLOAD FUNCTION*/

function is_file_image($filename){
	if(endsWith($filename, ".jpg")) return true;
	if(endsWith($filename, ".png")) return true;
	if(endsWith($filename, ".bmp")) return true;
	if(endsWith($filename, ".jpeg")) return true;
	if(endsWith($filename, ".gif")) return true;
	return false;
}

function file_name_upload($name){
	return substr($name, 33,strlen($name)-33);
}

function get_file_link($filename){
	$thename=file_name_upload($filename);
	return "<a href='#' onclick=\"download_file('".$filename."')\">".$thename."</a>";
}

function get_file_link_dv($filename){
	$thename=file_name_upload($filename);
	return "<a href='#' onclick=\"download_file_dv(this)\" data-dv=\"".$filename."\" >".$thename."</a>";
}

function get_base_url(){
	if(!defined("SMIS_BASE_URL") ){
		define("SMIS_BASE_URL","");
	}
	return SMIS_BASE_URL;
}

function get_fileurl($filename){
	if(strpos($filename,"http")!==false || file_exists($filename)){
		return $filename;
	}
	if(file_exists("smis-upload/".$filename)){
		return get_base_url()."smis-upload/".rawurlencode($filename);
	}else if(file_exists("smis-temp/".$filename)){
		return get_base_url()."smis-temp/".rawurlencode($filename);
	}else{
		return "";
	}
}

function get_imageurl($filename){
    if($filename!="" && is_file_exist($filename)){
        return get_base_url()."smis-upload/".rawurlencode($filename);
    }
    return get_base_url()."smis-framework/smis/image/upload-image.png";
}

function get_location($filename){
	return "smis-upload/".$filename;
}

function get_full_location($filename){
	return getcwd().'//smis-upload/'.$filename;
}

function is_file_exist($filename){
    return file_exists("smis-upload/".$filename) || file_exists("smis-temp/".$filename) || file_exists($filename);
}

function get_file_path($filename){
	if(file_exists("smis-upload/".$filename)){
		return "smis-upload/".$filename;
	}else if(file_exists("smis-temp/".$filename)){
		return "smis-temp/".$filename;
	}else if(file_exists($filename)){
		return  $filename;
	}
	return null;
}

function get_file_base64($filename){
	$path = 'smis-upload/'.$filename;
	$type = pathinfo($path, PATHINFO_EXTENSION);
	$data = file_get_contents($path);
	$base64 = 'data:image/' . $type . ';base64,' . base64_encode($data);
	return $base64;
}

function getFileNameList($json){
	$files=json_decode($json,true);
	$file=array();
	if($files!=null){
		$number=1;
		foreach($files as $f){
			$file[]=get_file_link($f);//"<a href='#' onclick=\"download_file('".$f."')\">".file_name_upload($f)."</a>";
		}
	}
	return $file;
}

function upload_filesize($path)
{
	if(empty($path) || !file_exists($path)){
		return "0 B";
	}
	$size = @filesize($path);
	if($size === false || $size <= 0){
		return "0 B";
	}
	$units = array( 'B', 'KB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB');
	$power = floor(log($size, 1024));
	return number_format($size / pow(1024, $power), 2, '.', ',') . ' ' . $units[$power];
}

function array_sort($array, $on, $order=SORT_ASC){

	$new_array = array();
	$sortable_array = array();

	if (is_array($array) && count($array) > 0) {
		foreach ($array as $k => $v) {
			if (is_array($v)) {
				foreach ($v as $k2 => $v2) {
					if ($k2 == $on) {
						$sortable_array[$k] = $v2;
					}
				}
			} else {
				$sortable_array[$k] = $v;
			}
		}

		switch ($order) {
			case SORT_ASC:
				asort($sortable_array);
				break;
			case SORT_DESC:
				arsort($sortable_array);
				break;
		}

		foreach ($sortable_array as $k => $v) {
			$new_array[$k] = $array[$k];
		}
	}

	return $new_array;
}

function array_delete($array, $element) {
	if (!is_array($array)) return array();
	if (!is_array($element)) $element = array($element);
	return array_diff($array, $element);
}

function generateRandomString($length = 10) {
	$characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
	$randomString = '';
	for ($i = 0; $i < $length; $i++) {
		$randomString .= $characters[rand(0, strlen($characters) - 1)];
	}
	return $randomString;
}

/**
 * @brief cleaning all special character
 * @param String $string 
 * @return  cleaned string
 */
function str_clean($string) {
   $string = str_replace(' ', '_', $string); // Replaces all spaces with hyphens.
   return preg_replace('/[^A-Za-z0-9\-]/', '', $string); // Removes special chars.
}

/**
 * this function used to explode 
 * a set of string base of it's space or 
 * white space, the combine if less than max
 * if more then max it will be new set of array.
 * 
 * @param $string is the string that need to explode
 * @param $max is the maximum letter in one single array
 */
function explodeLessThan($string,$max){
	$words		= explode(" ",$string);
	$cword 		= "";
	$lcword 	= 0;
	$rninlai 	= array();
	foreach($words as $word){
		$curlen=strlen($word)+1;
		if($lcword+$curlen>$max){
			$rninlai[] = $cword;
			$lcword = 0;
			$cword  = "";      
		}
		$cword.=$word." ";
		$lcword+=$curlen;
	}
	if($lcword>0){
		$rninlai[] = $cword;
	}
	return $rninlai;
}

/**
 * Recursively strip dangerous XSS patterns, HTML script tags, event handlers, and javascript URIs.
 *
 * @param mixed $value String or nested array to sanitize
 * @return mixed Sanitized string or array
 */
function smis_strip_xss($value) {
    if (is_array($value)) {
        foreach ($value as $k => $v) {
            $value[$k] = smis_strip_xss($v);
        }
        return $value;
    }
    if (!is_string($value)) {
        return $value;
    }
    $block = '~<(script|style|iframe|object|embed|applet)[^>]*>.*?</\1>~is';
    $pattern = '~<(/*\s*)(script|iframe|object|embed|applet|meta|link|base|style|svg|math|form)[^>]*>~is';
    $encoded = '~&(?:lt|#60|#x3c);(/*\s*)(script|iframe|object|embed|applet|meta|link|base|style|svg|math|form)[^&]*&(?:gt|#62|#x3e);~is';
    $js_proto = '~(javascript|vbscript|data):[^\'"\s]*~is';
    $on_events = '~\s(on[a-z]+)\s*=\s*(["\'][^"\']*["\']|[^\s>]+)~is';
    do {
        $before = $value;
        $value = preg_replace($block, '', $value);
        $value = preg_replace($pattern, '', $value);
        $value = preg_replace($encoded, '', $value);
        $value = preg_replace($js_proto, '', $value);
        $value = preg_replace($on_events, '', $value);
    } while ($before !== $value);
    return $value;
}

/**
 * Validate password strength against OWASP/NIST standards:
 * At least 8 characters, with uppercase, lowercase, numbers, and symbols.
 *
 * @param string $password
 * @return bool
 */
function smis_is_strong_password($password) {
    if (!is_string($password) || strlen($password) < 8) return false;
    if (!preg_match('/[A-Z]/', $password)) return false;
    if (!preg_match('/[a-z]/', $password)) return false;
    if (!preg_match('/[0-9]/', $password)) return false;
    if (!preg_match('/[^A-Za-z0-9]/', $password)) return false;
    return true;
}

