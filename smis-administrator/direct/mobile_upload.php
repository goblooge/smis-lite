<?php

global $db;
global $user;

function smis_mobile_upload_response($data, $httpStatus = 200)
{
    if (!headers_sent()) {
        header("Content-Type: application/json; charset=utf-8");
        if ($httpStatus != 200) {
            header("HTTP/1.1 " . intval($httpStatus));
        }
    }
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}

function smis_mobile_upload_language($text)
{
    global $db;
    if (isset($db) && function_exists("getLanguage")) {
        return getLanguage($db, $text);
    }
    return $text;
}

function smis_mobile_upload_log($message, $context = null)
{
    global $querylog;
    if (!isset($querylog) || $querylog == null || !is_object($querylog) || !method_exists($querylog, "addMessage")) {
        return;
    }

    if ($context !== null) {
        $message .= " " . json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
    $querylog->addMessage("[MobileUpload] " . $message);
}

function smis_mobile_upload_root_path()
{
    return dirname(dirname(__DIR__));
}

function smis_mobile_upload_directory()
{
    return smis_mobile_upload_root_path() . DIRECTORY_SEPARATOR . "smis-upload" . DIRECTORY_SEPARATOR;
}

function smis_mobile_upload_debug_path($dir)
{
    return array(
        "working_directory" => getcwd(),
        "provider_file" => __FILE__,
        "resolved_root" => smis_mobile_upload_root_path(),
        "upload_directory" => $dir,
        "request_uri" => isset($_SERVER["REQUEST_URI"]) ? $_SERVER["REQUEST_URI"] : ""
    );
}

function smis_mobile_upload_compress_image($source, $destination, $quality)
{
    $info = getimagesize($source);
    if ($info === false || !isset($info["mime"])) {
        return false;
    }

    $image = null;
    if ($info["mime"] == "image/jpeg") {
        $image = imagecreatefromjpeg($source);
    } else if ($info["mime"] == "image/gif") {
        $image = imagecreatefromgif($source);
    } else if ($info["mime"] == "image/png") {
        $image = imagecreatefrompng($source);
    }

    if ($image == null) {
        return false;
    }

    $result = imagejpeg($image, $destination, $quality);
    imagedestroy($image);
    return $result;
}

function smis_mobile_upload_allowed_extensions($filetype)
{
    if ($filetype == "image" || $filetype == "camera" || $filetype == "compress") {
        return array("png", "jpg", "gif", "bmp", "tiff", "jpeg", "svg", "heic", "webp");
    }
    if ($filetype == "video") {
        return array("avi", "3gp", "mkv", "mp4", "fla", "wmv");
    }
    if ($filetype == "audio") {
        return array("mp3", "ogg", "wav", "mid", "amr", "wma", "m4a", "m4p");
    }
    if ($filetype == "archive") {
        return array("zip", "rar", "7z", "tar", "gz", "bzip");
    }
    if ($filetype == "document") {
        return array("rtf", "doc", "docx", "ppt", "pptx", "xls", "xlsx", "txt", "pdf", "csv", "yaml", "yml");
    }
    if ($filetype == "code") {
        return array("java", "php", "html", "txt", "css", "js", "c", "cpp", "py");
    }
    if ($filetype == "pdf") {
        return array("pdf");
    }
    if ($filetype == "all") {
        return null;
    }
    return array();
}

function smis_mobile_upload_file_key()
{
    foreach (array("upl", "file", "upload") as $key) {
        if (isset($_FILES[$key])) {
            return $key;
        }
    }
    return "";
}

function smis_mobile_upload_safe_filename($filename)
{
    $filename = basename((string) $filename);
    $filename = preg_replace("/[^A-Za-z0-9._-]/", "_", $filename);
    return trim($filename, "._") == "" ? "mobile_upload" : $filename;
}

function smis_mobile_upload_insert_log($filename, $storedFile, $size, $filetype)
{
    global $db;
    global $user;

    $username = "";
    if (isset($user) && is_object($user)) {
        if (method_exists($user, "getName")) {
            $username = $user->getName();
        } else if (method_exists($user, "getUsername")) {
            $username = $user->getUsername();
        }
    }

    $ip = function_exists("getClientIP") ? getClientIP() : (isset($_SERVER["REMOTE_ADDR"]) ? $_SERVER["REMOTE_ADDR"] : "");

    $dupload = array(
        "namefile" => substr($filename, 0, 128),
        "linkfile" => $storedFile,
        "size" => $size,
        "ip" => substr($ip, 0, 32),
        "user" => substr($username, 0, 32),
        "filetype" => substr($filetype, 0, 8)
    );

    $dbtable = new DBTable($db, "smis_adm_upload");
    $dbtable->insert($dupload);
}

$filetype = isset($_POST["filetype"]) ? strtolower(trim((string) $_POST["filetype"])) : "all";
$allowed = smis_mobile_upload_allowed_extensions($filetype);
smis_mobile_upload_log("Request received.", array(
    "filetype" => $filetype,
    "file_keys" => array_keys($_FILES)
));
if (is_array($allowed) && count($allowed) == 0) {
    smis_mobile_upload_log("Rejected unknown filetype.", array("filetype" => $filetype));
    smis_mobile_upload_response(array(
        "status" => "error",
        "msg" => "Unknown filetype.",
        "message" => "Unknown filetype."
    ), 400);
    return;
}

$fileKey = smis_mobile_upload_file_key();
if ($fileKey == "") {
    smis_mobile_upload_log("Rejected because multipart file field is missing.");
    smis_mobile_upload_response(array(
        "status" => "error",
        "msg" => "No upload file was provided. Use multipart field upl, file, or upload.",
        "message" => "No upload file was provided. Use multipart field upl, file, or upload."
    ), 400);
    return;
}

$uploaded = $_FILES[$fileKey];
if (!isset($uploaded["error"]) || $uploaded["error"] != 0) {
    smis_mobile_upload_log("Upload reported PHP error.", array(
        "file_key" => $fileKey,
        "error_code" => isset($uploaded["error"]) ? $uploaded["error"] : -1
    ));
    smis_mobile_upload_response(array(
        "status" => "error",
        "msg" => "Upload failed.",
        "message" => "Upload failed.",
        "error_code" => isset($uploaded["error"]) ? $uploaded["error"] : -1
    ), 400);
    return;
}

$originalName = smis_mobile_upload_safe_filename($uploaded["name"]);
$extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
if ($allowed !== null && !in_array($extension, $allowed)) {
    smis_mobile_upload_log("Rejected extension.", array(
        "filename" => $originalName,
        "extension" => $extension,
        "allowed" => $allowed
    ));
    smis_mobile_upload_response(array(
        "status" => "error",
        "msg" => "File Type Should Be " . $filetype . " (" . implode(" , ", $allowed) . ")",
        "message" => "File Type Should Be " . $filetype . " (" . implode(" , ", $allowed) . ")"
    ), 400);
    return;
}

$dir = smis_mobile_upload_directory();
if (!file_exists($dir) && !is_dir($dir)) {
    smis_mobile_upload_log("Creating upload directory.", array("directory" => $dir));
    mkdir($dir, 0777, true);
}
if (!file_exists($dir) || !is_dir($dir)) {
    smis_mobile_upload_log("Upload directory is missing after create attempt.", smis_mobile_upload_debug_path($dir));
    smis_mobile_upload_response(array(
        "status" => "error",
        "msg" => smis_mobile_upload_language("Folder smis-upload does not exist."),
        "message" => smis_mobile_upload_language("Folder smis-upload does not exist."),
        "debug" => smis_mobile_upload_debug_path($dir)
    ), 500);
    return;
}
if (!is_writable($dir)) {
    smis_mobile_upload_log("Upload directory is not writable. Trying chmod.", array("directory" => $dir));
    chmod($dir, 0777);
}
if (!is_writable($dir)) {
    smis_mobile_upload_log("Upload directory is still not writable.", smis_mobile_upload_debug_path($dir));
    smis_mobile_upload_response(array(
        "status" => "error",
        "msg" => smis_mobile_upload_language("Folder smis-upload is not writable."),
        "message" => smis_mobile_upload_language("Folder smis-upload is not writable."),
        "debug" => smis_mobile_upload_debug_path($dir)
    ), 500);
    return;
}

$randomName = md5(date("mdyhisu") . microtime(true) . rand(0, 999999));
$storedFile = $randomName . "_" . $originalName;
$target = $dir . $storedFile;

if ($filetype == "compress") {
    $storedFile = preg_replace("/\\." . preg_quote($extension, "/") . "$/i", ".jpg", $storedFile);
    $target = $dir . $storedFile;
    if (!smis_mobile_upload_compress_image($uploaded["tmp_name"], $target, 60)) {
        smis_mobile_upload_log("Image compression failed.", array(
            "tmp_name" => isset($uploaded["tmp_name"]) ? $uploaded["tmp_name"] : "",
            "target" => $target
        ));
        smis_mobile_upload_response(array(
            "status" => "error",
            "msg" => "Image compression failed.",
            "message" => "Image compression failed."
        ), 500);
        return;
    }
    $responseFiletype = "image";
} else {
    if (!move_uploaded_file($uploaded["tmp_name"], $target)) {
        smis_mobile_upload_log("Cannot move uploaded file.", array(
            "tmp_name" => isset($uploaded["tmp_name"]) ? $uploaded["tmp_name"] : "",
            "target" => $target,
            "is_uploaded_file" => isset($uploaded["tmp_name"]) ? is_uploaded_file($uploaded["tmp_name"]) : false
        ));
        smis_mobile_upload_response(array(
            "status" => "error",
            "msg" => "Cannot move uploaded file.",
            "message" => "Cannot move uploaded file."
        ), 500);
        return;
    }
    $responseFiletype = $filetype;
}

$size = file_exists($target) ? filesize($target) : (isset($uploaded["size"]) ? $uploaded["size"] : 0);
smis_mobile_upload_insert_log($originalName, $storedFile, $size, $responseFiletype);
smis_mobile_upload_log("Upload completed.", array(
    "stored_file" => $storedFile,
    "size" => $size,
    "target_exists" => file_exists($target)
));

$data = array(
    "status" => "success",
    "filetype" => $responseFiletype,
    "file" => $storedFile,
    "filename" => $originalName
);
if (function_exists("get_fileurl")) {
    $data["url"] = get_fileurl($storedFile);
}

smis_mobile_upload_response($data);

?>
