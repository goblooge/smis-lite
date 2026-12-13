<?php
require_once "smis-base/class/MessageBrokerManager.php";
$mbm = MessageBrokerManager::getInstance($db);
$mbm->addEvent("smis-administrator", "event-pool-test", "This is Event Pooler Test (Urgent Confirm)", "", "", "smis-administrator/resource/js/event/event-manager-test.js", "eventest", 1, 0, MessageBrokerManager::$CONFIRM_SINGLE);
$mbm->addEvent("smis-administrator", "event-pool-notice", "This is Event Pooler Notice", "", "", "smis-administrator/resource/js/event/event-manager-test.js", "eventnotice", 1, 0, MessageBrokerManager::$CONFIRM_NOTICE);
$mbm->addEvent("smis-administrator", "event-pool-prompt", "This is Event Pooler Prompt (Non-urgent Confirm)", "", "", "smis-administrator/resource/js/event/event-manager-test.js", "eventprompt", 1, 0, MessageBrokerManager::$CONFIRM_PROMPT);
