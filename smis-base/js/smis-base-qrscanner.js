var _qrscanner = {
    decoder: null, scriptloaded: false, autoaction: false, afterscan_script: null, select_camera: null,
    afterscan(v) {
        console.log("override before you call show !!! " + v, typeof this.afterscan_script);
        if (typeof this.afterscan_script === "function") { console.log("calling afterscan_script script"); this.afterscan_script(v); }
    },
    setDimenstion(w, h) {
        setTimeout(() => { var c = document.getElementById("qr_canvas"); c.width = w; c.height = h; }, 7000);
    },
    setOnSuccess(f) { this.afterscan_script = f; },
    setAutoAction(a) { this.autoaction = a; },
    show(t = "Please Scan Your Card") {
        $("#qrscanner .modal-header h3").html(t);
        $("#qrscanner_area").html(
            '<div><canvas id="qr_canvas" width="320" height="240" style="transform:scale(1,1)"></canvas></div>' +
            '<div class="hide"><img id="qrcode_last_image"></div>'
        );
        $("#qrscanner").smodal("show");
        this.startKeyboardScan();
        if (!this.scriptloaded) {
            $.getScript("smis-libs-out/qrcode/js/qrcodelib.js", () => $.getScript(
                "smis-libs-out/qrcode/js/webcodecamjquery.js",
                () => { this.iniQr(); console.log("script loaded"); }
            ));
        } else { console.log("script already loaded"); this.iniQr(); }
    },
    iniQr() {
        console.log("Start init");
        $("#qrcode_last_image").attr("src", ""); $("#qrscanner_result").val("");
        this.decoder = $("#qr_canvas").WebCodeCamJQuery({
            resultFunction: r => {
                console.log(r);
                $("#qrcode_last_image").attr("src", r.imgData);
                $("#qrscanner_result").val(r.code);
                if (this.autoaction) this.scan_success();
            }
        }).data().plugin_WebCodeCamJQuery;

        this.decoder.buildSelectMenu("#qrscanner_camera");
        $("#qrscanner_camera").on("change", () => this.decoder.stop().play());
        setTimeout(() => { $("#qrscanner_camera").val($("#qrscanner_camera option:last").val()); this.decoder.play(); }, 1000);
    },
    scan_success() {
        this.scan_cancel();
        this.afterscan($("#qrscanner_result").val());
        console.log("SCAN SUCCESS : " + $("#qrscanner_result").val());
    },
    scan_cancel() {
        try { this.decoder.stop(); } catch (e) { console.log("scanner Stop Error " + e); }
        $(document).off("keydown.qrscan"); // stop listening here
        $("#qrscanner").smodal("hide"); this.autoaction = false; 
    },
    startKeyboardScan() {
        this.keyboardBuffer = "";
        $(document).off("keydown.qrscan").on("keydown.qrscan", (e) => {
            if (e.key === "Enter") {
                if (this.keyboardBuffer.length > 3) {
                    console.log("Keyboard QR:", this.keyboardBuffer);
                    $("#qrscanner_result").val(this.keyboardBuffer);
                    if (this.autoaction) this.scan_success();
                }
                this.keyboardBuffer = "";
                return;
            }

            if (e.key.length === 1) {
                this.keyboardBuffer += e.key;
            }

            clearTimeout(this.keyboardTimer);
            this.keyboardTimer = setTimeout(() => {
                this.keyboardBuffer = "";
            }, 200);
        });
    }
};