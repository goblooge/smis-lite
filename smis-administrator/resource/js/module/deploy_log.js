function deploy_log(){
    $("#smis-help-modal").smodal("hide");
    var a = {
        page:"smis-administrator",
        action:"deploy_log",
        super_command:"",
        prorotype_implement:"",
        prorotype_name:"",
        prorotype_slug:""        
    }
    showLoading();
    $.post("",a,function(res){
        var json = getContent(res);
        dismissLoading();
    });
};
