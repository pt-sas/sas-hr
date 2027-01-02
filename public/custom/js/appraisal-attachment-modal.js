/**
 * Reusable Atlantis Pro Multiple-Upload Attachment Modal Controller
 * Modes:
 *   - 'edit'     : Penilai before submit (load saved + delete, drag/drop upload, inline preview)
 *   - 'readonly' : Peninjau, HR, or Penilai after submit (load saved, inline preview & download only)
 *
 * Note: This script is loaded inside renderSection('content') BEFORE backend/_partials/js.php,
 * so window.jQuery and window.Dropzone are NOT available at parse time — always resolve them lazily.
 */
(function (window, document) {
    'use strict';

    var DEFAULT_MAX_FILES = 5;
    var DEFAULT_MAX_SIZE_MB = 2;
    var DEFAULT_ACCEPTED_FILES = '.pdf,.jpg,.jpeg,.png,.xlsx,.xls,.doc,.docx';
    var dzInstance = null;
    var currentMode = 'edit';
    var currentAppraisalId = 0;
    var currentOnSave = null;
    var savedFiles = [];
    var previewObjectUrls = [];
    var isUploading = false;

    function jq() {
        return window.jQuery;
    }

    function getLimits() {
        var $ = jq();
        var $modal = $ ? $('#modal_attachment') : null;
        var maxFiles = parseInt($modal && $modal.attr('data-max-files'), 10);
        var maxSizeMb = parseFloat($modal && $modal.attr('data-max-size-mb'));
        var accepted = ($modal && $modal.attr('data-accepted-files')) || DEFAULT_ACCEPTED_FILES;

        return {
            maxFiles: (!isNaN(maxFiles) && maxFiles > 0) ? maxFiles : DEFAULT_MAX_FILES,
            maxSizeMb: (!isNaN(maxSizeMb) && maxSizeMb > 0) ? maxSizeMb : DEFAULT_MAX_SIZE_MB,
            acceptedFiles: accepted
        };
    }

    function apiBase() {
        if (typeof window.ADMIN_URL === 'string' && window.ADMIN_URL) {
            return window.ADMIN_URL.replace(/\/+$/, '') + '/';
        }
        return '/sas/';
    }

    function getCsrf() {
        var $ = jq();
        var $i = $('input[type="hidden"][name^="csrf"]').first();
        return $i.length ? { name: $i.attr('name'), value: $i.val() } : null;
    }

    function unwrapResponse(res) {
        return Array.isArray(res) ? (res[0] || {}) : (res || {});
    }

    function notify(type, title, text) {
        if (window.Toast && typeof window.Toast.fire === 'function') {
            window.Toast.fire({ type: type, title: text ? (title + ': ' + text) : title });
        } else if (window.Swal && typeof window.Swal.fire === 'function') {
            window.Swal.fire(title, text || '', type);
        } else {
            alert(text ? (title + ': ' + text) : title);
        }
    }

    function formatBytes(bytes) {
        if (!bytes || isNaN(bytes)) return '0 B';
        var sizes = ['B', 'KB', 'MB', 'GB'];
        var i = Math.floor(Math.log(bytes) / Math.log(1024));
        return (bytes / Math.pow(1024, i)).toFixed(i === 0 ? 0 : 1) + ' ' + sizes[i];
    }

    function getExtInfo(filename) {
        var ext = (filename || '').split('.').pop().toLowerCase();
        if (ext === 'pdf') return { label: 'PDF', cls: 'is-pdf', previewable: 'pdf' };
        if (ext === 'xls' || ext === 'xlsx' || ext === 'csv') return { label: 'XLS', cls: 'is-xls', previewable: false };
        if (ext === 'doc' || ext === 'docx') return { label: 'DOC', cls: 'is-doc', previewable: false };
        if (['jpg', 'jpeg', 'png', 'gif', 'webp'].indexOf(ext) !== -1) {
            return { label: 'IMG', cls: '', previewable: 'image' };
        }
        return { label: (ext || 'FILE').slice(0, 4).toUpperCase(), cls: '', previewable: false };
    }

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function cleanupObjectUrls() {
        previewObjectUrls.forEach(function (url) {
            try { URL.revokeObjectURL(url); } catch (e) {}
        });
        previewObjectUrls = [];
    }

    function exitInlinePreview() {
        var $ = jq();
        $('#ap_att_preview_pane').hide();
        $('#ap_att_preview_stage').empty();
        $('#ap_att_main_pane').show();
    }

    function openInlinePreview(name, url, kind) {
        var $ = jq();
        var $stage = $('#ap_att_preview_stage').empty();
        $('#ap_att_preview_name').text(name || 'Pratinjau');

        if (kind === 'image') {
            $stage.append($('<img>', { src: url, alt: name || 'Preview' }));
        } else if (kind === 'pdf') {
            $stage.append($('<iframe>', { src: url, title: name || 'PDF Preview' }));
        }

        $('#ap_att_main_pane').hide();
        $('#ap_att_preview_pane').show();
    }

    function getAcceptedQueuedFiles() {
        if (!dzInstance) return [];
        return dzInstance.files.filter(function (f) {
            return f.accepted === true && f.status !== window.Dropzone.ERROR;
        });
    }

    function getRejectedQueuedFiles() {
        if (!dzInstance) return [];
        return dzInstance.files.filter(function (f) {
            return f.accepted === false || f.status === window.Dropzone.ERROR;
        });
    }

    function updateCounters() {
        var $ = jq();
        var savedCount = savedFiles.length;
        var validQueued = currentMode === 'edit' ? getAcceptedQueuedFiles() : [];
        var rejectedQueued = currentMode === 'edit' ? getRejectedQueuedFiles() : [];
        var queuedCount = validQueued.length;
        var rejectedCount = rejectedQueued.length;
        var totalDzCount = (currentMode === 'edit' && dzInstance) ? dzInstance.files.length : 0;
        var total = savedCount + queuedCount;
        var limits = getLimits();
        var exceedsMax = (savedCount + queuedCount) > limits.maxFiles;

        $('#ap_att_count_badge').text(total);

        if (currentMode === 'edit') {
            var summary;
            if (rejectedCount > 0) {
                summary = rejectedCount + ' file tidak valid — hapus untuk menyimpan';
            } else if (exceedsMax) {
                summary = 'Melebihi batas maksimal ' + limits.maxFiles + ' lampiran';
            } else if (savedCount > 0) {
                summary = savedCount + ' tersimpan · ' + queuedCount + ' siap diunggah';
            } else {
                summary = queuedCount + ' file siap diunggah';
            }

            var canSave = !isUploading
                && currentAppraisalId > 0
                && queuedCount > 0
                && rejectedCount === 0
                && !exceedsMax;

            $('#ap_att_footer_summary').text(summary);
            $('#ap_att_btn_save').prop('disabled', !canSave);
            $('#ap_att_clear_all').toggleClass('d-none', totalDzCount === 0);
            $('#ap_att_empty_state').addClass('d-none');
        } else {
            $('#ap_att_footer_summary').text(savedCount + ' lampiran');
            $('#ap_att_clear_all').addClass('d-none');
            $('#ap_att_empty_state').toggleClass('d-none', savedCount > 0);
        }
    }

    function initDropzone() {
        var $ = jq();
        var dzEl = document.getElementById('ap_attachment_dropzone');
        if (dzInstance || !window.Dropzone || !dzEl) {
            return;
        }

        window.Dropzone.autoDiscover = false;

        // Destroy any instance Dropzone auto-discovered before this script initialized it
        if (dzEl.dropzone) {
            try { dzEl.dropzone.destroy(); } catch (e) {}
        }

        var templateEl = document.getElementById('ap_att_preview_template');
        var previewTemplate = templateEl ? templateEl.innerHTML : '';
        var limits = getLimits();

        dzInstance = new window.Dropzone(dzEl, {
            url: '#',
            autoProcessQueue: false,
            uploadMultiple: true,
            parallelUploads: limits.maxFiles,
            maxFilesize: limits.maxSizeMb, // MB
            filesizeBase: 1024, // Match PHP binary MB (1024 * 1024)
            acceptedFiles: limits.acceptedFiles,
            previewsContainer: '#ap_attachment_list',
            previewTemplate: previewTemplate,
            dictInvalidFileType: 'Tipe file tidak didukung.',
            dictFileTooBig: 'Ukuran file melebihi batas maksimal ({{maxFilesize}} MB).'
        });

        dzInstance.on('addedfile', function (file) {
            var currentLimits = getLimits();
            if (savedFiles.length + dzInstance.files.length > currentLimits.maxFiles) {
                dzInstance.removeFile(file);
                notify('warning', 'Batas Lampiran', 'Maksimal ' + currentLimits.maxFiles + ' lampiran per penilaian.');
                return;
            }

            var $el = $(file.previewElement);
            var extInfo = getExtInfo(file.name);
            var $thumb = $el.find('[data-ap-thumb]');
            var $ext = $el.find('[data-ap-ext]');
            var $previewBtn = $el.find('[data-ap-preview]');

            if (extInfo.cls) {
                $thumb.addClass(extInfo.cls);
            }
            $ext.text(extInfo.label);

            if (extInfo.previewable) {
                $previewBtn.removeClass('d-none').on('click', function () {
                    var objUrl = URL.createObjectURL(file);
                    previewObjectUrls.push(objUrl);
                    openInlinePreview(file.name, objUrl, extInfo.previewable);
                });
            }

            // Dropzone runs accept() right after 'addedfile', so defer counter check one tick
            updateCounters();
            setTimeout(updateCounters, 0);
        });

        dzInstance.on('thumbnail', function (file, dataUrl) {
            var $el = $(file.previewElement);
            $el.find('img[data-dz-thumbnail]').attr('src', dataUrl).removeClass('d-none');
            $el.find('[data-ap-ext]').addClass('d-none');
        });

        dzInstance.on('removedfile', function () {
            // Dropzone runs accept() right after 'addedfile', so defer counter check one tick
            updateCounters();
            setTimeout(updateCounters, 0);
        });

        dzInstance.on('error', function () {
            // Dropzone runs accept() right after 'addedfile', so defer counter check one tick
            updateCounters();
            setTimeout(updateCounters, 0);
        });
    }

    function renderSavedFiles() {
        var $ = jq();
        var $list = $('#ap_attachment_list');
        $list.find('.ap-att-saved-item').remove();

        var isEdit = currentMode === 'edit';
        var $fragment = $(document.createDocumentFragment());

        savedFiles.forEach(function (file) {
            var id = file.id || '';
            var name = file.name || 'Lampiran';
            var sizeText = typeof file.size === 'number' ? formatBytes(file.size) : (file.size || '');
            var url = file.url || '#';
            var downloadUrl = url !== '#' ? (url + (url.indexOf('?') === -1 ? '?download=1' : '&download=1')) : '#';
            var extInfo = getExtInfo(name);

            var thumbHtml = extInfo.previewable === 'image' && url !== '#'
                ? '<img src="' + escapeHtml(url) + '" alt="' + escapeHtml(name) + '" />'
                : '<span>' + escapeHtml(extInfo.label) + '</span>';

            var previewBtnHtml = extInfo.previewable && url !== '#'
                ? '<button type="button" class="ap-att-icon-btn" data-ap-saved-preview title="Pratinjau" aria-label="Pratinjau">' +
                      '<i class="fas fa-eye" aria-hidden="true"></i>' +
                  '</button>'
                : '';

            var downloadBtnHtml = url !== '#'
                ? '<a href="' + escapeHtml(downloadUrl) + '" download="' + escapeHtml(name) + '" class="ap-att-icon-btn" title="Unduh" aria-label="Unduh">' +
                      '<i class="fas fa-download" aria-hidden="true"></i>' +
                  '</a>'
                : '';

            var deleteBtnHtml = (isEdit && id)
                ? '<button type="button" class="ap-att-icon-btn is-danger" data-ap-saved-delete title="Hapus" aria-label="Hapus">' +
                      '<i class="fas fa-trash-alt" aria-hidden="true"></i>' +
                  '</button>'
                : '';

            var $row = $(
                '<div class="ap-att-item ap-att-saved-item" data-file-id="' + escapeHtml(id) + '">' +
                    '<div class="ap-att-thumb ' + extInfo.cls + '">' + thumbHtml + '</div>' +
                    '<div class="ap-att-meta">' +
                        '<span class="ap-att-name" title="' + escapeHtml(name) + '">' + escapeHtml(name) + '</span>' +
                        '<div class="ap-att-sub"><span>' + escapeHtml(sizeText) + '</span>' +
                            (isEdit ? ' <span class="badge badge-light border ml-1">Tersimpan</span>' : '') +
                        '</div>' +
                    '</div>' +
                    '<div class="ap-att-actions">' + previewBtnHtml + downloadBtnHtml + deleteBtnHtml + '</div>' +
                '</div>'
            );

            $row.find('[data-ap-saved-preview]').on('click', function () {
                openInlinePreview(name, url, extInfo.previewable);
            });

            $row.find('[data-ap-saved-delete]').on('click', function () {
                confirmAndDeleteSavedFile(id, name);
            });

            $fragment.append($row);
        });

        $list.prepend($fragment);
        updateCounters();
    }

    function loadSavedFiles(appraisalId) {
        var $ = jq();
        if (!appraisalId) {
            savedFiles = [];
            renderSavedFiles();
            return;
        }

        $('#ap_att_footer_summary').text('Memuat lampiran...');

        $.ajax({
            url: apiBase() + 'penilaian/attachments/' + appraisalId,
            type: 'GET',
            dataType: 'JSON',
            success: function (res) {
                var r = unwrapResponse(res);
                if (r.success) {
                    savedFiles = Array.isArray(r.data) ? r.data : [];
                } else {
                    savedFiles = [];
                    notify('error', 'Gagal Memuat', r.message || 'Tidak dapat memuat daftar lampiran.');
                }
                renderSavedFiles();
            },
            error: function (xhr) {
                var r = unwrapResponse(xhr.responseJSON);
                savedFiles = [];
                renderSavedFiles();
                notify('error', 'Gagal Memuat', r.message || 'Terjadi kesalahan saat memuat lampiran.');
            }
        });
    }

    function uploadQueuedFiles() {
        var $ = jq();
        var files = getAcceptedQueuedFiles();
        if (!files.length || !currentAppraisalId || isUploading) return;

        var formData = new FormData();
        files.forEach(function (file) {
            formData.append('files[]', file, file.name);
        });

        var csrf = getCsrf();
        if (csrf) {
            formData.append(csrf.name, csrf.value);
        }

        var $btn = $('#ap_att_btn_save');
        var oriHtml = $btn.html();
        isUploading = true;
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-1"></span>Mengunggah...');

        $.ajax({
            url: apiBase() + 'penilaian/attachments/upload/' + currentAppraisalId,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'JSON',
            success: function (res) {
                isUploading = false;
                $btn.html(oriHtml);

                var r = unwrapResponse(res);
                if (r.success) {
                    if (dzInstance) {
                        dzInstance.removeAllFiles(true);
                    }
                    if (Array.isArray(r.data)) {
                        savedFiles = savedFiles.concat(r.data);
                        renderSavedFiles();
                    } else {
                        loadSavedFiles(currentAppraisalId);
                    }
                    notify('success', 'Berhasil', r.message || 'Lampiran berhasil diunggah.');
                    if (typeof currentOnSave === 'function') {
                        currentOnSave(savedFiles.slice());
                    }
                } else {
                    updateCounters();
                    notify('error', 'Gagal Mengunggah', r.message || 'Upload lampiran gagal.');
                }
            },
            error: function (xhr) {
                isUploading = false;
                $btn.html(oriHtml);
                updateCounters();
                var r = unwrapResponse(xhr.responseJSON);
                notify('error', 'Gagal Mengunggah', r.message || 'Terjadi kesalahan saat mengunggah lampiran.');
            }
        });
    }

    function confirmAndDeleteSavedFile(uuid, name) {
        var $ = jq();
        var doDelete = function () {
            var payload = {};
            var csrf = getCsrf();
            if (csrf) {
                payload[csrf.name] = csrf.value;
            }

            $.ajax({
                url: apiBase() + 'penilaian/attachments/delete/' + encodeURIComponent(uuid),
                type: 'POST',
                data: payload,
                dataType: 'JSON',
                success: function (res) {
                    var r = unwrapResponse(res);
                    if (r.success) {
                        savedFiles = savedFiles.filter(function (f) { return f.id !== uuid; });
                        renderSavedFiles();
                        notify('success', 'Terhapus', r.message || 'Lampiran berhasil dihapus.');
                    } else {
                        notify('error', 'Gagal Menghapus', r.message || 'Lampiran gagal dihapus.');
                    }
                },
                error: function (xhr) {
                    var r = unwrapResponse(xhr.responseJSON);
                    notify('error', 'Gagal Menghapus', r.message || 'Terjadi kesalahan saat menghapus lampiran.');
                }
            });
        };

        if (window.Swal && typeof window.Swal.fire === 'function') {
            window.Swal.fire({
                title: 'Hapus Lampiran?',
                text: 'File "' + name + '" akan dihapus permanen.',
                type: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal'
            }).then(function (result) {
                if (result && (result.value || result.isConfirmed)) {
                    doDelete();
                }
            });
        } else if (window.confirm('Hapus lampiran "' + name + '"?')) {
            doDelete();
        }
    }

    function applyMode(mode, options) {
        var $ = jq();
        currentMode = mode === 'readonly' ? 'readonly' : 'edit';
        currentAppraisalId = parseInt((options && options.appraisalId) || 0, 10) || 0;
        var isEdit = currentMode === 'edit';

        $('#ap_att_title_text').text((options && options.title) || 'Lampiran Penilaian');
        $('#ap_att_readonly_badge').toggleClass('d-none', isEdit);
        $('#ap_att_dropzone_wrap').toggleClass('d-none', !isEdit);
        $('#ap_att_lock_note').toggleClass('d-none', !isEdit);
        $('#ap_att_btn_cancel, #ap_att_btn_save').toggleClass('d-none', !isEdit);
        $('#ap_att_btn_close').toggleClass('d-none', isEdit);

        exitInlinePreview();
        savedFiles = [];
        $('#ap_attachment_list').empty();

        if (isEdit) {
            initDropzone();
            if (dzInstance) {
                dzInstance.removeAllFiles(true);
            }
        } else if (dzInstance) {
            dzInstance.removeAllFiles(true);
        }

        updateCounters();

        if (options && Array.isArray(options.files)) {
            savedFiles = options.files;
            renderSavedFiles();
        } else {
            loadSavedFiles(currentAppraisalId);
        }
    }

    function bindModalEvents() {
        var $ = jq();
        var $modal = $('#modal_attachment');
        if (!$modal.length || $modal.data('ap-att-bound')) return;
        $modal.data('ap-att-bound', true);

        // Move modal to body so parent card stacking contexts don't trap it behind backdrop
        if ($modal.parent()[0] !== document.body) {
            $modal.appendTo(document.body);
        }

        $('#ap_att_preview_back').on('click', exitInlinePreview);

        $('#ap_att_clear_all').on('click', function () {
            if (dzInstance) {
                dzInstance.removeAllFiles(true);
            }
            // Dropzone runs accept() right after 'addedfile', so defer counter check one tick
            updateCounters();
            setTimeout(updateCounters, 0);
        });

        $('#ap_att_btn_save').on('click', function () {
            uploadQueuedFiles();
        });

        $modal.on('hidden.bs.modal', function () {
            exitInlinePreview();
            cleanupObjectUrls();
        });
    }

    window.AppraisalAttachmentModal = {
        open: function (options) {
            var $ = jq();
            if (!$) {
                alert('Memuat dependensi sistem, silakan coba sesaat lagi...');
                return;
            }
            options = options || {};
            bindModalEvents();
            currentOnSave = typeof options.onSave === 'function' ? options.onSave : null;
            applyMode(options.mode || 'edit', options);

            var $modal = $('#modal_attachment');
            if (currentMode === 'edit') {
                $modal.modal({ backdrop: 'static', keyboard: false });
            } else {
                $modal.modal('show');
            }
        },
        getQueuedFiles: function () {
            return getAcceptedQueuedFiles();
        },
        getSavedFiles: function () {
            return savedFiles.slice();
        },
        reset: function () {
            if (!jq()) return;
            exitInlinePreview();
            cleanupObjectUrls();
            if (dzInstance) {
                dzInstance.removeAllFiles(true);
            }
            savedFiles = [];
            jq()('#ap_attachment_list').empty();
            updateCounters();
        }
    };
})(window, document);
