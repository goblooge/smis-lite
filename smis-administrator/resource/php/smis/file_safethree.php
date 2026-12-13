<h4>List of Base File and Folder in Safethree</h4>

<p>
	This list contains the essential files and folders that belong to the Safethree core.
	These components are part of the framework infrastructure and should not be modified
	or replaced under normal conditions. Changing them may break the system.
</p>

<?php

$plist = array();
$base = array();

$base["smis-administrator"] = 1;
$base["smis-backup"] = 1;
$base["smis-base"] = 1;
$base["smis-base-css"] = 1;
$base["smis-base-js"] = 1;
$base["smis-base-res"] = 0;
$base["smis-framework/smis"] = 1;
$base["smis-framework/bootstrap"] = 0;
$base["smis-framework/calendar"] = 0;
$base["smis-framework/fa"] = 0;
$base["smis-framework/jquery"] = 0;
$base["smis-icons"] = 0;
$base["smis-base/class"] = 1;
$base["smis-libs-function"] = 1;
$base["smis-libs-maps"] = 1;
$base["smis-libs-out"] = 0;
$base["smis-libs-ui"] = 1;
$base["smis-prototype"] = 1;
$base["smis-serverbus"] = 1;
$base["smis-theme"] = 1;
$base["smis-tools"] = 1;
$base["smis-upload"] = 0;
$base["index.php"] = 0;
$base["readme.txt"] = 0;
$base["test.php"] = 0;


foreach ($base as $folder => $value) {

	$plist[$folder] = $folder;

	if ($value == 1) {
		$list = getAllFileInDir($folder, true, false);
		listFullPath($plist, $folder, $list);
	}
}


function buildTreeStructure($paths)
{

	$tree = array();

	foreach ($paths as $path) {

		$parts = explode("/", $path);
		$current = &$tree;

		foreach ($parts as $part) {

			if (!isset($current[$part])) {
				$current[$part] = array();
			}

			$current = &$current[$part];
		}
	}

	return $tree;
}


function renderTree($tree)
{

	echo "<ul class='smis-tree'>";

	foreach ($tree as $name => $child) {

		echo "<li>";

		$icon = "fa-folder";

		if (strpos($name, ".php")) $icon = "fa-file-code-o";
		else if (strpos($name, ".js")) $icon = "fa-file-text-o";
		else if (strpos($name, ".css")) $icon = "fa-file-text-o";
		else if (strpos($name, ".sql")) $icon = "fa-database";

		echo "<i class='fa " . $icon . "'></i> " . $name;

		if (!empty($child)) {
			renderTree($child);
		}

		echo "</li>";
	}

	echo "</ul>";
}


$tree = buildTreeStructure($plist);

echo "<div class='panel panel-default'>";
echo "<div class='panel-body'>";

renderTree($tree);

echo "</div>";
echo "</div>";
echo addCSS("smis-base/css/smis-base-tree.css",false);
echo addJS("smis-base/js/smis-base-tree.js",false);

?>