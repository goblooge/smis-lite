function smis_print_file(file){
	$("#printing_area").html("");
	$("<iframe>")
		.hide()
		.attr("id","smis_pframe")
		.attr("name","smis_pframe")                     
        .attr("src", file) 
		.appendTo("#printing_area"); 
		window.frames["smis_pframe"].focus();
		window.frames["smis_pframe"].print();
}

function smis_print(html){
	$("#printing_area").html(html);
	window.print();
}

function smis_print_the_preview(html){
    $("#smis-print-preview").smodal('hide');
    smis_print(html);
}

function smis_print_self(html){
	$("#printing_area").html(html);
}




function smis_print_force(html){
	$("#printing_area").css("display","block");
	smis_print(html);
	$("#printing_area").css("display","none");
}

function smis_print_barcode(html,tag){
	$("#printing_area").html(html);
	$(tag).sbarcode();
	window.print();
}

function smis_print_force_barcode(html,tag){
	$("#printing_area").css("display","block");
	smis_print_barcode(html,tag);
	$("#printing_area").css("display","none");
}

function smis_print_dm(text){
	var myWindow=window.open("data:text/text;charset=utf-8," + escape(text));
	myWindow.focus();
	myWindow.print();
	//myWindow.close();
}

function smis_print_save(html,grup,name){
	var data={
		page:"smis-tools",
		action:"print",
		command:"save",
		nama:name,
		html:html,
		grup:grup
	};
	
	$.post("",data,function(res){
		var json=getContent(res);
		if(json!=null && json.success==1 ){
			$("#printing_area").css("display","block");
			smis_print(html);
			$("#printing_area").css("display","none");
		}else{
			showWarning("Save Fail","Saving Print Fail");
		}
		
		
	});
}
