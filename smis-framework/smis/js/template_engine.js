function TemplateEngine(page,action){
	this.initialize(page,action);
};

TemplateEngine.prototype.initialize		= function(prefix,page,action,template){
	this.page							= page;
	this.action							= action;
	this.template					    = template;
    this.fetched					    = {};
    this.prefix							= prefix;
	this.super_command					= "";
	this.prototype_name					= "";
	this.prototype_slug					= "";
	this.prototype_implement			= "";	
};

TemplateEngine.prototype.setPrototipe=function(name,slug,implement){
	this.prototype_name			= name;
	this.prototype_slug			= slug;
	this.prototype_implement	= implement;
	return this;
};

TemplateEngine.prototype.getRegulerData=function(){
	var reg_data={	
			page:this.page,
			action:this.action,
			super_command:this.super_command,
			prototype_name:this.prototype_name,
			prototype_slug:this.prototype_slug,
			prototype_implement:this.prototype_implement
		};
	return reg_data;
};

TemplateEngine.prototype.getTemplate = function(name){
    var action_data = this.getRegulerData();
    var self = this;
    action_data['action'] = name;
    if(typeof this.fetched[name] == "undefined"){
        if(typeof showLoading  === "function" ){
            showLoading();
        }
        var urlx = window.location.href;
        urlx = urlx.substr(0,urlx.lastIndexOf('/') + 1);
        $.ajax({
            url		: urlx+'index.php',
            type	: 'POST',
            data	: action_data,
            async	: false,
            success	: function(res) {
                self.fetched[name] = res;
            }
        });
        if(typeof dismissLoading  === "function" ){
            dismissLoading();
        }
    }
    return this.fetched[name];
}

TemplateEngine.prototype.getTemplateURL = function(name,url){
    var self = this;
    if(typeof this.fetched[name] == "undefined"){
        if(typeof showLoading  === "function" ){
            showLoading();
        }
        var urlx = window.location.href;
        urlx = urlx.substr(0,urlx.lastIndexOf('/') + 1);
        $.ajax({
            url		: urlx+url,
            type	: 'POST',
            async	: false,
            success	: function(res) {
                self.fetched[name] = res;
            }
        });
        if(typeof dismissLoading  === "function" ){
            dismissLoading();
        }
    }
    return this.fetched[name];
}

TemplateEngine.prototype.prefetchJSONResult=function(obj_path,json){
    return json;
}

TemplateEngine.prototype.getApply=function(tpl_path,obj_path,callback){
    var self = this;
    $.post(obj_path,{},function(json_result){
        json_result = self.prefetchJSONResult(obj_path,json_result);
        $.post(tpl_path,{},function(html_result){
            var rs = self.apply(html_result,json_result);
            if(typeof callback == "function"){
                callback(rs);
            }
        });
    });
};

TemplateEngine.prototype.apply = function(tpl,json){
    var self = this;
    var result = tpl;
    $.each(json,function(k,v){
        var valuek = v;
        /**do the list first */
        if(typeof v == 'object'){
            console.log(k+" #FOUND OBJECT "+typeof(v) );
            var exist = 0;
            while(exist!=-1){
                exist = result.indexOf("{{#"+k+"}}");
                if(exist!=-1){
                    var closed_e = result.indexOf("{{"+k+"#}}");
                    var middle = result.slice(exist + k.length+5,closed_e);
                    console.log("{{#"+k+"}} "+exist);
                    console.log(middle);
                    console.log("{{"+k+"#}} "+closed_e);
                    
                    var newmiddle = "";
                    console.log(valuek);
                    $.each(valuek,function(vk,vx){
                       
                        console.log(vk+" >> "+vx);
                        newmiddle += self.apply(middle,vx);
                    });
                    //console.log(newmiddle);
                    result = result.replaceAll("{{#"+k+"}}"+middle+"{{"+k+"#}}",newmiddle);
                }    
            }
        }
    });

    $.each(json,function(k,v){
        /**do non list */
        if(typeof v != 'object'){
            result = result.replaceAll("{{"+k+"}}",v);
        }
    });


    return result;
}
