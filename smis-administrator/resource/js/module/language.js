$(document).ready(function(){
    language_editor.escape_html = function(text){
        return $("<div>").text(text == null ? "" : text).html();
    }

    language_editor.copy_to_clipboard = function(text){
        text = text == null ? "" : String(text);
        if(navigator.clipboard && window.isSecureContext){
            return navigator.clipboard.writeText(text);
        }

        return new Promise(function(resolve, reject){
            var textarea = document.createElement("textarea");
            textarea.value = text;
            textarea.setAttribute("readonly", "");
            textarea.style.position = "fixed";
            textarea.style.opacity = "0";
            textarea.style.pointerEvents = "none";
            document.body.appendChild(textarea);
            textarea.focus();
            textarea.select();

            try{
                if(document.execCommand("copy")){
                    resolve();
                }else{
                    reject(new Error("Copy command failed"));
                }
            }catch(e){
                reject(e);
            }finally{
                document.body.removeChild(textarea);
            }
        });
    }

    language_editor.show_copy_dialog = function(content){
        var html = "" +
            "<div>" +
                "<p>Preview hasil export ditampilkan di bawah ini.</p>" +
                "<pre id='language-copy-preview' style='max-height:400px;overflow:auto;white-space:pre-wrap;word-break:break-word;'>" + language_editor.escape_html(content) + "</pre>" +
            "</div>";
        var footer = "" +
            "<a href='#' class='btn btn-default' onclick='hideWarning();return false;'><i class=\"fas fa-times\"></i> Cancel</a> " +
            "<a href='#' class='btn btn-primary' onclick='language_editor.confirm_copy_clipboard();return false;'><i class=\"fas fa-copy\"></i> Copy</a>";
        showFullWarning("Copy Translation", html, "half_model", footer, false);
    }

    language_editor.confirm_copy_clipboard = function(){
        var text = $("#language-copy-preview").text();
        language_editor.copy_to_clipboard(text).then(function(){
            hideWarning();
            showWarning("Copied", "Text berhasil dicopy ke clipboard.");
        }).catch(function(){
            showWarning("Copy Failed", "Clipboard tidak bisa diakses. Silakan copy manual dari preview.");
        });
    }

    language_editor.show_paste_dialog = function(id){
        var html = "" +
            "<div>" +
                "<p>Paste hasil translate langsung ke textarea berikut, lalu klik Proceed.</p>" +
                "<textarea id='language-paste-input' style='width:100%;min-height:320px;box-sizing:border-box;' placeholder='Paste hasil translate di sini'></textarea>" +
                "<input type='hidden' id='language-paste-id' value='" + language_editor.escape_html(id) + "' />" +
            "</div>";
        var footer = "" +
            "<a href='#' class='btn btn-default' onclick='hideWarning();return false;'><i class=\"fas fa-times\"></i> Cancel</a> " +
            "<a href='#' class='btn btn-primary' onclick='language_editor.proceed_paste_clipboard();return false;'><i class=\"fas fa-paste\"></i> Proceed</a>";
        showFullWarning("Paste Translation", html, "half_model", footer, false);
        setTimeout(function(){
            $("#language-paste-input").focus();
        }, 200);
    }

    language_editor.proceed_paste_clipboard = function(){
        var a = this.getRegulerData();
        a['command'] = "import-txt";
        a['id'] = $("#language-paste-id").val();
        a['import_content'] = $("#language-paste-input").val();
        hideWarning();
        if($.trim(a['import_content']) == ""){
            showWarning("Paste Empty", "Silakan paste isi translation terlebih dahulu.");
            return;
        }
        showLoading();
        $.post(this.getURL(),a,function(res){
            getContent(res);
            dismissLoading();
        });
    }

    language_editor.language_setup = function(id,ftype){
        var edit = this.getEditData();
        edit['id'] = id;
        showLoading();
        $.post(this.getURL(),edit,function(res){
            var json = getContent(res);
            LoadSmisPage({
                    page:"smis-administrator",
                    action:"language_setup",
                    language_col:json.code,
                    language:json.language,
                    prototype_slug:"",
                    resource_type:ftype,
                    prototype_name:"",
                    prototype_implement:""
                }
            );
            dismissLoading();
        });
    }

    language_editor.language_video=function(id){
        language_editor.language_setup(id,"video");
    }
    language_editor.language_audio=function(id){
        language_editor.language_setup(id,"audio");
    }
    language_editor.language_image=function(id){
        language_editor.language_setup(id,"image");
    }
    language_editor.language_text=function(id){
        language_editor.language_setup(id,"text");
    }

    language_editor.download = function(id){
        var a = this.getRegulerData();
        a['command']="download-txt";
        a['id']=id;
        download(a);
    }

    language_editor.export = function(id){
        var a = this.getRegulerData();
        a['command']="export-txt";
        a['id']=id;
        download(a);
    }

    language_editor.flush_cache = function(){
        var a = this.getRegulerData();
        a['command'] = "flush-cache";
        showLoading();
        $.post(this.getURL(), a, function(res){
            getContent(res);
            dismissLoading();
        }).fail(function(){
            dismissLoading();
            showWarning("Flush Failed", "Unable to flush language cache.");
        });
    }

    language_editor.copy = function(id){
        var a = this.getRegulerData();
        a['command'] = "preview-txt";
        a['id'] = id;
        showLoading();
        $.post(this.getURL(), a, function(res){
            var json = getContent(res);
            dismissLoading();
            if(json != null && json.export_content != null){
                language_editor.show_copy_dialog(json.export_content);
            }
        });
    }

    language_editor.upload = function(id){
        var a = this.getRegulerData();
        a['action']="upload-txt";
        a['id']=id;
        showLoading();
        $.post(this.getURL(),a,function(res){
            getContent(res);
            dismissLoading();
        });
    }

    language_editor.import = function(){
        var a = this.getRegulerData();
        a['command']="import-txt";
        a['file']=language_editor.get("file-import");
        a['id']=language_editor.get("import-id");
        hideWarning();
        if(a['file']==""){
            return;
        }
        showLoading();
        $.post(this.getURL(),a,function(res){
            getContent(res);
            dismissLoading();
        });
    }

    language_editor.paste = function(id){
        language_editor.show_paste_dialog(id);
    }

    language_editor.ai_state = null;

    language_editor.show_ai_preview = function(data){
        var previewRows = "";
        $.each(data.preview || [], function(index, row){
            previewRows += "<tr>" +
                "<td style='width:60px;text-align:right;'>" + language_editor.escape_html(row.id) + "</td>" +
                "<td style='white-space:pre-wrap;word-break:break-word;'>" + language_editor.escape_html(row.source) + "</td>" +
                "</tr>";
        });
        if(previewRows == ""){
            previewRows = "<tr><td colspan='2' class='text-center'>No untranslated text found.</td></tr>";
        }

        var html = "" +
            "<div>" +
                "<p><strong>Target language:</strong> " + language_editor.escape_html(data.language) +
                    " (" + language_editor.escape_html(data.code) + ")</p>" +
                "<div class='alert alert-info'><strong>" + language_editor.escape_html(data.pending_count) +
                    "</strong> text entries are untranslated, not ignored, and eligible for AI translation.</div>" +
                "<p>The first " + language_editor.escape_html((data.preview || []).length) + " entries are shown below. " +
                    "Translation runs in batches of " + language_editor.escape_html(data.batch_size) + ".</p>" +
                "<div style='overflow:auto;'>" +
                    "<table class='table table-bordered table-striped'>" +
                        "<thead><tr><th>ID</th><th>Source text</th></tr></thead>" +
                        "<tbody>" + previewRows + "</tbody>" +
                    "</table>" +
                "</div>" +
                "<p class='text-warning'><i class='fas fa-exclamation-triangle'></i> " +
                    "Translations are validated and written directly to the database.</p>" +
            "</div>";

        var footer = "<a href='#' class='btn btn-default' onclick='hideWarning();return false;'>" +
            "<i class='fas fa-times'></i> Cancel</a>";
        if(parseInt(data.pending_count, 10) > 0){
            footer += " <a href='#' class='btn btn-primary' onclick='language_editor.start_ai_translation();return false;'>" +
                "<i class='fas fa-language'></i> Translate " + language_editor.escape_html(data.pending_count) + " Entries</a>";
        }
        showFullWarning("AI Translation Preview", html, "half_model", footer, false);
    }

    language_editor.use_ai = function(id){
        var request = this.getRegulerData();
        request['command'] = "ai-preview";
        request['id'] = id;
        showLoading();
        $.post("", request, function(response){
            var data = getContent(response);
            dismissLoading();
            if(data == null || parseInt(data.success, 10) === 0){
                showWarning("AI Translation", data && data.message ? data.message : "Unable to count pending translations.");
                return;
            }
            language_editor.ai_state = {
                id: id,
                total: parseInt(data.pending_count, 10) || 0,
                completed: 0,
                translated: 0,
                ignored: 0,
                failed: 0,
                stopped: false
            };
            language_editor.show_ai_preview(data);
        }).fail(function(){
            dismissLoading();
            showWarning("AI Translation", "Unable to count pending translations.");
        });
    }

    language_editor.start_ai_translation = function(){
        if(language_editor.ai_state == null || language_editor.ai_state.total < 1){
            hideWarning();
            return;
        }
        hideWarning();
        language_editor.ai_state.stopped = false;
        smis_loader.onCancel = function(){
            if(language_editor.ai_state != null){
                language_editor.ai_state.stopped = true;
                var cancelRequest = language_editor.getRegulerData();
                cancelRequest['command'] = "ai-finish";
                cancelRequest['id'] = language_editor.ai_state.id;
                $.post("", cancelRequest);
            }
        };
        smis_loader.showLoader();
        smis_loader.updateLoader("true", "Preparing AI translation...", 0);
        language_editor.translate_ai_next_batch();
    }

    language_editor.translate_ai_next_batch = function(){
        var state = language_editor.ai_state;
        if(state == null || state.stopped){
            smis_loader.hideLoader();
            return;
        }

        var previewRequest = language_editor.getRegulerData();
        previewRequest['command'] = "ai-preview";
        previewRequest['id'] = state.id;
        $.post("", previewRequest, function(previewResponse){
            var preview = getContent(previewResponse);
            if(preview == null || parseInt(preview.success, 10) === 0){
                language_editor.finish_ai_translation(preview && preview.message ? preview.message : "Unable to load the next batch.");
                return;
            }
            if(parseInt(preview.pending_count, 10) === 0 || !preview.preview || preview.preview.length === 0){
                language_editor.finish_ai_translation("");
                return;
            }

            var ids = $.map(preview.preview, function(row){ return parseInt(row.id, 10); });
            var batchRequest = language_editor.getRegulerData();
            batchRequest['command'] = "ai-translate-batch";
            batchRequest['id'] = state.id;
            batchRequest['ids'] = JSON.stringify(ids);
            var nextNumber = Math.min(state.completed + ids.length, state.total);
            smis_loader.updateLoader(
                "true",
                "Translating with AI [ " + state.completed + " / " + state.total + " ]",
                state.total > 0 ? state.completed * 100 / state.total : 0
            );

            $.post("", batchRequest, function(batchResponse){
                var result = getContent(batchResponse);
                if(result == null || parseInt(result.success, 10) !== 1){
                    language_editor.finish_ai_translation(result && result.message ? result.message : "AI translation failed.");
                    return;
                }
                state.translated += parseInt(result.translated, 10) || 0;
                state.ignored += parseInt(result.ignored, 10) || 0;
                state.failed += parseInt(result.failed, 10) || 0;
                state.completed += parseInt(result.processed, 10) || 0;
                state.completed = Math.min(state.completed, state.total);
                smis_loader.updateLoader(
                    "true",
                    "AI translation [ " + state.completed + " / " + state.total + " ]",
                    state.total > 0 ? state.completed * 100 / state.total : 100
                );

                if(state.stopped){
                    language_editor.finish_ai_translation("Translation was cancelled. Completed batches were saved.");
                    return;
                }

                if(parseInt(result.failed, 10) > 0){
                    var details = (result.errors || []).join("\n");
                    language_editor.finish_ai_translation("Some translations failed validation.\n" + details);
                    return;
                }
                language_editor.translate_ai_next_batch();
            }).fail(function(){
                language_editor.finish_ai_translation("The AI translation request failed. You can retry; saved batches will not be translated again.");
            });
        }).fail(function(){
            language_editor.finish_ai_translation("Unable to load the next translation batch.");
        });
    }

    language_editor.finish_ai_translation = function(errorMessage){
        var state = language_editor.ai_state;
        var finishRequest = language_editor.getRegulerData();
        finishRequest['command'] = "ai-finish";
        finishRequest['id'] = state ? state.id : "";
        $.post("", finishRequest).always(function(){
            smis_loader.updateLoader("false", "AI translation completed", 100);
            smis_loader.hideLoader();
            var summary = "Translated: " + (state ? state.translated : 0) +
                "<br>Ignored: " + (state ? state.ignored : 0) +
                "<br>Failed: " + (state ? state.failed : 0) +
                "<br>Processed: " + (state ? state.completed : 0) + " / " + (state ? state.total : 0);
            if(errorMessage){
                summary += "<hr><pre style='white-space:pre-wrap;'>" + language_editor.escape_html(errorMessage) + "</pre>";
            }
            showWarning(errorMessage ? "AI Translation Stopped" : "AI Translation Complete", summary);
            language_editor.ai_state = null;
        });
    }


});
