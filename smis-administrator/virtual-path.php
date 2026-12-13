<?php
global $db;
global $VIRTUAL_PATH;

function write_virtual_path_trace($message, $context = array()) {
    $logDir = "smis-temp";
    $logFile = $logDir . "/directlog.txt";

    if (!is_dir($logDir)) {
        @mkdir($logDir, 0777, true);
    }

    $line = "[" . date("Y-m-d H:i:s") . "] " . $message;
    if (!empty($context)) {
        $encoded = json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($encoded !== false) {
            $line .= " " . $encoded;
        }
    }
    $line .= PHP_EOL;

    @file_put_contents($logFile, $line, FILE_APPEND);
}

function normalize_virtual_path_value($path) {
    $path = trim((string) $path);
    $path = trim($path, "/");

    if ($path !== "") {
        if (preg_match('/\/index\.php$/i', $path)) {
            $path = preg_replace('/\/index\.php$/i', '', $path);
        } elseif (preg_match('/\.php$/i', $path)) {
            $path = preg_replace('/\.php$/i', '', $path);
        }
    }

    return $path;
}

function is_virtual_path_direct_disabled($directory) {
    return $directory != null && isset($directory->is_disable) && intval($directory->is_disable) == 1;
}

$dbtable = new DBTable($db, "smis_adm_directory");
$virtualPath = normalize_virtual_path_value($VIRTUAL_PATH);
$directory = null;

write_virtual_path_trace("virtual-path start", array(
    "request_uri" => isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : "",
    "http_host" => isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : "",
    "raw_virtual_path" => $VIRTUAL_PATH,
    "normalized_virtual_path" => $virtualPath,
));

if ($virtualPath !== "") {
    $directory = $dbtable->select(array("vpath" => $virtualPath));
    if (is_virtual_path_direct_disabled($directory)) {
        write_virtual_path_trace("primary lookup disabled", array(
            "lookup_vpath" => $virtualPath,
            "service" => isset($directory->service) ? $directory->service : "",
        ));
        if (!headers_sent()) {
            header("HTTP/1.1 404 Not Found");
        }
        echo "Direct Service Not Found";
        return;
    }
    write_virtual_path_trace("primary lookup", array(
        "lookup_vpath" => $virtualPath,
        "found" => $directory != null ? 1 : 0,
    ));

    if ($directory == null) {
        $alternatePath = $virtualPath . "/index.php";
        $alternatePath = normalize_virtual_path_value($alternatePath);
        if ($alternatePath !== "" && $alternatePath !== $virtualPath) {
            $directory = $dbtable->select(array("vpath" => $alternatePath));
            if (is_virtual_path_direct_disabled($directory)) {
                write_virtual_path_trace("alternate lookup disabled", array(
                    "lookup_vpath" => $alternatePath,
                    "service" => isset($directory->service) ? $directory->service : "",
                ));
                if (!headers_sent()) {
                    header("HTTP/1.1 404 Not Found");
                }
                echo "Direct Service Not Found";
                return;
            }
            write_virtual_path_trace("alternate lookup", array(
                "lookup_vpath" => $alternatePath,
                "found" => $directory != null ? 1 : 0,
            ));
        }
    }

    if ($directory == null && strpos($virtualPath, "direct/") === 0) {
        $strippedDirect = substr($virtualPath, 7);
        if ($strippedDirect !== "") {
            $directory = $dbtable->select(array("vpath" => $strippedDirect));
            if (is_virtual_path_direct_disabled($directory)) {
                write_virtual_path_trace("stripped direct lookup disabled", array(
                    "lookup_vpath" => $strippedDirect,
                    "service" => isset($directory->service) ? $directory->service : "",
                ));
                if (!headers_sent()) {
                    header("HTTP/1.1 404 Not Found");
                }
                echo "Direct Service Not Found";
                return;
            }
            write_virtual_path_trace("stripped direct lookup", array(
                "lookup_vpath" => $strippedDirect,
                "found" => $directory != null ? 1 : 0,
            ));
        }
    }

    if ($directory == null && strpos($virtualPath, "direct/") !== 0) {
        $prependedDirect = "direct/" . $virtualPath;
        $directory = $dbtable->select(array("vpath" => $prependedDirect));
        if (is_virtual_path_direct_disabled($directory)) {
            write_virtual_path_trace("prepended direct lookup disabled", array(
                "lookup_vpath" => $prependedDirect,
                "service" => isset($directory->service) ? $directory->service : "",
            ));
            if (!headers_sent()) {
                header("HTTP/1.1 404 Not Found");
            }
            echo "Direct Service Not Found";
            return;
        }
        write_virtual_path_trace("prepended direct lookup", array(
            "lookup_vpath" => $prependedDirect,
            "found" => $directory != null ? 1 : 0,
        ));
    }
}

if ($directory == null && $virtualPath === "smis-bind-device" && file_exists("smis-administrator/direct/device_bind.php")) {
    require_once "smis-base/class/DirectAccessManager.php";
    DirectAccessManager::getInstance($db)->addDirectAccessSettings(
        0,
        "smis-administrator/direct/device_bind.php",
        "ubinddevice",
        md5("smis-011"),
        "smis-011",
        "smis-administrator",
        "smis-bind-device",
        0
    );
    $directory = $dbtable->select(array("vpath" => "smis-bind-device"));
}

if ($directory != null) {
    write_virtual_path_trace("virtual-path matched direct", array(
        "service" => isset($directory->service) ? $directory->service : "",
        "password" => isset($directory->password) ? $directory->password : "",
        "autonomous" => isset($directory->autonomous) ? $directory->autonomous : "",
        "provider" => isset($directory->provider) ? $directory->provider : "",
        "module" => isset($directory->module) ? $directory->module : "",
        "vpath" => isset($directory->vpath) ? $directory->vpath : "",
    ));
    $_GET['smis_direct'] = $directory->service;
    $_GET['sdp'] = $directory->password;
    $_GET['sda'] = $directory->autonomous;
    $_GET['smis_direct_id'] = isset($directory->id) ? $directory->id : "";
    require_once "smis-base/php/smis-direct.php";
    return;
}

$htaccess = getSettings($db, "smis-frontpage-htaccess", "");
write_virtual_path_trace("virtual-path fallback htaccess", array(
    "configured_htaccess" => $htaccess,
));
if ($htaccess == "") {
    header("location:" . SMIS_BASE_URL);
} else {
    require_once $htaccess . "/htaccess.php";
}
