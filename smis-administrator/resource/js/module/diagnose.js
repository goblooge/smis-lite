/**
 * SMIS Framework Diagnostic Engine Runner
 * smis-administrator/resource/js/module/diagnose.js
 */

window.SMIS_DIAG = (function() {
    var allIds = [];
    var isRunning = false;
    var results = {};

    function escapeHtml(s) {
        if (s === null || s === undefined) return '';
        return String(s).replace(/[&<>"']/g, function(m) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
        });
    }

    function updateCounts() {
        var total = allIds.length;
        var ok = 0, warn = 0, fail = 0;
        for (var i = 0; i < total; i++) {
            var id = allIds[i];
            if (results[id]) {
                var st = results[id].status;
                if (st === 'ok') ok++;
                else if (st === 'warn') warn++;
                else if (st === 'fail') fail++;
            }
        }
        $('#diag-cnt-ok').text(ok);
        $('#diag-cnt-warn').text(warn);
        $('#diag-cnt-fail').text(fail);

        var $banner = $('#diag-overall-status');
        var $lbl = $('#diag-overall-label');
        $banner.removeClass('status-pending status-running status-ok status-warn status-fail');

        var completed = ok + warn + fail;
        if (completed === 0) {
            $banner.addClass('status-pending');
            $lbl.text('READY');
        } else if (isRunning) {
            $banner.addClass('status-running');
            $lbl.text('RUNNING (' + completed + '/' + total + ')');
        } else if (fail > 0) {
            $banner.addClass('status-fail');
            $lbl.text('DIAGNOSTIC FAILED (' + fail + ' FAILED)');
        } else if (warn > 0) {
            $banner.addClass('status-warn');
            $lbl.text('ATTENTION REQUIRED (' + warn + ' WARNINGS)');
        } else {
            $banner.addClass('status-ok');
            $lbl.text('ALL TESTS PASSED');
        }
    }

    function makeTerminalBox(title, lines, copyPayload) {
        var titleHtml = escapeHtml(title || 'BASH REMEDIATION');
        if (!copyPayload) {
            copyPayload = lines.filter(function(l) {
                return l.trim().indexOf('#') !== 0 && l.trim().length > 0;
            }).join('\n');
        }
        
        var linesHtml = lines.map(function(l) {
            var trimmed = l.trim();
            if (!trimmed) return '';
            if (trimmed.indexOf('#') === 0) {
                return '<div class="diag-terminal-comment">' + escapeHtml(trimmed) + '</div>';
            }
            return '<div class="diag-terminal-row">' +
                '<span class="diag-terminal-prompt">$</span>' +
                '<span class="diag-terminal-cmd">' + escapeHtml(trimmed) + '</span>' +
            '</div>';
        }).join('');

        var escapedCopy = escapeHtml(copyPayload).replace(/'/g, "&#039;");

        return '<div class="diag-terminal-box">' +
            '<div class="diag-terminal-bar">' +
                '<div class="diag-terminal-controls">' +
                    '<span class="diag-terminal-dot close"></span>' +
                    '<span class="diag-terminal-dot min"></span>' +
                    '<span class="diag-terminal-dot max"></span>' +
                    '<span class="diag-terminal-title"><i class="fa fa-terminal"></i> ' + titleHtml + '</span>' +
                '</div>' +
                '<button type="button" class="diag-terminal-copy-btn" data-copy="' + escapedCopy + '" onclick="SMIS_DIAG.copyTerminal(this)"><i class="fa fa-copy"></i> Copy</button>' +
            '</div>' +
            '<div class="diag-terminal-body">' + linesHtml + '</div>' +
        '</div>';
    }

    function renderTestResult(d) {
        results[d.id] = d;
        var $badge = $('#diag-badge-' + d.id);
        $badge.removeClass('ok warn fail status-running');
        $badge.addClass(d.status);
        $badge.text((d.status || 'DONE').toUpperCase());

        if (d.ms !== undefined) {
            $('#diag-time-' + d.id).text(d.ms + ' ms');
        }

        var $body = $('#diag-body-' + d.id);
        var $notes = $('#diag-notes-' + d.id);
        var $errBox = $('#diag-errors-' + d.id);

        var notesHtml = '';
        if (d.notes && d.notes.length > 0) {
            notesHtml = d.notes.map(function(n) {
                if (n.indexOf('CMD:') === 0) {
                    var rest = n.substring(4);
                    var parts = rest.split('::');
                    var title = parts.length > 1 ? parts[0] : 'Fix Command';
                    var cmd = parts.length > 1 ? parts.slice(1).join('::') : parts[0];
                    return '<li class="diag-terminal-li">' + makeTerminalBox(title, [cmd], cmd) + '</li>';
                } else if (n.indexOf('TERMINAL:') === 0) {
                    var rest = n.substring(9);
                    var firstColon = rest.indexOf('::');
                    var title = 'Bash Script';
                    var body = rest;
                    if (firstColon !== -1) {
                        title = rest.substring(0, firstColon);
                        body = rest.substring(firstColon + 2);
                    }
                    var lines = body.split("\n");
                    return '<li class="diag-terminal-li">' + makeTerminalBox(title, lines) + '</li>';
                } else if (n.match(/^(?:\s*|\s*✓\s*|\s*✗\s*|\s*⚠\s*)(?:Secure fix command|Remediation command|Create directory command|Fix command|Perintah perbaikan|Perintah buat folder):\s*(.+)/i)) {
                    var m = n.match(/^(?:\s*|\s*✓\s*|\s*✗\s*|\s*⚠\s*)(Secure fix command|Remediation command|Create directory command|Fix command|Perintah perbaikan|Perintah buat folder):\s*(.+)/i);
                    var label = m[1];
                    var cmd = m[2].trim();
                    return '<li class="diag-terminal-li">' + makeTerminalBox(label, [cmd], cmd) + '</li>';
                }

                var style = '';
                if (n.indexOf('✓') === 0) style = 'color:#15803d;';
                else if (n.indexOf('⚠') === 0) style = 'color:#b45309;font-weight:600;';
                else if (n.indexOf('✗') === 0) style = 'color:#b91c1c;font-weight:600;';
                return '<li style="' + style + '">' + escapeHtml(n) + '</li>';
            }).join('');
        } else {
            notesHtml = '<li>No detailed notes.</li>';
        }
        $notes.html(notesHtml);

        if (d.errors && d.errors.length > 0) {
            $errBox.show().text(d.errors.join("\n"));
        } else {
            $errBox.hide().empty();
        }

        $body.show();
        updateCounts();
    }

    function executeOne(testId) {
        var $badge = $('#diag-badge-' + testId);
        $badge.removeClass('ok warn fail').addClass('status-running').text('RUNNING…');
        return $.post('', {
            page: 'smis-administrator',
            action: 'diagnose',
            command: 'diagnose_run',
            test_id: testId
        }).then(function(res) {
            try {
                var json = typeof res === 'object' ? res : $.parseJSON(res);
                renderTestResult(json);
            } catch (e) {
                renderTestResult({
                    id: testId,
                    status: 'fail',
                    notes: ['Failed to parse response as JSON: ' + escapeHtml(String(res).substring(0, 200))],
                    errors: [String(e)],
                    ms: 0
                });
            }
        }).fail(function(xhr, status, error) {
            renderTestResult({
                id: testId,
                status: 'fail',
                notes: ['HTTP Request Failed: ' + error],
                errors: [status],
                ms: 0
            });
        });
    }

    return {
        init: function(ids) {
            if (ids && ids.length) {
                allIds = ids;
            }
            results = {};
            updateCounts();
        },
        runOne: function(testId) {
            executeOne(testId);
        },
        runAll: async function() {
            if (isRunning) return;
            isRunning = true;
            $('#btn-diag-run-all').prop('disabled', true);
            $('#diag-progress-wrap').show();
            var $bar = $('#diag-progress-bar');
            updateCounts();

            for (var i = 0; i < allIds.length; i++) {
                var pct = Math.round((i / allIds.length) * 100);
                $bar.css('width', pct + '%');
                await executeOne(allIds[i]);
            }
            $bar.css('width', '100%');
            setTimeout(function() { $('#diag-progress-wrap').fadeOut(); }, 1000);

            isRunning = false;
            $('#btn-diag-run-all').prop('disabled', false);
            updateCounts();
        },
        reset: function() {
            results = {};
            for (var i = 0; i < allIds.length; i++) {
                var id = allIds[i];
                $('#diag-badge-' + id).removeClass('ok warn fail status-running').text('WAITING');
                $('#diag-time-' + id).text('');
                $('#diag-body-' + id).hide();
            }
            $('#diag-progress-bar').css('width', '0%');
            $('#diag-progress-wrap').hide();
            updateCounts();
        },
        copyTerminal: function(btn) {
            var text = $(btn).attr('data-copy');
            if (!text) return;
            var doc = new DOMParser().parseFromString(text, 'text/html');
            var rawText = doc.body.textContent || "";

            var done = function() {
                var $btn = $(btn);
                var oldHtml = $btn.html();
                $btn.html('<i class="fa fa-check"></i> Copied!').addClass('copied');
                setTimeout(function() {
                    $btn.html(oldHtml).removeClass('copied');
                }, 2000);
            };

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(rawText).then(done).catch(function() {
                    var $temp = $('<textarea>');
                    $('body').append($temp);
                    $temp.val(rawText).select();
                    document.execCommand('copy');
                    $temp.remove();
                    done();
                });
            } else {
                var $temp = $('<textarea>');
                $('body').append($temp);
                $temp.val(rawText).select();
                document.execCommand('copy');
                $temp.remove();
                done();
            }
        }
    };
})();
