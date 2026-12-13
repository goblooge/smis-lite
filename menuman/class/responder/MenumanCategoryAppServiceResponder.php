<?php

require_once "smis-base/class/AppServiceResponder.php";

class MenumanCategoryAppServiceResponder extends AppServiceResponder
{
    protected function getMutationData($is_insert = true)
    {
        list($data, $missing) = parent::getMutationData($is_insert);
        $data["last_edit"] = date("Y-m-d H:i:s");
        if ($this->user != null && method_exists($this->user, "getUsername")) {
            $data["last_operator"] = $this->user->getUsername();
        }
        if (function_exists("getClientIP")) {
            $data["last_ip"] = getClientIP();
        }
        return array($data, $missing);
    }
}

?>
