/**
 * Reusable Atlantis Pro Multiple-Upload Attachment Modal Controller (UI Only)
 * Supports two modes:
 *   - 'edit'     : Penilai before submit (drag & drop / browse, preview, remove)
 *   - 'readonly' : Peninjau, HR, or Penilai after submit (preview & download only)
 */
(function (window, $) {
    'use strict';

    if (window.Dropzone) {
        window.Dropzone.autoDiscover = false;
    }

    var dzInstance = null;
    var currentMode = 'edit';
    var currentOnSave = null;
    var readonlyFiles = [];
    var previewObjectUrls = [];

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
        $('#ap_att_preview_pane').hide();
        $('#ap_att_preview_stage').empty();
        $('#ap_att_main_pane').show();
    }

    function openInlinePreview(name, url, kind) {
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

    function updateCounters() {
        var count = currentMode === 'edit'
            ? (dzInstance ? dzInstance.files.length : 0)
            : readonlyFiles.length;

        $('#ap_att_count_badge').text(count);

        if (currentMode === 'edit') {
            $('#ap_att_footer_summary').text(count + ' file dipilih');
            $('#ap_att_btn_save').prop('disabled', count === 0);
            $('#ap_att_clear_all').toggleClass('d-none', count === 0);
            $('#ap_att_empty_state').addClass('d-none');
        } else {
            $('#ap_att_footer_summary').text(count + ' lampiran');
            $('#ap_att_clear_all').addClass('d-none');
            $('#ap_att_empty_state').toggleClass('d-none', count > 0);
        }
    }

    function initDropzone() {
        if (dzInstance || !window.Dropzone || !document.getElementById('ap_attachment_dropzone')) {
            return;
        }

        var templateEl = document.getElementById('ap_att_preview_template');
        var previewTemplate = templateEl ? templateEl.innerHTML : '';

        dzInstance = new window.Dropzone('#ap_attachment_dropzone', {
            url: '#',
            autoProcessQueue: false,
            uploadMultiple: true,
            parallelUploads: 10,
            maxFilesize: 5, // MB
            acceptedFiles: '.pdf,.jpg,.jpeg,.png,.xlsx,.xls,.doc,.docx',
            previewsContainer: '#ap_attachment_list',
            previewTemplate: previewTemplate,
            dictInvalidFileType: 'Tipe file tidak didukung.',
            dictFileTooBig: 'Ukuran file melebihi batas maksimal ({{maxFilesize}} MB).'
        });

        dzInstance.on('addedfile', function (file) {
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

            updateCounters();
        });

        dzInstance.on('thumbnail', function (file, dataUrl) {
            var $el = $(file.previewElement);
            $el.find('img[data-dz-thumbnail]').attr('src', dataUrl).removeClass('d-none');
            $el.find('[data-ap-ext]').addClass('d-none');
        });

        dzInstance.on('removedfile', function () {
            updateCounters();
        });
    }

    function renderReadonlyList(files) {
        var $list = $('#ap_attachment_list').empty();
        readonlyFiles = Array.isArray(files) ? files : [];

        readonlyFiles.forEach(function (file) {
            var name = file.name || 'Lampiran';
            var sizeText = typeof file.size === 'number' ? formatBytes(file.size) : (file.size || '');
            var url = file.url || '#';
            var extInfo = getExtInfo(name);

            var thumbHtml = extInfo.previewable === 'image' && url !== '#'
                ? '<img src="' + escapeHtml(url) + '" alt="' + escapeHtml(name) + '" />'
                : '<span>' + escapeHtml(extInfo.label) + '</span>';

            var previewBtnHtml = extInfo.previewable && url !== '#'
                ? '<button type="button" class="ap-att-icon-btn" data-ap-ro-preview title="Pratinjau" aria-label="Pratinjau">' +
                      '<i class="fas fa-eye" aria-hidden="true"></i>' +
                  '</button>'
                : '';

            var downloadBtnHtml = url !== '#'
                ? '<a href="' + escapeHtml(url) + '" download="' + escapeHtml(name) + '" target="_blank" rel="noopener" class="ap-att-icon-btn" title="Unduh" aria-label="Unduh">' +
                      '<i class="fas fa-download" aria-hidden="true"></i>' +
                  '</a>'
                : '';

            var $row = $(
                '<div class="ap-att-item">' +
                    '<div class="ap-att-thumb ' + extInfo.cls + '">' + thumbHtml + '</div>' +
                    '<div class="ap-att-meta">' +
                        '<span class="ap-att-name" title="' + escapeHtml(name) + '">' + escapeHtml(name) + '</span>' +
                        '<div class="ap-att-sub"><span>' + escapeHtml(sizeText) + '</span></div>' +
                    '</div>' +
                    '<div class="ap-att-actions">' + previewBtnHtml + downloadBtnHtml + '</div>' +
                '</div>'
            );

            $row.find('[data-ap-ro-preview]').on('click', function () {
                openInlinePreview(name, url, extInfo.previewable);
            });

            $list.append($row);
        });

        updateCounters();
    }

    function applyMode(mode, options) {
        currentMode = mode === 'readonly' ? 'readonly' : 'edit';
        var isEdit = currentMode === 'edit';

        $('#ap_att_title_text').text((options && options.title) || 'Lampiran Penilaian');
        $('#ap_att_readonly_badge').toggleClass('d-none', isEdit);
        $('#ap_att_dropzone_wrap').toggleClass('d-none', !isEdit);
        $('#ap_att_lock_note').toggleClass('d-none', !isEdit);
        $('#ap_att_btn_cancel, #ap_att_btn_save').toggleClass('d-none', !isEdit);
        $('#ap_att_btn_close').toggleClass('d-none', isEdit);

        exitInlinePreview();

        if (isEdit) {
            $('#ap_attachment_list').empty();
            initDropzone();
            if (dzInstance) {
                dzInstance.removeAllFiles(true);
            }
            updateCounters();
        } else {
            if (dzInstance) {
                dzInstance.removeAllFiles(true);
            }
            renderReadonlyList(options && options.files ? options.files : []);
        }
    }

    function bindModalEvents() {
        var $modal = $('#modal_attachment');
        if (!$modal.length || $modal.data('ap-att-bound')) return;
        $modal.data('ap-att-bound', true);

        $('#ap_att_preview_back').on('click', exitInlinePreview);

        $('#ap_att_clear_all').on('click', function () {
            if (dzInstance) {
                dzInstance.removeAllFiles(true);
            }
            updateCounters();
        });

        $('#ap_att_btn_save').on('click', function () {
            var files = dzInstance ? dzInstance.files.slice() : [];
            if (typeof currentOnSave === 'function') {
                currentOnSave(files);
            } else if (window.Toast && typeof window.Toast.fire === 'function') {
                window.Toast.fire({
                    type: 'info',
                    title: files.length + ' file siap diunggah (UI mode).'
                });
            }
            $modal.modal('hide');
        });

        $modal.on('hidden.bs.modal', function () {
            exitInlinePreview();
            cleanupObjectUrls();
        });
    }

    window.AppraisalAttachmentModal = {
        open: function (options) {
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
            return dzInstance ? dzInstance.files.slice() : [];
        },
        reset: function () {
            exitInlinePreview();
            cleanupObjectUrls();
            if (dzInstance) {
                dzInstance.removeAllFiles(true);
            }
            readonlyFiles = [];
            updateCounters();
        }
    };
})(window, window.jQuery);
