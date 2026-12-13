<?php

/**
 * Normalize a comma-separated list of identifiers (usernames or patrons).
 *
 * @param string|array $raw
 * @return array
 */
function smis_secret_normalize_list($raw)
{
	if (is_array($raw)) {
		$items = $raw;
	} else {
		$items = explode(",", (string)$raw);
	}
	$result = array();
	foreach ($items as $item) {
		$clean = trim((string)$item);
		if ($clean !== "" && !in_array($clean, $result, true)) {
			$result[] = $clean;
		}
	}
	return $result;
}

/**
 * Normalize a comma-separated list of page|action access pairs.
 *
 * @param string|array $raw
 * @return array
 */
function smis_secret_normalize_pa($raw)
{
	$items = smis_secret_normalize_list($raw);
	$result = array();
	foreach ($items as $item) {
		$parts = explode("|", $item, 2);
		if (count($parts) !== 2) {
			continue;
		}
		$page = trim($parts[0]);
		$action = trim($parts[1]);
		if ($page === "" || $action === "") {
			continue;
		}
		$pair = $page . "|" . $action;
		if (!in_array($pair, $result, true)) {
			$result[] = $pair;
		}
	}
	return $result;
}

/**
 * Parse ComponentFactory type specifications for secret uploads.
 * Supports arbitrary order and subsets of pa:, patron:, and user:, e.g.:
 * - file-secret
 * - file-secret-pa:boba|selling,boba|setting
 * - file-secret-patron:manager-it,manager-product-user:usernamea,usernameb
 *
 * @param string $type
 * @return array|null
 */
function smis_secret_parse_type($type)
{
	$type = trim((string)$type);
	if ($type !== "file-secret" && strpos($type, "file-secret-") !== 0) {
		return null;
	}

	$spec = array(
		"is_secret" => true,
		"pa" => "",
		"patron" => "",
		"user" => ""
	);

	$rest = ltrim(substr($type, strlen("file-secret")), "-");
	if ($rest === "" || $rest === "single") {
		return $spec;
	}
	if (strpos($rest, "single-") === 0) {
		$rest = substr($rest, strlen("single-"));
	}

	$pa = array();
	$patron = array();
	$users = array();
	$segments = preg_split('/-(?=(?:pa|patron|user):)/', $rest, -1, PREG_SPLIT_NO_EMPTY);
	if (is_array($segments)) {
		foreach ($segments as $segment) {
			if (strpos($segment, "pa:") === 0) {
				$pa = array_merge($pa, smis_secret_normalize_pa(substr($segment, 3)));
			} else if (strpos($segment, "patron:") === 0) {
				$patron = array_merge($patron, smis_secret_normalize_list(substr($segment, 7)));
			} else if (strpos($segment, "user:") === 0) {
				$users = array_merge($users, smis_secret_normalize_list(substr($segment, 5)));
			}
		}
	}

	$spec["pa"] = implode(",", array_values(array_unique($pa)));
	$spec["patron"] = implode(",", array_values(array_unique($patron)));
	$spec["user"] = implode(",", array_values(array_unique($users)));
	return $spec;
}

/**
 * Validate the configured SMIS_SECRET_FOLDER path without ever falling back to smis-upload/.
 *
 * @param bool $requireWritable
 * @return array
 */
function smis_secret_folder_status($requireWritable = true)
{
	if (!defined("SMIS_SECRET_FOLDER") || trim((string)SMIS_SECRET_FOLDER) === "") {
		return array(
			"ok" => false,
			"path" => "",
			"error" => "SMIS_SECRET_FOLDER is not configured in smis-config.php."
		);
	}

	$configured = trim((string)SMIS_SECRET_FOLDER);
	if (!is_dir($configured)) {
		return array(
			"ok" => false,
			"path" => $configured,
			"error" => "Secret upload folder does not exist or is not accessible."
		);
	}

	$real = realpath($configured);
	$webRoot = realpath(getcwd());
	$publicUpload = realpath("smis-upload");
	if ($real === false || ($webRoot !== false && $real === $webRoot) || ($publicUpload !== false && ($real === $publicUpload || strpos($real, $publicUpload . DIRECTORY_SEPARATOR) === 0))) {
		return array(
			"ok" => false,
			"path" => "",
			"error" => "SMIS_SECRET_FOLDER must point outside the web root and public upload directory."
		);
	}

	if ($requireWritable && !is_writable($real)) {
		return array(
			"ok" => false,
			"path" => $real,
			"error" => "Secret upload folder is not writable."
		);
	}
	if (!$requireWritable && !is_readable($real)) {
		return array(
			"ok" => false,
			"path" => $real,
			"error" => "Secret upload folder is not readable."
		);
	}

	return array(
		"ok" => true,
		"path" => $real,
		"error" => ""
	);
}

/**
 * Resolve a stored secret filename inside SMIS_SECRET_FOLDER safely.
 *
 * @param string $storedName
 * @return string|null
 */
function smis_secret_resolve_path($storedName)
{
	$status = smis_secret_folder_status(false);
	if (!$status["ok"]) {
		return null;
	}

	$base = basename((string)$storedName);
	if ($base === "" || $base === "." || $base === "..") {
		return null;
	}

	$candidate = $status["path"] . DIRECTORY_SEPARATOR . $base;
	$realFile = realpath($candidate);
	if ($realFile === false || !is_file($realFile)) {
		return null;
	}
	if (strpos($realFile, $status["path"] . DIRECTORY_SEPARATOR) !== 0) {
		return null;
	}
	return $realFile;
}

/**
 * Fetch an active secret upload record by primary key ID.
 *
 * @param Database $db
 * @param mixed $id
 * @return object|null
 */
function smis_secret_fetch_record($db, $id)
{
	if (!isset($db) || !class_exists("DBTable")) {
		return null;
	}
	$rawId = trim((string)$id);
	if ($rawId === "" || !ctype_digit($rawId) || intval($rawId) <= 0) {
		return null;
	}
	$dbtable = new DBTable($db, "smis_adm_upload");
	$row = $dbtable->select(array("id" => intval($rawId), "is_secret" => 1), false, true);
	return is_object($row) ? $row : null;
}

/**
 * Fetch an active upload record by its stored filename (linkfile).
 *
 * @param Database $db
 * @param string $linkfile
 * @return object|null
 */
function smis_secret_fetch_record_by_link($db, $linkfile)
{
	if (!isset($db) || !class_exists("DBTable")) {
		return null;
	}
	$base = basename((string)$linkfile);
	if ($base === "" || $base === "." || $base === "..") {
		return null;
	}
	$dbtable = new DBTable($db, "smis_adm_upload");
	$row = $dbtable->select(array("linkfile" => $base), false, true);
	return is_object($row) ? $row : null;
}

/**
 * Evaluate whether a user is authorized to access a secret upload record.
 * Evaluation uses OR semantics:
 *   administrator OR matching username OR matching patron OR matching page|action permission.
 *
 * @param User|null $user
 * @param object|array|null $record
 * @return bool
 */
function smis_secret_user_has_access($user, $record)
{
	if (!is_object($user) || $record == null) {
		return false;
	}
	if (!method_exists($user, "getID") || trim((string)$user->getID()) === "") {
		return false;
	}
	if (method_exists($user, "isAdministrator") && $user->isAdministrator()) {
		return true;
	}

	$secretUsers = is_array($record)
		? (isset($record["secret_user"]) ? $record["secret_user"] : "")
		: (isset($record->secret_user) ? $record->secret_user : "");
	$secretPatrons = is_array($record)
		? (isset($record["secret_patron"]) ? $record["secret_patron"] : "")
		: (isset($record->secret_patron) ? $record->secret_patron : "");
	$secretPA = is_array($record)
		? (isset($record["secret_page_action"]) ? $record["secret_page_action"] : "")
		: (isset($record->secret_page_action) ? $record->secret_page_action : "");

	$allowedUsers = smis_secret_normalize_list($secretUsers);
	$username = method_exists($user, "getUsername") ? trim((string)$user->getUsername()) : "";
	if ($username !== "" && in_array($username, $allowedUsers, true)) {
		return true;
	}

	$allowedPatrons = smis_secret_normalize_list($secretPatrons);
	$patron = method_exists($user, "getPatron") ? trim((string)$user->getPatron()) : "";
	if ($patron !== "" && in_array($patron, $allowedPatrons, true)) {
		return true;
	}

	$allowedPA = smis_secret_normalize_pa($secretPA);
	if (method_exists($user, "isAuthorize")) {
		foreach ($allowedPA as $pair) {
			$parts = explode("|", $pair, 2);
			if (count($parts) === 2 && $user->isAuthorize($parts[0], $parts[1])) {
				return true;
			}
		}
	}

	return false;
}

/**
 * Render an English HTML error response for rejected secret file requests.
 *
 * @param string $title
 * @param string $message
 * @param int $statusCode
 * @return void
 */
function smis_secret_render_error_page($title, $message, $statusCode = 403)
{
	while (ob_get_level() > 0) {
		@ob_end_clean();
	}
	http_response_code((int)$statusCode);
	header("Content-Type: text/html; charset=UTF-8");
	header("Cache-Control: private, no-store, no-cache, must-revalidate");
	header("X-Content-Type-Options: nosniff");

	$safeTitle = htmlspecialchars((string)$title, ENT_QUOTES, "UTF-8");
	$safeMessage = htmlspecialchars((string)$message, ENT_QUOTES, "UTF-8");
	$safeCode = (int)$statusCode;

	echo "<!DOCTYPE html>
<html lang=\"en\">
<head>
<meta charset=\"utf-8\">
<meta name=\"viewport\" content=\"width=device-width, initial-scale=1\">
<title>{$safeTitle}</title>
<style>
body{margin:0;padding:24px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;background:#f5f6f8;color:#1f2937;display:flex;align-items:center;justify-content:center;min-height:calc(100vh - 48px);}
.card{max-width:480px;width:100%;background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:28px;box-shadow:0 8px 24px rgba(0,0,0,0.06);}
.badge{display:inline-block;padding:4px 10px;border-radius:999px;background:#fee2e2;color:#991b1b;font-size:12px;font-weight:600;margin-bottom:12px;}
h1{margin:0 0 10px;font-size:20px;line-height:1.3;}
p{margin:0 0 20px;color:#4b5563;font-size:14px;line-height:1.6;}
.btn{display:inline-block;padding:8px 16px;border-radius:6px;background:#1f2937;color:#fff;text-decoration:none;font-size:13px;font-weight:500;}
</style>
</head>
<body>
<div class=\"card\">
<div class=\"badge\">HTTP {$safeCode}</div>
<h1>{$safeTitle}</h1>
<p>{$safeMessage}</p>
<a class=\"btn\" href=\"javascript:history.back()\">Go Back</a>
</div>
</body>
</html>";
}
