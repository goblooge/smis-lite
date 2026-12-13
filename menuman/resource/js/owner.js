$(document).ready(function(){
    owner.activate_owner = function(id){
        var d = this.getRegulerData();
        d['id'] = id;
        d['command'] = "activate";
        d['action'] = "activate_owner";
        showLoading();
        $.post("",d,function(res){
            var json = getContent(res);
            owner.view();
            dismissLoading();
        });
    }

    owner.selected = function(json){
        this.set("latitude",json['latitude']);
        this.set("longitude",json['longitude']);
        this.set("address",json['address']);
    };

    owner.duplicate_restaurant = function(id){
        var d = this.getRegulerData();
        d['id'] = id;
        d['action'] = "duplicate_restaurant";
        showLoading();
        $.post("",d,function(res){
            var json = getContent(res);
            dismissLoading();
        });
    };


    owner.do_uplicate = function(){
        var d = this.getRegulerData();
        d['action'] = "duplicate_restaurant";
        d['command'] = "do_duplicate";
        d['m_id'] = owner.get("m_id");
        d['m_restaurant'] = owner.get("m_restaurant");
        d['m_username'] = owner.get("m_username");
        d['m_password'] = owner.get("m_password");
        d['m_email'] = owner.get("m_email");
        showLoading();
        $.post("",d,function(res){
            var json = getContent(res);
            dismissLoading();
        });
    };

    owner.onboarding = function(id){
        var d = this.getRegulerData();
        d['id'] = id;
        d['command'] = "onboarding";
        d['action'] = "onboarding_link";
        showLoading();
        $.post("",d,function(res){
            var json = getContent(res);
            dismissLoading();
        });
    }

    owner.de_activate_owner = function(id){
        var d = this.getRegulerData();
        d['id'] = id;
        d['command'] = "deactivate";
        d['action'] = "activate_owner";
        showLoading();
        $.post("",d,function(res){
            var json = getContent(res);
            owner.view();
            dismissLoading();
        });
    }

    owner.upgrading = function(id){
        var d = this.getRegulerData();
        d['id'] = id;
        d['command'] = "upgrading";
        d['action'] = "activate_owner";
        showLoading();
        $.post("",d,function(res){
            var json = getContent(res);
            owner.view();
            dismissLoading();
        });
    }

    owner.updating = function(id){
        var d = this.getRegulerData();
        d['id'] = id;
        d['command'] = "updating";
        d['action'] = "activate_owner";
        showLoading();
        $.post("",d,function(res){
            var json = getContent(res);
            owner.view();
            dismissLoading();
        });
    }

    owner.repairing = function(id){
        var d = this.getRegulerData();
        d['id'] = id;
        d['command'] = "repairing";
        d['action'] = "activate_owner";
        showLoading();
        $.post("",d,function(res){
            var json = getContent(res);
            owner.view();
            dismissLoading();
        });
    }

    

    owner.detail = function(id){
        var additional = {};
        additional['id_owner'] = id;
        this.loadPage(this.page,"o_tab",additional);
    }
})