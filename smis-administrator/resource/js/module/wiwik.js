/**
 * Wiwik - Wss Inspector Kit
 * Master-Detail (2-Panel DevTools) Frontend Controller
 * Language: English
 */
(function(window){
    "use strict";

    var wiwikCurrentTargetId = null;
    var wiwikCurrentTargetUsername = null;
    var wiwikIsPaused = false;
    var wiwikEvents = [];
    var wiwikSelectedEvent = null;
    var wiwikEventCounter = 0;

    function getWSClient(){
        return (typeof window.WEB_WS_CLIENT !== "undefined" && window.WEB_WS_CLIENT !== null && typeof window.WEB_WS_CLIENT.isSocketConnected === "function" && window.WEB_WS_CLIENT.isSocketConnected())
            ? window.WEB_WS_CLIENT
            : null;
    }

    function updateBadge(){
        var badge = $("#wiwik_ws_badge");
        var client = getWSClient();
        if(client){
            badge.removeClass("badge-warning badge-important").addClass("badge-success")
                 .html('<i class="fa fa-link"></i> WSS Online');
        }else{
            badge.removeClass("badge-success badge-warning").addClass("badge-important")
                 .html('<i class="fa fa-unlink"></i> WSS Disconnected');
        }
    }

    function formatBytes(bytes){
        if(!bytes || isNaN(bytes)) return "0 B";
        if(bytes < 1024) return bytes + " B";
        if(bytes < 1048576) return (bytes / 1024).toFixed(1) + " KB";
        return (bytes / 1048576).toFixed(1) + " MB";
    }

    function escapeHtml(str){
        if(typeof str !== "string") str = JSON.stringify(str);
        return String(str)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    function colorizeJson(jsonStr){
        if(typeof jsonStr !== "string") jsonStr = JSON.stringify(jsonStr, null, 2);
        jsonStr = escapeHtml(jsonStr);
        return jsonStr.replace(/("(\\u[a-zA-Z0-9]{4}|\\[^u]|[^\\"])*"(\s*:)?|\b(true|false|null)\b|-?\d+(?:\.\d*)?(?:[eE][+\-]?\d+)?)/g, function(match){
            var cls = 'color:#54a0ff;';
            if(/^"/.test(match)){
                if(/:$/.test(match)){
                    cls = 'color:#ff9f43; font-weight:bold;';
                }else{
                    cls = 'color:#1dd1a1;';
                }
            }else if(/true|false/.test(match)){
                cls = 'color:#ff6b6b; font-weight:bold;';
            }else if(/null/.test(match)){
                cls = 'color:#8395a7; font-style:italic;';
            }
            return '<span style="' + cls + '">' + match + '</span>';
        });
    }

    function downloadMarkdownFile(filename, text){
        var blob = new Blob([text], { type: "text/markdown;charset=utf-8;" });
        var url = URL.createObjectURL(blob);
        var a = document.createElement("a");
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    }

    window.wiwik_fetch_peers = function(){
        updateBadge();
        var client = getWSClient();
        if(!client){
            $("#wiwik_peer_tbody").html('<tr><td colspan="6" style="text-align:center; color:#c0392b; padding:20px;"><i class="fa fa-exclamation-triangle"></i> WebSocket not connected. Verify WSS service is running and click Reconnect.</td></tr>');
            return;
        }
        client.send("wiwik_peers", {});
    };

    window.wiwik_inspect_peer = function(peerId, peerName){
        var client = getWSClient();
        if(!client){
            alert("WebSocket is not connected.");
            return;
        }
        wiwikCurrentTargetId = peerId;
        wiwikCurrentTargetUsername = peerName;
        wiwikIsPaused = false;
        wiwikEvents = [];
        wiwikSelectedEvent = null;
        wiwikEventCounter = 0;

        $("#wiwik_inspecting_title").text(peerName + " (Peer #" + peerId + ")");
        $("#wiwik_pause_btn").html('<i class="fa fa-pause"></i> Pause');
        $("#wiwik_stream_status").removeClass("label-warning").addClass("label-success").text("Streaming Live");
        $("#wiwik_stream_count").text("0 events");
        $("#wiwik_list_counter").text("0 items");
        $("#wiwik_search_input").val("");
        $("#wiwik_filter_type").val("all");

        // Clear list and detail panel
        $("#wiwik_event_list").html('<div id="wiwik_list_empty" style="text-align:center; padding: 45px 15px; color:#808e9b; font-size:12px;"><i class="fa fa-spinner fa-spin"></i> Waiting for WebSocket traffic from ' + escapeHtml(peerName) + '...</div>');
        $("#wiwik_detail_actions").hide();
        $("#wiwik_event_detail").html(
            '<div style="text-align:center; padding: 130px 20px; color:#7f8c8d;">' +
            '<i class="fa fa-mouse-pointer fa-2x" style="margin-bottom:12px; display:block; opacity:0.6;"></i>' +
            '<div style="font-size:13px; font-weight:bold; color:#bdc3c7; margin-bottom:4px;">No Event Selected</div>' +
            '<div style="font-size:11px;">Click any event row on the left panel to inspect its request or response payload.</div>' +
            '</div>'
        );

        // Switch panels
        $("#wiwik_peer_panel").slideUp(200);
        $("#wiwik_stream_panel").slideDown(200);

        // Send inspect command to server (passing both ID and Username)
        client.send("wiwik_inspect", {
            target_id: peerId,
            target_username: peerName
        });
    };

    window.wiwik_back_to_peers = function(){
        var client = getWSClient();
        if(client && wiwikCurrentTargetId !== null){
            client.send("wiwik_uninspect", {});
        }
        wiwikCurrentTargetId = null;
        wiwikCurrentTargetUsername = null;
        wiwikIsPaused = false;
        wiwikEvents = [];
        wiwikSelectedEvent = null;
        $("#wiwik_stream_panel").slideUp(200);
        $("#wiwik_peer_panel").slideDown(200);
        window.wiwik_fetch_peers();
    };

    window.wiwik_toggle_pause = function(){
        wiwikIsPaused = !wiwikIsPaused;
        if(wiwikIsPaused){
            $("#wiwik_pause_btn").html('<i class="fa fa-play"></i> Resume');
            $("#wiwik_stream_status").removeClass("label-success").addClass("label-warning").text("Stream Paused");
        }else{
            $("#wiwik_pause_btn").html('<i class="fa fa-pause"></i> Pause');
            $("#wiwik_stream_status").removeClass("label-warning").addClass("label-success").text("Streaming Live");
        }
    };

    window.wiwik_clear_logs = function(){
        wiwikEvents = [];
        wiwikSelectedEvent = null;
        $("#wiwik_event_list").html('<div id="wiwik_list_empty" style="text-align:center; padding: 45px 15px; color:#808e9b; font-size:12px;">Logs cleared. Waiting for new traffic...</div>');
        $("#wiwik_detail_actions").hide();
        $("#wiwik_stream_count").text("0 events");
        $("#wiwik_list_counter").text("0 items");
        $("#wiwik_event_detail").html(
            '<div style="text-align:center; padding: 130px 20px; color:#7f8c8d;">' +
            '<i class="fa fa-mouse-pointer fa-2x" style="margin-bottom:12px; display:block; opacity:0.6;"></i>' +
            '<div style="font-size:13px; font-weight:bold; color:#bdc3c7; margin-bottom:4px;">No Event Selected</div>' +
            '<div style="font-size:11px;">Click any event row on the left panel to inspect its request or response payload.</div>' +
            '</div>'
        );
    };

    window.wiwik_filter_events = function(){
        var filterVal = $("#wiwik_filter_type").val() || "all";
        var query = ($("#wiwik_search_input").val() || "").toLowerCase().trim();
        var visibleCount = 0;

        for(var i = 0; i < wiwikEvents.length; i++){
            var ev = wiwikEvents[i];
            var el = $("#wiwik_ev_" + ev.id);
            if(!el.length) continue;

            // 1. Type matching
            var typeMatch = false;
            if(filterVal === "all"){
                typeMatch = true;
            }else if(filterVal === "request" && ev.direction === "request"){
                typeMatch = true;
            }else if(filterVal === "response" && ev.direction === "response"){
                typeMatch = true;
            }else if(filterVal === "realtime_push" && ev.direction === "realtime_push"){
                typeMatch = true;
            }else if(filterVal === "ping" && ev.direction === "ping"){
                typeMatch = true;
            }else if(filterVal === "other" && ev.direction !== "request" && ev.direction !== "response" && ev.direction !== "realtime_push" && ev.direction !== "ping"){
                typeMatch = true;
            }

            // 2. Query string matching
            var queryMatch = true;
            if(query !== ""){
                var searchableText = (ev.summary + " " + ev.direction + " " + ev.time + " " + (ev.searchText || "")).toLowerCase();
                if(searchableText.indexOf(query) === -1){
                    queryMatch = false;
                }
            }

            if(typeMatch && queryMatch){
                el.show();
                visibleCount++;
            }else{
                el.hide();
            }
        }
        $("#wiwik_list_counter").text(visibleCount + " items");
    };

    window.wiwik_select_event = function(eventId){
        var ev = null;
        for(var i = 0; i < wiwikEvents.length; i++){
            if(wiwikEvents[i].id === eventId){
                ev = wiwikEvents[i];
                break;
            }
        }
        if(!ev) return;

        wiwikSelectedEvent = ev;

        // Highlight selected row in left panel
        $(".wiwik-event-item").css("background", "").removeClass("active-event");
        $("#wiwik_ev_" + eventId).css("background", "#0984e3").addClass("active-event");

        // Show Action buttons in right panel header
        $("#wiwik_detail_actions").show();

        // Render Right Panel (Detail)
        var c = ev.raw;
        var dir = ev.direction;

        var headerBadge = '<span style="background:' + ev.badgeBg + '; color:#fff; font-size:11px; font-weight:bold; padding:2px 8px; border-radius:3px; margin-right:8px;">' + ev.badgeText + '</span>';
        var titleText = escapeHtml(ev.summary);

        var metaRows = [];
        metaRows.push('<tr><td style="color:#808e9b; width:120px; padding:3px 6px;">Time:</td><td style="color:#f5f6fa; font-weight:bold; padding:3px 6px;">' + escapeHtml(ev.time) + '</td></tr>');
        metaRows.push('<tr><td style="color:#808e9b; padding:3px 6px;">Direction:</td><td style="color:#f5f6fa; padding:3px 6px;"><code>' + escapeHtml(dir) + '</code></td></tr>');

        if(c.peer_id || c.username){
            metaRows.push('<tr><td style="color:#808e9b; padding:3px 6px;">Target Peer:</td><td style="color:#f5f6fa; padding:3px 6px;">#' + escapeHtml(String(c.peer_id || "")) + ' (@' + escapeHtml(c.username || "") + ')</td></tr>');
        }
        if(c.reqid){
            metaRows.push('<tr><td style="color:#808e9b; padding:3px 6px;">Request ID:</td><td style="color:#e67e22; font-family:monospace; padding:3px 6px;">' + escapeHtml(c.reqid) + '</td></tr>');
        }
        if(c.url){
            metaRows.push('<tr><td style="color:#808e9b; padding:3px 6px;">URL Endpoint:</td><td style="color:#3498db; font-weight:bold; padding:3px 6px;">' + escapeHtml(c.url) + '</td></tr>');
        }
        if(c.page || c.action){
            metaRows.push('<tr><td style="color:#808e9b; padding:3px 6px;">Page / Action:</td><td style="color:#1dd1a1; font-weight:bold; padding:3px 6px;">page=' + escapeHtml(c.page || "-") + ' action=' + escapeHtml(c.action || "-") + '</td></tr>');
        }
        if(c.status){
            metaRows.push('<tr><td style="color:#808e9b; padding:3px 6px;">Status:</td><td style="color:#2ecc71; font-weight:bold; padding:3px 6px;">' + escapeHtml(c.status) + '</td></tr>');
        }
        if(c.length){
            metaRows.push('<tr><td style="color:#808e9b; padding:3px 6px;">Data Size:</td><td style="color:#f1c40f; padding:3px 6px;">' + formatBytes(c.length) + ' (' + c.length + ' bytes)</td></tr>');
        }
        if(c.notification !== undefined){
            metaRows.push('<tr><td style="color:#808e9b; padding:3px 6px;">Notification:</td><td style="color:#f39c12; padding:3px 6px;">' + escapeHtml(String(c.notification)) + '</td></tr>');
        }
        if(c.events_count !== undefined){
            metaRows.push('<tr><td style="color:#808e9b; padding:3px 6px;">Broker Events:</td><td style="color:#9b59b6; padding:3px 6px;">' + escapeHtml(String(c.events_count)) + ' events</td></tr>');
        }

        // Determine Payload / Body
        var payloadTitle = "Payload / Data";
        var payloadObj = null;

        if(dir === "request"){
            payloadTitle = "Request Data (POST Parameters)";
            payloadObj = c.data || {};
        }else if(dir === "response"){
            payloadTitle = "Response Content";
            if(c.response){
                try{
                    payloadObj = JSON.parse(c.response);
                }catch(e){
                    payloadObj = c.response;
                }
            }else{
                payloadObj = c.message || c;
            }
        }else if(dir === "realtime_push"){
            payloadTitle = "Realtime Event Queue";
            payloadObj = c.events || [];
        }else{
            payloadTitle = "Packet Content";
            payloadObj = c;
        }

        var jsonFormatted = (typeof payloadObj === "object") ? JSON.stringify(payloadObj, null, 2) : String(payloadObj);
        var coloredHtml = colorizeJson(jsonFormatted);

        var detailHtml = ''
            + '<div style="margin-bottom: 12px; padding-bottom:8px; border-bottom:1px solid #2c3e50; display:flex; align-items:center;">'
            + headerBadge
            + '<span style="color:#f5f6fa; font-weight:bold; font-size:13px; font-family:monospace;">' + titleText + '</span>'
            + '</div>'
            + '<div style="background:#141b21; border:1px solid #2c3e50; border-radius:3px; margin-bottom:12px; padding:6px 8px;">'
            + '<table style="width:100%; font-size:11px; line-height:1.4;">'
            + metaRows.join("")
            + '</table>'
            + '</div>'
            + '<div style="margin-bottom:6px; font-size:11px; font-weight:bold; color:#63cdda; text-transform:uppercase; letter-spacing:0.5px;">'
            + '<i class="fa fa-code"></i> ' + escapeHtml(payloadTitle)
            + '</div>'
            + '<pre id="wiwik_detail_pre" style="background:#141b21; border:1px solid #2c3e50; border-radius:3px; padding:10px; font-family:Consolas, Monaco, monospace; font-size:11px; line-height:1.4; color:#f5f6fa; max-height:280px; overflow-y:auto; overflow-x:auto; margin:0;">'
            + coloredHtml
            + '</pre>';

        $("#wiwik_event_detail").html(detailHtml);
    };

    window.wiwik_copy_detail_json = function(){
        if(!wiwikSelectedEvent) return;
        var rawText = "";
        var c = wiwikSelectedEvent.raw;
        if(wiwikSelectedEvent.direction === "response" && c.response){
            try{
                rawText = JSON.stringify(JSON.parse(c.response), null, 2);
            }catch(e){
                rawText = String(c.response);
            }
        }else if(wiwikSelectedEvent.direction === "request" && c.data){
            rawText = JSON.stringify(c.data, null, 2);
        }else{
            rawText = JSON.stringify(c, null, 2);
        }

        if(navigator.clipboard && navigator.clipboard.writeText){
            navigator.clipboard.writeText(rawText).then(function(){
                var btn = $("#wiwik_detail_actions button:contains('Copy')");
                btn.html('<i class="fa fa-check" style="color:#2ecc71;"></i> Copied!');
                setTimeout(function(){
                    btn.html('<i class="fa fa-copy"></i> Copy JSON');
                }, 1500);
            });
        }else{
            alert("Clipboard is not supported by your browser.");
        }
    };

    // Export Selected Event to Markdown (.md)
    window.wiwik_export_selected_md = function(){
        if(!wiwikSelectedEvent){
            alert("No event selected.");
            return;
        }

        var ev = wiwikSelectedEvent;
        var c = ev.raw;
        var now = new Date().toISOString().replace("T", " ").substr(0, 19);

        var md = "# Wiwik WSS Event Export\n\n";
        md += "- **Exported At**: " + now + "\n";
        md += "- **Event ID**: #" + ev.id + "\n";
        md += "- **Time**: " + ev.time + "\n";
        md += "- **Direction**: " + ev.direction + " (" + ev.badgeText + ")\n";
        md += "- **Summary**: " + ev.summary + "\n";

        if(c.peer_id || c.username){
            md += "- **Peer**: #" + (c.peer_id || "") + " (@" + (c.username || "") + ")\n";
        }
        if(c.reqid){
            md += "- **Request ID**: `" + c.reqid + "`\n";
        }
        if(c.url){
            md += "- **URL**: `" + c.url + "`\n";
        }
        if(c.page){
            md += "- **Page**: `" + c.page + "`\n";
        }
        if(c.action){
            md += "- **Action**: `" + c.action + "`\n";
        }
        if(c.status){
            md += "- **Status**: `" + c.status + "`\n";
        }
        if(c.length){
            md += "- **Size**: " + formatBytes(c.length) + " (" + c.length + " bytes)\n";
        }

        md += "\n## Payload / Body Content\n\n";

        var bodyStr = "";
        if(ev.direction === "response" && c.response){
            try{
                bodyStr = JSON.stringify(JSON.parse(c.response), null, 2);
            }catch(e){
                bodyStr = String(c.response);
            }
        }else if(ev.direction === "request" && c.data){
            bodyStr = JSON.stringify(c.data, null, 2);
        }else{
            bodyStr = JSON.stringify(c, null, 2);
        }

        md += "```json\n" + bodyStr + "\n```\n\n";
        md += "---\n*Exported via Wiwik (Wss Inspector Kit)*\n";

        var filename = "wiwik-event-" + ev.id + "-" + ev.direction + "-" + Date.now() + ".md";
        downloadMarkdownFile(filename, md);
    };

    // Export All Captured Events to Markdown (.md)
    window.wiwik_export_all_md = function(){
        if(wiwikEvents.length === 0){
            alert("No events captured to export.");
            return;
        }

        var now = new Date().toISOString().replace("T", " ").substr(0, 19);
        var targetInfo = (wiwikCurrentTargetUsername || "Peer") + " (#" + (wiwikCurrentTargetId || "0") + ")";

        var md = "# Wiwik WSS Stream Export Report\n\n";
        md += "- **Target Peer**: " + targetInfo + "\n";
        md += "- **Exported At**: " + now + "\n";
        md += "- **Total Events**: " + wiwikEvents.length + "\n\n";

        // Summary Table
        md += "## Event Timeline\n\n";
        md += "| # | Time | Type | Summary | Request ID | Size |\n";
        md += "|---|------|------|---------|------------|------|\n";

        for(var i = 0; i < wiwikEvents.length; i++){
            var item = wiwikEvents[i];
            var raw = item.raw;
            var reqid = raw.reqid ? ("`" + raw.reqid + "`") : "-";
            var size = raw.length ? formatBytes(raw.length) : "-";
            md += "| " + item.id + " | " + item.time + " | " + item.badgeText + " | " + item.summary.replace(/\|/g, "\\|") + " | " + reqid + " | " + size + " |\n";
        }

        md += "\n---\n\n## Detailed Event Logs\n\n";

        for(var j = 0; j < wiwikEvents.length; j++){
            var ev = wiwikEvents[j];
            var c = ev.raw;
            md += "### " + ev.id + ". " + ev.badgeText + " " + ev.summary + " (" + ev.time + ")\n\n";
            md += "- **Direction**: `" + ev.direction + "`\n";
            if(c.reqid) md += "- **Request ID**: `" + c.reqid + "`\n";
            if(c.url) md += "- **URL**: `" + c.url + "`\n";
            if(c.page) md += "- **Page**: `" + c.page + "`\n";
            if(c.action) md += "- **Action**: `" + c.action + "`\n";
            if(c.status) md += "- **Status**: `" + c.status + "`\n";
            if(c.length) md += "- **Size**: " + formatBytes(c.length) + " (" + c.length + " bytes)\n";

            var body = "";
            if(ev.direction === "response" && c.response){
                try{
                    body = JSON.stringify(JSON.parse(c.response), null, 2);
                }catch(e){
                    body = String(c.response);
                }
            }else if(ev.direction === "request" && c.data){
                body = JSON.stringify(c.data, null, 2);
            }else{
                body = JSON.stringify(c, null, 2);
            }

            md += "\n```json\n" + body + "\n```\n\n";
        }

        md += "---\n*Generated automatically by Wiwik (Wss Inspector Kit)*\n";

        var filename = "wiwik-stream-" + (wiwikCurrentTargetUsername || "stream") + "-" + Date.now() + ".md";
        downloadMarkdownFile(filename, md);
    };

    // Global listener for Wiwik events from WSS
    window.on_wiwik_message = function(content){
        if(!content || !content.type) return;

        // 1. Peers List Response
        if(content.type === "wiwik_peers_response"){
            if(content.status === "denied"){
                $("#wiwik_peer_tbody").html('<tr><td colspan="6" style="text-align:center; color:#c0392b; padding:20px;"><i class="fa fa-ban"></i> ' + escapeHtml(content.message) + '</td></tr>');
                return;
            }
            var peers = content.peers || [];
            $("#wiwik_peer_count").text(peers.length + " Peers");
            if(peers.length === 0){
                $("#wiwik_peer_tbody").html('<tr><td colspan="6" style="text-align:center; padding:20px; color:#7f8c8d;">No connected peers found.</td></tr>');
                return;
            }

            var html = "";
            for(var i = 0; i < peers.length; i++){
                var p = peers[i];
                var badgeRole = (p.access_type === "user") ? '<span class="badge badge-info">User / Member</span>' : '<span class="badge badge-inverse">Guest / Kiosk</span>';
                var selfTag = p.is_self ? ' <span class="label label-success" style="font-size:10px;">(You)</span>' : '';
                html += '<tr>'
                     + '<td style="text-align:center; font-weight:bold;">#' + p.id + '</td>'
                     + '<td><strong><i class="fa fa-user"></i> ' + escapeHtml(p.username) + '</strong>' + selfTag + '<br><small style="color:#777;">' + escapeHtml(p.display_name) + '</small></td>'
                     + '<td>' + badgeRole + '</td>'
                     + '<td><code>' + escapeHtml(p.client_ip) + '</code></td>'
                     + '<td><small>' + escapeHtml(p.connected_at) + '</small></td>'
                     + '<td style="text-align:center;">'
                     + '<button type="button" class="btn btn-mini btn-primary" onclick="wiwik_inspect_peer(' + p.id + ', \'' + escapeHtml(p.username) + '\')">'
                     + '<i class="fa fa-search"></i> Inspect Stream'
                     + '</button>'
                     + '</td>'
                     + '</tr>';
            }
            $("#wiwik_peer_tbody").html(html);
        }

        // 2. Stream Data for Inspected Peer
        else if(content.type === "wiwik_stream"){
            if(wiwikIsPaused) return;

            wiwikEventCounter++;
            var timeStr = content.time || new Date().toLocaleTimeString();
            var dir = content.direction || "info";

            var badgeText = "ℹ️ SYS";
            var badgeBg = "#f39c12";
            var summary = "";
            var searchableExtra = "";

            if(dir === "request"){
                badgeText = "▲ REQ";
                badgeBg = "#3498db";
                summary = (content.page ? (content.page + (content.action ? " → " + content.action : "")) : (content.url || "WebSocket Request"));
                searchableExtra = (content.url || "") + " " + (content.page || "") + " " + (content.action || "") + " " + (content.reqid || "") + " " + JSON.stringify(content.data || {});
            }else if(dir === "response"){
                badgeText = "▼ RESP";
                badgeBg = "#2ecc71";
                summary = "status: " + (content.status || "ok") + (content.length ? " (" + formatBytes(content.length) + ")" : "");
                searchableExtra = (content.reqid || "") + " " + (content.status || "") + " " + (content.response || "");
            }else if(dir === "realtime_push"){
                badgeText = "⚡ PUSH";
                badgeBg = "#9b59b6";
                summary = "Push: " + content.notification + " notif, " + content.events_count + " events";
                searchableExtra = JSON.stringify(content.events || []);
            }else if(dir === "handshake"){
                badgeText = "🤝 AUTH";
                badgeBg = "#1abc9c";
                summary = "Handshake @" + (content.username || "user");
                searchableExtra = content.message || "";
            }else if(dir === "realtime_poll"){
                badgeText = "🔄 SYNC";
                badgeBg = "#34495e";
                summary = "Realtime sync poll";
            }else if(dir === "ping"){
                badgeText = "⏱️ PING";
                badgeBg = "#7f8c8d";
                summary = "Ping heartbeat";
            }else if(dir === "disconnect"){
                badgeText = "❌ DISC";
                badgeBg = "#e74c3c";
                summary = "Peer disconnected";
            }else{
                badgeText = "ℹ️ INFO";
                badgeBg = "#f39c12";
                summary = content.message || "System event";
                searchableExtra = content.message || "";
            }

            var eventObj = {
                id: wiwikEventCounter,
                time: timeStr,
                direction: dir,
                badgeText: badgeText,
                badgeBg: badgeBg,
                summary: summary,
                searchText: searchableExtra,
                raw: content
            };

            wiwikEvents.push(eventObj);

            // Remove initial empty placeholder if present
            $("#wiwik_list_empty").remove();

            // Append compact item to Left Panel list
            var itemHtml = ''
                + '<div class="wiwik-event-item" id="wiwik_ev_' + eventObj.id + '" data-id="' + eventObj.id + '" data-dir="' + escapeHtml(dir) + '" onclick="wiwik_select_event(' + eventObj.id + ')" '
                + 'style="padding: 8px 10px; border-bottom: 1px solid rgba(255,255,255,0.05); cursor: pointer; font-size: 11px; display: flex; align-items: center; justify-content: space-between; transition: background 0.15s ease;">'
                + '<div style="display:flex; align-items:center; gap:6px; overflow:hidden; white-space:nowrap; text-overflow:ellipsis;">'
                + '<span style="background:' + badgeBg + '; color:#fff; font-size:10px; font-weight:bold; padding:1px 5px; border-radius:3px; flex-shrink:0;">' + badgeText + '</span>'
                + '<span style="color:#d2dae2; overflow:hidden; text-overflow:ellipsis;" title="' + escapeHtml(summary) + '">' + escapeHtml(summary) + '</span>'
                + '</div>'
                + '<div style="color:#808e9b; font-size:10px; margin-left:8px; flex-shrink:0;">' + escapeHtml(timeStr) + '</div>'
                + '</div>';

            $("#wiwik_event_list").append(itemHtml);

            // Apply active filters to the new item
            var filterVal = $("#wiwik_filter_type").val() || "all";
            var query = ($("#wiwik_search_input").val() || "").toLowerCase().trim();
            var shouldShow = true;

            if(filterVal === "request" && dir !== "request") shouldShow = false;
            else if(filterVal === "response" && dir !== "response") shouldShow = false;
            else if(filterVal === "realtime_push" && dir !== "realtime_push") shouldShow = false;
            else if(filterVal === "ping" && dir !== "ping") shouldShow = false;
            else if(filterVal === "other" && (dir === "request" || dir === "response" || dir === "realtime_push" || dir === "ping")) shouldShow = false;

            if(shouldShow && query !== ""){
                var fullSearch = (summary + " " + dir + " " + timeStr + " " + searchableExtra).toLowerCase();
                if(fullSearch.indexOf(query) === -1){
                    shouldShow = false;
                }
            }

            if(!shouldShow){
                $("#wiwik_ev_" + eventObj.id).hide();
            }

            // Update counters
            $("#wiwik_stream_count").text(wiwikEvents.length + " events");
            var visibleCount = $(".wiwik-event-item:visible").length;
            $("#wiwik_list_counter").text(visibleCount + " items");

            // Auto-scroll list if user has not selected an item
            if(!wiwikSelectedEvent){
                var listContainer = $("#wiwik_event_list");
                listContainer.scrollTop(listContainer[0].scrollHeight);
            }
        }
    };

    // Auto re-attach inspection if WSS reconnected
    $(window).on("smis_ws_connected", function(){
        updateBadge();
        if(wiwikCurrentTargetId !== null){
            var client = getWSClient();
            if(client){
                client.send("wiwik_inspect", {
                    target_id: wiwikCurrentTargetId,
                    target_username: wiwikCurrentTargetUsername || ""
                });
            }
        }
    });

    $(window).on("smis_ws_disconnected", function(){
        updateBadge();
    });

    // Initialize when tab opens
    $(document).ready(function(){
        window.wiwik_fetch_peers();
    });

})(window);
