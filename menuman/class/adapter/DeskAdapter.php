<?php
require_once "menuman/function/format_desk_code.php";

class DeskAdapter extends SimpleAdapter{

    public function adapt($d){
        $a = parent::adapt($d);
        $desk_code = format_desk_code($d->desk_number);
        $a["Desk Code"] = $desk_code;
        $a["QR Code"] = "<a href='javascript:;' class='btn btn-primary' onclick=\"show_desk_qr('".$d->id."')\"><i class='fa fa-qrcode'></i> QR Code</a>";
        return $a;
    }
}
