<?php

function smis_upload_response($status, $message = "", $extra = array())
{
	$data = array_merge(array("status" => $status), $extra);
	if ($message !== "") $data["msg"] = $message;
	echo json_encode($data);
}

function smis_upload_ini_bytes($value)
{
	$value = trim((string)$value);
	if ($value === "") return 0;
	$unit = strtolower(substr($value, -1));
	$number = (float)$value;
	if ($unit === "g") $number *= 1024;
	if ($unit === "g" || $unit === "m") $number *= 1024;
	if ($unit === "g" || $unit === "m" || $unit === "k") $number *= 1024;
	return (int)$number;
}

function smis_upload_detect_mime($path)
{
	if (class_exists("finfo")) {
		$finfo = new finfo(FILEINFO_MIME_TYPE);
		$mime = $finfo->file($path);
		if (is_string($mime) && $mime !== "") return strtolower($mime);
	}
	if (function_exists("mime_content_type")) {
		$mime = mime_content_type($path);
		if (is_string($mime) && $mime !== "") return strtolower($mime);
	}
	return "application/octet-stream";
}

function smis_upload_extension_mimes()
{
	return array(
		"png" => array("image/png"),
		"jpg" => array("image/jpeg"),
		"jpeg" => array("image/jpeg"),
		"gif" => array("image/gif"),
		"bmp" => array("image/bmp", "image/x-ms-bmp"),
		"tif" => array("image/tiff"),
		"tiff" => array("image/tiff"),
		"webp" => array("image/webp"),
		"heic" => array("image/heic", "image/heif", "application/octet-stream"),
		"avi" => array("video/x-msvideo", "video/avi"),
		"3gp" => array("video/3gpp", "audio/3gpp"),
		"mkv" => array("video/x-matroska", "application/octet-stream"),
		"mp4" => array("video/mp4"),
		"fla" => array("application/octet-stream"),
		"wmv" => array("video/x-ms-wmv"),
		"mp3" => array("audio/mpeg"),
		"ogg" => array("audio/ogg", "application/ogg"),
		"wav" => array("audio/wav", "audio/x-wav"),
		"mid" => array("audio/midi", "audio/x-midi"),
		"amr" => array("audio/amr", "application/octet-stream"),
		"wma" => array("audio/x-ms-wma"),
		"m4a" => array("audio/mp4", "audio/x-m4a"),
		"m4p" => array("audio/mp4", "application/octet-stream"),
		"zip" => array("application/zip", "application/x-zip-compressed"),
		"rar" => array("application/vnd.rar", "application/x-rar-compressed", "application/octet-stream"),
		"7z" => array("application/x-7z-compressed"),
		"tar" => array("application/x-tar"),
		"gz" => array("application/gzip", "application/x-gzip"),
		"bzip" => array("application/x-bzip"),
		"rtf" => array("application/rtf", "text/rtf"),
		"doc" => array("application/msword", "application/octet-stream"),
		"docx" => array("application/vnd.openxmlformats-officedocument.wordprocessingml.document", "application/zip"),
		"ppt" => array("application/vnd.ms-powerpoint", "application/octet-stream"),
		"pptx" => array("application/vnd.openxmlformats-officedocument.presentationml.presentation", "application/zip"),
		"xls" => array("application/vnd.ms-excel", "application/octet-stream"),
		"xlsx" => array("application/vnd.openxmlformats-officedocument.spreadsheetml.sheet", "application/zip"),
		"txt" => array("text/plain", "application/octet-stream"),
		"csv" => array("text/csv", "text/plain", "application/vnd.ms-excel"),
		"yaml" => array("application/yaml", "text/yaml", "text/plain"),
		"yml" => array("application/yaml", "text/yaml", "text/plain"),
		"md" => array("text/markdown", "text/x-markdown", "text/plain", "application/octet-stream"),
		"markdown" => array("text/markdown", "text/x-markdown", "text/plain", "application/octet-stream"),
		"pdf" => array("application/pdf"),
		"java" => array("text/plain", "text/x-java-source"),
		"html" => array("text/html", "text/plain"),
		"css" => array("text/css", "text/plain"),
		"js" => array("text/javascript", "application/javascript", "text/plain"),
		"c" => array("text/x-c", "text/plain"),
		"cpp" => array("text/x-c++", "text/plain")
	);
}

function smis_upload_image_is_valid($path, $mime)
{
	if (!preg_match('#^image/(?:png|jpeg|gif|bmp|x-ms-bmp|tiff|webp|heic|heif)$#', $mime)) return false;
	if (in_array($mime, array("image/heic", "image/heif"), true)) return true;
	return @getimagesize($path) !== false;
}

function smis_upload_log($original_name, $stored_name, $size, $filetype, $is_secret = 0, $secret_pa = "", $secret_patron = "", $secret_user = "")
{
	global $db, $user;
	if (!isset($db, $user) || !class_exists("DBTable")) return 0;
	$dbtable = new DBTable($db, "smis_adm_upload");
	$dbtable->insert(array(
		"namefile" => $original_name,
		"linkfile" => $stored_name,
		"size" => $size,
		"ip" => $user->get_client_ip(),
		"user" => $user->getName(),
		"filetype" => $filetype,
		"is_secret" => $is_secret ? 1 : 0,
		"secret_page_action" => $secret_pa,
		"secret_patron" => $secret_patron,
		"secret_user" => $secret_user
	));
	return (int)$dbtable->get_inserted_id();
}

if (isset($_POST['multisite']) && $_POST['multisite'] !== "") define("MULTISITE", $_POST['multisite']);

require_once 'smis-base/php/smis-include-ui.php';
require_once 'smis-base/php/smis-include-system.php';
require_once 'smis-base/functions/smis-libs-function-essential.php';

if (!defined('SMIS_SERVER') && file_exists("smis-config.php")) {
	require_once "smis-config.php";
}

if (session_status() !== PHP_SESSION_ACTIVE) {
	$prevPrefix = getSessionPrefix();
	if ($prevPrefix !== "") {
		session_name($prevPrefix);
	}
	start_session_safe();
}

global $wpdb, $db, $authorize, $installed;
if (!isset($wpdb) || $wpdb == null) {
	$dbMode = defined('SMIS_PHP_MODE') ? SMIS_PHP_MODE : null;
	$dbPort = defined('SMIS_PORT') ? (int)SMIS_PORT : 3306;
	$dbconnector = new DBConnector(SMIS_SERVER, SMIS_DATABASE, SMIS_USERNAME, SMIS_PASSWORD, $dbMode, $dbPort);
	$dbconnector->connect();
	$wpdb = new DBController($dbconnector);
}

require_once 'smis-base/php/smis-function.php';
if (!isset($db) || $db == null) {
	require_once 'smis-base/php/smis-init-variable.php';
}

$isInstalled = (isset($installed) && $installed === true) ? true : is_system_installed();
if (!$isInstalled) {
	smis_upload_response("error", "System Not Installed");
	return;
}

$isAuthorized = (isset($authorize) && $authorize === true) ? true : is_authorize(is_realtime());
if (!$isAuthorized) {
	smis_upload_response("error", "You Are Not Authorized");
	return;
}

$request_token = isset($_POST['smis_upload_token']) ? (string)$_POST['smis_upload_token'] : "";
$session_token = issetSession('smis-upload-token') ? (string)getSession('smis-upload-token') : "";
if ($request_token === "" || $session_token === "" || !hash_equals($session_token, $request_token)) {
	smis_upload_response("error", "Upload token is invalid. Please reopen the uploader.");
	return;
}

$filetype = isset($_POST['filetype']) ? strtolower(trim((string)$_POST['filetype'])) : "";
$secret_rules_map = isset($_SESSION['smis-upload-rules']) && is_array($_SESSION['smis-upload-rules']) ? $_SESSION['smis-upload-rules'] : array();
$token_secret_spec = (isset($secret_rules_map[$request_token]) && is_array($secret_rules_map[$request_token]))
	? $secret_rules_map[$request_token]
	: null;
$is_secret = ($token_secret_spec !== null && !empty($token_secret_spec['is_secret'])) || ($filetype === "secret");
$secret_spec = array("is_secret" => false, "pa" => "", "patron" => "", "user" => "");
if ($is_secret) {
	if ($token_secret_spec !== null && !empty($token_secret_spec['is_secret'])) {
		$secret_spec = $token_secret_spec;
	} else {
		$raw_rule = isset($_POST['secret_rule']) ? trim((string)$_POST['secret_rule']) : "";
		$parsed_secret = function_exists("smis_secret_parse_type")
			? smis_secret_parse_type($raw_rule !== "" ? $raw_rule : "file-secret")
			: null;
		if ($parsed_secret === null && $raw_rule !== "" && function_exists("smis_secret_parse_type")) {
			$parsed_secret = smis_secret_parse_type("file-secret-" . ltrim($raw_rule, "-"));
		}
		if ($parsed_secret !== null) {
			$secret_spec = $parsed_secret;
		} else {
			$secret_spec = array("is_secret" => true, "pa" => "", "patron" => "", "user" => "");
		}
	}
	$secret_folder_status = smis_secret_folder_status(true);
	if (!$secret_folder_status["ok"]) {
		smis_upload_response("error", $secret_folder_status["error"]);
		return;
	}
	$validation_filetype = "all";
} else {
	$validation_filetype = $filetype;
}

$mime_map = smis_upload_extension_mimes();
$allowed_by_type = array(
	"image" => array("png", "jpg", "gif", "bmp", "tif", "tiff", "jpeg", "heic", "webp"),
	"camera" => array("png", "jpg", "jpeg", "webp"),
	"compress" => array("png", "jpg", "gif", "jpeg"),
	"video" => array("avi", "3gp", "mkv", "mp4", "fla", "wmv"),
	"audio" => array("mp3", "ogg", "wav", "mid", "amr", "wma", "m4a", "m4p"),
	"archive" => array("zip", "rar", "7z", "tar", "gz", "bzip"),
	"document" => array("rtf", "doc", "docx", "ppt", "pptx", "xls", "xlsx", "txt", "pdf", "csv", "yaml", "yml", "md", "markdown"),
	"code" => array("java", "html", "txt", "css", "js", "c", "cpp", "md", "markdown"),
	"pdf" => array("pdf"),
	"all" => array()
);
if (!isset($allowed_by_type[$validation_filetype])) {
	smis_upload_response("error", "Unknown upload file type");
	return;
}
if (!isset($_FILES['upl']) || !is_array($_FILES['upl'])) {
	smis_upload_response("error", "No file was uploaded");
	return;
}

$upload = $_FILES['upl'];
if ((int)$upload['error'] !== UPLOAD_ERR_OK) {
	smis_upload_response("error", "Upload failed with code " . (int)$upload['error']);
	return;
}
if (!is_uploaded_file($upload['tmp_name'])) {
	smis_upload_response("error", "Invalid upload source");
	return;
}

$max_size = smis_upload_ini_bytes(ini_get('upload_max_filesize'));
$post_max = smis_upload_ini_bytes(ini_get('post_max_size'));
if ($max_size <= 0 || ($post_max > 0 && $post_max < $max_size)) $max_size = $post_max;
if ($max_size > 0 && (int)$upload['size'] > $max_size) {
	smis_upload_response("error", "File is larger than the configured upload limit");
	return;
}

$original_name = basename((string)$upload['name']);
$extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
$dangerous = array("php", "php3", "php4", "php5", "php7", "php8", "phtml", "pht", "phar", "cgi", "pl", "py", "sh", "shtml", "htaccess", "exe", "dll", "so", "com", "bat", "cmd", "ps1", "jsp", "asp", "aspx");
$dangerous_all = array_merge($dangerous, array("svg", "svgz", "html", "htm", "xhtml", "js", "mjs"));
$valid_extension = preg_match('/^[a-z0-9]{1,12}$/', $extension) === 1;
$extension_allowed = $validation_filetype === "all"
	? ($valid_extension && !in_array($extension, $dangerous_all, true))
	: in_array($extension, $allowed_by_type[$validation_filetype], true);
if ($extension === "" || in_array($extension, $dangerous, true) || !$extension_allowed) {
	smis_upload_response("error", "File type is not allowed for " . ($is_secret ? "secret" : $validation_filetype));
	return;
}

$mime = smis_upload_detect_mime($upload['tmp_name']);
if (isset($mime_map[$extension]) && !in_array($mime, $mime_map[$extension], true)) {
	smis_upload_response("error", "File content does not match its extension");
	return;
}
if ($validation_filetype !== "all" && !isset($mime_map[$extension])) {
	smis_upload_response("error", "File MIME type is not supported");
	return;
}
if ($validation_filetype === "all" && preg_match('#(?:php|x-httpd|x-executable|x-sharedlib|x-shellscript)#i', $mime)) {
	smis_upload_response("error", "Executable files are not allowed");
	return;
}
if (!$is_secret && in_array($validation_filetype, array("image", "camera", "compress"), true) && !smis_upload_image_is_valid($upload['tmp_name'], $mime)) {
	smis_upload_response("error", "Uploaded file is not a valid raster image");
	return;
}

if ($is_secret) {
	$dir = $secret_folder_status["path"] . DIRECTORY_SEPARATOR;
} else {
	$dir = "smis-upload/";
	if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
		smis_upload_response("error", "Folder smis-upload tidak ada");
		return;
	}
	if (!is_writable($dir)) {
		smis_upload_response("error", "Folder smis-upload tidak writable");
		return;
	}
}

try {
	$random_name = bin2hex(random_bytes(16));
} catch (Exception $e) {
	$random_name = hash("sha256", uniqid("smis-upload", true));
}

if (!$is_secret && $filetype === "compress") {
	if (!function_exists("imagejpeg")) {
		smis_upload_response("error", "GD image support is not available on this server");
		return;
	}
	$stored_name = $random_name . ".jpg";
	$destination = $dir . $stored_name;
	$image = null;
	if ($mime === "image/jpeg" && function_exists("imagecreatefromjpeg")) $image = @imagecreatefromjpeg($upload['tmp_name']);
	else if ($mime === "image/png" && function_exists("imagecreatefrompng")) $image = @imagecreatefrompng($upload['tmp_name']);
	else if ($mime === "image/gif" && function_exists("imagecreatefromgif")) $image = @imagecreatefromgif($upload['tmp_name']);
	if (!$image || !imagejpeg($image, $destination, 60)) {
		if ($image) imagedestroy($image);
		smis_upload_response("error", "Image compression failed");
		return;
	}
	imagedestroy($image);
	$filetype = "image";
} else {
	$stored_name = $random_name . "." . $extension;
	$destination = $dir . $stored_name;
	if (!move_uploaded_file($upload['tmp_name'], $destination)) {
		smis_upload_response("error", "Unable to store uploaded file");
		return;
	}
}

if ($is_secret) {
	$inserted_id = smis_upload_log(
		$original_name,
		$stored_name,
		filesize($destination),
		"secret",
		1,
		$secret_spec["pa"],
		$secret_spec["patron"],
		$secret_spec["user"]
	);
	if ($inserted_id <= 0) {
		@unlink($destination);
		smis_upload_response("error", "Unable to record secret file metadata");
		return;
	}
	if (!isset($_SESSION['smis-recent-secret-ids']) || !is_array($_SESSION['smis-recent-secret-ids'])) {
		$_SESSION['smis-recent-secret-ids'] = array();
	}
	$_SESSION['smis-recent-secret-ids'][] = (int)$inserted_id;
	smis_upload_response("success", "", array(
		"filetype" => "secret",
		"file" => (string)$inserted_id,
		"id" => (int)$inserted_id,
		"filename" => $original_name,
		"mime" => $mime,
		"is_secret" => 1
	));
} else {
	smis_upload_log($original_name, $stored_name, filesize($destination), $filetype);
	smis_upload_response("success", "", array(
		"filetype" => $filetype,
		"file" => $stored_name,
		"filename" => $original_name,
		"mime" => $mime
	));
}
