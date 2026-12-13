$(document).ready(function(){
    function syncWssRealtimeOption(){
        var $wssCheckbox = $("#smis-web-ws-enable");
        var $realtimeSelect = $("#smis-realtime");
        if($wssCheckbox.length === 0 || $realtimeSelect.length === 0){
            return;
        }

        var isWssChecked = $wssCheckbox.is(":checked");
        var $optImmediately = $realtimeSelect.find("option[value='1000']");

        if(!isWssChecked){
            if($realtimeSelect.val() === "1000"){
                $realtimeSelect.val("30000");
            }
            if($optImmediately.length > 0){
                $optImmediately.prop("disabled", true).hide();
            }
        } else {
            if($optImmediately.length > 0){
                $optImmediately.prop("disabled", false).show();
            } else {
                $realtimeSelect.prepend('<option value="1000">Immediately (Must Use WSS)</option>');
            }
        }
    }

    $(document).on("change", "#smis-web-ws-enable", function(){
        syncWssRealtimeOption();
    });

    syncWssRealtimeOption();
});
