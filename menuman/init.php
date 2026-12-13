<?php 
	global $PLUGINS;
	$init                       = array();
	$init ["name"]              = "menuman";
	$init ["path"]              = SMIS_DIR . "menuman/";
	$init ["description"]       = "-";
	$init ["require"]           = "twilio, kiosk-stripe";
	$init ["service"]           = "";
	$init ["version"]           = "1.2.10";
	$init ["number"]            = "20";
	$init ["type"]              = "";
	$myplugins                  = new Plugin ( $init );
	$PLUGINS [$init ["name"]]   = $myplugins;