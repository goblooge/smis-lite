<?php 

if(isset($_POST['command'])){
    $url        = $_POST['url'];
    $timestamp  = $_POST['timestamp'];
    $code       = $_POST['code'];

    $hash       = md5($timestamp."#".$code);
    $parameter .= "authdate=".urlencode($timestamp);
    $parameter .= "&authtoken=".urlencode($hash);

    $url        = $url."?".$parameter;
    $content    = file_get_contents($url);
    $result     = "<pre>".htmlspecialchars($url)."</pre><pre>".$content."</pre>";
    
    $response   = new ResponsePackage();
    $response ->setStatus(ResponsePackage::$STATUS_OK);
    $response ->setWarning(true,"Test Result",$result);
    echo json_encode($response->getPackage()); 
    return;   
}

$port = getSettings($db,"kiosk-port","8082");
$code = getSettings($db,"kiosk-code","1234567890");
$url = getSettings($db,"kiosk-url","localhost");

$uitable = new Table(array());
$uitable ->setName("machine_test");
$uitable ->addModal("url","text","URL","http://".$url.":".$port."/");
$uitable ->addModal("timestamp","datetime","Time",date("Y-m-d H:i:s"));
$uitable ->addModal("code","text","Code",$code);

$php = new Button("","","Test PHP");
$php ->setAction("machine_test.view()");
$php ->setIcon("fa fa-plug");
$php ->setClass("btn btn-primary");
$php ->setIsButton(Button::$ICONIC_TEXT);

$js = new Button("","","Test JS");
$js ->setAction("machine_test.test_js()");
$js ->setIcon("fa fa-plug");
$js ->setClass("btn btn-special");
$js ->setIsButton(Button::$ICONIC_TEXT);

$form   = $uitable->getModal()->getForm();
$form   ->addElement("",$php);
$form   ->addElement("",$js);

echo $form->getHtml();
echo addJS ( "framework/bootstrap/js/bootstrap-datetimepicker.js");
echo addCSS ( "framework/bootstrap/css/bootstrap-datetimepicker.css" );
echo addJS ( "base/js/smis-md5.js");
echo addJS ( "base/js/smis-base-loading.js");
echo addJS ( "framework/smis/js/table_action.js" );
?>
<script type="text/javascript">
var machine_test;
$(document).ready(function(){
	$('[data-toggle="popover"]').popover({trigger: 'hover','placement': 'top'});
    $(".mydatetime").datetimepicker({minuteStep:1});
	var column	    = new Array();	
    machine_test	= new TableAction("machine_test","kiosk-machine","machine_test",column);
    machine_test.addViewData=function(data){
        data['url']         = this.get("url");
        data['timestamp']   = this.get("timestamp");
        data['code']        = this.get("code");
        return data;
    };

    machine_test.test_js = function(){
        var tk = MD5(this.get("timestamp")+"#"+this.get("code"));
        $.ajax({
            url: this.get("url")+"?authdate="+this.get("timestamp")+"&&authtoken="+tk,
            data: {},
            type: 'GET',
            crossDomain: true,
            success: function(res) {  
                var json = $.parseJSON(res);
                if(json==null){
                    //error url bridge
                    showWarning("Machine URL Failed","The Machine Response was NULL when try access this Bridge : "+url+"\n\n with this response "+res);
                }else if(json['machine']==""){
                    //failed create clover id in bridge
                    showWarning("Machine System Failed",json['message']);
                }else{
                    showWarning("Connect Machine Success",json['message']);
                }
                dismissLoading();
            }
        });      
        
    }
});
</script>
