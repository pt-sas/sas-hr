<!-- =================================================================== -->
<!-- REUSABLE ATLANTIS PRO MULTIPLE-UPLOAD ATTACHMENT MODAL              -->
<!-- =================================================================== -->
<style>
    #modal_attachment .modal-content {
        border-radius: 14px;
        border: 0;
        overflow: hidden;
    }
    #modal_attachment .modal-header {
        border-bottom: 1px solid var(--ap-line, #e2e8f0);
        padding: 16px 20px;
    }
    #modal_attachment .modal-title {
        color: var(--ap-ink, #1e293b);
        font-size: 16px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    #modal_attachment .ap-att-mode-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.02em;
        background: #f1f5f9;
        color: #475569;
        border: 1px solid #cbd5e1;
        margin-left: 8px;
    }
    #modal_attachment .modal-body {
        padding: 20px;
        max-height: 70vh;
        overflow-y: auto;
        background: var(--ap-surface, #ffffff);
    }
    #modal_attachment .modal-footer {
        border-top: 1px solid var(--ap-line, #e2e8f0);
        padding: 14px 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }

    /* Compact Atlantis Pro Dropzone override */
    #modal_attachment .ap-att-dropzone.dropzone {
        min-height: 132px !important;
        padding: 26px 20px !important;
        border: 2px dashed var(--ap-line-soft, #cbd5e1) !important;
        border-radius: 10px !important;
        background: var(--ap-surface-2, #f8fafc) !important;
        transition: border-color 0.2s ease, background-color 0.2s ease !important;
        cursor: pointer;
        text-align: center;
        margin-bottom: 16px;
    }
    #modal_attachment .ap-att-dropzone.dropzone:hover,
    #modal_attachment .ap-att-dropzone.dropzone.dz-drag-hover {
        border-color: var(--ap-accent, #1572e8) !important;
        background: #f0f7ff !important;
    }
    #modal_attachment .ap-att-dropzone.dropzone .dz-message {
        margin: 0 !important;
    }
    #modal_attachment .ap-att-dropzone.dropzone.dz-started .dz-message {
        display: block !important;
    }
    #modal_attachment .ap-att-dropzone .dz-message .icon {
        font-size: 28px;
        color: var(--ap-accent, #1572e8);
        margin-bottom: 6px;
        line-height: 1;
    }
    #modal_attachment .ap-att-dropzone .dz-message .message {
        font-size: 15px;
        font-weight: 600;
        color: var(--ap-ink, #1e293b);
        margin: 0;
    }
    #modal_attachment .ap-att-dropzone .dz-message .note {
        font-size: 12px;
        font-weight: 400;
        color: var(--ap-muted, #64748b);
        margin-top: 4px;
        display: block;
    }

    /* List header */
    #modal_attachment .ap-att-list-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 10px;
    }
    #modal_attachment .ap-att-list-title {
        font-size: 13px;
        font-weight: 700;
        color: var(--ap-ink, #1e293b);
        margin: 0;
    }

    /* File row */
    #modal_attachment .ap-att-list {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    #modal_attachment .ap-att-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 12px;
        background: var(--ap-surface, #ffffff);
        border: 1px solid var(--ap-line, #e2e8f0);
        border-radius: 8px;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    #modal_attachment .ap-att-item:hover {
        border-color: #cbd5e1;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
    }
    #modal_attachment .ap-att-item.dz-error {
        border-color: #f87171;
        background: #fef2f2;
    }
    #modal_attachment .ap-att-thumb {
        width: 42px;
        height: 42px;
        border-radius: 6px;
        flex-shrink: 0;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        background: #f1f5f9;
        color: #475569;
        border: 1px solid #e2e8f0;
    }
    #modal_attachment .ap-att-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    #modal_attachment .ap-att-thumb.is-pdf {
        background: #fee2e2;
        color: #b91c1c;
        border-color: #fecaca;
    }
    #modal_attachment .ap-att-thumb.is-xls {
        background: #dcfce7;
        color: #15803d;
        border-color: #bbf7d0;
    }
    #modal_attachment .ap-att-thumb.is-doc {
        background: #dbeafe;
        color: #1d4ed8;
        border-color: #bfdbfe;
    }
    #modal_attachment .ap-att-meta {
        flex: 1;
        min-width: 0;
    }
    #modal_attachment .ap-att-name {
        font-size: 13px;
        font-weight: 600;
        color: var(--ap-ink, #1e293b);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        display: block;
    }
    #modal_attachment .ap-att-sub {
        font-size: 11.5px;
        color: var(--ap-muted, #64748b);
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: 2px;
    }
    #modal_attachment .ap-att-err {
        font-size: 11.5px;
        color: #dc2626;
        margin-top: 2px;
        display: none;
    }
    #modal_attachment .ap-att-item.dz-error .ap-att-err {
        display: block;
    }
    #modal_attachment .ap-att-actions {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-shrink: 0;
    }
    #modal_attachment .ap-att-icon-btn {
        width: 30px;
        height: 30px;
        padding: 0;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #475569;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    #modal_attachment .ap-att-icon-btn:hover {
        background: #f1f5f9;
        color: var(--ap-accent, #1572e8);
        border-color: #cbd5e1;
    }
    #modal_attachment .ap-att-icon-btn.is-danger:hover {
        background: #fef2f2;
        color: #dc2626;
        border-color: #fecaca;
    }

    /* Empty state & lock notice */
    #modal_attachment .ap-att-empty {
        text-align: center;
        padding: 28px 16px;
        color: var(--ap-muted, #64748b);
        border: 1px dashed var(--ap-line-soft, #cbd5e1);
        border-radius: 8px;
        background: var(--ap-surface-2, #f8fafc);
    }
    #modal_attachment .ap-att-empty i {
        font-size: 26px;
        margin-bottom: 8px;
        opacity: 0.65;
    }
    #modal_attachment .ap-att-lock-note {
        margin-top: 14px;
        padding: 8px 12px;
        border-radius: 6px;
        background: #fffbeb;
        border: 1px solid #fde68a;
        color: #92400e;
        font-size: 12px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    /* Inline preview pane */
    #modal_attachment .ap-att-preview-pane {
        display: none;
    }
    #modal_attachment .ap-att-preview-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        margin-bottom: 12px;
        padding-bottom: 10px;
        border-bottom: 1px solid var(--ap-line, #e2e8f0);
    }
    #modal_attachment .ap-att-preview-stage {
        background: #f8fafc;
        border: 1px solid var(--ap-line, #e2e8f0);
        border-radius: 8px;
        min-height: 440px;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        padding: 12px;
    }
    #modal_attachment .ap-att-preview-stage img {
        max-width: 100%;
        max-height: 68vh;
        border-radius: 6px;
        object-fit: contain;
    }
    #modal_attachment .ap-att-preview-stage iframe {
        width: 100%;
        height: 68vh;
        border: 0;
        border-radius: 4px;
    }

    /* Footer count & clear */
    #modal_attachment .ap-att-footer-left {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 12.5px;
        color: var(--ap-muted, #64748b);
    }
</style>

<?php
    $attMaxFiles   = \App\Controllers\Backend\AppraisalAttachment::MAX_FILES;
    $attMaxSizeMb  = round(\App\Controllers\Backend\AppraisalAttachment::MAX_FILE_SIZE / (1024 * 1024), 1);
    $attAllowedExt = \App\Controllers\Backend\AppraisalAttachment::ALLOWED_EXT;
    $attAccepted   = implode(',', array_map(static fn($e) => '.' . $e, $attAllowedExt));
    $attExtLabel   = strtoupper(implode(', ', $attAllowedExt));
?>
<div class="modal fade" id="modal_attachment" tabindex="-1" role="dialog" aria-labelledby="modalAttachmentTitle" aria-hidden="true"
     data-max-files="<?= (int) $attMaxFiles ?>"
     data-max-size-mb="<?= esc($attMaxSizeMb) ?>"
     data-accepted-files="<?= esc($attAccepted) ?>">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div class="d-flex align-items-center">
                    <h5 class="modal-title mb-0" id="modalAttachmentTitle">
                        <i class="fas fa-paperclip" style="color: var(--ap-accent, #1572e8);" aria-hidden="true"></i>
                        <span id="ap_att_title_text">Lampiran Penilaian</span>
                    </h5>
                    <span class="ap-att-mode-badge d-none" id="ap_att_readonly_badge">
                        <i class="fas fa-lock" aria-hidden="true"></i> Hanya Lihat
                    </span>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <!-- Main List & Upload View -->
                <div id="ap_att_main_pane">
                    <!-- Atlantis Pro Dropzone (Edit Mode Only) -->
                    <div id="ap_att_dropzone_wrap">
                        <form action="#" class="dropzone ap-att-dropzone" id="ap_attachment_dropzone">
                            <div class="dz-message" data-dz-message>
                                <div class="icon">
                                    <i class="flaticon-file" aria-hidden="true"></i>
                                </div>
                                <h4 class="message">Drag &amp; drop file di sini, atau klik untuk memilih</h4>
                                <div class="note">
                                    Maks. <?= (int) $attMaxFiles ?> file &middot; <?= esc($attExtLabel) ?> &middot; Maks. <?= esc($attMaxSizeMb) ?> MB per file
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- File List Header -->
                    <div class="ap-att-list-head">
                        <h6 class="ap-att-list-title">
                            Daftar Lampiran (<span id="ap_att_count_badge">0</span>)
                        </h6>
                        <button type="button" class="btn btn-link btn-sm text-danger p-0 d-none" id="ap_att_clear_all">
                            <i class="fas fa-trash-alt mr-1" aria-hidden="true"></i>Hapus Semua
                        </button>
                    </div>

                    <!-- File List Container (Dropzone previewsContainer + readonly list) -->
                    <div class="ap-att-list" id="ap_attachment_list"></div>

                    <!-- Empty State -->
                    <div class="ap-att-empty d-none" id="ap_att_empty_state">
                        <i class="far fa-folder-open d-block" aria-hidden="true"></i>
                        <p class="mb-0" id="ap_att_empty_text">Belum ada lampiran yang diunggah oleh Penilai.</p>
                    </div>

                    <!-- Lock Notice (Edit Mode Only) -->
                    <div class="ap-att-lock-note" id="ap_att_lock_note">
                        <i class="fas fa-info-circle" aria-hidden="true"></i>
                        <span>Setelah penilaian disubmit, lampiran tidak dapat diubah atau dihapus. Peninjau &amp; HR hanya dapat melihat pratinjau.</span>
                    </div>
                </div>

                <!-- Inline Preview View -->
                <div class="ap-att-preview-pane" id="ap_att_preview_pane">
                    <div class="ap-att-preview-bar">
                        <button type="button" class="btn btn-sm btn-light border" id="ap_att_preview_back">
                            <i class="fas fa-arrow-left mr-1" aria-hidden="true"></i>Kembali ke Daftar
                        </button>
                        <span class="font-weight-bold text-truncate" id="ap_att_preview_name" style="font-size: 13px; max-width: 60%;"></span>
                    </div>
                    <div class="ap-att-preview-stage" id="ap_att_preview_stage"></div>
                </div>
            </div>

            <div class="modal-footer">
                <div class="ap-att-footer-left">
                    <span id="ap_att_footer_summary">0 file dipilih</span>
                </div>
                <div class="d-flex align-items-center" style="gap: 8px;">
                    <!-- Edit Mode Buttons -->
                    <button type="button" class="btn btn-outline-danger btn-round btn-sm" id="ap_att_btn_cancel" data-dismiss="modal">
                        Batal
                    </button>
                    <button type="button" class="btn btn-primary btn-round btn-sm" id="ap_att_btn_save" disabled>
                        <i class="fas fa-check mr-1" aria-hidden="true"></i>Simpan Lampiran
                    </button>
                    <!-- Readonly Mode Button -->
                    <button type="button" class="btn btn-outline-secondary btn-round btn-sm d-none" id="ap_att_btn_close" data-dismiss="modal">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Hidden Dropzone Custom Preview Row Template -->
<script type="text/template" id="ap_att_preview_template">
    <div class="ap-att-item dz-preview dz-file-preview">
        <div class="ap-att-thumb" data-ap-thumb>
            <img data-dz-thumbnail alt="" class="d-none" />
            <span data-ap-ext>FILE</span>
        </div>
        <div class="ap-att-meta">
            <span class="ap-att-name" data-dz-name></span>
            <div class="ap-att-sub">
                <span data-dz-size></span>
            </div>
            <div class="ap-att-err" data-dz-errormessage></div>
        </div>
        <div class="ap-att-actions">
            <button type="button" class="ap-att-icon-btn d-none" data-ap-preview title="Pratinjau" aria-label="Pratinjau">
                <i class="fas fa-eye" aria-hidden="true"></i>
            </button>
            <button type="button" class="ap-att-icon-btn is-danger" data-dz-remove title="Hapus" aria-label="Hapus">
                <i class="fas fa-trash-alt" aria-hidden="true"></i>
            </button>
        </div>
    </div>
</script>
