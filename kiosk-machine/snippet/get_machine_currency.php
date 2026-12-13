<?php 
global $db;

if(isset($_POST['machine'])){
    $machine = $_POST['machine'];
    $dbmachine = new DBTable($db,"kiosk_machine");
    $mach = $dbmachine->select(array("name"=>$machine));
    $currency = "USD";
    if($mach!=null){
        $currency = $mach->machine_currency;
    }
    
    $resp = ResponsePackage::getInstance();
    $resp->setContent($currency);
    $resp->echoJSON();
    return;
}
$K_ACTION = $_SESSION['kiosk-machine-action'];
$K_CALLBACK = $_SESSION['kiosk-machine-callback'];

ob_start();
echo addJS("kiosk-machine/resource/js/Payment.js",false);
$port = getSettings($db,"kiosk-port","8082");
$code = getSettings($db,"kiosk-code","1234567890");
$url = getSettings($db,"kiosk-url","localhost");
$hport = new Hidden("kiosk-port","",$port);
$hcode = new Hidden("kiosk-code","",$code);
$hurl = new Hidden("kiosk-url","",$url);
$page = new Hidden("kiosk-page","",$_SESSION['kiosk-machine-page']);

echo $hcode->getHtml();
echo $hport->getHtml();
echo $hurl->getHtml();
echo $page->getHtml();
?>
    <h2>Detecting Machine Currency...<i class="fa fa-circle-notch  fa-spin"></i></h2>
    <script type="text/javascript">
        var _payment;
        var _port;
        var _code;
        var _kiosk_url;
        //var _callback_name
        $(document).ready(function(){
            _payment    = new Payment();
            _port       = $("#kiosk-port").val();
            _code       = $("#kiosk-code").val();
            _kiosk_url  = $("#kiosk-url").val();
            _total      = Number($("#kiosk-price").val());
           
            _payment.setPage($("#kiosk-page").val());
           
        });
    </script>
<?php 
$result = ob_get_clean();

$r = ResponsePackage::getInstance();
$r->setWarning(true,"Loading",$result);
$r->echoJSON();
?>