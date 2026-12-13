<?php
global $db, $user;
if (!function_exists('smis_secret_fetch_record')) {
	require_once 'smis-base/functions/smis-libs-function-secret.php';
}

$dbtable = new DBTable($db, "smis_adm_upload");

$smis_remove_single = function ($targetInput, $forcedId = null) use ($db, $user, $dbtable) {
	$row = null;
	if ($forcedId !== null) {
		$row = $dbtable->select(array("id" => intval($forcedId)), false, true);
	} else {
		$raw = trim((string)$targetInput);
		if ($raw === "") {
			return array("ok" => false, "msg" => "Invalid filename.");
		}
		if (ctype_digit($raw) && intval($raw) > 0) {
			$row = smis_secret_fetch_record($db, $raw);
		}
		if ($row === null) {
			$safeName = basename($raw);
			$found = $dbtable->select(array("linkfile" => $safeName), false, true);
			if (is_object($found)) {
				$row = $found;
			}
		}
	}

	if (is_object($row) && isset($row->is_secret) && intval($row->is_secret) === 1) {
		$recentSecretIds = isset($_SESSION['smis-recent-secret-ids']) && is_array($_SESSION['smis-recent-secret-ids'])
			? $_SESSION['smis-recent-secret-ids']
			: array();
		$isRecentUploader = in_array((int)$row->id, $recentSecretIds, true);
		if (!$isRecentUploader && !smis_secret_user_has_access($user, $row)) {
			return array("ok" => false, "msg" => "You are not authorized to remove this secret file.");
		}
		$folderStatus = smis_secret_folder_status(true);
		if (!$folderStatus["ok"]) {
			return array("ok" => false, "msg" => $folderStatus["error"]);
		}
		$secretPath = smis_secret_resolve_path($row->linkfile);
		$unlinked = $secretPath !== null ? @unlink($secretPath) : true;
		if ($unlinked) {
			$dbtable->update(array("prop" => "del"), array("id" => $row->id));
			return array("ok" => true, "msg" => "Removing Secret File Success");
		}
		return array("ok" => false, "msg" => "Removing Secret File Failed");
	}

	$filename = is_object($row) && isset($row->linkfile) ? basename((string)$row->linkfile) : basename((string)$targetInput);
	if ($filename === "" || $filename === "." || $filename === "..") {
		return array("ok" => false, "msg" => "Invalid filename.");
	}
	$publicDir = realpath("smis-upload");
	$targetPath = $publicDir !== false ? ($publicDir . DIRECTORY_SEPARATOR . $filename) : ("smis-upload/" . $filename);
	$realTarget = realpath($targetPath);
	$withinPublic = ($publicDir !== false && $realTarget !== false && strpos($realTarget, $publicDir . DIRECTORY_SEPARATOR) === 0);

	$success = ($withinPublic && is_file($realTarget)) ? @unlink($realTarget) : false;
	if ($success || !file_exists($targetPath)) {
		if (is_object($row) && isset($row->id)) {
			$dbtable->update(array("prop" => "del"), array("id" => $row->id));
		}
	}
	return array(
		"ok" => (bool)$success,
		"msg" => $success ? ("Removing File " . $filename . " Success") : ("Removing File " . $filename . " Failed")
	);
};

if (isset($_POST['is_array']) && isset($_POST['filename']) && is_array($_POST['filename'])) {
	foreach ($_POST['filename'] as $item) {
		if (trim((string)$item) === "") {
			continue;
		}
		$smis_remove_single($item);
	}
	return;
}

if (isset($_POST['id'])) {
	$res = $smis_remove_single(null, $_POST['id']);
	echo json_encode(array("status" => $res["ok"] ? "1" : "0", "msg" => $res["msg"]));
	return;
}

if (isset($_POST['filename'])) {
	$res = $smis_remove_single($_POST['filename']);
	echo json_encode(array("status" => $res["ok"] ? "1" : "0", "msg" => $res["msg"]));
	return;
}

echo json_encode(array("status" => "0", "msg" => "No file specified."));
