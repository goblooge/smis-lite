$(document).ready(function(){
    clone_system.fetch = function(){
        var j = this.getRegulerData();
        j['command'] = "fetch";
        showLoading();
        $.post("",j,function(res){
            var x = getContent(res);
            clone_system.view();
            dismissLoading();
        });
    };

    clone_system.save_settings = function(){
        var j = this.getRegulerData();
        j['command'] = "save_settings";
        j['web_address'] = clone_system.get("web_address");
        j['bearer'] = clone_system.get("bearer");
        showLoading();
        $.post("",j,function(res){
            var x = getContent(res);
            clone_system.view();
            dismissLoading();
        });
    }

    clone_system.clone_this = function(id){
        var j = this.getRegulerData();
        j['command'] = "clone_this";
        j['id'] = id;
        showLoading();
        $.post("",j,function(res){
            var x = getContent(res);
            clone_system.view();
            dismissLoading();
        });
    }

    clone_system.reset_all = function(){
        var j = this.getRegulerData();
        j['command'] = "reset_all";
        j['id'] = this.getAllChecked();
        showLoading();
        $.post("",j,function(res){
            var x = getContent(res);
            clone_system.view();
            dismissLoading();
        });
    };

    clone_system.clone_all = function(){
        var j = this.getRegulerData();
        j['command'] = "clone_all";
        j['id'] = this.getAllChecked();
        showLoading();
        $.post("",j,function(res){
            var x = getContent(res);
            clone_system.view();
            dismissLoading();
        });
    };

    clone_system.unclone_all = function(){
        var j = this.getRegulerData();
        j['command'] = "unclone_all";
        j['id'] = this.getAllChecked();
        showLoading();
        $.post("",j,function(res){
            var x = getContent(res);
            clone_system.view();
            dismissLoading();
        });
    };
});