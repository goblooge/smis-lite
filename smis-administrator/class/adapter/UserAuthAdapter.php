<?php

class UserAuthAdapter extends ArrayAdapter
{
    public function adapt($onerow)
    {
        $array = array();
        $array["id"] = $onerow->id;
        $array["Label"] = $onerow->token_label;
        $array["Status"] = trim((string) $onerow->device_id) == ""
            ? "<span class='label label-warning'>Ready To Bind</span>"
            : "<span class='label label-success'>Bound</span>";

        $targetUrl = trim((string) ($onerow->target_url ?? ""));
        if ($targetUrl === "") {
            $array["Target URL"] = "<span class='label label-default'>Free (Unrestricted)</span>";
        } else {
            $array["Target URL"] = "<div><span class='label label-primary'>Locked</span></div><small>" . htmlspecialchars($targetUrl, ENT_QUOTES, "UTF-8") . "</small>";
        }

        $deviceName = trim((string) $onerow->device_name);
        if ($deviceName == "") {
            $deviceName = "-";
        }

        $deviceId = trim((string) $onerow->device_id);
        if ($deviceId == "") {
            $deviceId = "-";
        }

        $array["Device"] = "<div>" . htmlspecialchars($deviceName, ENT_QUOTES, "UTF-8") . "</div><small>" . htmlspecialchars($deviceId, ENT_QUOTES, "UTF-8") . "</small>";
        $array["Created"] = $onerow->created_time != "" && $onerow->created_time != "0000-00-00 00:00:00"
            ? self::format("date d M Y H:i", $onerow->created_time)
            : "-";
        $array["Last Used"] = $onerow->last_login_time != "" && $onerow->last_login_time != "0000-00-00 00:00:00"
            ? self::format("date d M Y H:i", $onerow->last_login_time)
            : "-";
        $array["Last IP"] = trim((string) $onerow->last_login_ip) == "" ? "-" : $onerow->last_login_ip;
        return $array;
    }
}
