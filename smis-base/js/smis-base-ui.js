
function show_hide_smis_container(){
	if($("#smis_window_wrapper").is(":hidden")){
		$("#smis_window_wrapper").show("slow");
	}else{
		$("#smis_window_wrapper").hide("slow");
	}
}

function showPrintPreview(text){
	$("#smis-print-preview .modal-body").html(text);
	$("#smis-print-preview").smodal("show");
}

function showFullWarning(title,text,size,button="",is_hide_close=false){
    $("#warning").removeClass("normal_model");
    $("#warning").removeClass("half_model");
    $("#warning").removeClass("full_model");
    $("#warning").removeClass("screen_model");
    $("#warning").removeClass("height_model");
	$("#warning").addClass(size);
	$("#warning .modal-body").html(text);
	$("#warning .modal-header h3").html(title);
    
    $("#warning .modal-footer").html(button);
    if(is_hide_close){
        $("#warning .close").hide();
    }else{
        $("#warning .close").show();
    }
    $("#warning").smodal("show");

}

function showWarningButton(button){
    $("#warning .modal-footer").html(button);
}

function showWarning(title,text){
    showFullWarning(title,text,"normal_model","",false);
}

function hideWarning(){
	$("#warning").smodal("hide");
}

function showMail(subject,to,credential,content,editable=false,attachment="",cc="",bcc="",autosend=0){
	$("#send_mail_smis_email_to").val(to);
	$("#send_mail_smis_email_subject").val(subject);
    $("#send_mail_smis_email_credential").val(credential);
    $("#send_mail_smis_email_bcc").val(JSON.stringify(bcc));
    $("#send_mail_smis_email_cc").val(JSON.stringify(cc));
    $("#send_mail_smis_email_attachment").val(JSON.stringify(attachment));
    $("#smis_email #mail_content").html(content);
    if(editable){
        $("#smis_email #mail_content").attr("contentEditable","true");    
    }else{
        $("#smis_email #mail_content").removeAttr("contentEditable");
    }
    if(autosend==0){
        $("#smis_email").smodal("show");
    }else{
        sendMail();
    }
}

function printMail(){
	var txt = $("#smis_email #mail_content").html();
	$("#smis_email").smodal("hide");
	showLoading();
	setTimeout(function(){
		dismissLoading();
		smis_print(txt);
		$("#smis_email").smodal("show");
	},3000);
}

function sendMail(){
	var txt  = $("#smis_email #mail_content").html();
	var data = {
		page		: "smis-tools",
		action		: "send_mail",
		to			: $("#send_mail_smis_email_to").val(),
		subject		: $("#send_mail_smis_email_subject").val(),
		credential	: $("#send_mail_smis_email_credential").val(),
        attachment	: $("#send_mail_smis_email_attachment").val(),
        cc	: $("#send_mail_smis_email_cc").val(),
        bcc	: $("#send_mail_smis_email_bcc").val(),
		content		: txt
	};
	showLoading();
	$.post("",data,function(res){
		var json = getContent(res);
		dismissLoading();
	});
}

function showConfirm(title,text,confirm){
	$("#confirm .modal-body").html(text);
	$("#confirm .modal-header h3").html(title);
	$("#confirm_button").val(confirm);
	$("#confirm").smodal("show");
}

function setBreadcrumb(name){
	$("#breadcrumb").html(name);
}

function smis_alert(title, content, css,time_out=8000){
    if( $("#smis_alert_enabled").length == 0 || $("#smis_alert_enabled").val()==1){
        css = css || "alert-info";
        if(css == "error"){
            css = "alert-danger";
        }else if(css == "smis-info"){
            css = "alert-info";
        }else if(css.indexOf("alert-") !== 0){
            css = "alert-" + css;
        }
        var alrt="<div class='alert alert-block smis-alert-card "+css+" '>";
        alrt=alrt+"<h4>"+title+"</h4>";
        alrt=alrt+content;
        alrt=alrt+"</div>";
        $("#alert").html(alrt);
        $("#alert").show('slow');
        window.setTimeout(function() { $("#alert").hide(); $("#alert .alert").alert('close'); }, time_out);  
    }
}

var stack_chooser = new Array();
var current_chooser = {};
function show_chooser(action_table,title,text,is_show,modal_title,size){
    if(modal_title==null || modal_title=="" ) {
        modal_title=title;
    }
    if(size==null || size==""){
        size = "normal_model";
    }
    var new_chooser = {
        action_table:action_table,
        title:title,
        text:text,
        is_show:is_show,
        modal_title:modal_title,
        size:size
    }
    stack_chooser.push(new_chooser);
	$("#smis-chooser-modal").smodal("show");
}

function hide_chooser(){
    if($("#smis-chooser-modal").hasClass("in")){
        $("#smis-chooser-modal").smodal("hide");
	}
}

function push_current_chooser(){
    //console.log("PUSH CUR CHOOSER : "+current_chooser.title);
    current_chooser.text = $("#smis-chooser-modal .modal-body").html();
    stack_chooser.push(current_chooser);
}

function pop_chooser(){    
    current_chooser = stack_chooser.pop();
    //console.log("POP CHOOSER : "+current_chooser.title);
    $("#smis-chooser-modal").removeClass("normal_model");
    $("#smis-chooser-modal").removeClass("half_model");
    $("#smis-chooser-modal").removeClass("full_model");
    $("#smis-chooser-modal").addClass(current_chooser.size);

	$("#smis-chooser-modal .modal-body").html(current_chooser.text);
	$("#smis-chooser-modal .modal-header h3").html(current_chooser.modal_title.toUpperCase());    
}

function getSelectionText() {
    var text = "";
    if (window.getSelection) {
        text = window.getSelection().toString();
    } else if (document.selection && document.selection.type != "Control") {
        text = document.selection.createRange().text;
    }
    return text;
}

function scrolToAnimate(targetElement, speed) {
    var scrollWidth = $(targetElement).get(0).scrollWidth;
    var clientWidth = $(targetElement).get(0).clientWidth;
    $(targetElement).animate({ scrollLeft: scrollWidth - clientWidth },
    {
        duration: speed,
        complete: function () {}
    });
};



function smis_find_environtment() {
    var envs = ['phone', 'tablet', 'desktop'];
    var $el = $('<div>');
    $el.appendTo($('body'));

    for (var i = envs.length - 1; i >= 0; i--) {
        var env = envs[i];
        $el.addClass('hidden-'+env);
        if ($el.is(':hidden')) {
            $el.remove();
            return env;
        }
    }
};

function isDesktop(){
	return smis_find_environtment()=="desktop";
};

function isPhone(){
	return smis_find_environtment()=="phone";
};

function isTablet(){
	return smis_find_environtment()=="tablet";
};

function isMobile() {
    var check = false;
    (function(a){if(/(android|bb\d+|meego).+mobile|avantgo|bada\/|blackberry|blazer|compal|elaine|fennec|hiptop|iemobile|ip(hone|od)|iris|kindle|lge |maemo|midp|mmp|mobile.+firefox|netfront|opera m(ob|in)i|palm( os)?|phone|p(ixi|re)\/|plucker|pocket|psp|series(4|6)0|symbian|treo|up\.(browser|link)|vodafone|wap|windows ce|xda|xiino/i.test(a)||/1207|6310|6590|3gso|4thp|50[1-6]i|770s|802s|a wa|abac|ac(er|oo|s\-)|ai(ko|rn)|al(av|ca|co)|amoi|an(ex|ny|yw)|aptu|ar(ch|go)|as(te|us)|attw|au(di|\-m|r |s )|avan|be(ck|ll|nq)|bi(lb|rd)|bl(ac|az)|br(e|v)w|bumb|bw\-(n|u)|c55\/|capi|ccwa|cdm\-|cell|chtm|cldc|cmd\-|co(mp|nd)|craw|da(it|ll|ng)|dbte|dc\-s|devi|dica|dmob|do(c|p)o|ds(12|\-d)|el(49|ai)|em(l2|ul)|er(ic|k0)|esl8|ez([4-7]0|os|wa|ze)|fetc|fly(\-|_)|g1 u|g560|gene|gf\-5|g\-mo|go(\.w|od)|gr(ad|un)|haie|hcit|hd\-(m|p|t)|hei\-|hi(pt|ta)|hp( i|ip)|hs\-c|ht(c(\-| |_|a|g|p|s|t)|tp)|hu(aw|tc)|i\-(20|go|ma)|i230|iac( |\-|\/)|ibro|idea|ig01|ikom|im1k|inno|ipaq|iris|ja(t|v)a|jbro|jemu|jigs|kddi|keji|kgt( |\/)|klon|kpt |kwc\-|kyo(c|k)|le(no|xi)|lg( g|\/(k|l|u)|50|54|\-[a-w])|libw|lynx|m1\-w|m3ga|m50\/|ma(te|ui|xo)|mc(01|21|ca)|m\-cr|me(rc|ri)|mi(o8|oa|ts)|mmef|mo(01|02|bi|de|do|t(\-| |o|v)|zz)|mt(50|p1|v )|mwbp|mywa|n10[0-2]|n20[2-3]|n30(0|2)|n50(0|2|5)|n7(0(0|1)|10)|ne((c|m)\-|on|tf|wf|wg|wt)|nok(6|i)|nzph|o2im|op(ti|wv)|oran|owg1|p800|pan(a|d|t)|pdxg|pg(13|\-([1-8]|c))|phil|pire|pl(ay|uc)|pn\-2|po(ck|rt|se)|prox|psio|pt\-g|qa\-a|qc(07|12|21|32|60|\-[2-7]|i\-)|qtek|r380|r600|raks|rim9|ro(ve|zo)|s55\/|sa(ge|ma|mm|ms|ny|va)|sc(01|h\-|oo|p\-)|sdk\/|se(c(\-|0|1)|47|mc|nd|ri)|sgh\-|shar|sie(\-|m)|sk\-0|sl(45|id)|sm(al|ar|b3|it|t5)|so(ft|ny)|sp(01|h\-|v\-|v )|sy(01|mb)|t2(18|50)|t6(00|10|18)|ta(gt|lk)|tcl\-|tdg\-|tel(i|m)|tim\-|t\-mo|to(pl|sh)|ts(70|m\-|m3|m5)|tx\-9|up(\.b|g1|si)|utst|v400|v750|veri|vi(rg|te)|vk(40|5[0-3]|\-v)|vm40|voda|vulc|vx(52|53|60|61|70|80|81|83|85|98)|w3c(\-| )|webc|whit|wi(g |nc|nw)|wmlb|wonu|x700|yas\-|your|zeto|zte\-/i.test(a.substr(0,4))) check = true;})(navigator.userAgent||navigator.vendor||window.opera);
    return check;
};

function closeTab(e){
    var next_candidat = null;
    var active = false;
    let id = $(e).data("tab-pane");
    if($("#"+id+"_anchor").parent().hasClass("active")){
       
        if($("#"+id+"_anchor").parent().next().length>0){
            next_candidat = $("#"+id+"_anchor").parent().next();
        }else  if($("#"+id+"_anchor").parent().prev().length>0){
            next_candidat = $("#"+id+"_anchor").parent().prev();
        }
    }
    $("#"+id).remove();
    $("#"+id+"_anchor").remove();

    if(next_candidat!=null){
        $(next_candidat).find("a").trigger("click");
       
    }
}
