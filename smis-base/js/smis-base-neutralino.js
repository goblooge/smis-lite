/** inject system with NEUTRALIO SYSTEM */
function logLine(type, msg) {
    const line = `[${new Date().toISOString()}] [${type}] ${msg}`;
    window.parent.postMessage({ type, level: " -> ", message: line }, '*');
}

function injectNeutralino() {
    // ---- Keyboard shortcuts ----
    document.addEventListener('keydown', e => {
        if (e.ctrlKey && e.shiftKey) {
            switch (e.key.toLowerCase()) {
                case 'r': window.parent.postMessage({ type: "command", level: " -> ", message: "reload" }, '*'); break;
                case 'v': window.parent.postMessage({ type: "command", level: " -> ", message: "logview" }, '*'); break;
                case 'x': window.parent.postMessage({ type: "command", level: " -> ", message: "exit" }, '*'); break;
                case 't': window.parent.postMessage({ type: "command", level: " -> ", message: "hardreload" }, '*'); break;
            }
        }
    });

    // ---- Console interception ----
    const origLog = console.log, origErr = console.error;
    console.log = (...args) => (logLine("CONSOLE", args.map(a => typeof a==="object"?JSON.stringify(a):a).join(" ")), origLog.apply(console,args));
    console.error = (...args) => (logLine("CONSOLE-ERROR", args.map(a => typeof a==="object"?JSON.stringify(a):a).join(" ")), origErr.apply(console,args));

    // ---- Window error ----
    window.addEventListener("error", e => logLine("ERROR", `${e.message} at ${e.filename}:${e.lineno}:${e.colno}`));

    // ---- Fetch interception ----
    const origFetch = window.fetch;
    window.fetch = async (input, init) => {
        logLine("FETCH", `Request → ${input}`);
        try { const r = await origFetch(input, init); logLine("FETCH", `Response ← ${input} status=${r.status}`); return r; }
        catch(err){ logLine("FETCH", `Error ← ${input} err=${err}`); throw err; }
    };

    // ---- XHR interception ----
    const OrigXHR = window.XMLHttpRequest;
    window.XMLHttpRequest = function() {
        const xhr = new OrigXHR();
        xhr.addEventListener("load", () => logLine("XHR", `Response ← ${xhr.responseURL} status=${xhr.status}`));
        xhr.addEventListener("error", () => logLine("XHR", `Error ← ${xhr.responseURL}`));
        return xhr;
    };

    // ---- WebSocket interception ----
    const OrigWS = window.WebSocket;
    window.WebSocket = function(url, proto) {
        const ws = new OrigWS(url, proto);
        ws.addEventListener("open", () => logLine("WS", `Connected ${url}`));
        ws.addEventListener("error", () => logLine("WS", `Error ${url}`));
        ws.addEventListener("close", e => logLine("WS", `Closed ${url} (code=${e.code}, reason=${e.reason||"n/a"})`));
        ws.addEventListener("message", e => {
            let d = e.data; if(typeof d!=="string") try{d=JSON.stringify(d);}catch{} logLine("WS-IN", `From ${url} → ${d}`);
        });
        const origSend = ws.send;
        ws.send = function(d){ let p=d; if(typeof d!=="string") try{p=JSON.stringify(d);}catch{} logLine("WS-OUT", `To ${url} → ${p}`); return origSend.apply(ws, arguments); };
        return ws;
    };

    initializedWS();
}