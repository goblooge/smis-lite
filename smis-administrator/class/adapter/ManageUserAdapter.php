<?php 
class ManageUserAdapter extends ArrayAdapter {
	public function adapt($onerow) {
		$array                  = array ();
		$array ['id']           = $onerow->id;
		$array ['Username']     = $onerow->username;
		$photo = $this->getUserPhotoHtml($onerow);
		$name = trim((string) $onerow->realname) != "" ? $onerow->realname : $onerow->username;
		$array ['Name']         = "<div class='manage-user-profile-card'>" .
                                    "<div class='manage-user-photo'>" . $photo . "</div>" .
                                    "<div class='manage-user-title'>" .
                                        "<strong>" . htmlspecialchars($name, ENT_QUOTES) . "</strong>" .
                                        "<span>@" . htmlspecialchars($onerow->username, ENT_QUOTES) . "</span>" .
                                    "</div>" .
                                  "</div>";
		$array ['Email']        = $onerow->email;
		$array ['Authority']    = $onerow->authority;
		$array ['Last Change']  = self::format ( "date d M Y", $onerow->last_change );
		$array ['Last IP']      = $onerow->last_login_ip;
		$array ['Last Login']    = self::format ( "date d M Y", $onerow->last_login_time );
		$array ['Last Seen']    = self::format ( "date d M Y H:i:s", $onerow->last_fetch );
		$array ['Active']       = $onerow->is_active == "active" ? "<font class='label label-info'><i class='icon-white icon-ok'></i></font>" : "";
		$array ['Allow All']    = $onerow->allow_all == "1" ? "<font class='label label-info'><i class='icon-white icon-ok'></i></font>" : "";
        $array ['Grup']         = $onerow->nama_grup_user;
		$array ['Access']       = $onerow->patron_name;
        $array ['Deleted'] 		= isset($onerow->prop) && $onerow->prop=="del"?"Deleted":"";
		$array ['Disabled'] 	= $onerow->revoke_access=="1"?"<span class='badge badge-important'>disabled</span>":"";
        
		$array ['Module'] 		= $onerow->module;
		$array ['Foto'] = $photo;
		return $array;
	}

    private function getUserPhotoHtml($onerow)
    {
        $foto = isset($onerow->foto) ? trim((string) $onerow->foto) : "";
        if ($foto != "") {
            $src = $foto;
            if (strpos($src, "http://") !== 0 && strpos($src, "https://") !== 0) {
                $src = "smis-upload/" . $src;
            }
            $img = new Img("", "", $src);
            $img->setClass("foto-user");
            return $img->getHtml();
        }
        return "<div class='foto-user foto-user-empty'><i class='fa fa-user'></i></div>";
    }
}
