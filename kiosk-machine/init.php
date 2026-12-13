<?php
    global $PLUGINS;
    $init = array();
    $init ["name"]              = "kiosk-machine";
    $init ["path"]              = SMIS_DIR . "kiosk-machine/";
    $init ["description"]       = "this is bill acceptor and coind acceptor system based machine.";
    $init ["require"]           = "lib-telegram";
    $init ["service"]           = "";
    $init ["version"]           = "1.1.4";
    $init ["number"]            = "14";
    $init ["type"]              = "";
    $myplugins                  = new Plugin ( $init );
    $PLUGINS [$init ["name"]]   = $myplugins;
                    