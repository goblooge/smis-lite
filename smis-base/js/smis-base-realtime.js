var SMIS_REALTIME_TIMEOUT=-1;
function process_realtime_content(json){
	if(!json){
		return;
	}
	if(typeof json.notification !== "undefined"){
		var notifVal = json.notification;
		if(notifVal !== null && typeof notifVal === "object" && typeof notifVal.unread !== "undefined"){
			notifVal = notifVal.unread;
		}
		is_new_notification(notifVal);
	}
	if(typeof json.realtime !== "undefined"){
		reinit_time(json.realtime);
	}
	var queue = json.event_queue || json.event;
	if(Array.isArray(queue) && queue.length > 0){
		process_event_queue(queue);
	}

	// Process incoming chat queue from HTTP polling fallback
	if(Array.isArray(json.chat_queue) && json.chat_queue.length > 0){
		json.chat_queue.forEach(function(chatItem){
			if(chatItem && chatItem.id && (!window.SMIS_LAST_CHAT_ID || chatItem.id > window.SMIS_LAST_CHAT_ID)){
				window.SMIS_LAST_CHAT_ID = chatItem.id;
			}
			if(typeof window.on_smis_chat_message === "function"){
				window.on_smis_chat_message(chatItem);
			}
		});
	}
}
window.process_realtime_content = process_realtime_content;

var SMIS_REALTIME_TIMER = null;

function is_wss_enabled(){
	return (typeof $ !== "undefined" && $("#smis-web-ws-url").length > 0 && $("#smis-web-ws-url").val().trim() !== "");
}
window.is_wss_enabled = is_wss_enabled;

function is_wss_active(){
	return (typeof window.WEB_WS_CLIENT !== "undefined" && window.WEB_WS_CLIENT !== null && typeof window.WEB_WS_CLIENT.isSocketConnected === "function" && window.WEB_WS_CLIENT.isSocketConnected());
}
window.is_wss_active = is_wss_active;

function get_effective_timeout(){
	if(SMIS_REALTIME_TIMEOUT <= 15000){
		if(!is_wss_active()){
			return 30000; // Without WSS, minimum interval is 30 seconds
		}
	}
	return SMIS_REALTIME_TIMEOUT;
}

function schedule_next_poll(delay){
	if(SMIS_REALTIME_TIMER){
		clearTimeout(SMIS_REALTIME_TIMER);
		SMIS_REALTIME_TIMER = null;
	}
	// If WSS is enabled or active, HTTP polling is completely disabled and replaced by WSS
	if(is_wss_active()){
		console.log("[smis-base-realtime.js - schedule_next_poll] WSS is active. HTTP polling is disabled and replaced by WSS.");
		return;
	}
	if(delay > 0 && $("#realtime_init_time").length > 0 && $("#navigator").length > 0 && $(".login-page-custom").length === 0){
		SMIS_REALTIME_TIMER = setTimeout(realtime, delay);
	}
}
window.schedule_next_poll = schedule_next_poll;

function realtime(){
	if($("#realtime_init_time").length === 0 || $("#navigator").length === 0 || $(".login-page-custom").length > 0){
		return;
	}

	// If WSS is enabled and active, HTTP polling is automatically disabled and replaced by WSS
	if(is_wss_active()){
		console.log("[smis-base-realtime.js - realtime] WSS is active. HTTP polling is disabled and replaced by WSS.");
		return;
	}

	var data={
			page:"smis-base",
			action:"smis-realtime",
			last_chat_id: (typeof window.SMIS_LAST_CHAT_ID !== "undefined" ? window.SMIS_LAST_CHAT_ID : 0)
	};
	//realtimeload(true);
	$.post("",data,function(res){
		var json=getContent(res);
		if(json!=null){
			process_realtime_content(json);
		}
		//realtimeload(false);

		// If WSS connected while AJAX was in-flight, do not schedule next HTTP poll
		if(is_wss_active()){
			console.log("[smis-base-realtime.js - realtime] WSS is active. HTTP polling is disabled and replaced by WSS.");
			return;
		}

		var effectiveTimeout = get_effective_timeout();
		if(effectiveTimeout >= 15000){
			schedule_next_poll(effectiveTimeout);
		}
	});
}

function process_event_queue(eventQueue){
	if(!Array.isArray(eventQueue) || eventQueue.length === 0){
		return;
	}
	var pooler = (typeof EventPooler !== "undefined") ? EventPooler.getInstance() : (typeof eventPooler !== "undefined" ? eventPooler : null);
	if(!pooler){
		console.warn("[smis-base-realtime.js - process_event_queue] EventPooler is not ready to process event_queue.");
		return;
	}

	// If EventPooler is currently fetching subscriber scripts, delay processing until scripts are loaded
	if(pooler.isFetching){
		setTimeout(function(){
			process_event_queue(eventQueue);
		}, 500);
		return;
	}

	eventQueue.forEach(function(item){
		if(item && item.module && item.event_name){
			try{
				console.log("[smis-base-realtime.js - process_event_queue] Enqueuing event from server queue:", item.module, item.event_name, item);
				pooler.enqueue(item);
			}catch(e){
				console.error("[smis-base-realtime.js - process_event_queue] Error enqueuing event from queue:", item, e);
			}
		}
	});
}

function reinit_time(s_num){
	try{
		var n=Number(s_num);
		SMIS_REALTIME_TIMEOUT=n;		
	}catch(e){
		
	}
}

function realtimeload(b){
	if(b){
		$("#smis_spin").addClass("fa-spin");
		$("#smis_activity").html("Checking");
	}else{
		$("#smis_spin").removeClass("fa-spin");
		$("#smis_activity").html("Standby");
	}
}

function is_new_notification(nbr){
	number=Number(nbr);
	var cur=$("#smis_notification").html();
	if(cur=="0" && number>0 || Number(cur) < number  ){
		$("#smis_notification").html(number);
		play_sound();
	}else {
		$("#smis_notification").html(number);
	}
}

$(document).ready(function(){
	var $init = $("#realtime_init_time");
	if ($init.length === 0 || $("#navigator").length === 0 || $(".login-page-custom").length > 0) {
		return;
	}
	var init_time = $init.val();
	var n = Number(init_time);
	if (isNaN(n) || n <= 0) {
		return;
	}
	SMIS_REALTIME_TIMEOUT = n;

	// If WSS is enabled, WSS completely replaces HTTP polling
	if(is_wss_enabled()){
		console.log("[smis-base-realtime.js - ready] WSS is enabled. HTTP polling is automatically disabled and replaced by WSS.");
		// Safety fallback: if after 5 seconds WSS is not connected, kick off fallback polling
		setTimeout(function(){
			if(!is_wss_active() && !SMIS_REALTIME_TIMER){
				console.log("[smis-base-realtime.js - ready] WSS did not activate within 5s. Triggering fallback HTTP polling.");
				schedule_next_poll(30000);
			}
		}, 5000);
		return;
	}

	setTimeout(function(){
		if(is_wss_active()){
			console.log("[smis-base-realtime.js - ready] WSS is active. HTTP polling is disabled and replaced by WSS.");
			return;
		}
		realtime();
	}, 600);
});
