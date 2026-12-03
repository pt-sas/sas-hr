<div class="modal fade" id="modal_preview_blast" modal-type="not-main" tabindex="-1" role="dialog" aria-labelledby="modalPreviewBlastLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document" style="max-width: 95%;">
        <div class="modal-content border-0 shadow-sm" style="border-radius: 12px; overflow: hidden; position: relative;">
            
            <button type="button" class="close text-muted" data-dismiss="modal" aria-label="Close" style="position: absolute; top: 8px; right: 14px; z-index: 1050; outline: none; opacity: 0.7; font-size: 20px; line-height: 1; width: 28px; height: 28px; display: flex; align-items: center; justify-content: center; border-radius: 50%;">
                <span aria-hidden="true">&times;</span>
            </button>

            <!-- Modal Body -->
            <div class="modal-body bg-light-soft" style="background-color: #fafbfc; padding: 38px 20px 18px; max-height: calc(100vh - 2rem); overflow-y: auto;">

                <!-- Unified Metric Ribbon (Replaces individual bulky cards) -->
                <div class="card border mb-3 shadow-none" style="border-radius: 10px; border-color: #e2e8f0 !important; background: #ffffff;">
                    <div class="card-body p-0">
                        <div class="row no-gutters divide-cols">
                            
                            <!-- Total Karyawan -->
                            <div class="col-6 col-md-3 p-3 px-md-4">
                                <span class="d-block text-muted font-weight-bold text-uppercase mb-1" style="font-size: 10.5px; letter-spacing: 0.5px;">
                                    Total Target
                                </span>
                                <div class="d-flex align-items-baseline">
                                    <span class="h3 font-weight-bold text-dark mb-0" id="blast_kpi_total">0</span>
                                    <span class="text-muted ml-1" style="font-size: 11px;">karyawan</span>
                                </div>
                            </div>

                            <!-- Siap Distribusi -->
                            <div class="col-6 col-md-3 p-3 px-md-4 border-left">
                                <div class="d-flex align-items-center mb-1">
                                    <span class="status-dot bg-success mr-1"></span>
                                    <span class="text-muted font-weight-bold text-uppercase" style="font-size: 10.5px; letter-spacing: 0.5px;">
                                        Siap Rilis
                                    </span>
                                </div>
                                <div class="d-flex align-items-baseline">
                                    <span class="h3 font-weight-bold text-success mb-0" id="blast_kpi_ready">0</span>
                                    <small class="text-muted ml-1 font-weight-bold" style="font-size: 11px;">lengkap</small>
                                </div>
                            </div>

                            <!-- Missing Template -->
                            <div class="col-6 col-md-3 p-3 px-md-4 border-left">
                                <div class="d-flex align-items-center mb-1">
                                    <span class="status-dot bg-warning mr-1"></span>
                                    <span class="text-muted font-weight-bold text-uppercase" style="font-size: 10.5px; letter-spacing: 0.5px;">
                                        Tanpa Template
                                    </span>
                                </div>
                                <div class="d-flex align-items-baseline flex-wrap">
                                    <span class="h3 font-weight-bold text-warning mb-0" id="blast_kpi_missing_tpl">0</span>
                                    <small class="text-muted ml-1" style="font-size: 11px;">butuh mapping</small>
                                    <small class="badge badge-danger ml-2 d-none" id="blast_kpi_incomplete_badge" style="font-size: 10px;"></small>
                                </div>
                            </div>

                            <!-- Missing Evaluator -->
                            <div class="col-6 col-md-3 p-3 px-md-4 border-left">
                                <div class="d-flex align-items-center mb-1">
                                    <span class="status-dot bg-danger mr-1"></span>
                                    <span class="text-muted font-weight-bold text-uppercase" style="font-size: 10.5px; letter-spacing: 0.5px;">
                                        Tanpa Atasan
                                    </span>
                                </div>
                                <div class="d-flex align-items-baseline">
                                    <span class="h3 font-weight-bold text-danger mb-0" id="blast_kpi_missing_eval">0</span>
                                    <small class="text-muted ml-1" style="font-size: 11px;">hierarki kosong</small>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>

                <!-- Persistent Status Notice (avoids .alert so Process.min.js never auto-dismisses it) -->
                <div class="blast-notice blast-notice--info mb-3" id="blast_alert_status" role="status" aria-live="polite">
                    <div class="blast-notice__icon" id="blast_alert_icon">
                        <i class="fas fa-info-circle"></i>
                    </div>
                    <div class="blast-notice__body" id="blast_alert_text"></div>
                </div>

                <!-- Filter Section -->
                <?= $this->include('masterdata/appraisal-cycle/form_filter_blast'); ?>

                <!-- Datatable Container -->
                <div class="table-responsive">
                    <table class="table table-striped table-hover" id="tb_preview_blast" style="width: 100%;">
                        <thead>
                            <tr>
                                <th style="width: 45px;" class="text-center">No</th>
                                <th style="width: 90px;">NIK</th>
                                <th>Nama Karyawan</th>
                                <th>Posisi</th>
                                <th>Cabang</th>
                                <th>Divisi</th>
                                <th>Level Jabatan</th>
                                <th>Template Terpilih</th>
                                <th>Penilai</th>
                                <th>Peninjau</th>
                                <th style="width: 110px;" class="text-center">Kesiapan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Populated dynamically via JavaScript -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    /* Lightweight utility for modern status indicators */
    .status-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        display: inline-block;
    }

    /* Persistent notice banner (intentionally avoids .alert class) */
    .blast-notice {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 12px 16px;
        border-radius: 10px;
        border: 1px solid #cbd5e1;
        border-left-width: 4px;
        background: #f8fafc;
        color: #1e293b;
        font-size: 13px;
        line-height: 1.5;
    }
    .blast-notice__icon {
        flex: 0 0 auto;
        width: 28px;
        height: 28px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        margin-top: 1px;
    }
    .blast-notice__body {
        flex: 1 1 auto;
        min-width: 0;
    }
    .blast-notice__title {
        font-weight: 700;
        font-size: 13.5px;
        margin-bottom: 4px;
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }
    .blast-notice__list {
        list-style: none;
        padding: 0;
        margin: 0;
        display: flex;
        flex-direction: column;
        gap: 4px;
    }
    .blast-notice__item {
        display: flex;
        align-items: baseline;
        gap: 8px;
        font-size: 12.75px;
    }
    .blast-notice__dot {
        flex: 0 0 auto;
        width: 6px;
        height: 6px;
        border-radius: 50%;
        position: relative;
        top: -1px;
    }
    .blast-notice__dot--danger { background: #dc2626; }
    .blast-notice__dot--warning { background: #d97706; }
    .blast-notice__dot--info { background: #2563eb; }
    .blast-notice__action {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 9px;
        font-size: 11.5px;
        font-weight: 600;
        border-radius: 999px;
        border: 1px solid #fca5a5;
        background: #ffffff;
        color: #b91c1c;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }
    .blast-notice__action:hover {
        background: #fee2e2;
        border-color: #f87171;
        color: #991b1b;
    }

    .blast-notice--danger {
        background: #fef2f2;
        border-color: #fecaca;
        border-left-color: #dc2626;
        color: #7f1d1d;
    }
    .blast-notice--danger .blast-notice__icon {
        background: #fee2e2;
        color: #dc2626;
    }
    .blast-notice--warning {
        background: #fffbeb;
        border-color: #fde68a;
        border-left-color: #d97706;
        color: #78350f;
    }
    .blast-notice--warning .blast-notice__icon {
        background: #fef3c7;
        color: #d97706;
    }
    .blast-notice--info {
        background: #eff6ff;
        border-color: #bfdbfe;
        border-left-color: #2563eb;
        color: #1e3a8a;
    }
    .blast-notice--info .blast-notice__icon {
        background: #dbeafe;
        color: #2563eb;
    }
    .blast-notice--success {
        background: #ecfdf5;
        border-color: #a7f3d0;
        border-left-color: #059669;
        color: #065f46;
    }
    .blast-notice--success .blast-notice__icon {
        background: #d1fae5;
        color: #059669;
    }

    @media (max-width: 767.98px) {
        .divide-cols > div:nth-child(2) {
            border-left: 1px solid #e2e8f0 !important;
        }
        .divide-cols > div:nth-child(3),
        .divide-cols > div:nth-child(4) {
            border-top: 1px solid #e2e8f0;
        }
        .divide-cols > div:nth-child(4) {
            border-left: 1px solid #e2e8f0 !important;
        }
    }
</style>