function PatronizeAction(name, page, action, column) {
	this.initialize(name, page, action, column);
}
PatronizeAction.prototype.constructor = PatronizeAction;
PatronizeAction.prototype = new TableAction();
PatronizeAction.prototype.edit = function (id) {
	var self = this;
	showLoading();
	var edit_data = this.getEditData(id);
	$.post(this.getURL(), edit_data, function (res) {
		var json = getContent(res);
		if (json == null) return;
		for (var i = 0; i < self.column.length; i++) {
			var name = self.column[i];
			$("#" + self.prefix + "_" + name).val(json["" + name]);
		}
		$("#" + self.prefix + "_username").prop('disabled', true);
		$("#" + self.prefix + "_realname").prop('disabled', true);
		$("#" + self.prefix + "_add_form").smodal('show');
		self.afterEdit(json);
		dismissLoading();
	});
};

TableAction.prototype.access = function (id) {
	var self = this;
	activeTab("#patron_authorize");
	patron_user.select(id);
};

TableAction.prototype.event_subscribe = function (id) {
	var self = this;
	activeTab("#patron_event_subscribe");
	patron_event_user.select(id);
};

TableAction.prototype.clear = function () {
	for (var i = 0; i < this.column.length; i++) {
		var name = this.column[i];
		$("#" + this.prefix + "_" + name).val("");
	}
	$("#" + this.prefix + "_username").prop('disabled', false);
	$("#" + this.prefix + "_realname").prop('disabled', false);
};


var patronize;
$(document).ready(function () {
	$('[data-toggle="popover"]').popover({ trigger: 'hover', 'placement': 'top' });
	var column = new Array('id', 'name', "user_dashboard", "user_home", "user_navigator", "st_mmode", "css");
	patronize = new PatronizeAction("patronize", "smis-administrator", "patronize", column);
	patronize.setWSSEnable(true);
	patronize.afterEdit = function (json) {
		/** override here */
		var nv = $("#patronize_user_navigator").val();
		if (nv != "") {
			patronize.disable("st_mmode");
			patronize.set("st_mmode", "");
		} else {
			patronize.enable("st_mmode");
		}
		return this;
	};
	$("#patronize_user_navigator").on("change", function () {
		var nv = $(this).val();
		if (nv != "") {
			patronize.disable("st_mmode");
			patronize.set("st_mmode", "");
		} else {
			patronize.enable("st_mmode");
			patronize.set("st_mmode", "sidebar");
		}
	});
	patronize.view();
});