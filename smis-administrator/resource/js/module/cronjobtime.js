$(document).ready(function () {

	cronjobtime.clean = function () {
		var data = this.getRegulerData();
		data['command'] = "clean";
		showLoading();
		$.post(this.getURL(), data, function (res) {
			cronjobtime.view();
			dismissLoading();
		});
	};
});