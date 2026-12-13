$(document).ready(function(){
    variant_modifier.back = function(id){
        var a = this.getRegulerData();
        a['action'] = "variant";
        a['parent_id'] = variant_modifier.get("id_item");
        showLoading();
        $.post("",a,function(res){
            $("#smis_container").html(res);
            dismissLoading();
        });
    }

    variant_modifier.set_all = function(){
        bootbox.prompt('Set All Price to ', function(result) { 
            if(result){
                var s = variant_modifier.getRegulerData();
                s['price'] = result;
                s['command'] = "save_bulk";
                s['id'] = variant_modifier.getAllID();
                showLoading();
                $.post("",s,function(res){
                    getContent(res);
                    variant_modifier.view();
                    dismissLoading();
                    d = {
                        page: "menuman",
                        action: "run_update",
                      };
            
                      $.post("", d, function (res) {
                        
                      });
                });
            }
        });
    }

    variant_modifier.enable_it = function(id){
        var s = this.getRegulerData();
        s['command'] = "save";
        s['id'] = id;
        s['disable'] = 0;
        showLoading();
        $.post("",s,function(res){
            getContent(res);
            variant_modifier.view();
            dismissLoading();
            d = {
                page: "menuman",
                action: "run_update",
              };
    
              $.post("", d, function (res) {
                
              });
        });
    };

    variant_modifier.enable_all = function(){
        var s = this.getRegulerData();
        s['command'] = "save_bulk";
        s['id'] = this.getAllID();
        s['disable'] = 0;
        showLoading();
        $.post("",s,function(res){
            getContent(res);
            variant_modifier.view();
            dismissLoading();
            d = {
                page: "menuman",
                action: "run_update",
              };
    
              $.post("", d, function (res) {
                
              });
        });
    }

    variant_modifier.disable_all = function(){
        var s = this.getRegulerData();
        s['command'] = "save_bulk";
        s['id'] = this.getAllID();
        s['disable'] = 1;
        showLoading();
        $.post("",s,function(res){
            getContent(res);
            variant_modifier.view();
            dismissLoading();
            d = {
                page: "menuman",
                action: "run_update",
              };
    
              $.post("", d, function (res) {
                
              });
        });
    }
    variant_modifier.postAction = function (id) {
        d = {
          page: "menuman",
          action: "run_update",
        };
    
        $.post("", d, function (res) {
        //   item_edit.backward();
        });
      };
    variant_modifier.disable_it = function(id){
        var s = this.getRegulerData();
        s['command'] = "save";
        s['id'] = id;
        s['disable'] = 1;
        showLoading();
        $.post("",s,function(res){
            getContent(res);
            variant_modifier.view();
            dismissLoading();
            d = {
                page: "menuman",
                action: "run_update",
              };
    
              $.post("", d, function (res) {
                
              });
        });
    };

    $("#variant_modifier_id_grup_modifier").on("change",function(){
        variant_modifier.view();
    });
});