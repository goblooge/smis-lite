if (typeof (CHECKING_LOCK) === 'undefined') {
    var CHECKING_LOCK;


} else {
    clearTimeout(CHECKING_LOCK);
    CHECKING_LOCK = '';
}
if (typeof (beebTimeOut) === 'undefined') {



} else {
    clearTimeout(beebTimeOut);
    beebTimeOut = '';
}
$(document).ready(function () {
    // CHECKING_LOCK = "DEFINED";
    checking_new_order();
});

function checking_new_order() {
    CHECKING_LOCK = setTimeout(function () {
        clearTimeout(CHECKING_LOCK);

        if (typeof (check_order) === 'undefined') {

        } else {
            if (check_order) {
                check_order = false;

                return;
            }
        }
        var d = {
            page: "menuman",
            action: "checking_new_order"
        }
        console.log('new order call');
        try {

            _droidsmis.periodicCheck(1);
        } catch (error) {

        }
        $.post("", d, function (res) {
            try {

                _droidsmis.periodicCheck(0);
            } catch (error) {

            }
            var content = getContent(res);
            if (_smisdroid.isOnApps()) {

                var cvers = Number(content.vers);
                if (CURRENT_VERSION == 0) {
                    CURRENT_VERSION = cvers;
                } else if (cvers != 0 && CURRENT_VERSION < cvers) {
                    smis_clear_cache(cvers);
                }
            }
            // console.log(current_version+" ==version== "+cvers);
            if (Number(content.total) > 0) {
                var newpage = {
                    page: "menuman",
                    action: "order"
                }

                LoadSmisPage(newpage, false, null);
            } else {
                checking_new_order();
            }
        });
        // checking_new_order();
    }, 5000); //every 1 second
}