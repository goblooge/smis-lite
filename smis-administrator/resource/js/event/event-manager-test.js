/**
 * event-manager-test.js
 * Contains separate handlers for event-pool-test (dialog confirmation) and event-pool-notice (instant toast)
 * Sharing the same JS file, loaded only once by EventPooler.
 */

function eventest(res) {
    var title = (typeof res === "object" && res.title) ? res.title : "Event Pool Test";
    var msg = (typeof res === "object" && res.message) ? res.message : (typeof res === "object" ? JSON.stringify(res) : (res || "Ini adalah test event dialog."));

    // Bersihkan backdrop yatim hanya jika tidak ada modal aktif yang sedang terbuka
    if (typeof $ !== "undefined" && $(".modal.in").length === 0) {
        $(".modal-backdrop").remove();
        $("body").removeClass("modal-open");
    }

    var $dialog = bootbox.dialog({
        title: title,
        message: msg,
        onEscape: function () {
            // Dismiss dari antrean lokal tanpa konfirmasi ke server,
            // sehingga tetap tersimpan sebagai pending di server dan muncul lagi saat reload
            console.log("[event-manager-test.js - eventest] onEscape terpanggil -> dismissCurrent()");
            EventPooler.dismissCurrent();
        },
        buttons: {
            cancel: {
                label: "Batal / Tunda",
                className: "btn-default",
                callback: function () {
                    console.log("[event-manager-test.js - eventest] Tombol 'Batal / Tunda' diklik -> dismissCurrent()");
                    EventPooler.dismissCurrent();
                }
            },
            ok: {
                label: "Selesai (Confirm & Clear)",
                className: "btn-primary",
                callback: function () {
                    // Panggil clearCurrent() secara silent saat selesai/confirm
                    console.log("[event-manager-test.js - eventest] Tombol 'Selesai' diklik -> clearCurrent()");
                    EventPooler.clearCurrent();
                }
            }
        }
    });

    if ($dialog && typeof $dialog.on === "function") {
        $dialog.on("hidden.bs.modal", function () {
            console.log("[event-manager-test.js - eventest] Dialog modal tertutup (hidden.bs.modal)");
            var cur = EventPooler.getCurrent();
            if (cur && cur.event_name === "event-pool-test") {
                console.log("[event-manager-test.js - eventest] Membersihkan currentEvent menggantung via dismissCurrent()");
                EventPooler.dismissCurrent();
            }
        });
    }
}

function eventnotice(res) {
    var title = (typeof res === "object" && res.title) ? res.title : "Event Pool Notice";
    var msg = (typeof res === "object" && res.message) ? res.message : (typeof res === "object" ? JSON.stringify(res) : (res || "Ini adalah notice sekilas."));
    console.log("[event-manager-test.js - eventnotice] Menampilkan toast notice:", title);
    smis_alert(title, msg, "alert-info", 6000);
}

function eventprompt(res) {
    var title = (typeof res === "object" && res.title) ? res.title : "Event Pool Prompt (Non-urgent Confirm)";
    var msg = (typeof res === "object" && res.message) ? res.message : (typeof res === "object" ? JSON.stringify(res) : (res || "Ini adalah prompt konfirmasi non-urgent. Jika di-refresh atau di-skip dianggap selesai."));

    // Bersihkan backdrop yatim hanya jika tidak ada modal aktif yang sedang terbuka
    if (typeof $ !== "undefined" && $(".modal.in").length === 0) {
        $(".modal-backdrop").remove();
        $("body").removeClass("modal-open");
    }

    var $dialog = bootbox.dialog({
        title: title,
        message: msg,
        onEscape: function () {
            // Dismiss dari current, di server sudah terhitung received_user sehingga tidak muncul lagi saat reload
            console.log("[event-manager-test.js - eventprompt] onEscape terpanggil -> dismissCurrent()");
            EventPooler.dismissCurrent();
        },
        buttons: {
            skip: {
                label: "Lewati / Skip",
                className: "btn-default",
                callback: function () {
                    console.log("[event-manager-test.js - eventprompt] Tombol 'Lewati' diklik -> dismissCurrent()");
                    EventPooler.dismissCurrent();
                }
            },
            ok: {
                label: "OK (Confirm & Clear)",
                className: "btn-primary",
                callback: function () {
                    console.log("[event-manager-test.js - eventprompt] Tombol 'OK' diklik -> clearCurrent()");
                    EventPooler.clearCurrent();
                }
            }
        }
    });

    if ($dialog && typeof $dialog.on === "function") {
        $dialog.on("hidden.bs.modal", function () {
            console.log("[event-manager-test.js - eventprompt] Dialog modal tertutup (hidden.bs.modal)");
            var cur = EventPooler.getCurrent();
            if (cur && cur.event_name === "event-pool-prompt") {
                console.log("[event-manager-test.js - eventprompt] Membersihkan currentEvent menggantung via dismissCurrent()");
                EventPooler.dismissCurrent();
            }
        });
    }
}

// Expose globally for SmisInvoker compatibility
if (typeof window !== "undefined") {
    window.eventest = eventest;
    window.eventnotice = eventnotice;
    window.eventprompt = eventprompt;
}

$(document).ready(function () {
    var ep = EventPooler.getInstance();

    // 1. Event Pool Test (need_confirm = 1): Dialog modal sequential urgent (1 clears for all)
    ep.addPoolEvent("smis-administrator", "event-pool-test", eventest);

    // 2. Event Pool Notice (need_confirm = 0): Instant toast alert
    ep.addPoolEvent("smis-administrator", "event-pool-notice", eventnotice);

    // 3. Event Pool Prompt (need_confirm = 3): Non-urgent prompt (dialog modal, but expires on reload)
    ep.addPoolEvent("smis-administrator", "event-pool-prompt", eventprompt);
});
