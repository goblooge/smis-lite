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
    //_callback_name = $("#kiosk-callback").val();
    _payment.setCost(_total);
    _payment.setMebership($("#kiosk-card").val());
    _payment.setPage($("#kiosk-page").val());
    
    /*_payment.setCallBack(function(data){
        if (typeof window[_callback_name] === "function") {
            window[_callback_name](data); 
        }
    });*/
});
