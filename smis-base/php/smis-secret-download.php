<?php
/**
 * Secret file download endpoint (index.php?fisec=<id>).
 * Checks authentication and secret access rules only at click/request time.
 */

$authorizedUser = (isset($user) && is_object($user)) ? $user : null;
require_once "smis-base/php/smis-function.php";
require_once "smis-base/php/smis-init-variable.php";
require_once "smis-base/php/smis-php-ini.php";
require_once "smis-base/functions/smis-libs-function-secret.php";

global $db, $user, $authorize;
if ((!is_object($user) || trim((string)$user->getID()) === "") && $authorizedUser !== null && trim((string)$authorizedUser->getID()) !== "") {
	$user = $authorizedUser;
}

if (!isset($authorize) || !$authorize || !is_object($user) || trim((string)$user->getID()) === "") {
	smis_secret_render_error_page(
		"Access Denied",
		"You are not authorized to access this secret file. Please sign in with an authorized account.",
		403
	);
	return;
}

$rawId = isset($_GET["fisec"]) ? trim((string)$_GET["fisec"]) : "";
if ($rawId === "" || !ctype_digit($rawId) || intval($rawId) <= 0) {
	smis_secret_render_error_page(
		"Invalid Request",
		"The requested secret file identifier is invalid.",
		400
	);
	return;
}

$record = smis_secret_fetch_record($db, $rawId);
if ($record === null) {
	smis_secret_render_error_page(
		"File Not Found",
		"The secret file record was not found or has already been removed.",
		404
	);
	return;
}

if (!smis_secret_user_has_access($user, $record)) {
	smis_secret_render_error_page(
		"Access Denied",
		"You do not have permission to access this secret file.",
		403
	);
	return;
}

$folderStatus = smis_secret_folder_status(false);
if (!$folderStatus["ok"]) {
	smis_secret_render_error_page(
		"Secret Storage Unavailable",
		$folderStatus["error"],
		500
	);
	return;
}

$filePath = smis_secret_resolve_path($record->linkfile);
if ($filePath === null) {
	smis_secret_render_error_page(
		"File Not Found",
		"The secret file could not be found in secret storage.",
		404
	);
	return;
}

$downloadName = isset($record->namefile) && trim((string)$record->namefile) !== ""
	? basename(str_replace(array("\r", "\n", "\"", "\\"), "_", (string)$record->namefile))
	: basename($record->linkfile);
if ($downloadName === "" || $downloadName === "." || $downloadName === "..") {
	$downloadName = basename($record->linkfile);
}

while (ob_get_level() > 0) {
	@ob_end_clean();
}

header("Pragma: no-cache");
header("Expires: 0");
header("Cache-Control: private, no-store, no-cache, must-revalidate");
header("X-Content-Type-Options: nosniff");
header("Content-Type: application/octet-stream");
header('Content-Disposition: attachment; filename="' . $downloadName . '"');
header("Content-Transfer-Encoding: binary");
header("Content-Length: " . filesize($filePath));
header("Connection: close");
readfile($filePath);
exit();
