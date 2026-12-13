<?php

global $db;

function menuman_direct_landing_base_url()
{
    $base = get_base_url();
    if (substr($base, -1) !== "/") {
        $base .= "/";
    }
    return $base;
}

$baseUrl = menuman_direct_landing_base_url();
$newOrderUrl = $baseUrl . "index.php?smis-frontpage=1";
$trackOrderUrl = $baseUrl . "index.php?smis_direct=track_order&sdp=goldtrack&sda=order_status";
$title = getSettings($db, "smis_autonomous_title", "Menu Manager");

echo "<!doctype html>
<html>
<head>
    <meta charset='utf-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1'>
    <title>" . htmlspecialchars($title) . " - Customer Landing</title>
    <style>
        :root{
            --ml-black:#222222;
            --ml-panel:#ffffff;
            --ml-panel-2:#f8f8f8;
            --ml-yellow:#ffff00;
            --ml-yellow-bright:#ffffb8;
            --ml-yellow-soft:#f2f29a;
            --ml-text:#222222;
            --ml-muted:#666666;
            --ml-line:rgba(34,34,34,.12);
        }
        *{box-sizing:border-box}
        body{
            margin:0;
            min-height:100vh;
            font-family:Arial,Helvetica,sans-serif;
            color:var(--ml-text);
            background:
                radial-gradient(circle at top right, rgba(255,255,0,.2), transparent 30%),
                radial-gradient(circle at bottom left, rgba(34,34,34,.05), transparent 26%),
                linear-gradient(180deg, #ffffff 0%, #f6f6f6 100%);
            display:flex;
            align-items:center;
            justify-content:center;
            padding:24px;
        }
        .ml-shell{
            width:min(1100px, 100%);
            padding:32px;
            border-radius:28px;
            background:linear-gradient(180deg, rgba(255,255,255,.98), rgba(248,248,248,.98));
            border:1px solid var(--ml-line);
            box-shadow:0 24px 80px rgba(0,0,0,.12), 0 0 50px rgba(255,255,0,.08);
        }
        .ml-brand{
            font-size:13px;
            letter-spacing:3px;
            text-transform:uppercase;
            color:var(--ml-black);
            margin-bottom:12px;
        }
        .ml-title{
            margin:0;
            font-size:48px;
            line-height:1.04;
            color:var(--ml-black);
        }
        .ml-subtitle{
            margin:14px 0 0;
            color:var(--ml-muted);
            font-size:18px;
            max-width:700px;
            line-height:1.5;
        }
        .ml-grid{
            margin-top:28px;
            display:grid;
            grid-template-columns:repeat(2, minmax(0, 1fr));
            gap:24px;
        }
        .ml-card{
            display:flex;
            min-height:320px;
            border-radius:26px;
            padding:28px;
            text-decoration:none;
            color:inherit;
            position:relative;
            overflow:hidden;
            border:1px solid rgba(34,34,34,.12);
            background:
                linear-gradient(145deg, rgba(255,255,184,.72), rgba(255,255,0,.18) 42%, rgba(255,255,255,.96) 100%),
                linear-gradient(180deg, rgba(255,255,255,.98), rgba(248,248,248,.98));
            box-shadow:0 18px 40px rgba(0,0,0,.1);
            transition:transform .18s ease, box-shadow .18s ease, border-color .18s ease;
        }
        .ml-card::before{
            content:'';
            position:absolute;
            top:18px;
            left:18px;
            right:18px;
            height:78px;
            border-radius:20px;
            background:linear-gradient(180deg, rgba(255,255,255,.92), rgba(255,255,255,0));
            pointer-events:none;
            opacity:.85;
        }
        .ml-card:hover{
            transform:translateY(-4px);
            border-color:rgba(255,255,0,.5);
            box-shadow:0 24px 52px rgba(0,0,0,.14), 0 0 28px rgba(255,255,0,.16);
        }
        .ml-card-inner{
            position:relative;
            z-index:1;
            display:flex;
            flex-direction:column;
            justify-content:space-between;
            width:100%;
            gap:20px;
        }
        .ml-chip{
            display:inline-flex;
            align-items:center;
            justify-content:center;
            width:58px;
            height:58px;
            border-radius:18px;
            background:linear-gradient(180deg, var(--ml-yellow-bright), var(--ml-yellow));
            color:var(--ml-black);
            font-size:26px;
            box-shadow:0 10px 24px rgba(0,0,0,.12);
        }
        .ml-card-title{
            font-size:40px;
            line-height:1.05;
            font-weight:bold;
            color:var(--ml-black);
        }
        .ml-card-copy{
            color:var(--ml-black);
            font-size:18px;
            line-height:1.5;
            max-width:460px;
        }
        .ml-cta{
            display:inline-flex;
            align-items:center;
            gap:10px;
            padding:15px 22px;
            border-radius:999px;
            background:linear-gradient(180deg, var(--ml-yellow-bright), var(--ml-yellow));
            color:var(--ml-black);
            font-weight:bold;
            font-size:17px;
            box-shadow:0 10px 24px rgba(0,0,0,.12);
            align-self:flex-start;
        }
        @media screen and (max-width: 820px){
            .ml-shell{padding:24px}
            .ml-title{font-size:36px}
            .ml-subtitle{font-size:16px}
            .ml-grid{
                grid-template-columns:1fr;
            }
            .ml-card{
                min-height:240px;
            }
            .ml-card-title{
                font-size:32px;
            }
        }
    </style>
</head>
<body>
    <div class='ml-shell'>
        <div class='ml-brand'>" . htmlspecialchars($title) . "</div>
        <h1 class='ml-title'>Welcome</h1>
        <div class='ml-subtitle'>Choose to place a new order or track an existing one. Everything here is designed for your customers with a clean white, yellow, and black experience.</div>
        <div class='ml-grid'>
            <a class='ml-card' href='" . htmlspecialchars($newOrderUrl) . "'>
                <div class='ml-card-inner'>
                    <div>
                        <div class='ml-chip'>+</div>
                        <div class='ml-card-title' style='margin-top:18px;'>New Order</div>
                        <div class='ml-card-copy'>Start a fresh order from the kiosk menu and continue through payment and confirmation.</div>
                    </div>
                    <div class='ml-cta'>Open Menu</div>
                </div>
            </a>
            <a class='ml-card' href='" . htmlspecialchars($trackOrderUrl) . "'>
                <div class='ml-card-inner'>
                    <div>
                        <div class='ml-chip'>&#128269;</div>
                        <div class='ml-card-title' style='margin-top:18px;'>Track Order</div>
                        <div class='ml-card-copy'>Check the latest order progress, receipt detail, and current status using your order number.</div>
                    </div>
                    <div class='ml-cta'>Track Now</div>
                </div>
            </a>
        </div>
    </div>
</body>
</html>";
