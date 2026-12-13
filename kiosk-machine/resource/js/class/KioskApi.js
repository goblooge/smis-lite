/**
 * KioskApi.js
 * ==========================================================
 * Full jQuery client for Goblooge Kiosk Server
 * - Global init() configuration
 * - Self contained MD5
 * - authdate + MD5(timestamp#code)
 *
 * Requires: jQuery
 */

var KioskApi = (function () {

    /* ===================== INTERNAL STATE ===================== */

    var _cfg = {
        url: null,
        port: null,
        code: null
    };

    /* ===================== MD5 ===================== */

    function MD5(str) {
        function r(x, c) { return (x << c) | (x >>> (32 - c)); }
        function a(x, y) {
            var l = (x & 0xffff) + (y & 0xffff);
            var h = (x >> 16) + (y >> 16) + (l >> 16);
            return (h << 16) | (l & 0xffff);
        }
        function f(x, y, z) { return (x & y) | (~x & z); }
        function g(x, y, z) { return (x & z) | (y & ~z); }
        function h(x, y, z) { return x ^ y ^ z; }
        function i(x, y, z) { return y ^ (x | ~z); }

        function ff(a1,b1,c1,d1,x,s,t){return a(r(a(a1,a(f(b1,c1,d1),a(x,t))),s),b1);}
        function gg(a1,b1,c1,d1,x,s,t){return a(r(a(a1,a(g(b1,c1,d1),a(x,t))),s),b1);}
        function hh(a1,b1,c1,d1,x,s,t){return a(r(a(a1,a(h(b1,c1,d1),a(x,t))),s),b1);}
        function ii(a1,b1,c1,d1,x,s,t){return a(r(a(a1,a(i(b1,c1,d1),a(x,t))),s),b1);}

        function words(s){
            var w = [];
            for (var j = 0; j < s.length * 8; j += 8)
                w[j >> 5] |= (s.charCodeAt(j / 8) & 255) << (j % 32);
            return w;
        }

        function hex(n){
            var s = "";
            for (var j = 0; j < 4; j++)
                s += ("0" + ((n >> (j * 8)) & 255).toString(16)).slice(-2);
            return s;
        }

        str = unescape(encodeURIComponent(str));
        var x = words(str);
        var a0 = 0x67452301, b0 = 0xefcdab89, c0 = 0x98badcfe, d0 = 0x10325476;

        for (var k = 0; k < x.length; k += 16) {
            var A = a0, B = b0, C = c0, D = d0;

            a0 = ff(a0,b0,c0,d0,x[k],7,0xd76aa478);
            d0 = ff(d0,a0,b0,c0,x[k+1],12,0xe8c7b756);
            c0 = ff(c0,d0,a0,b0,x[k+2],17,0x242070db);
            b0 = ff(b0,c0,d0,a0,x[k+3],22,0xc1bdceee);

            a0 = gg(a0,b0,c0,d0,x[k+1],5,0xf61e2562);
            d0 = gg(d0,a0,b0,c0,x[k+6],9,0xc040b340);
            c0 = gg(c0,d0,a0,b0,x[k+11],14,0x265e5a51);
            b0 = gg(b0,c0,d0,a0,x[k],20,0xe9b6c7aa);

            a0 = hh(a0,b0,c0,d0,x[k+5],4,0xfffa3942);
            d0 = hh(d0,a0,b0,c0,x[k+8],11,0x8771f681);
            c0 = hh(c0,d0,a0,b0,x[k+11],16,0x6d9d6122);
            b0 = hh(b0,c0,d0,a0,x[k+14],23,0xfde5380c);

            a0 = ii(a0,b0,c0,d0,x[k],6,0xf4292244);
            d0 = ii(d0,a0,b0,c0,x[k+7],10,0x432aff97);
            c0 = ii(c0,d0,a0,b0,x[k+14],15,0xab9423a7);
            b0 = ii(b0,c0,d0,a0,x[k+5],21,0xfc93a039);

            a0 = a(a0, A); b0 = a(b0, B); c0 = a(c0, C); d0 = a(d0, D);
        }

        return (hex(a0) + hex(b0) + hex(c0) + hex(d0)).toLowerCase();
    }

    /* ===================== CORE ===================== */

    function pad(x) { return x < 10 ? "0" + x : x; }

    function auth() {
        if (!_cfg.url || !_cfg.port || !_cfg.code)
            throw "KioskApi not initialized. Call KioskApi.init({...})";

        var d = new Date();
        var ts =
            d.getFullYear() + "-" +
            pad(d.getMonth() + 1) + "-" +
            pad(d.getDate()) + " " +
            pad(d.getHours()) + ":" +
            pad(d.getMinutes()) + ":" +
            pad(d.getSeconds());

        return {
            date: encodeURIComponent(ts),
            token: MD5(ts + "#" + _cfg.code)
        };
    }

    function call(req, data) {
        var a = auth();
        var url = "http://" + _cfg.url + ":" + _cfg.port +
            "/?request=" + req +
            "&&authdate=" + a.date +
            "&&authtoken=" + a.token;

        return $.post(url, data || {}).then(function (r) {
            try { return $.parseJSON(r); }
            catch (e) { return { error: "INVALID_JSON", raw: r }; }
        });
    }

    /* ===================== PUBLIC API ===================== */

    return {

        /* INIT */
        init: function (cfg) {
            _cfg.url = cfg.url;
            _cfg.port = cfg.port;
            _cfg.code = cfg.code;
        },

        /* MACHINE */
        getMachine: () => call("get_machine"),
        runMachine: () => call("run_machine"),
        stopMachine: m => call("stop_machine", { comment: m || "" }),
        disableMachine: m => call("disable_machine", { comment: m || "" }),
        resetMachine: () => call("reset_machine"),

        /* MONEY */
        getMoney: () => call("get_money"),
        commitTransaction: (v, cur) => call("commit_transaction", { value: v, currency: cur }),
        payoutMachine: (p, g) => call("payout_machine", { pay: p, guid: g }),
        payoutHopper: p => call("payout_hopper", { pay: p }),

        /* ROUTING */
        routeNote: (v, b) => call("route_note", { value: v, to_cashbox: b ? 1 : 0 }),
        routeCoin: (v, b) => call("route_coin", { value: v, to_cashbox: b ? 1 : 0 }),

        /* PRINTER */
        printText: t => call("print_text", { text: t }),
        printPDF: u => call("print_pdf", { url: u }),
        printURL: u => call("print_url", { url: u }),
        printCMD: c => call("print_cmd", { cmd: c }),

        /* SCANNER */
        runScanner: (m, q) => call("run_scanner", { model: m || "mono", quantity: q || 1 }),

        /* AI */
        speakByAI: (s, w, md5) => call("speak_by_ai", { sentence: s, needwait: w ? 1 : 0, md5: md5 || "" }),
        askingByAI: (q, ctx, cd) => call("asking_by_ai", { question: q, context: ctx, code: cd }),
        answerByAI: (ctx, md5) => call("answer_by_ai", { context: ctx, md5: md5 || "" }),
        silentByAI: md5 => call("silent_by_ai", { md5: md5 }),

        /* ROBOT / SERIAL */
        runRobot: cmd => call("run_robot", { command: cmd }),
        sendSerialCommand: (cmd, p) => call("send_serial", { command: cmd, port: p || "" }),

        /* BROWSER */
        setBrowserType: b => call("set_browser_type", { browser: b }),
        getBrowserType: () => call("get_browser_type"),
        setZoomRatio: z => call("set_zoom_ratio", { zoom: z }),
        getZoomRatio: () => call("get_zoom_ratio")
    };

})();
