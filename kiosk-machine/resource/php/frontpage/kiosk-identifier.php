<?php 
    /**put this in fornt of kiosk to generate identifier kiosk communication */
    $port = getSettings($db,"kiosk-port","8082");
    $code = getSettings($db,"kiosk-code","1234567890");
    $url = getSettings($db,"kiosk-url","localhost");

    $hport = new Hidden("kiosk-port","",$port);
    $hcode = new Hidden("kiosk-code","",$code);
    $hurl = new Hidden("kiosk-url","",$url);

    echo $hport->getHtml();
    echo $hcode->getHtml();
    echo $hurl->getHtml();

?>
<script type="text/javascript">
var KM_KIOSK;
 $(document).ready(function() {
     KM_KIOSK = new TableAction("kiosk-identifier","kiosk-machine","kiosk-identifier",new Array());
     KM_KIOSK.machine = null;
     KM_KIOSK.getMachine = function(){
        return KM_KIOSK.machine;
     };
     KM_KIOSK.afteridentified=function(machine){
         //override this.
     };
     KM_KIOSK.identified = function(){
        var _port = $("#kiosk-port").val();
        var _code = $("#kiosk-code").val();
        var _kiosk_url = $("#kiosk-url").val();
        var self = this;
        var d = new Date();
        var month = d.getMonth()+1;
        if(month<10){
            month = "0"+month;
        }

        var dte = d.getDate();
        if(dte<10){
            dte = "0"+dte;
        }

        var hour = d.getHours();
        if(hour<10){
            hour = "0"+hour;
        }

        var min = d.getMinutes();
        if(min<10){
            min = "0"+min;
        }

        var sec = d.getSeconds();
        if(sec<10){
            sec = "0"+sec;
        }

        var timestamp1 = d.getFullYear()+"-"+month+"-"+dte+"%20"+hour+"%3A"+min+"%3A"+sec;
        var timestamp2 = d.getFullYear()+"-"+month+"-"+dte+" "+hour+":"+min+":"+sec;

        var tk = MD5(timestamp2+"#"+_code);
        var xxurl =  "http://"+_kiosk_url+":"+_port+"/?authdate="+timestamp1+"&&authtoken="+tk+"&&request=run_machine";
        //showLoading();
        $.post(xxurl,{},function(res){
            var json = $.parseJSON(res);
            if(json==null){
                 KM_KIOSK.afteridentified(null);
            }else if(json['machine']==""){
                KM_KIOSK.afteridentified("");
            }else{
                KM_KIOSK.machine  = json['machine'];
                KM_KIOSK.afteridentified(json['machine']);
            }
        });
     };
     setTimeout(function(){
        KM_KIOSK.identified();
     }, 1000);
 });
 </script>