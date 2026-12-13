<?php 

function handleError($errno, $errstr, $errfile, $errline, array $errcontext = array()){
    if (!(error_reporting() & $errno)) {
        return false;
    }
    throw new ErrorException($errstr, 0, $errno, $errfile, $errline);
}
set_error_handler('handleError');

if(!is_dir("smis-temp") || !is_writable("smis-temp")){
    $temp_status = !is_dir("smis-temp")
        ? "The <strong>smis-temp</strong> folder does not exist yet."
        : "The <strong>smis-temp</strong> folder is not writable by the web server.";
    $data = array(
        "msg"=>"
            <div class='alert alert-warning' style='margin-bottom:40px;'>
                <button type='button' class='close' data-dismiss='alert'>x</button>
                <h4>Installation Folder Not Ready</h4>
                <p>".$temp_status."</p>
                <p>Create the <strong>smis-temp</strong> folder in the application root and ensure the web server has write permission, then retry the installation.</p>
            </div>",
        "status"=>"fail"
    );
    echo json_encode($data);
    restore_error_handler();
    return;
}

$server         = $_POST['server'];
$username       = $_POST['username'];
$password       = $_POST['password'];
$database       = $_POST['database'];
$php_mode       = $_POST['php_mode'];
$port           = $_POST['port']*1;
$config_name    = $_POST['config_name'];
if(!defined("SMIS_PHP_MODE")){
    define("SMIS_PHP_MODE",$php_mode);
}

//connecting to database
$dbconnector    = new DBConnector($server,$database,$username,$password,$php_mode,$port);
$result         = $dbconnector->connect();	

if($result==null){
    $data=array("msg"=>"
        <div class='alert alert-danger' style='margin-bottom:40px;'>
            <button type='button' class='close' data-dismiss='alert'>x</button>
            <h4>Error Connecting Database</h4>
            <p>cannot connect to this database, perhaps it caused by : 
                <ul>
                    <li>Database Version Incompatible</li>
                    <li>It's Not MySQL Database</li>
                    <li>Database Server Address is Wrong</li>
                    <li>Database Server Down</li>
                    <li>Database Not Exist</li>
                    <li>Username or Password are wrong</li>
                    <li>Your Computer Firewall or Antivirus are Blocking Access </li>
                    <li>Connector Mode was wrong, try another one</li>
                </ul>
                <br>
                Error Message : ".$dbconnector->getError()."
            </p>
        </div>

        ","status"=>"fail","");
    echo json_encode($data);
    return;
}

//installing system database;
global $wpdb;
global $db;
global $user;
$wpdb = new DBController($dbconnector);
$db   = new Database($wpdb,null,null);

require_once "smis-base/class/PasswordSecurity.php";
$smis_install_admin_password = PasswordSecurity::generateTemporaryPassword();
$smis_install_admin_created = false;
if($wpdb->is_exist("smis_adm_user") && $wpdb->get_var("SELECT id FROM smis_adm_user WHERE username='admin'")!=null){
    $data = array(
        "msg"=>"<div class='alert alert-danger' style='margin-bottom:40px;'>
            <button type='button' class='close' data-dismiss='alert'>x</button>
            <h4>Database Is Not Empty</h4>
            <p>An administrator account already exists. Installation was stopped before running the SMIS database installer.</p>
            <p>Use an empty/new database and try again.</p>
        </div>",
        "status"=>"fail"
    );
    echo json_encode($data);
    return;
}


if(!defined('SMIS_DATABASE')) {
    define('SMIS_DATABASE',$database);
}
if(!defined('SMIS_SERVER')) {
    define('SMIS_SERVER',$server);
}
if(!defined('SMIS_USERNAME')) {
    define('SMIS_USERNAME',$username);
}
if(!defined('SMIS_PASSWORD')) {
    define('SMIS_PASSWORD',$password);
}

$json = array();
require_once "smis-base/functions/smis-libs-function-base.php";
require_once 'smis-administrator/install.php';
require_once 'smis-administrator/init.php';
if(!$smis_install_admin_created){
    $data = array(
        "msg"=>"<div class='alert alert-danger' style='margin-bottom:40px;'>
            <button type='button' class='close' data-dismiss='alert'>x</button>
            <h4>Administrator Account Was Not Created</h4>
            <p>The database already contains an administrator account or the account could not be saved.</p>
            <p>Use an empty/new database and run the installation again. Existing database data was not overwritten.</p>
        </div>",
        "status"=>"fail"
    );
    echo json_encode($data);
    return;
}
$json['smis-administrator'] = array(
    "installed"=>"true",
    "actived"=>"true",
    "number"=>$init["number"],
    "version"=>$init ['version'],
    "type"=>$init ['type']
);
if(file_exists("branding.php")){
    require_once "branding.php";
    if(isset($BRANDING_PLUGINS) && trim($BRANDING_PLUGINS)!=""){
        $pg = explode(", ",$BRANDING_PLUGINS);
        foreach($pg as $one){
            if(trim($one)!=""){
                $pgname = trim($one);
                require_once $pgname.'/init.php';
                require_once $pgname.'/install.php';
                $json[$pgname] = array(
                    "installed"=>"true",
                    "actived"=>"true",
                    "number"=>$init["number"],
                    "version"=>$init ['version'],
                    "type"=>$init ['type']
                );    
            }
        }
    }
}

$jsonencode = json_encode($json);
setSettings($db,"smis_plugins",$jsonencode);

if(!$wpdb->is_installed()){
    $data=$data=array("msg"=>"
        <div class='alert alert-danger'>
            <button type='button' class='close' data-dismiss='alert'>x</button>
            <h4>Error Installing Database</h4>
            <p>cannot install in this database, perhaps it caused by : 
                <ul>
                    <li>It's Not MySQL Database</li>
                    <li>Database Version Incompatible</li>
                    <li>Connecting Mode was wrong, try another one</li>
                    <li>Database user have no authorization to create table, create view, insert, update or delete</li>
                </ul>
            </p>
        </div>
        ","status"=>"fail","");
    
    echo json_encode($data);
    return;
}

//creating configuration file

$file="smis-config.php";
$content="<?php 
    define('SMIS_SERVER','".$server."');
    define('SMIS_USERNAME','".$username."');
    define('SMIS_PASSWORD','".$password."');
    define('SMIS_DATABASE','".$database."'); 
    define('SMIS_PHP_MODE','".$php_mode."'); 
    define('SMIS_PORT',".$port."); 
    define('SMIS_SESSION_PREFIX','".$database."'); 
    ";


$status=false;
try{
    if(is_multisite()){			
        $service_content='<?php 
        
        define("MULTISITE","'.$config_name.'");
        $DIR=getcwd();
        SMIS_DIR=$DIR."/../../smis-serverbus/";
        chdir($SMIS_DIR);
        require_once ("service.php");
        
        ?>';
                            
        $index_content='<?php 
        define("MULTISITE","'.$config_name.'");
        require_once "index.php";
        ?>';			
        
        $multi_config_content = '<?php 
        if(!defined("MULTISITE")){
            require_once "smis-multisite/config/smis-config-default.php";
        }else{
            require_once "smis-multisite/config/smis-config-".MULTISITE.".php";
        }
        ?>';

        $multisite_smis_config  = "<?php require_once \"smis-multisite/smis-config.php\";?>";
        $smis_config            = file_put_contents($file, $multisite_smis_config);
        $multi_config           = file_put_contents(getcwd()."/smis-multisite/smis-config.php", $multi_config_content);
        $cur_smis_config        = file_put_contents(getcwd()."/smis-multisite/config/smis-config-".$config_name.".php", $content);
        $cur_server_bus         = file_put_contents(getcwd()."/smis-multisite/service/smis-service-".$config_name.".php", $service_content);
        $cur_index              = file_put_contents(getcwd()."/smis-index-".$config_name.".php", $index_content);
        $status                 = $cur_smis_config && $cur_server_bus && $cur_index && $multi_config;
    }else{
        $status                 = file_put_contents($file, $content);
    }
}catch(Exception $e){
    $status=false;
}

if($status===false){
    $msg="<div class='alert alert-warning'>
            <button type='button' class='close' data-dismiss='alert'>x</button>
            <h4>Error Creating Configuration File</h4>";
    
    if(is_multisite()){
        $msg.="<p>Please Create File <strong>".getcwd()."/smis-config.php</strong> and fill with these data...</p>
            <textarea style='width:100%;height:200px !important'>".$multisite_smis_config."</textarea>
            <p>Then Please Create Database Config File : <strong>".getcwd()."/smis-multisite/config/smis-config-".$config_name.".php</strong> and fill with theese data....</p>
            <textarea style='width:100%;height:200px !important'>".$content."</textarea>
            <p>Then Please Create Service File : </p>".getcwd()."/smis-multisite/serverbus/smis-service-".$config_name.".php</strong> and fill with theese data....</p>
            <textarea style='width:100%;height:200px !important'>".$service_content."</textarea>
            <p>Then Please Create Index File : </p>".getcwd()."/smis-index-".$config_name.".php</strong> and fill with theese data....</p>
            <textarea style='width:100%;height:200px !important'>".$index_content."</textarea>
            <p>Then Please Create Config File : </p>".getcwd()."smis-multisite/smis-config.php</strong> and fill with theese data....</p>
            <textarea style='width:100%;height:200px !important'>".$multi_config_content."</textarea>
            Post Script if the system it's already have smis-config.php, then move it to <strong>smis-multisite/config/smis-config-default.php</strong> 
            ";
            
    }else{
        $msg.="<p>Please Create File <strong>".getcwd()."/smis-config.php</strong> and fill with these data...</p>
                <textarea style='width:100%;height:200px !important'>".$content."</textarea>";
    }
    
    $admin_password_html = htmlspecialchars($smis_install_admin_password, ENT_QUOTES, 'UTF-8');
    $msg.="<p>After creating the configuration file, save these credentials before reloading:
                <ul>
                    <li>username : <strong>admin</strong> </li>
                    <li>password : <strong id='smis-install-admin-password-fallback'>".$admin_password_html."</strong>
                        <button type='button' class='btn btn-small btn-info' onclick=\"var e=document.getElementById('smis-install-admin-password-fallback');var v=e.textContent||e.innerText;if(navigator.clipboard){navigator.clipboard.writeText(v);}\">Copy Password</button>
                    </li>
                </ul>
                <strong>Important:</strong> This password is shown only once and cannot be recovered after this page is closed or reloaded.
                Copy it now. If it is lost before the first login, repeat the installation using an empty/new database.
            </p>
        </div>";
    
    $data=array("msg"=>$msg,"status"=>"fail","");
    echo json_encode($data);
    return;
}


//instalation successfull
$admin_password_html = htmlspecialchars($smis_install_admin_password, ENT_QUOTES, 'UTF-8');
$data=array("msg"=>"
        <div class='alert alert-success' style='margin-bottom:40px;'>
            <button type='button' class='close' data-dismiss='alert'>x</button>
            <h4>Installation Completed Successfully</h4>
            <p>Save these credentials before reloading this page:
                <ul>
                    <li>username : <strong>admin</strong> </li>
                    <li>password : <strong id='smis-install-admin-password'>".$admin_password_html."</strong>
                        <button type='button' class='btn btn-small btn-info' onclick=\"var e=document.getElementById('smis-install-admin-password');var v=e.textContent||e.innerText;if(navigator.clipboard){navigator.clipboard.writeText(v);}\">Copy Password</button>
                    </li>
                </ul>
                <strong>Important:</strong> This password is shown only once and cannot be recovered after this page is closed or reloaded.
                Copy it now. If it is lost before the first login, repeat the installation using an empty/new database.
            </p>
        </div>
        ","status"=>"success","");
echo json_encode($data);
return;
