var apilog;
var service;
$(document).ready(function(){
	$('[data-toggle="popover"]').popover({trigger: 'hover','placement': 'top'});
	$(".mydatetime").datetimepicker({ minuteStep: 1,autoclose:true,todayBtn:true,todayHighlight:true});

	var column = new Array('id');
	apilog = new TableAction("apilog","smis-administrator","apilog",column);
	apilog.setWSSEnable(true);
	service = new TableAction("service","smis-administrator","apilog",new Array('id'));
	service.setWSSEnable(true);
	service.selected = function(json){
		apilog.set("service_id", json.id);
		apilog.set("service_label", json.service + " [" + json.vpath + "]");
	};

	apilog.addViewData = function(x){
		x['from'] = apilog.get("from");
		x['to'] = apilog.get("to");
		x['_service_id'] = apilog.get("service_id");
		x['_command'] = apilog.get("command");
		x['_vpath'] = apilog.get("vpath");
		x['_url'] = apilog.get("url");
		return x;
	};

	apilog.clean = function(){
		var data = this.getRegulerData();
		data['command'] = "clean";
		$.post(this.getURL(), data, function(res){
			apilog.view();
		});
	};

	apilog.show = function(id){
		var data = this.getRegulerData();
		data['command'] = "show-log";
		data['id'] = id;
		showLoading();
		$.post(this.getURL(), data, function(res){
			getContent(res);
			dismissLoading();
		});
	};

	apilog.copyMarkdown = function(id){
		var data = this.getRegulerData();
		data['command'] = "copy-log";
		data['id'] = id;
		showLoading();
		$.post(this.getURL(), data, function(res){
			dismissLoading();
			var json = res;
			if(typeof res === "string"){
				try{
					json = $.parseJSON(res);
				}catch(e){
					smis_alert("API Log", "Failed to parse copy response.", "danger", 3000);
					return;
				}
			}
			if(json.status !== "ok"){
				smis_alert("API Log", json.message || "Failed to copy log.", "danger", 3000);
				return;
			}
			apilog.copyText(json.markdown);
		});
	};

	apilog.copyText = function(text){
		if(navigator.clipboard && navigator.clipboard.writeText){
			navigator.clipboard.writeText(text).then(function(){
				smis_alert("API Log", "Markdown log copied to clipboard.", "success", 2500);
			}, function(){
				apilog.copyTextFallback(text);
			});
			return;
		}
		apilog.copyTextFallback(text);
	};

	apilog.copyTextFallback = function(text){
		var textarea = $("<textarea>");
		textarea.val(text);
		textarea.css({position:"fixed", left:"-9999px", top:"-9999px"});
		$("body").append(textarea);
		textarea[0].select();
		document.execCommand("copy");
		textarea.remove();
		smis_alert("API Log", "Markdown log copied to clipboard.", "success", 2500);
	};

	apilog.view();
});
