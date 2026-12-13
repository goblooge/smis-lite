function TableAction(prefix, page, action, column) {
	this.initialize(prefix, page, action, column);
};

TableAction.prototype.initialize = function (prefix, page, action, column = null) {
	if (column == null) {
		column = new Array();
		$(".input-" + prefix).each(function () {
			let idx = $(this).attr("id");
			let nidx = idx.replace(prefix + "_", "");
			column.push(nidx);
		});
		console.log(column);
	}

	this.page = page;
	this.action = action;
	this.column = column;
	this.column_disabled_on_edit = new Array();
	this.prefix = prefix;
	this.super_command = "";
	this.prototype_name = "";
	this.prototype_slug = "";
	this.prototype_implement = "";
	this.print_area = "print_table_" + prefix;
	this.parent_modal = null;
	this.show_parent_modal_in_chooser = true;
	this.current_chooser = null;
	this.view_data_null_message = "View Data is NULL";
	this.add_data_null_message = "Add Data is NULL";
	this.multiple_input = false;
	this.edit_clear_for_no_clear = false;
	this.noclear = new Array();
	this.autocomplete = new Array();
	this.own_chooser_data = false;
	this.duplicate_loop_runner = false;
	this.duplicate_loop_name_view = null;
	this.duplicate_loop_timeout = 300;
	this.json_column = new Array();
	this.is_post_action_del = false;
	this.is_post_action_new = false;
	this.no_clear_even_first_load = false;
	this.del_no_confirm = false;
	this.type_ahead_value = "";
	this.last_fetch_typeahead = new Array("");
	this.hide_chooser_after_select = true;
	this.warn_on_modal = false;
	this.cek_save_as_warning = false;
	this.auto_take_id = false;
	this.enabled_wss = false;
	smis_format(column, prefix + "_");

	var fixhead = $("#table_" + prefix).data("fix-header");
	if (fixhead == "y") {
		$("#table_" + prefix).sfixhead();
	}
	this.focus_on_multi = "";
	this.popover = true;
	this.lock_parent_modal = false;
	this.lock_modal = false;
	this.autofocus_search_enable = true;
	this.continues_view = false;
	this.id_clone = 0;
	this.always_search = false;
	this.loaded_data = {};
	this.reload_after_save = true;

	/**filter column */
	var fcol = new Array();
	$(".filter_" + this.prefix).each(function () {
		var col = $(this).data("column");
		fcol.push("f_" + col);
	});
	if (fcol.length > 0) {
		smis_format(fcol, prefix + "_");
	}
	this.init_keyup_filter();

};

TableAction.prototype.init_keyup_filter = function () {
	var self = this;
	$("." + this.prefix + "_keyup").on("keyup", function (e) {
		if (e.which == 13) {
			self.view();
		}
	});
}

TableAction.prototype.getLang = function (id, df) {
	var el = $("#" + this.prefix + "_" + id);
	var x = df;
	if (el.length) {
		x = el.html();
	}
	return x;
}

TableAction.prototype.addColumn = function (str) {
	this.column.push(str);
}

TableAction.prototype.removeColumn = function (search) {
	let todo = this.column;
	todo.forEach(function (elem, i = 0) {
		if (elem === search) {
			todo.splice(i, 1);
		}
		i++;
	});
	this.column = todo;
	return this;
}


TableAction.prototype.change_filter = function (e) {
	var id = "#" + $(e).data("id");
	$("." + this.prefix + "_header_normal th a i").each(function () {
		if ($(e).data("id") != $(this).data("id")) {
			console.log(id + " >> " + $(this).data("id"));
			var curid = $(this).data("id");
			$(this).removeClass("fa-arrow-up").removeClass("fa-arrow-down").addClass("fa-minus");
			$("#" + curid).val("");
		}
	});

	if ($(e).hasClass("fa-minus")) {
		$(e).removeClass("fa-minus").addClass("fa-arrow-up");
		$(id).val("ASC");
	} else if ($(e).hasClass("fa-arrow-up")) {
		$(e).removeClass("fa-arrow-up").addClass("fa-arrow-down");
		$(id).val("DESC");
	} else if ($(e).hasClass("fa-arrow-down")) {
		$(e).removeClass("fa-arrow-down").addClass("fa-minus");
		$(id).val("");
	}
	this.view();
}

TableAction.prototype.setCekSaveAsModal = function (enabled) {
	this.cek_save_as_warning = enabled;
	return this;
};


TableAction.prototype.setReloadAfterSave = function (enabled) {
	this.reload_after_save = enabled;
	return this;
};


TableAction.prototype.setWarnOnModal = function (enabled) {
	this.warn_on_modal = enabled;
	return this;
};

TableAction.prototype.setContinuesView = function (continues) {
	this.continues_view = continues;
	return this;
};

TableAction.prototype.setAutoFocusOnSearch = function (autofocus) {
	this.autofocus_search_enable = autofocus;
	return this;
};


TableAction.prototype.setLockParentModal = function (lock) {
	this.lock_parent_modal = lock;
	return this;
};

TableAction.prototype.setLockModal = function (lock) {
	this.lock_modal = lock;
	return this;
}


TableAction.prototype.setDelNoConfirm = function (confirm) {
	this.del_no_confirm = confirm;
	return this;
};


TableAction.prototype.hideChooserAfterSelect = function (hide) {
	this.hide_chooser_after_select = hide;
	return this;
};


TableAction.prototype.setNoClearEvenFirstLoad = function (is_clear) {
	this.no_clear_even_first_load = is_clear;
	return this;
};

TableAction.prototype.addJSONColumn = function (column_name, json_grup) {
	this.json_column[column_name] = json_grup;
	return this;
};

TableAction.prototype.setPopover = function (enabled) {
	this.popover = enabled;
	return this;
};

TableAction.prototype.setDuplicateNameView = function (set) {
	this.duplicate_loop_name_view = set;
	return this;
};

TableAction.prototype.setDuplicateTimeOut = function (time) {
	this.duplicate_loop_timeout = time;
	return this;
};

TableAction.prototype.setOwnChooserData = function (set) {
	this.own_chooser_data = set;
	return this;
};

TableAction.prototype.getChooserData = function (set) {
	if (this.own_chooser_data) {
		return this.getRegulerData();
	} else {
		return null;
	}
};

TableAction.prototype.setEditClearForNoClear = function (set) {
	this.edit_clear_for_no_clear = set;
	return this;
};


TableAction.prototype.setEnableAutofocus = function () {
	$('#' + this.prefix + '_add_form').on('shown.bs.modal', function () {
		$(this).find('[autofocus]').focus();
	});
};

TableAction.prototype.setFocusOnMultiple = function (focuson) {
	this.focus_on_multi = focuson;
	return this;
};

TableAction.prototype.setMultipleInput = function (i) {
	this.multiple_input = i;
	return this;
};

TableAction.prototype.getID = function (id) {
	return "#" + this.prefix + "_" + id;
}

TableAction.prototype.setNextEnter = function () {
	var savefocus = "#" + this.prefix + "_save";
	for (var i = 0; i < this.column.length; i++) {
		var name = this.column[i];
		var the_id = "#" + this.prefix + "_" + name;
		var nxt = $(the_id).data('next-enter');
		var type = $(the_id).attr('type');
		if (nxt != null && nxt != "") {
			nxtid = "#" + this.prefix + "_" + nxt;
			if ($(the_id).is(':checkbox')) {
				next_enter(the_id, nxtid, savefocus, false, this.prefix);
			} else if ($(the_id).attr('typical') == "money") {
				next_enter(the_id, nxtid, savefocus, false, this.prefix);
			} else if ($(the_id).hasClass("typehead")) {
				/**type head do nothing */
			} else if (type == "text") {
				next_enter(the_id, nxtid, savefocus, false, this.prefix);
			} else if (type == "select") {
				next_enter(the_id, nxtid, savefocus, "select", this.prefix);
			} else if ($(the_id).is("textarea")) {
				next_enter(the_id, nxtid, savefocus, "textarea", this.prefix);
			}
		}
	}
};



TableAction.prototype.setShowParentModalInChooser = function (enabled) {
	this.show_parent_modal_in_chooser = enabled;
	return this;
};

TableAction.prototype.getShowParentModalInChooser = function () {
	return this.show_parent_modal_in_chooser;
};


/*REGULER COMMAND*/
TableAction.prototype.setSuperCommand = function (command) {
	this.super_command = command;
	return this;
};

TableAction.prototype.addNoClear = function (val) {
	this.noclear.push(val);
	return this;
};

TableAction.prototype.setNoClear = function (ary) {
	this.noclear = ary;
	return this;
};

TableAction.prototype.setPrototipe = function (name, slug, implement) {
	this.prototype_name = name;
	this.prototype_slug = slug;
	this.prototype_implement = implement;
	return this;
};

TableAction.prototype.getSuperCommand = function () {
	return this.super_command;
};

TableAction.prototype.clear = function (show_first_form = false) {
	for (var i = 0; i < this.column.length; i++) {
		if ($.inArray(this.column[i], this.noclear) != -1 && (!show_first_form || this.no_clear_even_first_load)) {
			continue;
		}
		var the_id = "#" + this.prefix + "_" + this.column[i];
		smis_clear(the_id);
	}
	this.enabledOnNotEdit(this.column_disabled_on_edit);
	var id_alt = "#modal_alert_" + this.prefix + "_add_form";
	$(id_alt).html("");
	return this;
};

TableAction.prototype.setParentModal = function (modal) {
	this.parent_modal = modal;
	return this;
};

TableAction.prototype.hideParentModal = function () {
	if (this.parent_modal != null) {
		$("#" + this.parent_modal).smodal('hide');
	}
	return this;
};

TableAction.prototype.showParentModal = function () {
	if (this.parent_modal != null && !this.lock_parent_modal) {
		$("#" + this.parent_modal).smodal('show');
	}
	return this;
};

TableAction.prototype.getModalNama = function (modal) {
	return this.prefix + "_add_form";
};

TableAction.prototype.show_form = function () {
	if (!this.lock_modal) {
		console.log("Modal Not Locked :  #" + this.prefix + "_add_form");
		$("#" + this.prefix + "_add_form").smodal('show');
	}
	this.after_form_shown();
	return this;
};

TableAction.prototype.after_form_shown = function () {
	/**override this function */
	return this;
};

TableAction.prototype.after_show_form = function () {
	/**override this for new add form */
	return this;
};
TableAction.prototype.onaddform = function () {
	return this;
};

/**automatically take an ID to make sure after completed it will set data */
TableAction.prototype.setAutoTakeID = function (enable) {
	this.auto_take_id = true;
	return this;
}
TableAction.prototype.show_add_form = function () {
	this.clear(true);
	if (this.auto_take_id) {
		this.take_id();
	}
	this.show_form();
	this.onaddform();
	this.after_show_form();
	this.id_clone = 0;
	return this;
};

TableAction.prototype.clipboard = function () {
	copyToClipboard(document.getElementById("table_" + this.prefix), "outer");
	showWarning("Copied", "Table Already Copy Clipboard. Please Open Microsoft Excel Then Press <strong>Ctrl + V</strong> Or Press Icon <strong><i class='fa fa-clipboard'></i> Paste</strong>  or Right Click then choose <strong><i class='fa fa-clipboard'></i> Paste </strong> ");
	return this;
};

TableAction.prototype.hide_add_form = function () {
	$("#" + this.prefix + "_add_form").smodal('hide');
	this.showParentModal();
	return this;
};

TableAction.prototype.paginate = function (e) {
	var data = $(e).attr('val');
	$("#" + this.prefix + "_number").val(data);
	this.view();
	return this;
};

TableAction.prototype.paginateNext = function (e) {
	var data = Number($("#" + this.prefix + "_number").val()) + 1;
	$("#" + this.prefix + "_number").val(data);
	this.view();
	return this;
};

TableAction.prototype.paginatePrev = function (e) {
	var data = Number($("#" + this.prefix + "_number").val()) + 1;
	$("#" + this.prefix + "_number").val(data);
	this.view();
	return this;
};



TableAction.prototype.selected = function (json) {
	/*Override this*/
	smis_alert("Override Function " + this.prefix + ".selected()", "<font class='label label-primary'>JSON Object</font></br>" + JSON.stringify(json), "warning", 3000);
	this.afterSelected(json);
	return this;
};

TableAction.prototype.afterSelected = function (json) {
	console.log("override this function if need additional");
}

TableAction.prototype.more_option = function (slug) {
	/*Override this*/
	showWarning("Override Function " + this.prefix + ".more_option()", "Override Function " + this.prefix + ".more_option() with SLUG " + slug);
	return this;
};

TableAction.prototype.select = function (id) {
	if (this.hide_chooser_after_select) {
		hide_chooser();
	}
	showLoading();
	var self = this;
	var edit_data = this.getEditData(id);
	$.post(this.getURL(), edit_data, function (res) {
		var json = getContent(res);
		if (json == null) {
			return;
		}
		self.selected(json);
		self.afterSelect(json);
		dismissLoading();
	});
	return this;
};

TableAction.prototype.setWSSEnable = function (x) {
	this.enabled_wss = x;
	return this;
}
TableAction.prototype.setWssEnabled = TableAction.prototype.setWSSEnable;
TableAction.prototype.setWSSEnabled = TableAction.prototype.setWSSEnable;

TableAction.prototype.getURL = function () {
	if (this.enabled_wss) {
		return "websocket";
	}
	return '';
}


TableAction.prototype.afterSelect = function (json) {
	/*do something here*/
	return this;
};


TableAction.prototype.setDisabledOnEdit = function (kolom) {
	this.column_disabled_on_edit = kolom;
	return this;
};

TableAction.prototype.addDisabledOnEdit = function (kolom) {
	this.column_disabled_on_edit.push(kolom);
	return this;
};
TableAction.prototype.disabledOnEdit = function (kolom) {
	for (var i = 0; i < kolom.length; i++) {
		var name = kolom[i];
		var idx = "#" + this.prefix + "_" + name;
		if ($(idx).prop("tagName") == "A") {
			/**for button with a */
			var onclick = $(idx).attr("onclick");
			$(idx).attr("onclick", "");
			$(idx).data("onclick", onclick);
		} else {
			$(idx).prop('disabled', true);
		}
	}
	return this;
};



TableAction.prototype.enabledOnNotEdit = function (kolom) {
	for (var i = 0; i < kolom.length; i++) {
		var name = kolom[i];
		var idx = "#" + this.prefix + "_" + name;
		if ($(idx).prop("tagName") == "A") {
			/**for button with a */
			var onclick = $(idx).data("onclick");
			if (onclick != "") {
				$(idx).attr("onclick", onclick);
				$(idx).data("onclick", "");
			}
		} else {
			$(idx).prop('disabled', false);
		}
	}
	return this;
};

/*DATA METHODE*/
TableAction.prototype.addRegulerData = function (reg_data) {
	return reg_data;
};

TableAction.prototype.getRegulerData = function () {
	var reg_data = {
		page: this.page,
		action: this.action,
		super_command: this.super_command,
		prototype_name: this.prototype_name,
		prototype_slug: this.prototype_slug,
		prototype_implement: this.prototype_implement
	};
	reg_data = this.addRegulerData(reg_data);
	return reg_data;
};

TableAction.prototype.chooser = function (modal, elm_id, param, action, modal_title, size) {
	var the_data = action.getChooserData();
	if (the_data == null) {
		var data = this.getRegulerData();
		the_data = this.addChooserData(data);
	}
	var self = this;
	the_data['super_command'] = param;
	$.post(this.getURL(), the_data, function (res) {
		show_chooser(self, param, res, action.getShowParentModalInChooser(), modal_title, size);
		action.view();
		action.focusSearch();
		this.current_chooser = action;
		CURRENT_SMIS_CHOOSER = action;
	});
	return this;
};

TableAction.prototype.focus = function (id) {
	$("#" + this.prefix + "_" + id).focus();
	return this;
};

TableAction.prototype.getOptionText = function (id) {
	return trim_string($("#" + this.prefix + "_" + id + " option:selected").text());
};
TableAction.prototype.getOptionData = function (id, dt) {
	return trim_string($("#" + this.prefix + "_" + id + " option:selected").data(dt));
};
TableAction.prototype.addChooserData = function (c_data) {
	return c_data;
};

TableAction.prototype.addViewData = function (view_data) {
	return view_data;
};

TableAction.prototype.addSaveData = function (view_data) {
	return view_data;
};


TableAction.prototype.addExcelData = function (excel_data) {
	return excel_data;
};


TableAction.prototype.getViewData = function () {
	var self = this;
	var view_data = this.getRegulerData();
	view_data['command'] = "list";
	if ($("#" + this.prefix + "_kriteria").length)
		view_data['kriteria'] = $("#" + this.prefix + "_kriteria").val();
	if ($("#" + this.prefix + "_number").length)
		view_data['number'] = $("#" + this.prefix + "_number").val();
	if ($("#" + this.prefix + "_max").length)
		view_data['max'] = $("#" + this.prefix + "_max").val();
	view_data = this.addViewData(view_data);
	var sorter = new Array();
	$(".sorter_" + this.prefix).each(function () {
		if ($(this).val() != "") {
			sorter.push($(this).data("column") + " " + $(this).val());
		}
	});
	var filter = new Array();
	$(".filter_" + this.prefix).each(function () {
		if ($(this).val() != "") {
			var col = $(this).data("column");
			var onef = {
				column: col,
				template: $(this).data("template"),
				value: self.get("f_" + col)
			}
			filter.push(onef);
		}
	});

	view_data['sorter'] = sorter;
	view_data['filter'] = filter;
	return view_data;
};


TableAction.prototype.addDelData = function (del_data) {
	return del_data;
};

TableAction.prototype.addDuplicateData = function (duplicate_data) {
	return duplicate_data;
};


TableAction.prototype.addReloadData = function (reload_data) {
	return reload_data;
};

TableAction.prototype.getDelData = function (id) {
	var del_data = this.getRegulerData();
	del_data['command'] = "del";
	del_data['id'] = id;
	del_data = this.addDelData(del_data);
	return del_data;
};

TableAction.prototype.getDelBulkData = function () {
	var del_data = this.getRegulerData();
	del_data['command'] = "bulk_del";
	del_data = this.addDelData(del_data);
	return del_data;
};

TableAction.prototype.getDuplicateData = function (id) {
	var duplicate_data = this.getRegulerData();
	duplicate_data['command'] = "duplicate";
	duplicate_data['id'] = id;
	duplicate_data = this.addDuplicateData(duplicate_data);
	return duplicate_data;
};

TableAction.prototype.addEditData = function (edit_data) {
	return edit_data;
};

TableAction.prototype.getEditData = function (id) {
	var edit_data = this.getRegulerData();
	edit_data['command'] = "edit";
	edit_data['id'] = id;
	edit_data = this.addEditData(edit_data);
	return edit_data;
};

TableAction.prototype.addSelectData = function (select_data) {
	return select_data;
};

TableAction.prototype.getSelectData = function (id) {
	var edit_data = this.getRegulerData();
	edit_data['command'] = "select";
	edit_data['id'] = id;
	edit_data = this.addSelectData(edit_data);
	return edit_data;
};

TableAction.prototype.getSaveData = function () {
	var save_data = this.getRegulerData();
	save_data['command'] = "save";
	save_data['id_clone'] = this.id_clone;
	for (var i = 0; i < this.column.length; i++) {
		var name = this.column[i];
		var the_id = "#" + this.prefix + "_" + name;
		var data_value = smis_get_data(the_id);
		if (name in this.json_column) {
			/*handling part json column*/
			var json_grup_name = this.json_column[name];
			if (!(json_grup_name in save_data)) {
				save_data[json_grup_name] = new Object();
			}
			save_data[json_grup_name][name] = data_value;
		} else {
			/**handling reguler data*/
			save_data[name] = data_value
		}
	}
	save_data = this.addSaveData(save_data);
	return save_data;
};


TableAction.prototype.print = function () {
	var area = $("#" + this.print_area).html();
	smis_print(area);
	return this;
};



TableAction.prototype.print_preview = function (id) {
	var data = this.getRegulerData();
	data['command'] = 'print-element';
	data['slug'] = 'print-element';
	data['id'] = id;
	$.post(this.getURL(), data, function (res) {
		var json = getContent(res);
		if (json == null) return;
		showPrintPreview(json);
	});
	return this;
};

TableAction.prototype.detail = function (id) {
	var data = this.getRegulerData();
	data['command'] = 'detail';
	data['id'] = id;
	showLoading();
	$.post(this.getURL(), data, function (res) {
		var json = getContent(res);
		dismissLoading();
		showFullWarning(id, json, "half_model");
	});
	return this;
};

TableAction.prototype.excel = function () {
	var data = this.getViewData();
	data['command'] = "excel";
	download(data);
};

TableAction.prototype.excel_element = function (id) {
	var data = this.getEditData(id);
	data['command'] = "excel-element";
	download(data);
	return this;
};

TableAction.prototype.mail = function () {
	var data = this.getViewData();
	data['command'] = "mail";
	showLoading();
	$.post(this.getURL(), data, function (res) {
		getContent(res);
		dismissLoading();
	});
};

TableAction.prototype.mail_element = function (id) {
	var data = this.getEditData(id);
	data['command'] = "mail-element";
	showLoading();
	$.post(this.getURL(), data, function (res) {
		getContent(res);
		dismissLoading();
	});
};

TableAction.prototype.pdf = function () {
	var data = this.getViewData();
	data['command'] = "pdf";
	showLoading();
	//exception this is dowwnload
	$.post(this.getURL(), data, function (res) {
		dismissLoading();
		var json = getContent(res);
		if (json == null || json === "") {
			showWarning("PDF Error", "PDF response is empty.");
			return;
		}
		if (json.startsWith('http')) {
			window.open(json, 'pdf');
		} else {
			var cpath = window.location['pathname'];
			if (cpath.includes("index.php")) {
				var sp = cpath.split("index.php");
				var getUrl = sp[0] + json;
				window.open(getUrl, 'pdf');
			} else if (cpath.includes("#")) {
				var sp = cpath.replace("#", "");
				var getUrl = sp + json;
				window.open(getUrl, 'pdf');
			} else {
				var getUrl = cpath + json;
				window.open(getUrl, 'pdf');
			}
		}

	});
	return this;
};

TableAction.prototype.upload = function (is_multi, type) {
	var self = this;
	uploadfile(this.prefix, '', is_multi, type);
	window['after_upload_done'] = function (val) {
		self.upload_done(val);
	};
	window['one_file_done'] = function (json) {
		self.one_file_done(json);
	};
	return this;
};

TableAction.prototype.upload_done = function (val) {
	return this;
};

TableAction.prototype.one_file_done = function (json) {
	return this;
};


TableAction.prototype.pdf_element = function (id) {
	var data = this.getEditData(id);
	data['command'] = "pdf-element";
	showLoading();
	//also download better not be
	$.post(this.getURL(), data, function (res) {
		dismissLoading();
		var json = getContent(res);
		if (json == null || json === "") {
			showWarning("PDF Error", "PDF response is empty.");
			return;
		}
		if (json.startsWith('http')) {
			window.open(json, 'pdf');
		} else {
			var cpath = window.location['pathname'];
			if (cpath.includes("index.php")) {
				var sp = cpath.split("index.php");
				var getUrl = sp[0] + json;
				window.open(getUrl, 'pdf');
			} else if (cpath.includes("#")) {
				var sp = cpath.replace("#", "");
				var getUrl = sp + json;
				window.open(getUrl, 'pdf');
			} else {
				var getUrl = cpath + json;
				window.open(getUrl, 'pdf');
			}
		}
	});
	return this;
};


/*ACTION METHODE*/
//run after save or delete
TableAction.prototype.postAction = function (id) {
	return this;
};

TableAction.prototype.afterview = function (json) {
	return this;
};

TableAction.prototype.beforeview = function (json) {
	return true;
};

TableAction.prototype.initPopover = function () {
	if (this.popover) {
		$('#' + this.prefix + '_list [data-toggle="popover"]').popover({ trigger: 'hover', 'placement': 'top' });
	}
	return this;
};

TableAction.prototype.view = function (noloading = false, element = null) {
	if (!this.beforeview()) {
		return;
	}
	var self = this;
	var view_data = this.getViewData();
	if (view_data == null) {
		showWarning("Error", this.view_data_null_message);
		return;
	}
	if (!noloading) {
		showLoading();
	}
	$.post(this.getURL(), view_data, function (res) {
		var json = getContent(res);
		if (json == null) {

		} else {
			if (self.continues_view) {
				$("#" + self.prefix + "_list").append(json.list);
			} else {
				$("#" + self.prefix + "_list").html(json.list);
			}
			$("#" + self.prefix + "_pagination").html(json.pagination);
			$("#" + self.prefix + "_number").val(json.number);
			self.initPopover();
		}
		self.afterview(json);
		if (!noloading) {
			dismissLoading();
		}
	});
	return this;
};

TableAction.prototype.clearview = function () {
	$("#" + this.prefix + "_list").html("");
	return this;
};

TableAction.prototype.setActivateSearchOnKeyup = function (is_true) {
	this.always_search = is_true;
	return this;
};



TableAction.prototype.search = function (e) {
	var self = this;
	console.log(this.always_search);
	if (this.always_search) {
		this.view(true);
	} else {
		var charCode = (typeof e.which === "number") ? e.which : e.keyCode;
		if (charCode == 13) {
			this.view();
		}
	}
	return this;
};


TableAction.prototype.duplicate = function (id) {
	var self = this;
	var del_data = this.getDuplicateData(id);
	showLoading();
	$.post(this.getURL(), del_data, function (res) {
		var json = getContent(res);
		if (json == null) return;
		self.view();
		dismissLoading();
		self.postAction(id);
	});
	return this;
};

TableAction.prototype.del = function (id) {
	var self = this;
	var del_data = this.getDelData(id);
	if (this.del_no_confirm) {
		showLoading();
		$.post(this.getURL(), del_data, function (res) {
			var json = getContent(res);
			if (json == null) return;
			self.view();
			dismissLoading();
			self.is_post_action_del = true;
			self.postAction(id);
		});
	} else {
		bootbox.confirm("Are You Sure want to Remove ?", function (result) {
			if (result) {
				showLoading();
				$.post(self.getURL(), del_data, function (res) {
					var json = getContent(res);
					if (json == null) return;
					self.view();
					dismissLoading();
					self.is_post_action_del = true;
					self.postAction(id);
				});
			}
		});
	}

	return this;
};

TableAction.prototype.truncate = function () {
	var self = this;
	var del_data = this.getRegulerData();
	del_data['command'] = "truncate";
	bootbox.confirm("Are You Sure want to Remove All the Data ? <br><strong>warning this process cannot be undone, it will clean and clear all the data in database and cannot be restore</strong>", function (result) {
		if (result) {
			showLoading();
			$.post(self.getURL(), del_data, function (res) {
				getContent(res);
				self.view();
				dismissLoading();
			});
		}
	});

	return this;
};

TableAction.prototype.afterEdit = function (json) {
	/** override here */
	return this;
};

TableAction.prototype.take_id = function (id) {
	var self = this;
	var json_obj = new Array();
	showLoading();
	var take_id_data = this.getRegulerData(id);
	take_id_data['command'] = "take_id";
	$.post(this.getURL(), take_id_data, function (res) {
		var json = getContent(res);
		if (json == null) return;
		for (var i = 0; i < self.column.length; i++) {
			if ($.inArray(self.column[i], self.noclear) != -1 && !self.edit_clear_for_no_clear) {
				continue;
			}
			var name = self.column[i];
			var the_id = "#" + self.prefix + "_" + name;
			if (name in self.json_column && self.json_column.length > 0) {
				/** this function handling if there is a column that part of another column */
				var json_grup_name = self.json_column[name];
				if (json[json_grup_name] == "") {
					continue;
				}
				if (!(json_grup_name in json_obj)) {
					json_obj[json_grup_name] = $.parseJSON(json[json_grup_name]);
				}
				smis_edit(the_id, json_obj[json_grup_name]["" + name]);
				self.loaded_data[name] = json_obj[json_grup_name]["" + name];
			} else {
				/** this function handling reguler column **/
				smis_edit(the_id, json["" + name]);
				self.loaded_data[name] = json["" + name];
			}
		}
		dismissLoading();
	});
	return this;
};

TableAction.prototype.edit = function (id) {
	var self = this;
	var json_obj = new Array();
	showLoading();
	var edit_data = this.getEditData(id);
	$.post(this.getURL(), edit_data, function (res) {
		var json = getContent(res);
		if (json == null) return;
		for (var i = 0; i < self.column.length; i++) {
			if ($.inArray(self.column[i], self.noclear) != -1 && !self.edit_clear_for_no_clear) {
				continue;
			}
			var name = self.column[i];
			var the_id = "#" + self.prefix + "_" + name;
			if (name in self.json_column && self.json_column.length > 0) {
				/** this function handling if there is a column that part of another column */
				var json_grup_name = self.json_column[name];
				if (json[json_grup_name] == "") {
					continue;
				}
				if (!(json_grup_name in json_obj)) {
					json_obj[json_grup_name] = $.parseJSON(json[json_grup_name]);
				}
				smis_edit(the_id, json_obj[json_grup_name]["" + name]);
				self.loaded_data[name] = json_obj[json_grup_name]["" + name];
			} else {
				/** this function handling reguler column **/
				smis_edit(the_id, json["" + name]);
				self.loaded_data[name] = json["" + name];
			}
		}
		dismissLoading();
		self.disabledOnEdit(self.column_disabled_on_edit);
		self.show_form();
		self.afterEdit(json);
	});
	return this;
};

TableAction.prototype.set = function (name, value) {
	var id = "#" + this.prefix + "_" + name;
	smis_edit(id, value);
	return this;
}

TableAction.prototype.get = function (name) {
	var id = "#" + this.prefix + "_" + name;
	return smis_get_data(id);
}

TableAction.prototype.show = function (name) {
	$("." + this.prefix + "_" + name).show();
	return this;
}

TableAction.prototype.hide = function (name) {
	$("." + this.prefix + "_" + name).hide();
	return this;
}


TableAction.prototype.html = function (name, value) {
	var id = "#" + this.prefix + "_" + name;
	$(id).html(value);
	return this;
}


TableAction.prototype.cekSave = function () {
	return this.cekSaveColumn(this.column);
};

TableAction.prototype.attr = function (id, attr, set = null) {
	if (set != null) {
		$("#" + this.prefix + "_" + id).attr(attr, set);
	}
	return $("#" + this.prefix + "_" + id).attr(attr);
};

TableAction.prototype.cekSaveColumn = function (tcolumn) {
	var result = new Object();
	result.good = true;
	result.msg = "";
	for (var i = 0; i < tcolumn.length; i++) {
		var name = tcolumn[i];
		var the_id = "#" + this.prefix + "_" + name;
		var type = $(the_id).attr('type');
		var tag = $(the_id).prop("tagName");
		$(the_id).removeClass("error_field");
		//console.log(the_id+" ("+tag+") ");
		if (type == 'text' || tag == 'TEXTAREA' || type == "select" || type == "password" || type == "checkbox" || tag == "CANVAS" || type == "hidden") {
			var empty = $(the_id).attr('empty');
			var typical = $(the_id).attr('typical');
			var val = $(the_id).val();
			if (type == "checkbox" && smis_get_data(the_id) == 0) {
				val = '';
			}

			//console.log(the_id+" ("+val+") ");

			name = $(the_id).attr('name');
			if (empty == "n" && tag == "CANVAS") {
				var vls = $(the_id + "_output").val();
				if (vls == "") {
					result.msg = result.msg + " </br> <strong>" + name + "</strong> Must be Signed";
					result.good = false;
					$(the_id).parent().addClass("error_field");
				} else {
					$(the_id).parent().removeClass("error_field");
				}
				continue;
			}


			if (empty == 'n' && (val == null || val == '')) {
				if (type == "checkbox") {
					result.msg = result.msg + " </br> <strong>" + name + "</strong> Must be Checked";
					result.good = false;
					$(the_id).addClass("error_field");
				} else {
					result.msg = result.msg + " </br> <strong>" + name + "</strong> Cannot Empty";
					result.good = false;
					$(the_id).addClass("error_field");
				}
			}

			if (empty == 'n' && $(the_id).hasClass('mydate') && val == '0000-00-00') {
				result.msg = result.msg + " </br> <strong>" + name + "</strong> Cannot 0000-00-00";
				result.good = false;
				$(the_id).addClass("error_field");
			}

			if (empty == 'n' && $(the_id).hasClass('idate') && val == '00-00-0000') {
				result.msg = result.msg + " </br> <strong>" + name + "</strong> Cannot 00-00-0000";
				result.good = false;
				$(the_id).addClass("error_field");
			}

			if (empty == 'n' && typical == "money" && getMoney(the_id) == 0) {
				result.msg = result.msg + " </br> <strong>" + name + "</strong> Cannot Zero";
				result.good = false;
				$(the_id).addClass("error_field");
			}

			if (empty == 'n' && $(the_id).hasClass('mydatetime') && val == '0000-00-00 00:00:00') {
				result.msg = result.msg + " </br> <strong>" + name + "</strong> Cannot 0000-00-00 00:00:00";
				result.good = false;
				$(the_id).addClass("error_field");
			}

			if (empty == 'n' && $(the_id).hasClass('idatetime') && val == '00-00-0000 00:00:00') {
				result.msg = result.msg + " </br> <strong>" + name + "</strong> Cannot 00-00-0000 00:00:00";
				result.good = false;
				$(the_id).addClass("error_field");
			}
			if (typical == 'foldername' && !is_folder_name(val)) {
				result.msg = result.msg + " </br> <strong>" + name + "</strong> Must Alphanumberic (A-Z,a-z,0-9) or Dot (.) or Underscore (_) only";
				result.good = false;
				$(the_id).addClass("error_field");
			} else if (typical == 'alphanumeric' && !is_alphanumeric(val)) {
				result.msg = result.msg + " </br> <strong>" + name + "</strong> Must Alphanumberic (A-Z,a-z,0-9)";
				result.good = false;
				$(the_id).addClass("error_field");
			} else if (typical == 'alpha' && !is_alpha(val)) {
				result.msg = result.msg + " </br> <strong>" + name + "</strong> Must Alpha (A-Z,a-z)";
				result.good = false;
				$(the_id).addClass("error_field");
			} else if (typical == 'numeric' && !is_numeric(val)) {
				result.msg = result.msg + " </br> <strong>" + name + "</strong> Must Numeric (0-9)";
				result.good = false;
				$(the_id).addClass("error_field");
			} else if (typical == 'date' && !is_date(val)) {
				result.msg = result.msg + " </br> <strong>" + name + "</strong> Must used Format YYYY-MM-DD";
				result.good = false;
				$(the_id).addClass("error_field");
			} else if (typical == 'numeric-hyphen' && !is_numeric_hyphen(val)) {
				result.msg = result.msg + " </br> <strong>" + name + "</strong> Must Numeric (0-9) or hyphen (-) but cannot only hyphen (-)";
				result.good = false;
				$(the_id).addClass("error_field");
			} else if (typical == "email") {
				var re = /^(([^<>()\[\]\\.,;:\s@"]+(\.[^<>()\[\]\\.,;:\s@"]+)*)|(".+"))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$/;
				if (re.test(String(val).toLowerCase())) {

				} else {
					result.msg = result.msg + " </br> <strong>" + name + "</strong> Must be Valid Email Format";
					result.good = false;
					$(the_id).addClass("error_field");
				}
			} else if (typical == "password") {
				var strongRegex = new RegExp("^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[!@#\$%\^&\*])(?=.{8,})");
				if (strongRegex.test(String(val))) {

				} else {
					result.msg = result.msg + " </br> <strong>" + name + "</strong> Must be Strong, minimum 8 length, 1 Uppercase, 1 Lowercase, 1 Number and 1 Special Character ";
					result.good = false;
					$(the_id).addClass("error_field");
				}
			}
		}
	}

	result = this.addCekSave(result);
	if (!result.good) {
		if (this.warn_on_modal) {
			showWarning("Warning", result.msg);
		} else {
			if (this.cek_save_as_warning) {
				showWarning("Information", '<div class="alert alert-block alert-info ">' + result.msg + '</div>');
			} else {
				var id_alt = "#modal_alert_" + this.prefix + "_add_form";
				var warn = '<div class="alert alert-block alert-info "><h4>Information</h4>' + result.msg + '</div>';
				$(id_alt).html(warn);
				$(id_alt).focus();
			}
		}
	}
	return result.good;
};

TableAction.prototype.aftersave = function () { };
TableAction.prototype.afterclone = function () { };
TableAction.prototype.beforesave = function () { };
TableAction.prototype.addCekSave = function (result) {
	return result;
};

TableAction.prototype.setVisible = function (id, visibility) {
	if (visibility) {
		$("div.fcontainer_" + this.prefix + "_" + id).removeClass("hide");
	} else {
		$("div.fcontainer_" + this.prefix + "_" + id).addClass("hide");
	}
	console.log("div." + this.prefix + "_" + id);
	return this;
};

TableAction.prototype.setEmpty = function (id, empty) {
	var x = empty ? "y" : "n";
	$("#" + this.prefix + "_" + id).attr('empty', x);
};

TableAction.prototype.isEmpty = function (id) {
	return $("#" + this.prefix + "_" + id).attr('empty') == "y";
};

TableAction.prototype.disable = function (id) {
	$("#" + this.prefix + "_" + id).prop('disabled', true);
	return this;
};

TableAction.prototype.enable = function (id) {
	$("#" + this.prefix + "_" + id).removeAttr('disabled');
	return this;
};

TableAction.prototype.isEnable = function (id) {
	if ($("#" + this.prefix + "_" + id).is(':disabled')) {
		return false;
	}
	return true;
};



TableAction.prototype.error = function (id) {
	$("#" + this.prefix + "_" + id).addClass('error_field');
	return this;
};
TableAction.prototype.not_error = function (id) {
	$("#" + this.prefix + "_" + id).removeClass('error_field');
	return this;
};


TableAction.prototype.save = function () {
	if (!this.cekSave()) {
		console.log("Mandatory is wrong");
		return;
	}
	this.beforesave();
	var self = this;
	var a = this.getSaveData();
	showLoading();
	$.post(this.getURL(), a, function (res) {
		self.id_clone = 0;
		var json = getContent(res);
		if (json == null) {
			if (!self.lock_modal) {
				$("#" + self.prefix + "_add_form").smodal('hide');
			}
			return;
		} else if (json.success == "1") {
			if (self.multiple_input) {
				if (self.focus_on_multi != "") {
					$('#' + self.action + '_' + self.focus_on_multi).focus();
				} else {
					$('#' + self.action + '_add_form').find('[autofocus]').focus();
				}
			} else {
				$("#" + self.prefix + "_add_form").smodal('hide');
			}
			if (self.reload_after_save) {
				self.view();
			}
			self.clear();
		}
		dismissLoading();
		self.is_post_action_del = false;
		if (a['id'] != "" && a['id'] != null && typeof (a['id']) != undefined) {
			self.is_post_action_new = false;
			self.postAction(a['id']);
		} else {
			self.is_post_action_new = true;
			self.postAction(json['id']);
		}
	});
	this.aftersave();
	return this;
};


TableAction.prototype.autosave = function () {
	var self = this;
	var a = this.getSaveData();
	a['command'] = "autosave";
	$.post(this.getURL(), a, function (res) {
		var json = getContent(res);
		self.set("id", json.id);
	});
	return this;
};

TableAction.prototype.load = function (a) {
	$.post(this.getURL(), a, function (res) {
		$("#smis_container").html(res);
	});
	return this;
};

/*PRINTING*/
TableAction.prototype.printelement = function (id) {
	var data = this.getRegulerData();
	data['command'] = 'print-element';
	data['slug'] = 'print-element';
	data['id'] = id;
	$.post(this.getURL(), data, function (res) {
		var json = getContent(res);
		if (json == null) return;
		smis_print(json);
	});
	return this;
};

TableAction.prototype.printing = function (id, slug) {
	var data = this.getRegulerData();
	data['command'] = 'printing';
	data['slug'] = slug;
	data['id'] = id;
	$.post(this.getURL(), data, function (res) {
		var json = getContent(res);
		if (json == null) return;
		smis_print(json);
	});
	return this;
};

TableAction.prototype.focusSearch = function () {
	if (this.autofocus_search_enable) {
		var self = this;
		$('#smis-chooser-modal').on('shown.bs.modal', function () {
			$("#" + self.prefix + "_kriteria").focus();
		});
	}
	return this;
};


TableAction.prototype.reload = function () {
	var self = this;
	var data = this.getRegulerData();
	data = this.addReloadData(data);
	data['command'] = 'reload';
	$.post(this.getURL(), data, function (res) {
		var json = getContent(res);
		if (json != null) {
			$("#print_table_" + self.prefix).replaceWith(json);
		}
		self.view();
		dismissLoading();
	});
	return this;
};

TableAction.prototype.refresh = function () {
	smis_reload();
};


TableAction.prototype.duplicateloop = function () {
	if (this.duplicate_loop_runner) {
		return;
	}
	$("#smis-loader-bar").sload("true", "Fetching total data", 0);
	$("#smis-loader-modal").modal("show");
	this.duplicate_loop_runner = true;
	var d = this.getRegulerData();
	d['name_view'] = this.duplicate_loop_name_view;
	var self = this;
	d['command'] = "duplicateloop";
	$.post(this.getURL(), d, function (res) {
		var content = getContent(res);
		var all = content.dbtable.data;
		if (all != null) {
			var total = all.length;
			self.duplicateunitloop(0, all, total);
		} else {
			$("#smis-loader-modal").modal("hide");
			self.duplicate_loop_runner = false;
		}
	});
	return this;
};

TableAction.prototype.preInitMap = function (element) {
	console.log("Override This On Load Map");
	return this;
};

TableAction.prototype.duplicateunitloop = function (current, all, total) {
	if (current >= total || !this.duplicate_loop_runner) {
		this.duplicate_loop_runner = false;
		$("#smis-loader-modal").modal("hide");
		this.view();
		return;
	}
	var self = this;
	var one_unit = all[current];
	var id = one_unit['id'];
	var name_view = "";
	if (this.duplicate_loop_name_view != null) {
		name_view = one_unit[this.duplicate_loop_name_view];
	}
	$("#smis-loader-bar").sload("true", id + ". " + name_view + ". . . [ " + (current + 1) + " / " + total + " ] ", (current * 100 / total));
	var self = this;
	var duplicate_data = this.getDuplicateData(id);
	$.post(this.getURL(), duplicate_data, function (res) {
		var ct = getContent(res);
		setTimeout(function () { self.duplicateunitloop(++current, all, total) }, this.duplicate_loop_timeout);
	});
	return this;
};

TableAction.prototype.setTypeAhead = function (vls) {
	this.type_ahead_value = vls;
	return this;
}




TableAction.prototype.getTypeAhead = function (query) {
	var self = this;
	var d = new Date();
	var nmilis = d.getTime();
	var should_run = false;

	if (typeof (this.delimiter) == "undefined") {
		/**demilimter kosong, sehingga diisi dengan nilai milis sekarang */
		should_run = true;
		this.delimiter = nmilis;
	} else {
		/**delimiter ada isinya dan sudah lebih dari 5 detik menunggu */
		var timewait = 4000;//4 seconds;
		if (nmilis > this.delimiter + timewait) {
			should_run = true;
			this.delimiter = nmilis;
		}
	}
	if (!should_run) {
		return this.last_fetch_typeahead;
	}

	var action_data = this.getViewData();
	action_data["kriteria"] = query;
	var items = new Array("");

	$.ajax({
		url: 'index.php',
		type: 'POST',
		data: action_data,
		async: false,
		success: function (res) {
			this.delimiter = 0;
			var json = getContent(res);
			var the_data_proses = null;
			if (typeof (json["d"]) != "undefined") {
				the_data_proses = json.d.data;
			} else {
				the_data_proses = json.dbtable.data;
			}
			$(the_data_proses).each(function (k, v) {
				items.push(v[self.type_ahead_value]);
			});
		}
	});
	this.last_fetch_typeahead = items;
	return items;
};


TableAction.prototype.clone = function (id) {
	var self = this;
	var json_obj = new Array();
	showLoading();
	var edit_data = this.getEditData(id);
	$.post(this.getURL(), edit_data, function (res) {
		var json = getContent(res);
		if (json == null) return;
		for (var i = 0; i < self.column.length; i++) {
			if ($.inArray(self.column[i], self.noclear) != -1 && !self.edit_clear_for_no_clear) {
				continue;
			}
			var name = self.column[i];
			var the_id = "#" + self.prefix + "_" + name;
			if (name in self.json_column && self.json_column.length > 0) {
				/** this function handling if there is a column that part of another column */
				var json_grup_name = self.json_column[name];
				if (json[json_grup_name] == "") {
					continue;
				}
				if (!(json_grup_name in json_obj)) {
					json_obj[json_grup_name] = $.parseJSON(json[json_grup_name]);
				}
				smis_edit(the_id, json_obj[json_grup_name]["" + name]);
			} else {
				/** this function handling reguler column **/
				smis_edit(the_id, json["" + name]);
			}
		}
		self.set("id", "");
		dismissLoading();
		//self.disabledOnEdit(self.column_disabled_on_edit);
		self.show_form();
		self.afterclone(json);
		self.id_clone = id;
	});
	return this;
};

TableAction.prototype.load = function (page, action, pname = '', pslug = '', pimpl = '') {
	var a = {
		page: page,
		action: action,
		prototype_name: pname,
		prototype_slug: pslug,
		prototype_implement: pimpl,
	};
	showLoading();
	$.post(this.getURL(), a, function (res) {
		$("#smis_container").html(res);
		dismissLoading();
	});
};

TableAction.prototype.getElement = function (id) {
	return $("#" + this.prefix + "_" + id);
};

TableAction.prototype.check_all_bulk_delete = function () {
	if ($("#" + this.prefix + "_bulk_delete").is(":checked")) {
		$("." + this.prefix + "_bulk_checkbox ").prop("checked", true);
	} else {
		$("." + this.prefix + "_bulk_checkbox ").prop("checked", false);
	}
};

TableAction.prototype.getAllID = function () {
	var grup_del = new Array();
	$("#" + this.prefix + "_list tr").each(function (i, x) {
		let idx = $(this).data("id");
		grup_del.push(idx);
	});
	return grup_del;
};

TableAction.prototype.getAllChecked = function () {
	var grup_del = new Array();
	$("." + this.prefix + "_bulk_checkbox").each(function (i, x) {
		if ($(this).is(":checked")) {
			let idx = $(this).data("id");
			grup_del.push(idx);
		}
	});
	return grup_del;
};

TableAction.prototype.printSelected = function () {
	var dt = this.getRegulerData();
	dt['command'] = "print-selected";
	dt['id'] = this.getAllChecked();
	showLoading();
	$.post(this.getURL(), dt, function (res) {
		var json = getContent(res);
		if (json == null) return;
		showPrintPreview(json);
		dismissLoading();
	});

	return this;
};

/**show hide save button */
TableAction.prototype.loadCurrentID = function () {
	var id = this.get("id");
	if (id.trim() != "") {
		this.edit(id);
	};
}

TableAction.prototype.delete_bulk = function () {
	var self = this;
	var del_data = this.getDelBulkData();
	del_data['id'] = this.getAllChecked();
	if (this.del_no_confirm) {
		showLoading();
		$.post(this.getURL(), del_data, function (res) {
			var json = getContent(res);
			if (json == null) {
				return;
			}
			self.view();
			dismissLoading();
			self.is_post_action_del = true;
			$("#" + self.prefix + "_bulk_delete").prop("checked", false);
		});
	} else {
		bootbox.confirm("You Sure want to Remove All " + del_data['id'].length + " Data ?", function (result) {
			if (result) {
				showLoading();
				$.post(self.getURL(), del_data, function (res) {
					var json = getContent(res);
					if (json == null) {
						return;
					}
					self.view();
					dismissLoading();
					self.is_post_action_del = true;
					$("#" + self.prefix + "_bulk_delete").prop("checked", false);
				});
			}
		});
	}
	return this;
}

TableAction.prototype.loadPage = function (page, action, additional = null, prototype_name = "", prototype_implement = "", prototype_slug = "", holder = null) {
	if (additional == null) {
		additional = {};
	}
	additional["page"] = page;
	additional["action"] = action;
	additional["prototype_name"] = prototype_name;
	additional["prototype_slug"] = prototype_implement;
	additional["prototype_implement"] = prototype_slug;
	LoadSmisPage(additional, true, holder);
};

/**get the jquery id of an element id */
TableAction.prototype.id = function (str) {
	return $("#" + this.prefix + "_" + str);
}

/**adding event on element jquery id */
TableAction.prototype.on = function (str, evt, callback) {
	$("#" + this.prefix + "_" + str).on(evt, callback);
}

/**trigget event on element jquery id */
TableAction.prototype.trigger = function (str, evt) {
	$("#" + this.prefix + "_" + str).trigger(evt);
}


/**show hide save button */
TableAction.prototype.saveable = function (bool) {
	if (bool) {
		$("." + this.prefix + "_save").show();
	} else {
		$("." + this.prefix + "_save").hide();
	}
}

TableAction.prototype.minibutton = function (e) {
	if ($("#minibutton-container").hasClass("show")) {
		$("#minibutton-container").removeClass("show");
		return;
	}
	var li = "<ul>";
	$(e).parent().find(".dropdown-menu li").each(function (x, y) {
		var act = $(this).find("a").attr("onclick");
		console.log(act);
		li = li + "<li onclick='$(\"#minibutton-container\").removeClass(\"show\")'>";
		li = li + '<div onclick="' + act + '">';
		li = li + $(this).find("a").html();
		li = li + "</div></li>";
	});
	li = li + "</ul>";
	$("#minibutton").html(li);
	$("#minibutton-container").addClass("show");
}

TableAction.prototype.addAutoComplete = function (id, table_action, colname) {
	stypeahead("#" + this.prefix + "_" + id, 3, table_action, colname, function (x) {
		table_action.selected(x);
	});
}

TableAction.prototype.groupExCheckBox = function (grup_name, total, func) {
	var selfish = this;
	for (var i = 1; i <= total; i++) {
		this.removeColumn(grup_name + "_" + i);
		this.on(grup_name + "_" + i, "change", function (e) {
			var num = $(this).attr("id");
			num = num.replace(selfish.prefix + "_" + grup_name + "_", "");
			num = Number(num);
			var vl = selfish.get(grup_name + "_" + num);
			if (vl == "1") {
				for (var l = 1; l <= total; l++) {
					if (num == l) {
						continue;
					}
					selfish.set(grup_name + "_" + l, 0);
				}
				selfish.set(grup_name, num);
			} else {
				selfish.set(grup_name, "");
			}
			if (func != null) {
				func(this);
			}
		});
	}
}

TableAction.prototype.getPercentage = function () {
	let todo = this.column;
	var self = this;
	var total = 0;
	var filled = 0;
	todo.forEach(function (elem, i = 0) {
		if (!self.isEmpty(elem)) {
			total++;
			let gx = self.get(elem);
			if (gx != "") {
				filled++;
			}
		}
	});
	return (filled * 100 / total).toFixed(0);
}
