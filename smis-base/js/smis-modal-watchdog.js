(function($){
    var modalCheckerInterval = null;
    var modalCleanupTimeout = null;

    function getActiveModalCount() {
        return $(".modal.in:visible").length;
    }

    function cleanupWarningBackdrops() {
        var activeModalCount = getActiveModalCount();
        var $backdrops = $(".modal-backdrop");

        if (activeModalCount <= 0) {
            if ($backdrops.length > 0) {
                var bCount = $backdrops.length;
                $backdrops.remove();
                console.log("[smis-modal-watchdog.js - cleanupWarningBackdrops] Membersihkan " + bCount + " backdrop yatim (orphan backdrop) karena tidak ada modal aktif.");
            }
            $("body").removeClass("modal-open");
            return;
        }

        if ($backdrops.length > 1) {
            var dupCount = $backdrops.length - 1;
            $backdrops.not(":last").remove();
            $backdrops = $(".modal-backdrop");
            console.log("[smis-modal-watchdog.js - cleanupWarningBackdrops] Menghapus " + dupCount + " backdrop ganda/bertumpuk (hanya mempertahankan backdrop teratas).");
        }

        if ($backdrops.length > 0) {
            $backdrops
                .last()
                .addClass("in")
                .show();
        }

        $("body").addClass("modal-open");
    }

    function queueBackdropCleanup(delay) {
        if (modalCleanupTimeout !== null) {
            window.clearTimeout(modalCleanupTimeout);
        }
        modalCleanupTimeout = window.setTimeout(function(){
            modalCleanupTimeout = null;
            cleanupWarningBackdrops();
        }, delay || 150);
    }

    window.cleanup_warning_backdrops = cleanupWarningBackdrops;

    window.smis_modal_checker = {
        run: cleanupWarningBackdrops,
        start: function(){
            if (modalCheckerInterval !== null) {
                return;
            }

            queueBackdropCleanup(0);
            modalCheckerInterval = window.setInterval(cleanupWarningBackdrops, 5000);
        }
    };

    $(document).on("shown.bs.modal shown", function(e){
        var modalId = (e.target && e.target.id) ? ("#" + e.target.id) : (e.target ? ("." + (e.target.className || "").split(" ").join(".")) : "modal");
        console.log("[smis-modal-watchdog.js - on(shown.bs.modal)] Modal terbuka: " + modalId);
        queueBackdropCleanup(1000);
    });

    $(document).on("hidden.bs.modal hidden", function(e){
        var modalId = (e.target && e.target.id) ? ("#" + e.target.id) : (e.target ? ("." + (e.target.className || "").split(" ").join(".")) : "modal");
        console.log("[smis-modal-watchdog.js - on(hidden.bs.modal)] Modal baru saja di-close/hide: " + modalId);
        queueBackdropCleanup(1000);
    });

    $(function(){
        window.smis_modal_checker.start();
    });
})(jQuery);
