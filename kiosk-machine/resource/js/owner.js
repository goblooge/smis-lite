$(document).ready(function(){
    owner.reset = function(id){
        var d = this.getRegulerData();
        d['command'] = "reset";
        d['id'] = id;
        showLoading();
        $.post("",d,function(res){
            var json = getContent(res);
            dismissLoading();
        });
    }

    owner.secure = function(id){
		var l = this.getRegulerData();
		l['command'] = "change_password";
		l['id'] = id;
		showLoading();
		$.post("",l,function(res){
			var j = getContent(res);
			dismissLoading();
		});
	};

	owner.changer = function(){
		var l = this.getRegulerData();
		l['command'] = "changer";
		l['c_id'] = owner.get("c_id");
		l['c_username'] = owner.get("c_username");
		l['c_password'] = owner.get("c_password");
		l['c_re_type'] = owner.get("c_re_type");
		if(l['c_password']=="" || l['c_re_type']=="" || l['c_re_type']!=l['c_password']){
			smis_alert("Error","Make sure password is type twice and not empty","alert-danger");
			return;
		}
		hideWarning();
		showLoading();
		$.post("",l,function(res){
			var j = getContent(res);
			dismissLoading();
		});
	}

});