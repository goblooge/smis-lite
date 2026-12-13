function statistic(){
    var d = {
        page: "kiosk-machine",
        action: "money_customer",
        smis_icon: "fa fa-money-bill",
        smis_title: "Kiosk Money"    
    }
    showLoading();
    $.post("",d,function(res){
        $("#kpage").html(res);
        dismissLoading();
    });
}