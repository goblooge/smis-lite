/**
 * KioskApi.examples.js
 * ======================================================
 * FULL REFERENCE FILE
 * Shows ALL KioskApi commands with explanations
 *
 * Requirements:
 *  - jQuery loaded
 *  - KioskApi.js loaded BEFORE this file
 *  - ServerListener running on kiosk
 */

/* =====================================================
 * 1) INITIALIZATION (REQUIRED ONCE)
 * -----------------------------------------------------
 * url  : kiosk IP or hostname
 * port : kiosk server port
 * code : secret auth code (used for MD5 token)
 * ===================================================== */

KioskApi.init({
    url: locker.get("gz-kiosk-url"),     // e.g. "192.168.1.50"
    port: locker.get("gz-kiosk-port"),   // e.g. 8080
    code: locker.get("gz-kiosk-code")    // shared secret
});

/* =====================================================
 * 2) MACHINE INFORMATION
 * ===================================================== */

/**
 * Get kiosk machine name
 * Response example: { machine: "KIOSK_01" }
 */
KioskApi.getMachine().then(function (res) {
    alert("Machine name: " + res.machine);
    console.log(res);
});

/* =====================================================
 * 3) MACHINE CONTROL
 * ===================================================== */

/**
 * Start the kiosk machine (enable bill/coin acceptors)
 */
KioskApi.runMachine().then(function (res) {
    alert("Machine started");
    console.log(res);
});

/**
 * Stop the kiosk machine gracefully
 * comment: reason for stopping
 */
KioskApi.stopMachine("User pressed stop").then(function (res) {
    alert("Machine stopped");
    console.log(res);
});

/**
 * Disable the kiosk (used for maintenance or error state)
 * comment: displayed/logged reason
 */
KioskApi.disableMachine("Maintenance mode").then(function (res) {
    alert("Machine disabled");
    console.log(res);
});

/**
 * Reset the kiosk session (clears current state)
 */
KioskApi.resetMachine().then(function (res) {
    alert("Machine reset completed");
    console.log(res);
});

/* =====================================================
 * 4) MONEY & TRANSACTIONS
 * ===================================================== */

/**
 * Get current inserted money
 * Response example: { money: 12.50 }
 */
KioskApi.getMoney().then(function (res) {
    alert("Current money: " + res.money);
    console.log(res);
});

/**
 * Commit transaction (finalize payment)
 * value    : amount to commit
 * currency : ISO currency code (e.g. USD, EUR)
 */
KioskApi.commitTransaction(5.00, "USD").then(function (res) {
    alert("Transaction committed");
    console.log(res);
});

/**
 * Payout money from smart payout
 * pay  : amount
 * guid : unique transaction id
 */
KioskApi.payoutMachine(10.00, "GUID-001").then(function (res) {
    alert("Payout requested");
    console.log(res);
});

/**
 * Payout coins from hopper
 * pay : number of coins or value (depends on config)
 */
KioskApi.payoutHopper(5).then(function (res) {
    alert("Hopper payout executed");
    console.log(res);
});

/* =====================================================
 * 5) ROUTING (COIN / NOTE)
 * ===================================================== */

/**
 * Route banknote
 * value      : note value
 * to_cashbox : true = cashbox, false = payout
 */
KioskApi.routeNote(5.00, true).then(function (res) {
    alert("Note routed to cashbox");
    console.log(res);
});

/**
 * Route coin
 * value      : coin value
 * to_cashbox : true = cashbox, false = payout
 */
KioskApi.routeCoin(1.00, false).then(function (res) {
    alert("Coin routed to payout");
    console.log(res);
});

/* =====================================================
 * 6) PRINTER FUNCTIONS
 * ===================================================== */

/**
 * Print plain text (receipt)
 * text : raw printable text
 */
KioskApi.printText("THANK YOU\nPLEASE COME AGAIN").then(function (res) {
    alert("Text printed");
    console.log(res);
});

/**
 * Print PDF from URL
 * url : publicly accessible PDF URL
 */
KioskApi.printPDF("https://example.com/receipt.pdf").then(function (res) {
    alert("PDF printed");
    console.log(res);
});

/**
 * Print web page
 * url : page URL to print
 */
KioskApi.printURL("https://example.com/print.html").then(function (res) {
    alert("URL printed");
    console.log(res);
});

/**
 * Send raw printer command
 * cmd : printer-specific command string
 */
KioskApi.printCMD("RAW_PRINTER_COMMAND").then(function (res) {
    alert("Printer CMD sent");
    console.log(res);
});

/* =====================================================
 * 7) SCANNER
 * ===================================================== */

/**
 * Run scanner
 * model    : "color" or "mono"
 * quantity : number of pages
 */
KioskApi.runScanner("color", 2).then(function (res) {
    alert("Scanner started");
    console.log(res);
});

/* =====================================================
 * 8) AI / VOICE FUNCTIONS
 * ===================================================== */

/**
 * Speak text using AI voice
 * sentence : text to speak
 * needwait : true = wait until finished
 * md5      : unique voice session id
 */
KioskApi.speakByAI(
    "Welcome to the kiosk",
    true,
    "AI-VOICE-001"
).then(function (res) {
    alert("AI finished speaking");
    console.log(res);
});

/**
 * Ask user a question using AI
 * question : question text
 * context  : background context
 * code     : unique question id
 */
KioskApi.askingByAI(
    "Do you want a receipt?",
    "Payment completed",
    "ASK-001"
).then(function (res) {
    alert("AI question asked");
    console.log(res);
});

/**
 * Send AI answer
 * context : answer text
 * md5     : related session id
 */
KioskApi.answerByAI(
    "Yes, print receipt",
    "ANS-001"
).then(function (res) {
    alert("AI answered");
    console.log(res);
});

/**
 * Stop AI voice output
 * md5 : session id to stop
 */
KioskApi.silentByAI("AI-VOICE-001").then(function (res) {
    alert("AI silenced");
    console.log(res);
});

/* =====================================================
 * 9) ROBOT & SERIAL
 * ===================================================== */

/**
 * Send robot / keyboard command
 * cmd : e.g. "[K]ENTER", "[S]CTRL+C"
 */
KioskApi.runRobot("[K]ENTER").then(function (res) {
    alert("Robot command sent");
    console.log(res);
});

/**
 * Send serial command
 * command : serial data
 * port    : COM port name (optional)
 */
KioskApi.sendSerialCommand("OPEN_DOOR", "COM3").then(function (res) {
    alert("Serial command sent");
    console.log(res);
});

/* =====================================================
 * 10) BROWSER CONTROL
 * ===================================================== */

/**
 * Set kiosk browser type
 * browser : chrome / edge / firefox / etc
 */
KioskApi.setBrowserType("chrome").then(function (res) {
    alert("Browser type set");
    console.log(res);
});

/**
 * Get current browser type
 */
KioskApi.getBrowserType().then(function (res) {
    alert("Browser type: " + res.browser);
    console.log(res);
});

/**
 * Set browser zoom ratio
 * zoom : e.g. "120%"
 */
KioskApi.setZoomRatio("120%").then(function (res) {
    alert("Zoom updated");
    console.log(res);
});

/**
 * Get browser zoom ratio
 */
KioskApi.getZoomRatio().then(function (res) {
    alert("Current zoom: " + res.zoom);
    console.log(res);
});

/* ===================== END OF REFERENCE ===================== */
