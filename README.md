# SMIS Lite

A lightweight, portfolio-ready edition of the **SMIS** PHP modular framework, stripped down to the minimal core required to run example modules such as **`menuman`** and **`kiosk-machine`**.

## What Is Included

- **`index.php`** — Main entry point (routing, session, auth, AJAX, direct access, virtual path, uploads/downloads).
- **`smis-framework/`** — Core MVC/UI/DB engine (`Database`, `DBTable`, `DBResponder`, `DBReport`, adapters, UI base & composite components, `SettingsBuilder`, `Plugin`, `User`, `QueryLog`, `ResponsePackage`, Bootstrap & jQuery assets).
- **`smis-base/`** — Core runtime PHP handlers, helper functions, CSS/JS assets, and only the 23 base classes used by `menuman`, `kiosk-machine`, and core SMIS (`MasterTemplate`, `MasterSlaveTemplate`, `AppServiceTemplate`, `AppServiceResponder`, `AppResponsePackage`, `DBCreator`, `DirectAccessManager`, `ExcelResponder`, `HelperData`, `MessageBrokerManager`, `Notification`, `PasswordSecurity`, `PatronManager`, `Policy`, `PrintSpooler`, `SessionResponder`, `TableText`, `UserManager`, `Captcha`, `DeviceLocker`, `Locker`, `LoginThrottler`, `SmisMemCache`).
- **`smis-administrator/`** — Minimal admin module for installation, user/patron management, plugin management, settings, printer spooling, virtual path & `.htaccess` handling.
- **`smis-theme/`** — Core default CSS themes.
- **`smis-tools/`** — Minimal `send_mail` helper used by `menuman`.

## What Is Excluded

- All Service Bus / RPC / Distributed Autonomous Node components (`smis-serverbus`, `smis-service*`, `smis-framework/smis/service`, `smis-framework/smis/connection`, `MasterServiceTemplate`, `MasterSlaveServiceTemplate`, `ManualService`, `ServiceProviderList`, `AutonomousNodeServer`, `deploy-servicebus.sh`).
- Standalone daemon/WebSocket/cronjob runners (`websocket.php`, `cronjob_service.php`, `deploy-wss.sh`, `deploy-cronjob.sh`, `smis-base/daemon`, `smis-ws-runner.php`, `smis-terminal-invoker.php`).
- Unrelated proprietary plugins and dev tools (`smis-ai`, `smis-idev`, `smis-docs`, `smis-prototype`, `smis-libs-maps`, `ioncube.sh`, multisite scripts, and other business apps).
- Third-party vendor libraries (`smis-libs-out/`). If running full features locally (icons, PDF receipts, Excel export, QR generation/scanning, SMTP mail), install the required third-party packages (`fontawesome`, `jquery-mask`, `mpdf-7.1.0`, `php-excel`, `php-mailer`, `phpqrcode`, `qrcode`) into `smis-libs-out/`.

## Included Example Modules

- **`menuman/`** — Restaurant / menu management & online ordering module.
- **`kiosk-machine/`** — Self-service kiosk machine management & cash/command monitoring module.

## Quick Start

1. Copy `smis-config.php.example` to `smis-config.php` and configure your MySQL database (or open the app in a browser to run the built-in installer).
2. Start the local PHP server:
   ```bash
   ./server.sh
   ```
3. Log in as administrator and activate `menuman` and `kiosk-machine` from **Plugins Management**.
