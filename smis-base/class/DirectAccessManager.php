<?php 
/**
 * this class used to manage directory access
 * for direct acces in smis framework
 * 
 * 
 * @author      : Nurul Huda
 * @since       : 25 Mei 2017
 * @license     : Apache2
 * @database    : smis_adm_directory
 * @copyright   : goblooge@gmail.com
 * @version     : 1.0.0
 * */
class DirectAccessManager{
    /*@var DBTable*/
    protected $dbtable;
    /*@var DirectAccessManager*/
    private static $dma;
    protected $current;
    
    
    private function __construct(DBTable $dbtable){
        $this->dbtable  = $dbtable;
        $this->current  = array();
    }

    private function normalizeVirtualPath($vpath){
        $vpath = trim((string) $vpath);
        $vpath = trim($vpath, "/");

        if($vpath !== ""){
            if(preg_match('/\/index\.php$/i', $vpath)){
                $vpath = preg_replace('/\/index\.php$/i', '', $vpath);
            }else if(preg_match('/\.php$/i', $vpath)){
                $vpath = preg_replace('/\.php$/i', '', $vpath);
            }
        }

        return $vpath;
    }

    private function normalizePatronName($patron_name){
        if (is_array($patron_name)) {
            $result = array();
            foreach ($patron_name as $one) {
                $one = trim((string) $one);
                if ($one != "") {
                    $result[] = $one;
                }
            }
            return implode(",", $result);
        }

        return trim((string) $patron_name);
    }
    
    /**
     * @brief singleton model access
     * @param \Database $db 
     * @param \DBTable $dbtable 
     * @return  DirectAccessManager
     */
       public static function getInstance(Database $db, ?DBTable $dbtable = null): self{
        if (self::$dma === null) {
            if ($dbtable === null) {
                $dbtable = new DBTable($db, "smis_adm_directory");
            }
            self::$dma = new self($dbtable);
        }

        return self::$dma;
    }

    /**
     * @brief add or update one direct-access registry row in `smis_adm_directory`.
     *
     * This method is used by plugins/modules to register PHP files that can be
     * executed through SMIS direct access, either by legacy direct query
     * (`smis_direct`, `sdp`, `sda`) or by pretty URL / virtual path (`vpath`).
     *
     * Matching rule for update:
     * - if a row with the same `service`, `module`, and `provider` already exists,
     *   that row is updated
     * - otherwise a new row is inserted
     *
     * Important admin control:
     * - this method intentionally does not accept or update `is_disable`
     * - `is_disable` is an administrator-owned switch from Direct Access
     *   Management, so plugin/module code cannot force a dangerous service
     *   back to enabled during registration/update
     *
     * @param int|string $df
     *        Default flag.
     *        - `1` means this row can be used as fallback/default direct entry
     *        - `0` means normal direct entry
     * @param string $provider
     *        Relative PHP provider path that will be executed, for example:
     *        `smis-administrator/direct/user_login.php`
     * @param string $service
     *        Internal direct service name used by legacy direct execution.
     *        This should be unique enough inside the owning module.
     * @param string $password
     *        Internal direct password paired with the service name for legacy
     *        direct calls.
     * @param string $autonomous
     *        Autonomous identifier stored together with the direct row.
     * @param string $module
     *        Owner plugin/module name, for example `smis-administrator`.
     * @param string $vpath
     *        Virtual path alias for htaccess / pretty URL access.
     *        Format rules:
     *        - store without leading slash, example: `api/user`
     *        - store without trailing slash
     *        - do not store `.php` suffix in database
     *        - values such as `user/login`, `user/login/`, and
     *          `user/login/index.php` are normalized and stored as `user/login`
     *        - empty string means this direct has no virtual path alias
     *        - later callers may still access flexibly through normalized forms
     * @param int|string $is_secret
     *        Access flag:
     *        - `0` = public direct, can be accessed without login session
     *        - `1` = private direct, caller must already be logged in or pass
     *          the required secret/bearer validation before provider is executed
     * @param string $service_return
     *        Describes the expected provider return style, for example:
     *        `json`, `html`, or `api`.
     * @param int|string $is_administrator
     *        Administrator restriction flag.
     *        - `1` = intended for administrator-side usage
     *        - `0` = normal / unrestricted by this flag
     * @param array|string|null $patron_name
     *        Optional patron / role name metadata associated with this direct.
     *        If many patron names are provided, they are stored as comma-separated
     *        values in the database.
     * @param string $page
     *        Related page identifier, usually used for UI routing or policy mapping.
     *        Stored internally in database column `x_page`.
     * @param string $action
     *        Related action identifier paired with `$page`.
     *        Stored internally in database column `x_action`.
     * @param string $icon
     *        Optional Font Awesome icon class or icon identifier used by app/service
     *        discovery. Stored in database column `x_icon`.
     * @param string $name
     *        Optional human-readable service name for app/service discovery.
     *        Stored in database column `x_name`.
     * @param string $description
     *        Optional short service description for app/service discovery.
     *        Stored in database column `x_description`.
     */
    public function addDirectAccessSettings($df,$provider,$service,$password,$autonomous,$module,$vpath='', $is_secret=0,$service_return="", $is_administrator=0, $patron_name = null, $page='', $action='', $icon='', $name='', $description=''){
        $vpath = $this->normalizeVirtualPath($vpath);
        $x = array(
            "service"=>$service,
            "module"=>$module,
            "provider"=>$provider
        );

        $data = array(
            'service' => $service,
            'password' => $password,
            'autonomous' => $autonomous,
            'module' => $module,
            'provider' => $provider,
            'df' => $df,
            'vpath'=>$vpath,
            'is_secret' => $is_secret*1,
            'service_return' => substr(trim((string) $service_return), 0, 512),
            'is_administrator' => $is_administrator*1,
            'patron_name' => substr($this->normalizePatronName($patron_name), 0, 1024),
            'x_page' => substr(trim((string) $page), 0, 512),
            'x_action' => substr(trim((string) $action), 0, 512),
            'x_icon' => substr(trim((string) $icon), 0, 32),
            'x_name' => substr(trim((string) $name), 0, 512),
            'x_description' => substr(trim((string) $description), 0, 512),
            "prop"=>""
        );

        if($this->dbtable->is_exist($x)){
            $this->dbtable->update($data,$x);
        }else{
            $this->dbtable->insert($data);
        }
    }
    
    /**
     * @brief load the directory base
     *          on it's name
     * @param string $service 
     * @return  array
     */
    public function getDirectAccessSettings($service){
        $kriteria["service"]         = $service;
        $row                         = $this->dbtable->select($kriteria);
        $this->current               = array();
        $this->current['service']    = $row->service;
        $this->current['password']   = $row->password;
        $this->current['autonomous'] = $row->autonomous;
        $this->current['module']     = $row->module;
        $this->current['provider']   = $row->provider;
        $this->current['df']         = $row->df;
        $this->current['is_secret']  = isset($row->is_secret)?$row->is_secret:0;
        $this->current['is_disable'] = isset($row->is_disable)?$row->is_disable:0;
        return $this->current;
    }
    
    /**
     * @brief get current loaded service 
     * @return  string
     */
    public function getCurrentService(){
        return $this->current['service'];
    }
    
    /**
     * @brief get current loaded password 
     * @return  string
     */
    public function getCurrentPassword(){
        return $this->current['password'];
    }
    
    /**
     * @brief get current loaded autonomous 
     * @return  string
     */
    public function getCurrentAutonomous(){
        return $this->current['autonomous'];
    }

    
}

?>
