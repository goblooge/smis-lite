<?php 

require_once "smis-base/class/PasswordSecurity.php";

class UserManager{
    private static $manager;
    public static $AUTHORITY_USER = "user";
    public static $AUTHORITY_ADMINISTRATOR = "administrator";
    public static $AUTHORITY_OPERATOR = "operator";

    private $ptable;
    private $always_update_on_add;
    private $last_generated_password;
    private function __construct(Database $db){
        $this->ptable = new DBTable($db,"smis_adm_user");
        $this->always_update_on_add = false;
        $this->last_generated_password = null;
    }

    /**
     * @brief generage random username based on name
     * @param fname is the frist name
     * @param mname is the middle name
     * @param lname is the last name
     * @param entropy is the given or maybe the differ  
     */
    public function generateUsername($fname,$mname,$lname,$entropy){
        $fname   = str_replace(" ","",trim($fname));
        $mname   = str_replace(" ","",trim($mname));
        $lname   = str_replace(" ","",trim($lname));
        $entropy = str_replace(" ","",trim($entropy));
        $uname = "";
        while(true){
            $fnumber = random_int(1,strlen($fname));
            $mnumber = random_int(1,strlen($mname));
            $lnumber = random_int(1,strlen($lname));
            $lentrpy = random_int(1,strlen($entropy));            
            $uname = substr($fname,0,$fnumber).substr($mname,0,$mnumber).substr($lname,0,$lnumber).substr($entropy,0,$lentrpy);
            $uname = strtolower($uname);
            global $querylog;
            $querylog->addMessage($uname);
            $exist = $this->ptable->is_exist(array("username"=>$uname),true);
            if(!$exist){
                break;
            }
        }
        return $uname;
    }

    public function isUserExist($username){
        $up['username']      = $username;
        if($this->ptable->is_exist($up,false)){
            return $this->ptable->select($up);
        }
        return null;
    }

    public function getUserResetLink($mail){
        $up['email']      = $mail;
        if($this->ptable->is_exist($up,false)){
            $curuser  = $this->ptable->select($up);
            $upx['reset_token'] = bin2hex(random_bytes(16));
            $upx['reset_token_time'] = date("Y-m-d H:i:s",strtotime("+30 minutes"));
            $this->ptable->update($upx,array("id"=>$curuser->id));
            return array(
                "link"=>get_base_url()."/index.php?pass-reset=".$upx['reset_token'],
                "name"=>$curuser->realname
            );
        }
        return null;
    }

    public function resetPasswordByToken($token,$password){
        $token = trim((string)$token);
        if($token===""){
            return false;
        }
        if(function_exists('smis_is_strong_password') && !smis_is_strong_password($password)){
            return false;
        }
        $up['reset_token']      = $token;
        if($this->ptable->is_exist($up,false)){
            $curuser  = $this->ptable->select($up);
            $expires = strtotime((string)$curuser->reset_token_time);
            if($expires===false || $expires<=time()){
                $this->ptable->update(array(
                    "reset_token"=>"",
                    "reset_token_time"=>"0000-00-00 00:00:00"
                ),array("id"=>$curuser->id));
                return false;
            }
            try{
                $upx['password'] = PasswordSecurity::hashForDatabase($this->ptable->get_db()->getWPDB(),$password);
            }catch(RuntimeException $e){
                return false;
            }
            $upx['reset_token'] = "";
            $upx['reset_token_time'] = "0000-00-00 00:00:00";
            $updated = $this->ptable->update($upx,array("id"=>$curuser->id));
            if(intval($updated)>0){
                User::revokePersistentLogin($curuser->id,true);
                return true;
            }
            return false;
        }
        return false;
    }

    public function checkToken($token){
        $token = trim((string)$token);
        if($token===""){
            return 0;
        }
        $up['reset_token']      = $token;
        if($this->ptable->is_exist($up,false)){
            $curuser  = $this->ptable->select($up);
            $time = $curuser->reset_token_time;
            $curtime = date("Y-m-d H:i:s");
            if($curtime>$time){
                /**expired */
                return -1;
            }
            return 1;
        }
        return 0;
    }



    public function setAlwaysUpdateOnAdd($always){
        $this->always_update_on_add = $always;
        return $this;
    }

    /**
     * @brief create user with of certain patron
     * 
     * @param patron is the patron name for this user
     * @param module is the module name that create this user
     * @param name is the name of current user,
     * @param username is the username of this user
     * @param password is the password of this user; null generates a temporary password
     * @param email is the email of this user
     * @param authority is the authority type of this user 
     *          UserManager::$AUTHORITY_USER is common user without admin access 
     *          UserManager::$AUTHORITY_ADMINISTRATOR is administrator user with have adminstrator access 
     *          UserManager::$AUTHORITY_OPERATOR is common user with ability to create another user
     * @param st_mmode this is menu model
     * @param css this is css file that used
     * @param user_dashboard dashboard model that used for the user
     * @param user_navigator navigator model that used by user
     * @param user_home home file that used by user
     * @param photo that put to user
     * @param pin is the user pin
     * 
     * @return 1 mean user exist but deleted and system restores it with the supplied/generated password
     * @return 0 mean user not exist and system create new user
     * @return -1 mean user exist and active so system did not update anything for this current user
     * @return -2 mean the password schema is not ready or the write failed
     */
    
    public function addUser($patron,$module,$name,$username,$password=null,$email="",$authority="user",$st_mmode="",$css="",$user_dashboard='',$user_navigator="",$user_home="",$photo="",$pin=null){
        require_once "smis-base/class/PatronManager.php";
        $pm = PatronManager::getInstance($this->ptable->get_db());
        $id_patron = 0;
        if($patron!=""){
            $id_patron = $pm->getPatronID($patron,$module);
        }
        
        $this->last_generated_password = null;
        if($password===null || $password===""){
            $password = PasswordSecurity::generateTemporaryPassword();
            $this->last_generated_password = $password;
        }
        $up['username']      = $username;
        $data['username']    = $username;
        $data['email']       = $email;
        $data['realname']    = $name;
        $data['patron_id']   = $id_patron;
        $data['patron_name'] = $patron;
        $data['authority']   = $authority;
        $data['foto']        = $photo;
        $data['timeout']     = 10000;
        $data['prop']        = "";

        $data['st_mmode']         = $st_mmode;
        $data['css']              = $css;
        $data['user_dashboard']   = $user_dashboard;
        $data['user_navigator']   = $user_navigator;
        $data['user_home']        = $user_home;
        $data['module']           = $module;

        if($pin!=null){
            $data['pin']           = $pin;    
        }
        if($this->ptable->is_exist($up,true)){
            if(!$this->always_update_on_add && $this->ptable->is_exist($up,false)){
                return -1;
            }else{
                try{
                    $data['password'] = PasswordSecurity::hashForDatabase($this->ptable->get_db()->getWPDB(),$password);
                }catch(RuntimeException $e){
                    $this->last_generated_password = null;
                    return -2;
                }
                $restored = $this->ptable->select($up,false,false);
                if($this->ptable->update($data,$up)===false){
                    $this->last_generated_password = null;
                    return -2;
                }
                if($restored!=null){
                    User::revokePersistentLogin($restored->id,true);
                }
                return 1;
            }
        }else{
            try{
                $data['password'] = PasswordSecurity::hashForDatabase($this->ptable->get_db()->getWPDB(),$password);
            }catch(RuntimeException $e){
                $this->last_generated_password = null;
                return -2;
            }
            if($this->ptable->insert($data)===false){
                $this->last_generated_password = null;
                return -2;
            }
            return 0;
        }
    }



    /** 
     * @brief delete user on database
     * @param username is the username wanted to deleted.
     */
    public function delUser($username){
        $up['username']      = $username;
        $data['prop']        = "del";
        $this->ptable->update($data,$up);
        return $this;
    }

    /** 
     * @brief delete user on database
     * @param username is the username wanted to deleted.
     */
    public function RealDeleteUser($username){
        $query = "DELETE FROM smis_adm_user WHERE username = '$username' ";
        $this->ptable->query($query);
        return $this;
    }

     /** 
     * @brief reset
     * @param username is the username wanted to reset.
     * @param password that resetted.
     */
    public function resetPassword($username,$password){
        $db = $this->ptable->get_db()->getWPDB();
        $current = $this->ptable->select(array('username'=>$username));
        $hash = PasswordSecurity::hashForDatabase($db,$password);
        $username = $db->escapeString($username);
        $hash = $db->escapeString($hash);
        $query = "UPDATE smis_adm_user set password = '".$hash."'  WHERE username = '$username' ";
        $updated = $this->ptable->query($query);
        if(intval($updated)>0 && $current!=null){
            User::revokePersistentLogin($current->id,true);
        }
        return $this;
    }

    public function getLastGeneratedPassword(){
        return $this->last_generated_password;
    }

    /**
     * @return UserManager
     */
    public static function getInstance(Database $db){
        if(self::$manager==null){
            self::$manager = new UserManager($db);
        }
        return self::$manager;
    }

    
    public static function generateUser($name) {
        // Use a short random slice from current date as entropy.
        $dateString = date('Ymd');
        $start = rand(0, 3);
        $length = rand(2, 5);
        $currentDate = substr($dateString, $start, $length);

        // Remove any non-alphanumeric characters from name
        $cleanName = preg_replace("/[^a-zA-Z0-9]/", "", $name);
        
        // Convert name to lowercase
        $cleanName = strtolower($cleanName);
        
        if($cleanName==""){
            $cleanName = "user";
        }

        // Truncate name to first 10 characters if longer
        $cleanName = substr($cleanName, 0, 10);
        
        // Create username by combining cleaned name and date
        $username = $cleanName . $currentDate;
        
        return $username;
    }
}
