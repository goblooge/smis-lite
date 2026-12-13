<?php
/**
 * Lightweight no-database playground for testing SMIS client tools.
 *
 * This page intentionally avoids the login/frontpage/database flow. It is
 * useful when SMIS_NODB is enabled and the developer only wants to verify
 * assets, helper functions, and small browser-side tools.
 */
global $db;
if(!function_exists('getSettings')){
	require_once 'smis-base/functions/smis-libs-function-base.php';
}

$baseUrl = defined('SMIS_BASE_URL') ? SMIS_BASE_URL : "";
$title = getSettings($db, "smis_autonomous_name", "SMIS No DB");
$timezone = getSettings($db, "smis_autonomous_timezone", "Asia/Jakarta");
$language = getSettings($db, "smis-language", "en");
$cacheVersion = getSettings($db, "smis-cache-version", "");
if($cacheVersion=="-1"){
	$cacheVersion = date("Ymdhisu");
}
setSession('smis-cache-version', $cacheVersion=="" ? "" : "?no-cache=".$cacheVersion);
?>
<!doctype html>
<html>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?php echo htmlspecialchars($title); ?> Headless</title>
	<?php
		echo addJS("framework/jquery/jquery-2.1.1.min.js");
		echo addJS("framework/bootstrap/js/bootstrap.min.js");
		echo addJS("framework/bootstrap/js/bootbox.min.js");
		echo addJS("base/js/smis-base-ui.js");
		echo addJS("base/js/smis-base-format.js");
		echo addJS("base/js/smis-base-money.js");
		echo addJS("base/js/smis-base-clipboard.js");
		echo addJS("base/js/smis-base-smodal.js");
		echo addJS("base/js/smis-base-loading.js");
		echo addJS("base/js/smis-base-drawing.js");
		echo addCSS("framework/bootstrap/css/bootstrap.min.css");
	?>
	<style>
		body {
			background:#f4f7fb;
			color:#1e2b3a;
			font-family:Arial, sans-serif;
			padding:24px;
		}
		.smis-nodb-shell {
			max-width:1100px;
			margin:0 auto;
		}
		.smis-nodb-hero {
			background:#ffffff;
			border:1px solid #d8e3f0;
			padding:24px;
			margin-bottom:18px;
		}
		.smis-nodb-title {
			margin:0 0 8px 0;
			font-size:28px;
			font-weight:700;
		}
		.smis-nodb-grid {
			display:grid;
			grid-template-columns:repeat(2, minmax(0, 1fr));
			gap:16px;
		}
		.smis-nodb-card {
			background:#ffffff;
			border:1px solid #d8e3f0;
			padding:18px;
			min-height:170px;
		}
		.smis-nodb-card h3 {
			margin-top:0;
			font-size:18px;
		}
		.smis-nodb-output {
			background:#101827;
			color:#d8ffe1;
			font-family:monospace;
			padding:12px;
			min-height:92px;
			white-space:pre-wrap;
			overflow:auto;
		}
		.smis-nodb-actions .btn {
			margin:0 6px 8px 0;
		}
		@media (max-width:800px) {
			.smis-nodb-grid {
				grid-template-columns:1fr;
			}
		}
	</style>
</head>
<body>
	<div class="smis-nodb-shell">
		<div class="smis-nodb-hero">
			<h1 class="smis-nodb-title"><?php echo htmlspecialchars($title); ?> Headless</h1>
			<p>This no-db page skips login, frontpage, and database access. Use it to test SMIS browser tools and static assets.</p>
			<div class="smis-nodb-actions">
				<a class="btn btn-primary" href="/">Reload Headless</a>
				<a class="btn" href="/resource/json/settings.json" target="_blank">Open Settings JSON</a>
			</div>
		</div>

		<div class="smis-nodb-grid">
			<div class="smis-nodb-card">
				<h3>Environment</h3>
				<table class="table table-condensed">
					<tr><td>SMIS_NODB</td><td><?php echo is_no_db() ? "1" : "0"; ?></td></tr>
					<tr><td>Base URL</td><td><?php echo htmlspecialchars($baseUrl); ?></td></tr>
					<tr><td>Timezone</td><td><?php echo htmlspecialchars($timezone); ?></td></tr>
					<tr><td>Language</td><td><?php echo htmlspecialchars($language); ?></td></tr>
				</table>
			</div>

			<div class="smis-nodb-card">
				<h3>Tool Buttons</h3>
				<div class="smis-nodb-actions">
					<button class="btn btn-success" id="nodb-alert">Alert</button>
					<button class="btn btn-warning" id="nodb-warning">Warning Modal</button>
					<button class="btn btn-info" id="nodb-copy">Copy Output</button>
					<button class="btn" id="nodb-asset">Asset Check</button>
				</div>
				<div class="smis-nodb-output" id="nodb-output">Ready.</div>
			</div>

			<div class="smis-nodb-card">
				<h3>Format Test</h3>
				<label>Number</label>
				<input class="form-control" id="nodb-number" value="1234567.89">
				<br>
				<button class="btn btn-primary" id="nodb-format">Format Money</button>
				<div class="smis-nodb-output" id="nodb-format-output">Waiting.</div>
			</div>

			<div class="smis-nodb-card">
				<h3>AJAX Test</h3>
				<p>This calls a static JSON file, not a database service.</p>
				<button class="btn btn-primary" id="nodb-json">Fetch Settings JSON</button>
				<div class="smis-nodb-output" id="nodb-json-output">Waiting.</div>
			</div>
		</div>
	</div>

	<script>
	(function(){
		function print(target, value) {
			document.getElementById(target).textContent = typeof value === "string" ? value : JSON.stringify(value, null, 2);
		}

		document.getElementById("nodb-alert").onclick = function(){
			if(typeof smis_alert === "function"){
				smis_alert("No DB", "smis_alert() is available.", "success");
			}else{
				alert("smis_alert() is not loaded, native alert fallback works.");
			}
			print("nodb-output", "Alert button clicked.");
		};

		document.getElementById("nodb-warning").onclick = function(){
			if(typeof showWarning === "function"){
				showWarning("Headless Warning", "showWarning() is available in no-db mode.");
			}else if(window.bootbox){
				bootbox.alert("showWarning() is not loaded, bootbox fallback works.");
			}else{
				alert("No modal helper loaded.");
			}
			print("nodb-output", "Warning modal button clicked.");
		};

		document.getElementById("nodb-copy").onclick = function(){
			var text = document.getElementById("nodb-output").textContent;
			if(navigator.clipboard){
				navigator.clipboard.writeText(text);
			}
			print("nodb-output", text + "\nCopied to clipboard when browser permission allows it.");
		};

		document.getElementById("nodb-asset").onclick = function(){
			print("nodb-output", {
				jquery: typeof window.jQuery !== "undefined",
				bootstrap_modal: !!(window.jQuery && jQuery.fn && jQuery.fn.modal),
				bootbox: typeof window.bootbox !== "undefined",
				smis_alert: typeof window.smis_alert,
				showWarning: typeof window.showWarning
			});
		};

		document.getElementById("nodb-format").onclick = function(){
			var raw = document.getElementById("nodb-number").value;
			var value = Number(raw);
			var formatted = value.toLocaleString("id-ID", {
				minimumFractionDigits: <?php echo defined('SMIS_CURRENCY_PRECISION') ? (int) SMIS_CURRENCY_PRECISION : 2; ?>,
				maximumFractionDigits: <?php echo defined('SMIS_CURRENCY_PRECISION') ? (int) SMIS_CURRENCY_PRECISION : 2; ?>
			});
			print("nodb-format-output", "<?php echo defined('SMIS_CURRENCY') ? SMIS_CURRENCY : 'Rp.'; ?> " + formatted);
		};

		document.getElementById("nodb-json").onclick = function(){
			$.getJSON("/resource/json/settings.json")
				.done(function(data){ print("nodb-json-output", data); })
				.fail(function(xhr){ print("nodb-json-output", "Failed: HTTP " + xhr.status); });
		};
	})();
	</script>
</body>
</html>
