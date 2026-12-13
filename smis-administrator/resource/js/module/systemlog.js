var systemlog;
$(document).ready(function () {
	$('[data-toggle="popover"]').popover({ trigger: 'hover', 'placement': 'top' });
	$(".mydatetime").datetimepicker({ minuteStep: 1, autoclose: true, todayBtn: true, todayHighlight: true });
	$('#log_system').on('change', function (e) {
		systemlog.log_system(this.value);
	});
	var column = new Array('name', 'alias', 'no_dtd', 'icd', 'id');
	systemlog = new TableAction("systemlog", "smis-administrator", "systemlog", column);
	systemlog.setWSSEnable(true);
	systemlog.addViewData = function (x) {
		x['from'] = systemlog.get("from");
		x['to'] = systemlog.get("to");
		x['_page'] = systemlog.get("page");
		x['_action'] = systemlog.get("action");
		x['_command'] = systemlog.get("command");
		return x;
	}
	systemlog.clean = function () {
		var data = this.getRegulerData();
		data['command'] = "clean";
		$.post(this.getURL(), data, function (res) {
			systemlog.view();
		});
	};

	systemlog.redo = function (id) {
		var self = this;
		var data = this.getEditData();
		data['id'] = id;
		showLoading();
		$.post(this.getURL(), data, function (res) {
			var json = getContent(res);
			var ps = $.parseJSON(json.post);
			showLoading();
			$.post(self.getURL(), ps, function (res) {
				showFullWarning("Redoing", "<pre>" + res + "</pre>");
				dismissLoading();
			});

			dismissLoading();
		});
	};

	systemlog.download = function (id) {
		var data = this.getRegulerData();
		data['command'] = "download";
		data['id'] = id;
		download(data);
	};

	systemlog.log_system = function (log) {
		var data = this.getRegulerData();
		data['command'] = "log_system";
		data['settings'] = log;
		$.post(this.getURL(), data, function (res) {
			getContent(res);
			systemlog.view();
		});
	};

	systemlog.slack = function (id) {
		var data = this.getRegulerData();
		data['command'] = "slack";
		data['id'] = id;
		showLoading();
		$.post(this.getURL(), data, function (res) {
			getContent(res);
			dismissLoading();
		});
	};

	systemlog.show = function (id) {
		var d = this.getRegulerData();
		d['command'] = "show-log";
		d['id'] = id;
		showLoading();
		$.post(this.getURL(), d, function (res) {
			var json = getContent(res);
			dismissLoading();
		});

		//var c=$("#modal_systemlog_"+id).html();
		//showFullWarning("System Log : "+id,c,"full_model");
	};
	systemlog.view();
});
