function ManageAction(name, page, action, column) {
	this.initialize(name, page, action, column);
}
ManageAction.prototype.constructor = ManageAction;
ManageAction.prototype = new TableAction();
ManageAction.prototype.edit = function (id) {
	var self = this;
	showLoading();
	var edit_data = this.getEditData(id);
	$.post(this.getURL(), edit_data, function (res) {
		var json = getContent(res);
		if (json == null) return;
		for (var i = 0; i < self.column.length; i++) {
			var name = self.column[i];
			smis_edit("#" + self.prefix + "_" + name, json["" + name]);
			//$("#"+self.prefix+"_"+name).val(json[""+name]);
		}
		$("#" + self.prefix + "_username").prop('disabled', true);
		$("#" + self.prefix + "_realname").prop('disabled', true);
		$("#" + self.prefix + "_add_form").smodal('show');
		self.afterEdit(json);
		dismissLoading();
	});
};

ManageAction.prototype.warning_cant_edit = function (id) {
	showWarning("User Belong to different Module", "This User Cannot Edit From this page, because create by others module !!!");
}

ManageAction.prototype.reset = function (id) {
	var self = this;
	showLoading();
	var edit_data = this.getRegulerData(id);
	edit_data['command'] = "reset";
	edit_data['id'] = id;
	$.post(this.getURL(), edit_data, function (res) {
		var json = getContent(res);
		dismissLoading();
	});
};

ManageAction.prototype.restore = function (id) {
	var self = this;
	showLoading();
	var edit_data = this.getRegulerData(id);
	edit_data['command'] = "restore";
	edit_data['id'] = id;
	$.post(this.getURL(), edit_data, function (res) {
		var json = getContent(res);
		self.view();
		dismissLoading();
	});
};

ManageAction.prototype.enable_user = function (id) {
	var self = this;
	showLoading();
	var edit_data = this.getRegulerData(id);
	edit_data['command'] = "save";
	edit_data['id'] = id;
	edit_data['revoke_access'] = 0;

	$.post(this.getURL(), edit_data, function (res) {
		var json = getContent(res);
		self.view();
		dismissLoading();
	});
};

ManageAction.prototype.disable_user = function (id) {
	var self = this;
	showLoading();
	var edit_data = this.getRegulerData(id);
	edit_data['command'] = "save";
	edit_data['id'] = id;
	edit_data['revoke_access'] = 1;
	$.post(this.getURL(), edit_data, function (res) {
		var json = getContent(res);
		self.view();
		dismissLoading();
	});
};

ManageAction.prototype.access = function (id) {
	var self = this;
	activeTab("#authoritytabs");
	user.select(id);//call from authorization.php
};

ManageAction.prototype.event_subscribe = function (id) {
	var self = this;
	activeTab("#eventsubscribetabs");
	if (typeof event_subscribe_user !== "undefined" && event_subscribe_user) {
		event_subscribe_user.select(id);
	}
};

ManageAction.prototype.bind_device = function (id) {
	activeTab("#binddevicetabs");
	if (typeof bind_device_user !== "undefined" && bind_device_user) {
		bind_device_user.select(id);
	}
};

TableAction.prototype.clear = function () {
	for (var i = 0; i < this.column.length; i++) {
		var name = this.column[i];
		$("#" + this.prefix + "_" + name).val("");
	}
	$("#" + this.prefix + "_username").prop('disabled', false);
	$("#" + this.prefix + "_realname").prop('disabled', false);
};




var manage;
$(document).ready(function () {
	$('[data-toggle="popover"]').popover({ trigger: 'hover', 'placement': 'top' });
	var column = new Array('id', 'realname', 'username', 'email', 'authority', 'foto', 'patron_id', 'pin', "allow_all", "user_dashboard", "user_home", "user_navigator", "st_mmode", "css", "revoke_access", "no_timeout");
	manage = new ManageAction("manage", "smis-administrator", "manage", column);
	manage.setWSSEnable(true);
	manage.addSaveData = function (json) {
		json['patron_name'] = $("#manage_patron_id option:selected").text().trim();
		return json;
	};
	manage.afterEdit = function (json) {
		/** override here */
		var nv = $("#manage_user_navigator").val();
		if (nv != "") {
			manage.disable("st_mmode");
			manage.set("st_mmode", "");
		} else {
			manage.enable("st_mmode");
		}
		return this;
	};
	$("#manage_user_navigator").on("change", function () {
		var nv = $(this).val();
		if (nv != "") {
			manage.disable("st_mmode");
			manage.set("st_mmode", "");
		} else {
			manage.enable("st_mmode");
			manage.set("st_mmode", "sidebar");
		}
	});
	manage.secure = function (id) {
		var l = this.getRegulerData();
		l['command'] = "change_password";
		l['id'] = id;
		showLoading();
		$.post(this.getURL(), l, function (res) {
			var j = getContent(res);
			dismissLoading();
		});
	};

	manage.event_subscribe = function (id) {
		activeTab("#eventsubscribetabs");
		if (typeof event_subscribe_user !== "undefined" && event_subscribe_user) {
			event_subscribe_user.select(id);
		}
	};

	manage.bind_device = function (id) {
		activeTab("#binddevicetabs");
		if (typeof bind_device_user !== "undefined" && bind_device_user) {
			bind_device_user.select(id);
		}
	};

	manage.changer = function () {
		var l = this.getRegulerData();
		l['command'] = "changer";
		l['c_id'] = manage.get("c_id");
		l['c_username'] = manage.get("c_username");
		l['c_password'] = manage.get("c_password");
		l['c_re_type'] = manage.get("c_re_type");
		if (l['c_password'] == "" || l['c_re_type'] == "" || l['c_re_type'] != l['c_password']) {
			smis_alert("Error", "Make sure password is type twice and not empty", "alert-danger");
			return;
		}
		hideWarning();
		showLoading();
		$.post(this.getURL(), l, function (res) {
			var j = getContent(res);
			dismissLoading();
		});
	}
	manage.view();
});
