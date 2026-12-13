<?php 

function arrayToJSVar($var_name, $array, $use_key = true) {
	if (!is_array($array) || empty($array)) {
		return $use_key ? $var_name . "={};" : $var_name . "=[];";
	}
	$r = $use_key ? $var_name . "={" : $var_name . "=[";
	$total = count($array);
	$number = 0;
	foreach ($array as $k => $v) {
		$number++;
		if ($use_key) {
			$r .= '"' . addslashes((string)$k) . '":"' . addslashes((string)$v) . '"';
		} else {
			$r .= '"' . addslashes((string)$v) . '"';
		}
		if ($number < $total) {
			$r .= ",";
		}
	}
	$r .= $use_key ? "};" : "];";
	return $r;
}



?>