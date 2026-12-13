$(document).ready(function(){
    onboarding.addCekSave = function(result){
        var p1 = onboarding.get("password");
        var p2 = onboarding.get("re_password");
        if(p1!=p2 || p1=="" || p2=="" || p1.length<8){
            result.good = false;
            result.msg += '</br><strong>Password</strong> must me same, atleast 8 character and can cannot empty';
        }
        return result;
    };

    onboarding.on("subdomain","change",function(){
        var d = onboarding.getRegulerData();
        d['subdomain'] = onboarding.get("subdomain");
        d['action'] = "cek_domain";
        $.post("",d,function(res){
            var r = getContent(res);
            if(r==0){
                onboarding.saveable(false);
            }else{
                onboarding.saveable(true);
            }
        });
    });
    
});