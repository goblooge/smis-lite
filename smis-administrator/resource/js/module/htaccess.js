function deploy_htaccess(dpl){
    var a = {
        page:"smis-administrator",
        action:"htaccess",
        deploy_mode:dpl,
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
}
