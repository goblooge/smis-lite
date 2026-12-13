<?php 
$base_url = get_base_url();
$frontpage_url = $base_url."index.php?smis-frontpage=0&&desk=";
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Desk Scanner</title>
    <link rel="stylesheet" href="<?php echo $base_url; ?>smis-framework/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo $base_url; ?>smis-framework/bootstrap/css/bootstrap-responsive.min.css">
    <link rel="stylesheet" href="<?php echo $base_url; ?>smis-libs-out/fontawesome/css/all.css">
    <style>
        :root{
            --accent:#ffff00;
            --accent-text:#222222;
            --dark:#222222;
            --light:#f6f6f6;
            --line:#dcdcdc;
        }
        *{box-sizing:border-box;}
        body{
            margin:0;
            font-family:Arial,Helvetica,sans-serif;
            background:linear-gradient(180deg,#ffffff 0%,#fffef2 45%,#f6f6f6 100%);
            color:var(--dark);
        }
        .page{
            min-height:100vh;
            padding:24px 18px 36px;
            max-width:720px;
            margin:0 auto;
        }
        .brand{
            text-align:center;
            margin-bottom:20px;
        }
        .brand img{
            width:84px;
            height:auto;
            margin-bottom:10px;
        }
        .brand h1{
            margin:0;
            font-size:34px;
        }
        .brand p{
            margin:8px 0 0;
            font-size:16px;
            color:#555;
        }
        .card{
            background:#fff;
            border:1px solid var(--line);
            border-radius:24px;
            padding:18px;
            box-shadow:0 12px 40px rgba(0,0,0,.08);
        }
        .status{
            margin-top:16px;
            padding:14px 16px;
            background:#fffef2;
            border:1px solid #ffff00;
            border-radius:16px;
            font-weight:700;
            text-align:center;
        }
        .actions{
            display:flex;
            gap:12px;
            margin-top:16px;
            flex-wrap:wrap;
        }
        .btn{
            flex:1;
            min-width:160px;
            border:none;
            border-radius:18px;
            padding:16px 18px;
            font-size:18px;
            font-weight:700;
            cursor:pointer;
        }
        .btn-primary{
            background:var(--accent);
            color:var(--accent-text);
        }
        .btn-secondary{
            background:#fff;
            color:var(--dark);
            border:1px solid var(--line);
        }
        .manual{
            margin-top:18px;
            display:grid;
            gap:12px;
        }
        .manual label{
            font-weight:700;
        }
        .manual input{
            width:100%;
            border:1px solid #ccc;
            border-radius:16px;
            padding:16px;
            font-size:22px;
            text-transform:uppercase;
        }
        .hint{
            margin-top:12px;
            font-size:14px;
            color:#666;
            line-height:1.5;
        }
        #qrscanner{display:none;}
        #qrscanner .modal{
            display:block;
            position:fixed;
            inset:0;
            background:rgba(0,0,0,.65);
            overflow:auto;
            z-index:9999;
        }
        #qrscanner .modal-dialog{
            width:min(92vw,560px);
            margin:30px auto;
        }
        #qrscanner .modal-content{
            border-radius:24px;
            overflow:hidden;
        }
        #qrscanner .modal-header{
            background:var(--accent);
            color:var(--accent-text);
            padding:16px 20px;
        }
        #qrscanner .modal-header h3{
            margin:0;
            font-size:24px;
        }
        #qrscanner .modal-body{
            padding:18px;
            text-align:center;
        }
        #qrscanner_area canvas{
            width:100%;
            max-width:420px;
            height:auto;
            border-radius:18px;
            background:#111;
        }
        #qrscanner_camera,
        #qrscanner_result{
            width:100%;
            margin-top:12px;
            border-radius:12px;
            min-height:46px;
            padding:10px 12px;
            font-size:16px;
        }
        #qrscanner .qr-actions{
            display:flex;
            gap:10px;
            margin-top:14px;
            justify-content:center;
            flex-wrap:wrap;
        }
        #qrscanner .qr-actions .btn{
            min-width:140px;
        }
    </style>
</head>
<body>
    <div class="page">
        <div class="brand">
            <img src="<?php echo $base_url; ?>menuman/resource/image/icon-192x192.png" alt="MegaPOS">
            <h1>Desk Scanner</h1>
            <p>Scan the desk QR code, then we will open the ordering frontpage automatically.</p>
        </div>

        <div class="card">
            <div id="scan-status" class="status">Tap "Start Camera" and point it to the desk QR code.</div>

            <div class="actions">
                <button class="btn btn-primary" id="start-scan" type="button">Start Camera</button>
                <button class="btn btn-secondary" id="go-frontpage" type="button">Open Frontpage</button>
            </div>

            <div class="manual">
                <label for="desk-code">Manual Desk Number</label>
                <input id="desk-code" type="text" placeholder="D001" autocomplete="off">
                <button class="btn btn-primary" id="manual-submit" type="button">Use This Desk</button>
            </div>

            <div class="hint">
                Supported QR content: full frontpage URL with `desk=...`, raw desk code like `D001`, or desk number only.
            </div>
        </div>
    </div>

    <div id="qrscanner">
        <div class="modal">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h3>Desk Scanner</h3>
                    </div>
                    <div class="modal-body">
                        <div id="qrscanner_area"></div>
                        <select id="qrscanner_camera"></select>
                        <input id="qrscanner_result" type="text" placeholder="Scanned result will appear here">
                        <div class="qr-actions">
                            <button class="btn btn-primary" type="button" id="qrscanner_use">Use Result</button>
                            <button class="btn btn-default" type="button" id="qrscanner_cancel">Close</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="<?php echo $base_url; ?>smis-framework/jquery/jquery-2.1.1.min.js"></script>
    <script src="<?php echo $base_url; ?>smis-framework/bootstrap/js/bootstrap.min.js"></script>
    <script src="<?php echo $base_url; ?>smis-base/js/smis-base-smodal.js"></script>
    <script src="<?php echo $base_url; ?>smis-base/js/smis-base-qrscanner.js"></script>
    <script>
        (function(){
            var baseUrl = <?php echo json_encode($frontpage_url); ?>;
            var statusBox = document.getElementById("scan-status");
            var deskInput = document.getElementById("desk-code");

            function setStatus(message){
                statusBox.textContent = message;
            }

            function normalizeDesk(raw){
                if(!raw){
                    return "";
                }
                raw = String(raw).trim();
                if(raw === ""){
                    return "";
                }

                try{
                    if(raw.indexOf("http://") === 0 || raw.indexOf("https://") === 0){
                        var url = new URL(raw);
                        var deskFromUrl = url.searchParams.get("desk");
                        if(deskFromUrl){
                            raw = deskFromUrl;
                        }
                    }
                }catch(err){}

                if(raw.indexOf("desk=") !== -1){
                    var matchedDesk = raw.match(/desk=([A-Za-z0-9_-]+)/i);
                    if(matchedDesk && matchedDesk[1]){
                        raw = matchedDesk[1];
                    }
                }

                raw = raw.toUpperCase().replace(/[^A-Z0-9]/g,"");
                if(/^D\d+$/.test(raw)){
                    var onlyNumber = raw.replace(/^D/,"");
                    return "D" + onlyNumber.padStart(3,"0");
                }
                if(/^\d+$/.test(raw)){
                    return "D" + raw.padStart(3,"0");
                }
                return raw;
            }

            function redirectDesk(raw){
                var deskCode = normalizeDesk(raw);
                if(!/^D\d{3,}$/.test(deskCode)){
                    setStatus("Desk code not recognized. Try scanning again or type it manually.");
                    return;
                }
                deskInput.value = deskCode;
                setStatus("Desk " + deskCode + " selected. Redirecting...");
                try{
                    _qrscanner.scan_cancel();
                }catch(err){}
                window.location.href = baseUrl + encodeURIComponent(deskCode);
            }

            function startScanner(){
                setStatus("Opening camera scanner...");
                _qrscanner.setAutoAction(true);
                _qrscanner.setOnSuccess(function(result){
                    redirectDesk(result);
                });
                _qrscanner.show("Scan Desk QR Code");
            }

            function useScannerResult(){
                redirectDesk(document.getElementById("qrscanner_result").value);
            }

            document.getElementById("start-scan").addEventListener("click", startScanner);
            document.getElementById("go-frontpage").addEventListener("click", function(){
                try{
                    _qrscanner.scan_cancel();
                }catch(err){}
                window.location.href = <?php echo json_encode($base_url."index.php?smis-frontpage=0"); ?>;
            });
            document.getElementById("manual-submit").addEventListener("click", function(){
                redirectDesk(deskInput.value);
            });
            document.getElementById("qrscanner_use").addEventListener("click", useScannerResult);
            document.getElementById("qrscanner_cancel").addEventListener("click", function(){
                _qrscanner.scan_cancel();
                setStatus("Scanner closed. You can type the desk number manually.");
            });
            deskInput.addEventListener("keydown", function(e){
                if(e.key === "Enter"){
                    e.preventDefault();
                    redirectDesk(deskInput.value);
                }
            });
            window.addEventListener("beforeunload", function(){
                try{
                    _qrscanner.scan_cancel();
                }catch(err){}
            });
        })();
    </script>
</body>
</html>
