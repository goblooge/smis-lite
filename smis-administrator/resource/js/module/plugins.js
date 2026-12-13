var PAGE="smis-administrator";
var ACTION="plugins";
var git;
var plugins_clone;
$(document).ready(function(){
    list();
    plugins_clone = new TableAction("plugins_clone","smis-administrator","plugins",new Array("url","username","folderalias"));
    plugins_clone.addSaveData = function(d){
        d['password'] = plugins_clone.get("password");
        d['command'] = 'git_clone';
        return d; 
    }
    git = new TableAction("plugins","smis-administrator","plugins",new Array());
    git.more_option=function(field){
        if(field=="git_folder"){
            git_add($("#git_path").val());
        }else if(field=="git_commit"){
            git_commit($("#git_path").val());
        }
    }
	$("#pg_search").on('keyup', function (e) {
		filter();
	});
});

function init_button(){
	$(".detail").hide();
	$(".plugin-row").attr("data-expanded", "0");
	$( ".pluginaction" ).click(function() {
		  var name=$(this).attr("name");
		  var action=$(this).attr("action");
		  setAction(name,action);
		  
	});
	$(".plugin-detail-btn").off("click").on("click", function(){
		var pluginSlug = $(this).data("plugin");
		var isExpanded = $(".plugin-row[data-plugin='" + pluginSlug + "']").attr("data-expanded") === "1";
		togglePluginDetail(pluginSlug, !isExpanded);
	});
	$(".plugin-entry-badge").off("click").on("click", function(){
		var label = $(this).data("entry-label") || "Detail";
		var name = $(this).data("entry-name") || "";
		var description = $(this).data("entry-description") || "-";
		showWarning(label + " : " + name, description);
	});
	updatePluginStats();
};

function togglePluginDetail(pluginSlug, shouldShow){
	var $row = $(".plugin-row[data-plugin='" + pluginSlug + "']");
	var $details = $("." + pluginSlug + ".detail");
	var $button = $(".plugin-detail-btn[data-plugin='" + pluginSlug + "']");
	$row.attr("data-expanded", shouldShow ? "1" : "0");
	if(shouldShow){
		$details.show("slow");
		$button.text("Hide Detail").addClass("active");
	}else{
		$details.hide("slow");
		$button.text("Detail").removeClass("active");
	}
}

function updatePluginStats(){
	var total = $(".plugin-row").length;
	var installed = $(".plugin-row.is-installed").length;
	var visible = $(".plugin-row:visible").length;
	$("#plugin_total").text(total);
	$("#plugin_installed").text(installed);
	$("#plugin_filtered").text(visible);
}

function compatible(_plugins){
	$.post('',{
		page	: PAGE,
		action	: ACTION,
		command	: "compatible",
		plugins	: _plugins
	},function(res){
		getContent(res);
	});
};

function import_database(_plugins){
	$.post('',{
		page	: PAGE,
		action	: ACTION,
		command	: "import_database",
		plugins	: _plugins
	},function(res){
		getContent(res);
	});
}



function diagnose_system(plugin){
	showLoading();
	$.post('', {
		page	: PAGE,
		action	: ACTION,
		command	: "diagnose",
		plugin	: plugin || "smis-administrator"
	}, function(res){
		dismissLoading();
		getContent(res);
	}).fail(function(){
		dismissLoading();
		alert("Failed to load diagnostic modal.");
	});
};

function compatible_all(){
	$.post('',{
		page	: PAGE,
		action	: ACTION,
		command	: "compatible_all"
	},function(res){
		getContent(res);
	});
};

function git_clone(){
    plugins_clone.show_add_form();
    /*
    bootbox.prompt("Please paste git command here inluded with password ex: https://[username]:[pass]@[url] [foldername]", function(result){ 
        if(result){
            showLoading();
            $.post('',{
                page	: PAGE,
                action	: ACTION,
                command	: "git_clone",
                clonex	: result                
            },function(res){
                getContent(res);
                list();
                dismissLoading();
            });
        }
    });*/
};

function list(){
	$.post('',{
		page:PAGE,
		action:ACTION,
		command:"list"
	},function(res){
		var json=$.parseJSON(res);
		$("#list").html(json.list);
		init_button();
		filter();
		updatePluginStats();
	});
};

function setAction(name,command){
	showLoading();
	$.post('',{
		page:PAGE,
		action:ACTION,
		command:command,
		name:name
	},function(res){
		var content=getContent(res);
		if(content==1){
			list();
		}
		dismissLoading();
	}).fail(function(xhr, status, error){
		dismissLoading();
		var errMsg = error || status || "Unknown error";
		if(xhr && xhr.responseText){
			errMsg += "<br><pre style='max-height:200px;overflow-y:auto;background:#282c34;color:#abb2bf;padding:8px;margin-top:8px;'>" + xhr.responseText.replace(/</g, "&lt;") + "</pre>";
		}
		if(typeof showFullWarning === "function"){
			showFullWarning("Server Error (" + (xhr ? xhr.status : "") + ")", "<div class='alert alert-danger'><i class='fa fa-exclamation-triangle'></i> Failed to execute " + command + " on " + name + ":<br>" + errMsg + "</div>");
		} else if(typeof bootbox !== "undefined"){
			bootbox.alert("Server Error while executing " + command + " on " + name + ":<br>" + errMsg);
		} else {
			alert("Server Error: " + error);
		}
	});
};

function clean(){
	showLoading();
	$.post('',{
		page:PAGE,
		action:ACTION,
		command:"clean"
	},function(res){
		var content=getContent(res);
		if(content==1){
			list();
		}
		dismissLoading();
	});
};

function clean_database(){
	showLoading();
	$.post('',{
		page:PAGE,
		action:ACTION,
		command:"clean_database"
	},function(res){
		var content=getContent(res);
		if(content==1){
			list();
		}
		dismissLoading();
	});
};


function clean_opcache(){
	showLoading();
	$.post('',{
		page:PAGE,
		action:ACTION,
		command:"clean_opcache"
	},function(res){
		var content=getContent(res);
		if(content==1){
			list();
		}
		dismissLoading();
	});
};

function clean_memcached(){
	showLoading();
	$.post('',{
		page:PAGE,
		action:ACTION,
		command:"clean_memcached"
	},function(res){
		var content=getContent(res);
		if(content==1){
			list();
		}
		dismissLoading();
	});
};


function clean_smis_temp(){
	showLoading();
	$.post('',{
		page:PAGE,
		action:ACTION,
		command:"clean_smis_temp"
	},function(res){
		var content=getContent(res);
		if(content==1){
			list();
		}
		dismissLoading();
	});
};


function clean_pwa(){
	showLoading();
	$.post('',{
		page:PAGE,
		action:ACTION,
		command:"clean_pwa"
	},function(res){
		var content=getContent(res);
		if(content==1){
			list();
		}
		dismissLoading();
	});
};

function pull_git(path){
    showLoading();
	$.post('',{
		page:PAGE,
		action:ACTION,
        command:"pull_git",
        path:path
	},function(res){
		getContent(res);
		dismissLoading();
	});
};

function push_git_process(path){
    showLoading();
	$.post('',{
		page:PAGE,
		action:ACTION,
        command:"pull_git_process",
        path:path,
        git:"push",
        user:$("#git_user").val(),
        url:$("#git_url").val(),
        branch:$("#git_branch").val(),
        pass:$("#git_pass").val()
	},function(res){
        var html = getContent(res);
        $("#git_result").append(html);
        setTimeout(function(){
            list();
        },5000);
		dismissLoading();
	});
};

function pull_git_process(path){
    showLoading();
	$.post('',{
		page:PAGE,
		action:ACTION,
        command:"pull_git_process",
        path:path,
        git:"pull",
        user:$("#git_user").val(),
        url:$("#git_url").val(),
        branch:$("#git_branch").val(),
        pass:$("#git_pass").val()
	},function(res){
        var html = getContent(res);
        $("#git_result").append(html);
        setTimeout(function(){
            list();
        },2000);
		dismissLoading();
	});
};

function git_add(path){
    showLoading();
	$.post('',{
		page:PAGE,
		action:ACTION,
        command:"pull_git_process",
        path:path,
        git:"add",
        folder:$("#git_folder").val()
	},function(res){
        var html = getContent(res);
        $("#git_result").append(html);
		dismissLoading();
	});
};

function git_commit(path){
    showLoading();
	$.post('',{
		page:PAGE,
		action:ACTION,
        command:"pull_git_process",
        path:path,
        git:"commit",
        comment:$("#git_commit").val()
	},function(res){
        var html = getContent(res);
        $("#git_result").append(html);
		dismissLoading();
	});
};

function sql_mode(){
    showLoading();
	$.post('',{
		page:PAGE,
		action:ACTION,
        command:"sql_mode"
	},function(res){
        var html = getContent(res);
		dismissLoading();
	});
};

function clear_cache(){
    showLoading();
	$.post('',{
		page:PAGE,
		action:ACTION,
        command:"clear_cache"
	},function(res){
        var json = getContent(res);
		dismissLoading();
	});
};

function call_script(e){
	showLoading();
	$.post('',{
		page:PAGE,
		action:ACTION,
        command:"call_script",
		script:$(e).data("script"),
		plugin:$(e).data("plugin")
	},function(res){
        var json = getContent(res);
		dismissLoading();
	});
};


function composer(_plugins){	
	showFullWarning("Progress","<pre id='process_text'></pre>","half_model");
	$("#warning .modal-header h3").html("Running...."+ _plugins);
	var curlenght = 0;        
	xhr = new XMLHttpRequest();
	xhr.open("POST", "", true);
	var params = "page=smis-administrator&action="+ACTION+"&&command=composer&&plugins="+ _plugins;
	xhr.setRequestHeader('Content-type', 'application/x-www-form-urlencoded');
	xhr.onprogress = function(e) {
		var str =  e.currentTarget.responseText;
		var str_show = str.substring(curlenght);
		$("#process_text").html(str_show);
		curlenght = str.length;
	};
	xhr.onreadystatechange = function() {
		if (xhr.readyState == 4) {
			
		}
	};
	xhr.send(params);

	
};

function pwa(module){
    showLoading();
	$.post('',{
		page:PAGE,
		action:ACTION,
		module:module,
        command:"pwa"
	},function(res){
        var json = getContent(res);
		dismissLoading();
	});
};


function filter(){
	var sc = $("#pg_search").val().trim().toUpperCase();
	$(".plugin-row").each(function(){
		var $row = $(this);
		var pluginSlug = $row.data("plugin");
		var haystack = ($row.data("search") || "").toString().toUpperCase();
		var match = sc === "" || haystack.indexOf(sc) !== -1;
		var expanded = $row.attr("data-expanded") === "1";

		if(match){
			$row.show();
			if(expanded){
				$("." + pluginSlug + ".detail").show();
			}else{
				$("." + pluginSlug + ".detail").hide();
			}
		}else{
			$row.hide();
			$("." + pluginSlug + ".detail").hide();
		}
	});
	updatePluginStats();
}
