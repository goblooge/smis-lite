$(document).ready(function(){
    kiosk_log.clean = function(){
        var g = this.getRegulerData();
        g['command'] = 'clean';
        showLoading();
        $.post("",g,function(res){
            kiosk_log.view();
            dismissLoading();
        });
    }
});