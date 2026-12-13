var registration;
var smisFastLoginPoll = null;
var smisFastLoginCameraStream = null;
var smisFastLoginScannerTimer = null;
var smisFastLoginSpinner = "<i class='fa fa-sync-alt fa-spin'></i>";
$(function(){
    registration=new TableAction("registration","smis-base","smis-registration",["username","realname","menu","email"]);
    $(".confuse-username").on("keydown",e=>{if(e.key==="Enter") $(".confuse-password").focus();});
    $(".confuse-password").on("keydown",e=>{if(e.key==="Enter") login();});
    $("#reset-buttons").hide();
    $("#fast-login-back-button").hide();
    is_login();
});

function to_sitemap(){ location.href="./smis-multisite.php"; }

function login(){
    if($("#frontpage").is(":visible")){
        $(".confuse-password,.confuse-username").val("");
        if($("#captcha").length) $(".confuse-username").val("");
        return;
    }

    if(!$(".confuse-username").val()) return smis_alert("Please Fill Username","","alert-info"),$(".confuse-username").focus();
    if(!$(".confuse-password").val()) return smis_alert("Please Fill Password","","alert-info"),$(".confuse-username").focus();
    if($("#captcha").length && !$("#captcha").val()) return smis_alert("Please Fill Captcha","","alert-info"),$("#captcha").focus();

    var udecide=$("#udecide").attr("type")=="checkbox"?($("#udecide").is(":checked")?1:0):$("#udecide").val();

    showLoading();
    $.post("",{
        page:"smis-base",action:"smis-login-page",command:"login",
        username:$(".confuse-username").val(),
        password:$(".confuse-password").val(),
        captcha:$("#captcha").val(),
        udecide:udecide
    },function(res){
        dismissLoading();
        var json=getContent(res);
        if(json=="success"){
            var path=$("#smis-login-path").val();
            if(path) location.href=path;
            else $("#reload-on-login").val()=="1"?smis_reload("login reload"):reload_body();
        }else $(".confuse-username").focus();
    });
}

function reload_body(){
    $.post("",{"body-loader":1,"original":"smis-login-page"},function(res){
        $("#frontpage:visible").hide();
        try{ $("#smis-login").modal("hide"); }catch(e){}
        $(".modal-backdrop").remove();
        $("body").removeClass("modal-open");
        $("#non_printing_area").replaceWith(res);
        try{dismissLoading();}catch(e){}
    });
}

function is_login(){
    var c=new URL(location.href).searchParams.get("smis-frontpage");
    if(c=="1") return;
    $.post("",{page:"smis-base",action:"smis-login-page",command:"is_login"},function(res){
        getContent(res)==1?reload_body():delete_cookie("smis-index");
    });
}

function save_new_password(){
    var a=$("#one-password").val().trim(),b=$("#new-password").val().trim();
    if(!a||!b||a!=b) return smis_alert("Password Wrong","Please Put Same Password Twice","alert-error"),$("#one-password").focus();

    showLoading();
    $.post("",{
        page:"smis-base",action:"smis-login-page",
        command:"do-reset-password",pass:a,token:$("#token").val()
    },function(res){ getContent(res); dismissLoading(); });
}

function send_reset_link(){
    var mail=$("#mail-login").val().trim();
    if(!mail) return smis_alert("Mail Cannot Empty","Please Fill the Mail that you used to register in this site !!","alert-error"),$("#mail-login").focus();

    showLoading();
    $.post("",{
        page:"smis-base",action:"smis-login-page",
        command:"reset-password",mail:mail
    },function(res){ getContent(res); dismissLoading(); });
}

function forgot_password(on){
    $(".confuse-username,.confuse-password,#login-button,#mail-forgot-btn").toggle(!on);
    $("#reset-buttons,#mail-login,#mail-back-btn").toggle(on);
}

function fast_login(){
    var base=$("#smis-fast-login-base").val()||"";
    if(!base) return smis_alert("Fast Login Error","Base URL is empty.","alert-error");

    if(smisFastLoginPoll){
        clearInterval(smisFastLoginPoll);
        smisFastLoginPoll=null;
    }

    $("#smis-login-top").addClass("fast-login-mode");
    $(".confuse-username,.confuse-password,#captcha,#udecide,.captcha_container,#mail-login").hide();
    $("#login-button,#fast-login-button,#mail-forgot-btn,#reset-buttons,#mail-login,#mail-back-btn").hide();
    $("#fast-login-back-button").show();
    $("#smis-fast-login-mode-choice").show();
    $("#smis-fast-login-loading").hide().text("Preparing QR...");
    $("#smis-fast-login-content,#smis-fast-login-scan-area").hide();
    $("#smis-fast-login-status").removeClass("alert-success alert-danger").addClass("alert-info").html(smisFastLoginSpinner);
    fast_login_stop_scanner();
}

function fast_login_generate(){
    var base=$("#smis-fast-login-base").val()||"";
    if(!base) return smis_alert("Fast Login Error","Base URL is empty.","alert-error");

    $("#smis-fast-login-mode-choice").hide();
    $("#smis-fast-login-loading").show().text("Preparing QR...");
    $("#smis-fast-login-content,#smis-fast-login-scan-area").hide();
    $("#smis-fast-login-status").removeClass("alert-success alert-danger").addClass("alert-info").html(smisFastLoginSpinner);

    $.getJSON(base+"/sapi/fast-login",{mode:"request"},function(res){
        if(!res || res.status!="success"){
            $("#smis-fast-login-loading").text(res && res.message ? res.message : "Unable to create fast login challenge.");
            return;
        }

        $("#smis-fast-login-qr").attr("src",res.data.qr_url+"?v="+(new Date().getTime()));
        $("#smis-fast-login-link").val(res.data.approve_url);
        $("#smis-fast-login-challenge").val(res.data.challenge);
        $("#smis-fast-login-loading").hide();
        $("#smis-fast-login-content").show();
        $("#smis-fast-login-status").html(smisFastLoginSpinner);

        smisFastLoginPoll=setInterval(function(){
            $.getJSON(base+"/sapi/fast-login",{mode:"status",challenge:res.data.challenge,auto_login:1},function(statusRes){
                if(!statusRes) return;

                if(statusRes.status=="success" && statusRes.data && statusRes.data.reload){
                    clearInterval(smisFastLoginPoll);
                    smisFastLoginPoll=null;
                    $("#smis-fast-login-status").removeClass("alert-info").addClass("alert-success").text("Fast login approved. Reloading...");
                    reload_body();
                    return;
                }

                if(statusRes.status=="success" && statusRes.data && statusRes.data.status){
                    if(statusRes.data.status=="pending"){
                        $("#smis-fast-login-status").html(smisFastLoginSpinner);
                    }else if(statusRes.data.status=="approved"){
                        $("#smis-fast-login-status").text("Approval received. Finishing web login...");
                    }else if(statusRes.data.status=="expired"){
                        clearInterval(smisFastLoginPoll);
                        smisFastLoginPoll=null;
                        $("#smis-fast-login-status").removeClass("alert-info").addClass("alert-danger").text("Fast login challenge expired. Please generate a new QR.");
                    }
                    return;
                }

                clearInterval(smisFastLoginPoll);
                smisFastLoginPoll=null;
                $("#smis-fast-login-status").removeClass("alert-info").addClass("alert-danger").text(statusRes.message||"Fast login failed.");
            });
        },3000);
    }).fail(function(){
        $("#smis-fast-login-loading").text("Unable to contact fast login service.");
    });
}

function fast_login_scan_mode(){
    $("#smis-fast-login-mode-choice").hide();
    $("#smis-fast-login-loading,#smis-fast-login-content").hide();
    $("#smis-fast-login-scan-area").show();
    $("#smis-fast-login-scan-input").val("").focus();
    $("#smis-fast-login-scan-loading").removeClass("alert-warning").addClass("alert-info").text("Open your camera and point it to the QR displayed by the mobile app.");
    fast_login_start_scanner();
}

function fast_login_extract_challenge(raw){
    raw = $.trim(raw||"");
    if(!raw) return "";
    if(raw.indexOf("SMISFASTLOGIN:")===0) return raw.replace("SMISFASTLOGIN:","");
    if(raw.indexOf("challenge=")!==-1){
        try{
            var url = new URL(raw);
            return url.searchParams.get("challenge")||"";
        }catch(e){
            var match = raw.match(/[?&]challenge=([^&]+)/);
            return match && match[1] ? decodeURIComponent(match[1]) : "";
        }
    }
    return raw;
}

function fast_login_submit_scan(){
    var base=$("#smis-fast-login-base").val()||"";
    var challenge = fast_login_extract_challenge($("#smis-fast-login-scan-input").val());
    if(!challenge) return smis_alert("Fast Login","Challenge not found.","alert-warning");

    showLoading();
    $.getJSON(base+"/sapi/fast-login",{mode:"web-scan",challenge:challenge},function(res){
        dismissLoading();
        if(res && res.status=="success" && res.data && res.data.reload){
            fast_login_stop_scanner();
            reload_body();
            return;
        }
        smis_alert("Fast Login",res && res.message ? res.message : "Unable to login by scanned QR.","alert-warning");
    }).fail(function(){
        dismissLoading();
        smis_alert("Fast Login","Unable to contact fast login service.","alert-error");
    });
}

function fast_login_start_scanner(){
    fast_login_stop_scanner();
    var video = document.getElementById("smis-fast-login-video");
    var info = $("#smis-fast-login-scan-loading");
    if(!video) return;

    if(!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia){
        info.removeClass("alert-info").addClass("alert-warning").text("Camera is not supported by this browser. Paste challenge manually.");
        return;
    }

    navigator.mediaDevices.getUserMedia({video:{facingMode:"environment"}}).then(function(stream){
        smisFastLoginCameraStream = stream;
        video.srcObject = stream;
        info.removeClass("alert-warning").addClass("alert-info").text("Scanning QR from camera...");

        if("BarcodeDetector" in window){
            var detector = new BarcodeDetector({formats:["qr_code"]});
            var scan = function(){
                if(!smisFastLoginCameraStream) return;
                detector.detect(video).then(function(codes){
                    if(codes && codes.length && codes[0].rawValue){
                        $("#smis-fast-login-scan-input").val(codes[0].rawValue);
                        fast_login_submit_scan();
                        return;
                    }
                    smisFastLoginScannerTimer = requestAnimationFrame(scan);
                }).catch(function(){
                    smisFastLoginScannerTimer = requestAnimationFrame(scan);
                });
            };
            smisFastLoginScannerTimer = requestAnimationFrame(scan);
        }else{
            info.removeClass("alert-info").addClass("alert-warning").text("Camera opened, but QR detector is not available. Paste challenge manually.");
        }
    }).catch(function(){
        info.removeClass("alert-info").addClass("alert-warning").text("Unable to open camera. Paste challenge manually.");
    });
}

function fast_login_stop_scanner(){
    if(smisFastLoginScannerTimer){
        cancelAnimationFrame(smisFastLoginScannerTimer);
        smisFastLoginScannerTimer = null;
    }
    if(smisFastLoginCameraStream){
        try{
            $.each(smisFastLoginCameraStream.getTracks(),function(_,track){ track.stop(); });
        }catch(e){}
        smisFastLoginCameraStream = null;
    }
    var video = document.getElementById("smis-fast-login-video");
    if(video) video.srcObject = null;
}

function fast_login_back(){
    if(smisFastLoginPoll){
        clearInterval(smisFastLoginPoll);
        smisFastLoginPoll=null;
    }

    $("#smis-login-top").removeClass("fast-login-mode");
    $("#fast-login-back-button").hide();
    $(".confuse-username,.confuse-password,.captcha_container,#captcha,#udecide").show();
    $("#login-button,#fast-login-button").show();
    $("#mail-login,#reset-buttons,#mail-back-btn").hide();
    if($("#mail-forgot-btn").length){
        $("#mail-forgot-btn").show();
    }

    $("#smis-fast-login-loading").show().text("Preparing QR...");
    $("#smis-fast-login-mode-choice").show();
    $("#smis-fast-login-content,#smis-fast-login-scan-area").hide();
    $("#smis-fast-login-status").removeClass("alert-success alert-danger").addClass("alert-info").html(smisFastLoginSpinner);
    $("#smis-fast-login-qr").attr("src","");
    $("#smis-fast-login-link").val("");
    $("#smis-fast-login-challenge").val("");
    $("#smis-fast-login-scan-input").val("");
    fast_login_stop_scanner();
}
