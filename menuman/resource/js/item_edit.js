var item_edit;
var FIRST_LOAD = true;
$(document).ready(function () {

 
  $("#item_edit_category_id").on("change", function () {
    item_edit.fix_modifier();
  });

  item_edit = new TableAction(
    "item_edit",
    "menuman",
    "item_edit",
    new Array(
      "id",
      "image_text",
      "category_id",
      "name",
      "photo",
      "modifier",
      "description",
      "is_single_variant",
      "subdomain",
      "variant_voice",
      "web_variant_voice"
    )
  );
  item_edit.kembali = function(id){
    LoadSmisPage({
        id:id,
        page:"menuman",
        action:"item_edit",
        prototype_name:"",
        prototype_slug:"",
        prototype_implement:""
    });
};
  item_edit.backward = function () {
    item_edit.loadPage(item_edit.page, "item");
  };
  item_edit.addSaveData = function (d) {
    d["category_name"] = item_edit.getOptionText("category_id");
    if (d["photo"] == "rant/resource/image/default.jpg") {
      d["photo"] = "";
    }
    return d;
  };

  item_edit.afterEdit = function (json) {
    $("#item_edit_add_form_form legend").html(json.name);
    if (json.photo === "") {
      $("#item_edit_photo").attr(
        "src",
        "menuman/resource/image/default.jpg"
      );
    }
    item_edit.fix_modifier();
    var a = this.getRegulerData();
    a["action"] = "variant";
    a["parent_id"] = json.id;
    // showLoading();
    $.post("", a, function (res) {
      $("#variant-loader").html(res);
      $("#price-modifier-loader").html("");
      // dismissLoading();
    });
  };

  // item_edit.postAction = function (id) {
  //   d = {
  //     page: "menuman",
  //     action: "run_update",
  //   };

  //   $.post("", d, function (res) {
  //     item_edit.backward();
  //   });
  // };
  
  item_edit.setWarnOnModal(true);
  item_edit.fix_modifier = function () {
    var lr = $("#item_edit_category_id option:selected").data("mod_used");
    try {
      var idlist = lr.toString().trim().split(",");

      $(".item_edit_modifier .multi-checkbox-div .div-check input").each(
        function () {
          var valx = $(this).data("value") + "";
          if (idlist.includes(valx)) {
            $(this).parent().show();
          } else {
            $(this).parent().hide();
            $(this).prop("checked", false);
            $("#item_edit_modifier option[value='" + valx + "']").prop(
              "selected",
              false
            );
          }
        }
      );

      //$.each(idlist,function(k,v){
      //    console.log(".item_edit_modifier .multi-checkbox-div .div-check input[data-value='"+v+"']");
      //    $(".item_edit_modifier .multi-checkbox-div .div-check input[data-value='"+v+"']").show();
      //});
      $("#item_edit_modifier").trigger("change");
    } catch (e) {
      console.log("modifier error : ", e);
    }
  };

  item_edit.loadCurrentID();
  item_edit.on("modifier", "change", function () {
    item_edit.addNoClear("id");
    item_edit.addNoClear("category_id");
    item_edit.addNoClear("name");
    item_edit.addNoClear("photo");
    item_edit.addNoClear("modifier");
    item_edit.addNoClear("description");
    item_edit.addNoClear("is_single_variant");
    item_edit.addNoClear("subdomain");
    item_edit.addNoClear("variant_voice");
    item_edit.addNoClear("web_variant_voice");
    item_edit.addNoClear("image_text");

    item_edit.postAction = function (id) {
      var a = this.getRegulerData();
      a["action"] = "variant";
      a["parent_id"] = id;
      // showLoading();
      // console.log('item id ========================================== ',id);
      $.post("", a, function (res) {
        $("#variant-loader").html(res);
        $("#price-modifier-loader").html("");

        var dtl = $("#variant_modifier_id_variant").val();
        // if (dtl != "") {
        //   variant.detail(item_edit.get(dtl));
        // }

          d = {
            page: "menuman",
            action: "run_update",
          };

          $.post("", d, function (res) {
            
          });
          data = {
            page: "menuman",
            action: "remove_variant_modifire",
            id:id
          };

          $.post("", data, function (res) {
            
          });

          item_edit.kembali(id);

        // dismissLoading();
      });
    };
    // console.log(this);
    if (FIRST_LOAD) {
      FIRST_LOAD = false;
    } else {
      item_edit.save();
    }
  });
});
