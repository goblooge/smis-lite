function window_updater(){
    $("#smis_window_wrapper").resizable({containment:"parent"})
    .draggable({handle:"#smis_control_top",drag:function(){}});
}

function update_plugins(pg,e){
    showLoading();
    $.post("",{page:"smis-administrator",action:"plugins",command:"update",name:pg},function(){
        smis_alert("Plugins Updated","","alert-success");
        $(e).remove(); dismissLoading();
    });
}

/* initialize */
$(function(){
    $(document).keyup(function(e){
        e.preventDefault();
        if(e.keyCode==27){
            var a=$("x").smodal("current");
            if(a) $(String(a)).smodal("hide");
        }
        return false;
    });
});

function getCookie(n){
    n+="=";
    var c=document.cookie.split(";");
    for(var i=0;i<c.length;i++){
        var v=c[i].trim();
        if(v.indexOf(n)==0) return v.substring(n.length);
    }
    return "";
}

function delete_cookie(n){
    document.cookie=n+"=; expires=Thu, 01 Jan 1970 00:00:01 GMT;";
}

function reload_page(){
    delete_cookie("smis-index");
    smis_reload("smis-index.js 101 - reload_page() function called ");
}

function logout(){
    $.post("",{page:"smis-base",action:"smis-login-out"},function(res){
        delete_cookie("smis-index"); getContent(res);
    });
}

function clear_cache_system(){
    showLoading();
    $.post("",{page:"smis-administrator",action:"plugins",command:"clear_cache"},function(res){
        getContent(res); dismissLoading();
    });
}

function changePassword(){
    if(!$("#old").val() || $("#new").val()==$("#old").val() || $("#new").val()!=$("#retype").val() || $("#new").val().length<6){
        showWarning("Error in Password",
            "<ul><li>Make SUre Old Password Corrent</li><li>Type New Password Twice</li>"+
            "<li>New PAssword Cannot be same as Old Password</li><li>Password Must be more than 6 Character</li></ul>"
        ); return;
    }
    $.post("",{
        page:"smis-base",action:"smis-edit-user",edit:"password",
        old:$("#old").val(),pass:$("#new").val()
    },function(res){
        if(getContent(res)!=null) $("#old,#new,#retype").val("");
    });
}

function save_settings(){
    $.post("",{
        page:"smis-base",action:"smis-edit-user",edit:"settings",
        timeout:$("#login_timeout").val(),
        color_slider:$("#color_slider").val(),
        color_invert:$("#color_invert").is(":checked")?"1":"0",
        color_grayscale:$("#color_grayscale").val(),
        st_mmode:$("#st_mmode").val(),
        st_smode:$("#st_smode").val(),
        css:$("#css").val(),
        language:$("#code_language").val()
    },function(res){ getContent(res); });
}