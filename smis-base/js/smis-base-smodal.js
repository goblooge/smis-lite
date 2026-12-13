/**
 * 
 * this one to handle the bootstrap overlap flip modal
 * so it will never be overlapped and 
 * stop to make __stack overflow
 * 
 * @author goblooge
 * @since 7 Nov 2014
 * @copyright Nurul Huda <goblooge@gmail.com>
 * @license LGL v3
 * @param $
 */

(function( $ ) {
	var __stack	= new Array();
	var ___curshow	= null;
    $.fn.smodal	= function( action ) {
		var targetId = this.eq(0).attr("id");
		var nextshow = this.selector+"";
		var normalizeBootstrapState = function(selector){
			if(!selector){
				return;
			}
			var $el = $(selector).eq(0);
			var modalData = $el.data("modal");
			if(!modalData){
				return;
			}
			if(modalData.isShown && !$el.hasClass("in") && !$el.is(":visible")){
				modalData.isShown = false;
			}
		};

		if(!nextshow || nextshow=="undefined"){
			nextshow = targetId ? ("#" + targetId) : "";
		}

		if(action=="current"){
    		return ___curshow;
    	}            
		if ( action === "show" && nextshow == ___curshow) {
			if(nextshow=="" || !$(nextshow).length){
				return this;
			}
			if(!$(nextshow).hasClass("in") && !$(nextshow).is(":visible")){
				normalizeBootstrapState(nextshow);
				console.log("[smis-base-smodal.js - smodal] Menampilkan ulang modal: " + nextshow);
				$(nextshow).modal("show");
			}
			return this;
		}
        if ( action === "show" && nextshow != ___curshow) {
			if(nextshow==""){
				return this;
			}
            if(nextshow=="#smis-chooser-modal"){
                pop_chooser();
            }
            if(___curshow=="#smis-chooser-modal"){
                push_current_chooser();
            }

	        	if(___curshow==null){
	            	___curshow	= nextshow;
	            }else{
	            	console.log("[smis-base-smodal.js - smodal] Memaksa hide modal aktif (" + ___curshow + ") agar tidak bertumpuk dengan modal baru (" + nextshow + ")");
	            	$(___curshow).modal("hide");
	            	__stack.push(___curshow);
	            	___curshow	= nextshow;
	            }            
	            if(!$(___curshow).hasClass("in")){
					normalizeBootstrapState(___curshow);
	                console.log("[smis-base-smodal.js - smodal] Menampilkan modal baru: " + ___curshow);
	                $(___curshow).modal("show");
	            }
        }
        if ( action === "hide" ) {
	            if(___curshow!=null){
	                console.log("[smis-base-smodal.js - smodal] Menutup/hide modal: " + ___curshow);
	                $(___curshow).modal("hide");
	                var ___prevshow = null;
	                do{
	                    ___prevshow	= __stack.pop();
	                }while(___curshow==___prevshow && ___curshow!=null);
	                ___curshow		= ___prevshow;
	            	if(___curshow!=null){
	                    if(___curshow=="#smis-chooser-modal"){
	                        pop_chooser();
	                    }
	                    if(!$(___curshow).hasClass("in")){
	                        console.log("[smis-base-smodal.js - smodal] Me-restore modal sebelumnya dari stack: " + ___curshow);
	                        $(___curshow).modal("show");
	                    }
	            	}
	            }
        }
        return this;
    };
}( jQuery ));
