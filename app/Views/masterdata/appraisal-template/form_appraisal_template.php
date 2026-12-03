<div class="card-body card-form">
    <form class="form-horizontal" id="form_appraisal_template">
        <?= csrf_field(); ?>

        <!-- HEADER FIELDS -->
        <div class="row" id="tpl_header_row">
            <input type="hidden" id="md_appraisal_template_id" name="md_appraisal_template_id">

            <div class="col-md-6">
                <div class="form-group">
                    <label for="template_code">Kode Template <span class="required">*</span></label>
                    <input type="text" class="form-control" id="template_code" name="template_code"
                           placeholder="Contoh: TPL-IT-SPECIALIST" required>
                    <small class="form-text text-danger" id="error_template_code"></small>
                </div>
            </div>

            <div class="col-md-4">
                <div class="form-group">
                    <label for="version">Versi</label>
                    <input type="text" class="form-control" id="version" name="version" value="1" readonly edit-readonly="true">
                </div>
            </div>

            <div class="col-md-2">
                <div class="form-group">
                    <label class="d-block">&nbsp;</label>
                    <div class="form-check mt-2">
                        <label class="form-check-label">
                            <input type="checkbox" class="form-check-input active" id="isactive"
                                   name="isactive" value="Y" checked>
                            <span class="form-check-sign">Aktif</span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="col-md-12">
                <div class="form-group">
                    <label for="title">Judul Template <span class="required">*</span></label>
                    <input type="text" class="form-control" id="title" name="title"
                           placeholder="Contoh: Performance Appraisal IT & Digital Division" required>
                    <small class="form-text text-danger" id="error_title"></small>
                </div>
            </div>

<!-- TIPE TEMPLATE SELECTOR (Atlantis Pro selectgroup) -->
<div class="col-md-12 mb-3">
    <div class="form-group px-0 mb-0">
        <label class="form-label font-weight-bold text-dark mb-2" style="font-size: 13px;">
            Tipe Template Penilaian <span class="text-danger">*</span>
        </label>
        
        <div class="row row-deck gutters-xs">
            <!-- Pilihan 1: Staff & Leadership -->
            <div class="col-sm-6 mb-2 mb-sm-0">
                <label class="selectgroup-item w-100 m-0">
                    <input type="radio" name="tpl_template_type" id="type_staff" value="STAFF" class="selectgroup-input">
                    <span class="selectgroup-button tpl-type-staff-card py-3 px-3 text-left d-flex align-items-center h-100" 
                          style="border-radius: 8px; border: 1.5px solid #cbd5e1; background: #ffffff; transition: all 0.25s ease;">
                        <span class="mr-3 d-inline-flex align-items-center justify-content-center flex-shrink-0 tpl-type-icon-box" 
                              style="width: 44px; height: 44px; border-radius: 8px; background: rgba(21, 114, 232, 0.1);">
                            <i class="fas fa-user-tie text-primary" style="font-size: 1.25rem;"></i>
                        </span>
                        <span class="flex-grow-1">
                            <strong class="d-block font-weight-bold mb-1 tpl-type-title text-dark" style="font-size: 13.5px; letter-spacing: -0.2px;">
                                Karyawan Tetap
                            </strong>
                            <small class="d-block tpl-type-desc text-muted" style="font-size: 11.5px; line-height: 1.35;">
                                Grouped Checklist &amp; Grouped Kompetensi
                            </small>
                        </span>
                    </span>
                </label>
            </div>

            <!-- Pilihan 2: Operator Lapangan -->
            <div class="col-sm-6">
                <label class="selectgroup-item w-100 m-0">
                    <input type="radio" name="tpl_template_type" id="type_operator" value="OPERATOR" class="selectgroup-input">
                    <span class="selectgroup-button tpl-type-operator-card py-3 px-3 text-left d-flex align-items-center h-100" 
                          style="border-radius: 8px; border: 1.5px solid #cbd5e1; background: #ffffff; transition: all 0.25s ease;">
                        <span class="mr-3 d-inline-flex align-items-center justify-content-center flex-shrink-0 tpl-type-icon-box" 
                              style="width: 44px; height: 44px; border-radius: 8px; background: rgba(245, 158, 11, 0.12);">
                            <i class="fas fa-industry text-warning" style="font-size: 1.25rem;"></i>
                        </span>
                        <span class="flex-grow-1">
                            <strong class="d-block font-weight-bold mb-1 tpl-type-title text-dark" style="font-size: 13.5px; letter-spacing: -0.2px;">
                                Operator
                            </strong>
                            <small class="d-block tpl-type-desc text-muted" style="font-size: 11.5px; line-height: 1.35;">
                                Checklist Tunggal &amp; Checklist Berbobot
                            </small>
                        </span>
                    </span>
                </label>
            </div>
        </div>
    </div>
</div>

            <div class="col-md-3">
                <div class="form-group">
                    <label for="md_levelling_id">Level Target</label>
                    <select class="form-control multiple-select-levelling access" id="md_levelling_id" name="md_levelling_id" multiple="multiple">
                    </select>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="form-group">
                    <label for="md_position_id">Jabatan Target</label>
                    <select class="form-control multiple-select-position access" id="md_position_id" name="md_position_id" multiple="multiple">
                    </select>
                </div>
            </div>

            <div class="col-md-3">
                <div class="form-group">
                    <label for="md_division_id">Divisi Target</label>
                    <select class="form-control multiple-select-division access" id="md_division_id" name="md_division_id" multiple="multiple">
                    </select>
                </div>
            </div>

            <div class="col-md-3">
                <div class="form-group">
                    <label for="md_branch_id">Cabang Target</label>
                    <select class="form-control multiple-select-branch access" id="md_branch_id" name="md_branch_id" multiple="multiple">
                    </select>
                </div>
            </div>
            
            <!-- Toolbar Preview Target & Form (Fixed Style) -->
            <div class="col-md-12 mt-1 mb-2">
                <div class="d-flex align-items-center justify-content-between py-2 px-3 rounded" style="background: #fbfcfd; border: 1px solid #ebedf2;">
                    <!-- Sisi Kiri: Status Live Target -->
                    <div class="d-flex align-items-center">
                        <span class="text-primary mr-2" style="font-size: 1rem;">
                            <i class="fas fa-user-check"></i>
                        </span>
                        <span class="small text-muted font-weight-normal">
                            Target Peserta: 
                            <strong class="text-dark ml-1" id="lbl_target_summary">Semua Karyawan (Global)</strong>
                        </span>
                    </div>

                    <!-- Sisi Kanan: Action Buttons -->
                    <div class="d-flex align-items-center">
                        <button type="button" 
                                class="btn btn-warning btn-round btn-sm mr-2" 
                                id="btn_form_clone_version"
                                style="display: none;"
                                title="Buat DRAFT versi baru dari template yang dipublish ini">
                            <i class="fas fa-code-branch mr-1"></i> Buat Versi Baru
                        </button>

                        <button type="button" 
                                class="btn btn-outline-secondary btn-round btn-sm mr-1" 
                                id="btn_preview_peserta"
                                title="Lihat simulasi daftar peserta">
                            <i class="fas fa-users mr-1"></i> Preview Peserta
                        </button>

                        <button type="button" 
                                class="btn btn-outline-secondary btn-round btn-sm" 
                                id="btn_preview_form"
                                title="Lihat simulasi lembar form evaluasi">
                            <i class="fas fa-file-alt mr-1"></i> Preview Form
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- TABBED LINE ITEMS SECTION -->
        <!-- EMPTY STATE: TIPE TEMPLATE BELUM DIPILIH -->
        <div class="mt-4 p-5 text-center border rounded bg-white" id="tpl_type_unselected_empty" style="border-style: dashed !important; border-width: 2px !important; border-color: #cbd5e1 !important;">
            <div class="mb-3">
                <span class="d-inline-flex align-items-center justify-content-center rounded-circle" 
                      style="width: 64px; height: 64px; background: rgba(108, 117, 125, 0.08);">
                    <i class="fas fa-layer-group fa-2x text-muted"></i>
                </span>
            </div>
            <h5 class="font-weight-bold text-dark mb-1">Pilih Tipe Template Penilaian</h5>
            <p class="text-muted small mb-0" style="max-width: 520px; margin: 0 auto; line-height: 1.5;">
                Silakan pilih salah satu opsi di atas untuk mulai menyusun template penilaian.
            </p>
        </div>

        <!-- TABBED QUESTIONNAIRE (Hidden until type selected) -->
        <div class="mt-4 tpl-wrap" id="tpl_questionnaire_wrap" style="display: none;">
            <div class="tpl-tabs-bar">
                <ul class="nav nav-line nav-color-primary tpl-tabs" role="tablist">

                    <li class="nav-item">
                        <a class="nav-link active" id="tab-slider" data-toggle="pill" href="#slider_pane" data-target="#slider_pane" role="tab" aria-controls="slider_pane" aria-selected="true">
                            Grouped Kompetensi
                            <span class="badge badge-primary tpl-count" data-tpl-count="SCORE">0</span>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" id="tab-checklist" data-toggle="pill" href="#checklist_pane" data-target="#checklist_pane" role="tab" aria-controls="checklist_pane" aria-selected="false">
                            Grouped Checklist
                            <span class="badge badge-info tpl-count" data-tpl-count="BOOLEAN">0</span>
                        </a>
                    </li>


                    <!-- TAB 4: CHECKLIST BERBOBOT -->
                    <li class="nav-item">
                        <a class="nav-link" id="tab-weighted" data-toggle="pill" href="#weighted_pane" data-target="#weighted_pane" role="tab" aria-controls="weighted_pane" aria-selected="false">
                            Checklist Berbobot
                            <span class="badge badge-success tpl-count" id="badge_count_weighted">0</span>
                        </a>
                    </li>

                    <!-- TAB 3: CHECKLIST TUNGGAL -->
                    <li class="nav-item">
                        <a class="nav-link" id="tab-single" data-toggle="pill" href="#single_pane" data-target="#single_pane" role="tab" aria-controls="single_pane" aria-selected="false">
                            Checklist Tunggal
                            <span class="badge badge-secondary tpl-count" id="badge_count_single">0</span>
                        </a>
                    </li>

                </ul>
                <div class="tpl-tabs-actions">
                    <a href="javascript:void(0)" role="button" class="tpl-collapse-all" onclick="window.tplToggleAll(false);" title="Tutup Semua Kelompok">
                        <i class="fas fa-compress-alt"></i> Ringkas Semua
                    </a>
                    <span class="text-muted mx-1">&middot;</span>
                    <a href="javascript:void(0)" role="button" class="tpl-collapse-all" onclick="window.tplToggleAll(true);" title="Buka Semua Kelompok">
                        <i class="fas fa-expand-alt"></i> Buka Semua
                    </a>
                </div>
            </div>

            <div class="tab-content pt-3">

                <!-- TAB 1: CHECKLIST -->
                <div class="tab-pane" id="checklist_pane" role="tabpanel" aria-labelledby="tab-checklist">
                    <div class="tpl-pane-head">
                        <div>
                            <h6 class="mb-0 font-weight-bold">Kriteria Kepatuhan (Ya / Tidak)</h6>
                            <small class="text-muted">Evaluasi Ya / Tidak per kelompok tanpa bobot persentase.</small>
                        </div>
                    </div>

                    <div id="tpl_container_checklist"></div>

                    <div class="tpl-empty" data-tpl-empty="BOOLEAN">
                        <div class="tpl-empty-icon">
                            <i class="fas fa-clipboard-check"></i>
                        </div>
                        <div class="tpl-empty-title">Belum ada kelompok checklist</div>
                        <p class="tpl-empty-desc">Contoh: Kepatuhan SOP Gudang &amp; Distribusi, K3, Keamanan Aset.</p>
                        <button type="button" class="btn btn-outline-primary btn-sm btn-round" onclick="window.tplAddCard('BOOLEAN');">
                            <i class="fas fa-plus fa-fw mr-1"></i>Tambah Kelompok Checklist
                        </button>
                    </div>

                    <a href="javascript:void(0)" role="button" class="tpl-add-bottom" data-tpl-bottom="BOOLEAN" hidden onclick="window.tplAddCard('BOOLEAN');">
                        <i class="fas fa-plus fa-fw"></i> Tambah Kelompok Checklist
                    </a>
                </div>

                <!-- TAB 2: GROUPED KOMPETENSI -->
                <div class="tab-pane active" id="slider_pane" role="tabpanel" aria-labelledby="tab-slider">
                    <div class="tpl-pane-head">
                        <div>
                            <h6 class="mb-0 font-weight-bold">Kompetensi &amp; Performa Kerja (Skor 0&ndash;4)</h6>
                            <small class="text-muted">Penilaian indikator per kelompok menggunakan skala 0.00 &ndash; 4.00.</small>
                        </div>
                    </div>

                    <div id="tpl_container_slider"></div>

                    <div class="tpl-empty" data-tpl-empty="SCORE">
                        <div class="tpl-empty-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div class="tpl-empty-title">Belum ada kelompok kompetensi</div>
                        <p class="tpl-empty-desc">Contoh: Manajemen Stok &amp; Pengiriman, Koordinasi Tim, Pemecahan Masalah.</p>
                        <button type="button" class="btn btn-outline-primary btn-sm btn-round" onclick="window.tplAddCard('SCORE');">
                            <i class="fas fa-plus fa-fw mr-1"></i>Tambah Kelompok Kompetensi
                        </button>
                    </div>

                    <a href="javascript:void(0)" role="button" class="tpl-add-bottom" data-tpl-bottom="SCORE" hidden onclick="window.tplAddCard('SCORE');">
                        <i class="fas fa-plus fa-fw"></i> Tambah Kelompok Kompetensi
                    </a>
                </div>

                <!-- TAB 3: CHECKLIST TUNGGAL (FLAT / UNGROUPED) -->
                <div class="tab-pane" id="single_pane" role="tabpanel" aria-labelledby="tab-single">
                    <div class="tpl-pane-head">
                        <div>
                            <h6 class="mb-0 font-weight-bold">Checklist Tunggal (Ya / Tidak)</h6>
                            <small class="text-muted">Daftar pernyataan Ya / Tidak langsung per baris tanpa kelompok dan bobot.</small>
                        </div>
                    </div>

                    <!-- Populated State: Table Wrap -->
                    <div class="table-responsive" id="table_single_wrap" hidden>
                        <table class="table table-bordered table-sm bg-white mb-2">
                            <thead class="bg-light">
                                <tr>
                                    <th style="width: 50px;" class="text-center align-middle">No</th>
                                    <th class="align-middle">Pernyataan / Kriteria Verifikasi <span class="text-danger">*</span></th>
                                    <th style="width: 60px;" class="text-center align-middle">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="tbody_single_items"></tbody>
                        </table>
                        <a href="javascript:void(0)" role="button" class="tpl-add-bottom btn-add-single" onclick="window.tplAddSingleRow();">
                            <i class="fas fa-plus fa-fw"></i> Tambah Baris Pernyataan
                        </a>
                    </div>

                    <!-- Empty State -->
                    <div class="tpl-empty" id="empty_single">
                        <div class="tpl-empty-icon">
                            <i class="fas fa-clipboard-check"></i>
                        </div>
                        <div class="tpl-empty-title">Belum ada pernyataan checklist</div>
                        <p class="tpl-empty-desc">Contoh: Penggunaan APD Gudang, Pengecekan Armada &amp; Barang, Ketepatan Waktu Muat.</p>
                        <button type="button" class="btn btn-outline-primary btn-sm btn-round btn-add-single" onclick="window.tplAddSingleRow();">
                            <i class="fas fa-plus fa-fw mr-1"></i>Tambah Pernyataan
                        </button>
                    </div>
                </div>

                <!-- TAB 4: CHECKLIST BERBOBOT (FLAT / UNGROUPED - 2 COLUMNS) -->
                <div class="tab-pane" id="weighted_pane" role="tabpanel" aria-labelledby="tab-weighted">
                    <div class="tpl-pane-head">
                        <div>
                            <h6 class="mb-0 font-weight-bold">Aspek Penilaian Berbobot (Skor 5&ndash;15)</h6>
                            <small class="text-muted">Wajib berisi tepat 5 aspek penilaian dengan bobot masing-masing 1.</small>
                        </div>
                    </div>

                    <!-- Summary Strip Total Butir & Bobot -->
                    <div class="justify-content-between align-items-center p-2 mb-3 bg-white border rounded small font-weight-bold" id="weighted_summary_strip" style="display: none;">
                        <span class="text-muted">Total Butir: <strong class="text-dark" id="txt_weighted_cnt">0 Aspek</strong></span>
                        <span class="text-muted">Total Akumulasi Bobot: <strong class="text-success" id="txt_weighted_pts">0 Poin</strong></span>
                    </div>

                    <!-- Populated State: Table Wrap -->
                    <div class="table-responsive" id="table_weighted_wrap" hidden>
                        <table class="table table-bordered table-sm bg-white mb-2">
                            <thead class="bg-light">
                                <tr>
                                    <th style="width: 50px;" class="text-center align-middle">No</th>
                                    <th class="align-middle">Statement / Aspek Penilaian <span class="text-danger">*</span></th>
                                    <th style="width: 140px;" class="text-center align-middle">Bobot <span class="text-danger">*</span></th>
                                    <th style="width: 60px;" class="text-center align-middle">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="tbody_weighted_items"></tbody>
                        </table>
                        <a href="javascript:void(0)" role="button" class="tpl-add-bottom btn-add-weighted" onclick="window.tplAddFiveWeightedRows();">
                            <i class="fas fa-plus fa-fw"></i> Tambah 5 Baris Aspek
                        </a>
                    </div>

                    <!-- Empty State -->
                    <div class="tpl-empty" id="empty_weighted">
                        <div class="tpl-empty-icon">
                            <i class="fas fa-balance-scale"></i>
                        </div>
                        <div class="tpl-empty-title">Belum ada aspek penilaian</div>
                        <p class="tpl-empty-desc">Contoh: Ketepatan Pengiriman, Akurasi Bongkar Muat, Disiplin, Kerja Sama, K3.</p>
                        <button type="button" class="btn btn-outline-primary btn-sm btn-round btn-add-weighted" onclick="window.tplAddFiveWeightedRows();">
                            <i class="fas fa-plus fa-fw mr-1"></i>Tambah 5 Aspek
                        </button>
                    </div>
                </div>

            </div>
        </div>
    </form>
</div>

<style>
/* Appraisal Template Builder - simplified, uses Atlantis Pro theme tokens */
/* Colored Block Radio Selector */
.selectgroup-input:checked + .tpl-type-staff-card {
    border-color: #1572e8 !important;
    background: linear-gradient(135deg, rgba(21, 114, 232, 0.11) 0%, rgba(72, 171, 247, 0.04) 100%) !important;
    box-shadow: 0 0 0 2px rgba(21, 114, 232, 0.22) !important;
}
.selectgroup-input:checked + .tpl-type-staff-card .tpl-type-title {
    color: #1572e8 !important;
}
.selectgroup-input:checked + .tpl-type-staff-card .tpl-type-icon-box {
    background: linear-gradient(135deg, #1572e8 0%, #0d5bd3 100%) !important;
}
.selectgroup-input:checked + .tpl-type-staff-card .tpl-type-icon-box i {
    color: #ffffff !important;
}

.selectgroup-input:checked + .tpl-type-operator-card {
    border-color: #f59e0b !important;
    background: linear-gradient(135deg, rgba(245, 158, 11, 0.13) 0%, rgba(217, 119, 6, 0.04) 100%) !important;
    box-shadow: 0 0 0 2px rgba(245, 158, 11, 0.25) !important;
}
.selectgroup-input:checked + .tpl-type-operator-card .tpl-type-title {
    color: #b45309 !important;
}
.selectgroup-input:checked + .tpl-type-operator-card .tpl-type-icon-box {
    background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%) !important;
}
.selectgroup-input:checked + .tpl-type-operator-card .tpl-type-icon-box i {
    color: #ffffff !important;
}

/* Mode-specific accent under Karyawan Tetap (blue) & Operator (amber) */
#tpl_questionnaire_wrap[data-tpl-mode="STAFF"] .tpl-tabs .nav-link .badge {
    background: #ebedf2;
    color: #575962;
}
#tpl_questionnaire_wrap[data-tpl-mode="STAFF"] .tpl-tabs .nav-link.active .badge {
    background: #1572e8;
    color: #ffffff;
}
#tpl_questionnaire_wrap[data-tpl-mode="STAFF"] .tpl-empty-icon {
    background: rgba(21, 114, 232, 0.1);
    color: #1572e8;
}
#tpl_questionnaire_wrap[data-tpl-mode="OPERATOR"] .tpl-tabs .nav-link:hover,
#tpl_questionnaire_wrap[data-tpl-mode="OPERATOR"] .tpl-tabs .nav-link:focus,
#tpl_questionnaire_wrap[data-tpl-mode="OPERATOR"] .tpl-tabs .nav-link.active {
    color: #d97706 !important;
}
#tpl_questionnaire_wrap[data-tpl-mode="OPERATOR"] .tpl-tabs .nav-link.active {
    border-color: #f59e0b !important;
}
#tpl_questionnaire_wrap[data-tpl-mode="OPERATOR"] .tpl-tabs .nav-link .badge {
    background: #ebedf2;
    color: #575962;
}
#tpl_questionnaire_wrap[data-tpl-mode="OPERATOR"] .tpl-tabs .nav-link.active .badge {
    background: #f59e0b;
    color: #ffffff;
}
#tpl_questionnaire_wrap[data-tpl-mode="OPERATOR"] .tpl-tabs-actions {
    display: none;
}
#tpl_questionnaire_wrap[data-tpl-mode="OPERATOR"] .tpl-collapse-all:hover {
    color: #d97706;
}
#tpl_questionnaire_wrap[data-tpl-mode="OPERATOR"] .tpl-empty-icon {
    background: rgba(245, 158, 11, 0.12);
    color: #d97706;
}
#tpl_questionnaire_wrap[data-tpl-mode="OPERATOR"] .tpl-empty .btn-outline-primary {
    color: #d97706;
    border-color: #f59e0b;
}
#tpl_questionnaire_wrap[data-tpl-mode="OPERATOR"] .tpl-empty .btn-outline-primary:hover,
#tpl_questionnaire_wrap[data-tpl-mode="OPERATOR"] .tpl-empty .btn-outline-primary:focus {
    background: #f59e0b;
    border-color: #f59e0b;
    color: #ffffff;
}
#tpl_questionnaire_wrap[data-tpl-mode="OPERATOR"] .tpl-add-bottom {
    color: #d97706;
}
#tpl_questionnaire_wrap[data-tpl-mode="OPERATOR"] .tpl-add-bottom:hover {
    background: rgba(245, 158, 11, 0.06);
    color: #b45309;
}

.tpl-wrap { width: 100%; max-width: 100%; overflow-x: hidden; }
.tpl-wrap *, .tpl-wrap *::before, .tpl-wrap *::after { box-sizing: border-box; }
.tpl-tabs-bar { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .5rem; border-bottom: 1px solid #ebedf2; }
.tpl-tabs { border-bottom: 0; flex-wrap: wrap; overflow-x: visible; max-width: 100%; margin-bottom: -1px; }
.tpl-tabs .nav-link { white-space: nowrap; padding: 12px 0 !important; margin-right: 28px; }
.tpl-tabs .nav-link .badge { margin-left: 4px; }
.tpl-tabs-actions { font-size: 12px; }
.tpl-collapse-all { color: #6b6d7e; text-decoration: none !important; }
.tpl-collapse-all:hover { color: #1572e8; }
[hidden].tpl-flag, .tpl-weight[hidden], .tpl-empty[hidden], .tpl-add-bottom[hidden] { display: none !important; }

.tpl-pane-head { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .75rem; margin-bottom: 1rem; }
.tpl-pane-head h6 { color: #2a2f5b; }

/* Weight meter */
/* Empty state & bottom add */
.tpl-empty { padding: 2rem 1.25rem; background: #ffffff; border: 2px dashed #cbd5e1; border-radius: 6px; text-align: center; color: #575962; }
.tpl-empty-icon { display: inline-flex; align-items: center; justify-content: center; width: 52px; height: 52px; border-radius: 50%; background: rgba(108, 117, 125, 0.08); color: #6c757d; font-size: 1.35rem; margin-bottom: .75rem; }
.tpl-empty-title { font-size: 14px; font-weight: 700; color: #2a2f5b; margin-bottom: .25rem; }
.tpl-empty-desc { font-size: 12.5px; color: #8d9498; max-width: 540px; margin: 0 auto 1rem; line-height: 1.45; }
.tpl-add-bottom { display: block; padding: .6rem; border: 1px dashed #cbd5e1; border-radius: 4px; text-align: center; font-size: 13px; font-weight: 600; color: #1572e8; background: #ffffff; text-decoration: none !important; }
.tpl-add-bottom:hover { background: #f8f9fa; color: #1572e8; }

/* Competency card */
.tpl-card { margin-bottom: .75rem; border: 1px solid #ebedf2; border-radius: 4px; background: #fff; box-shadow: none; overflow: hidden; max-width: 100%; }
.tpl-card--info { --tpl-accent: #48abf7; }
.tpl-card--primary { --tpl-accent: #1572e8; }
.tpl-card-head { display: flex; align-items: center; gap: .6rem; padding: .55rem .85rem; background: #f8f9fa; border-bottom: 1px solid #ebedf2; border-left: 3px solid var(--tpl-accent, #1572e8); }
.tpl-toggle { display: flex; align-items: center; gap: .6rem; flex: 1 1 auto; min-width: 0; color: inherit; text-decoration: none !important; cursor: pointer; }
.tpl-chev { font-size: .7rem; color: #8d9498; transition: transform .2s ease; }
.tpl-card.is-collapsed .tpl-chev { transform: rotate(-90deg); }
.tpl-card.is-collapsed .tpl-card-body { display: none; }
.tpl-card.is-collapsed .tpl-card-head { border-bottom-color: transparent; }
.tpl-num { flex: none; display: inline-flex; align-items: center; justify-content: center; width: 22px; height: 22px; border-radius: 50%; background: var(--tpl-accent, #1572e8); color: #fff; font-size: .7rem; font-weight: 700; }
.tpl-titles { display: flex; align-items: baseline; gap: .5rem; flex-wrap: wrap; min-width: 0; }
.tpl-title-text { color: #2a2f5b; font-size: 14px; font-weight: 600; max-width: 100%; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.tpl-sub { color: #8d9498; font-size: 12px; }
.tpl-del { flex: none; display: inline-flex; align-items: center; justify-content: center; width: 28px; height: 28px; border-radius: 4px; color: #8d9498; cursor: pointer; }
.tpl-del:hover { background: rgba(242,89,97,.1); color: #f25961; text-decoration: none; }
.tpl-card-body { padding: 1rem; min-width: 0; }
.tpl-card-body > .row { margin-left: -.5rem; margin-right: -.5rem; }
.tpl-card-body > .row > [class*="col-"] { padding-left: .5rem; padding-right: .5rem; min-width: 0; }

.tpl-field { margin-bottom: .75rem; }
.tpl-field label, .tpl-actions-head label { display: block; margin-bottom: 4px; font-size: 12px; font-weight: 600; color: #575962; }

/* Key actions */
.tpl-actions { padding: .75rem; border: 1px solid #ebedf2; border-radius: 4px; background: #fbfcfd; min-width: 0; }
.tpl-actions-head { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .25rem; margin-bottom: .5rem; }
.tpl-count-actions { display: inline-block; min-width: 18px; margin-left: 4px; padding: 0 6px; border-radius: 9px; background: #ebedf2; color: #575962; font-size: 11px; text-align: center; }
.tpl-action-row { display: flex; align-items: center; gap: .5rem; margin-bottom: .4rem; width: 100%; }
.tpl-row-no { flex: none; width: 20px; text-align: center; font-size: 12px; font-weight: 600; color: #8d9498; }
.tpl-action-row .form-control { flex: 1 1 auto; min-width: 0; width: 100%; background: #fff; }
.tpl-row-del { flex: none; display: inline-flex; align-items: center; justify-content: center; width: 26px; height: 26px; border-radius: 4px; color: #8d9498; font-size: .8rem; cursor: pointer; }
.tpl-row-del:hover { background: rgba(242,89,97,.1); color: #f25961; text-decoration: none; }
.tpl-add-row { display: inline-flex; align-items: center; gap: .4rem; margin-top: .25rem; font-size: 12px; font-weight: 600; color: #1572e8; cursor: pointer; text-decoration: none !important; }
.tpl-add-row:hover { text-decoration: underline !important; }
.tpl-card.is-new { animation: tplIn .22s ease-out; }
@keyframes tplIn { from { opacity: 0; transform: translateY(-6px); } to { opacity: 1; transform: none; } }
.tpl-card .is-invalid { border-color: #f25961; }
</style>

<!-- UNIFIED APPRAISAL TEMPLATE BUILDER & PAYLOAD ENGINE (Self-Bootstrapping) -->
<script>
(function () {
    function bootAppraisalTemplateForm() {
        if (typeof window.jQuery === 'undefined') {
            setTimeout(bootAppraisalTemplateForm, 50);
            return;
        }

        var $ = window.jQuery;
        var $form = $('#form_appraisal_template');
        if (!$form.length) return;

        var esc = function (s) {
            return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
            });
        };
        window.tplEsc = esc;

        var TYPES = {
            BOOLEAN: { box: '#tpl_container_checklist', tone: 'info',    pane: '#checklist_pane' },
            SCORE:   { box: '#tpl_container_slider',    tone: 'primary', pane: '#slider_pane' }
        };

        var COLLAPSE_AFTER = 3;

        // Current template type mode: 'STAFF', 'OPERATOR', or null (unselected)
        var currentTplType = null;

        window.tplSetTemplateType = function (type, isUserAction) {
            if (!type) {
                currentTplType = null;
                $('#type_staff, #type_operator').prop('checked', false);
                $('#tpl_type_unselected_empty').show();
                $('#tpl_questionnaire_wrap').removeAttr('data-tpl-mode').hide();
                return;
            }

            type = (type === 'OPERATOR') ? 'OPERATOR' : 'STAFF';
            currentTplType = type;
            $('#tpl_questionnaire_wrap').attr('data-tpl-mode', type);

            // Update radio buttons state
            if (type === 'OPERATOR') {
                $('#type_operator').prop('checked', true);
            } else {
                $('#type_staff').prop('checked', true);
            }

            var $tabChecklist = $('#tab-checklist').closest('li');
            var $tabSlider    = $('#tab-slider').closest('li');
            var $tabSingle    = $('#tab-single').closest('li');
            var $tabWeighted  = $('#tab-weighted').closest('li');

            var $lvlSelect = $('#md_levelling_id');

            if (type === 'OPERATOR') {
                // Hide Staff tabs
                $tabChecklist.hide();
                $tabSlider.hide();

                // Show Operator tabs
                $tabSingle.show();
                $tabWeighted.show();

                // If currently on a staff tab, switch to Operator tab before revealing
                if ($('#tab-checklist').hasClass('active') || $('#tab-slider').hasClass('active')) {
                    $('#tab-weighted').tab('show');
                }

                // If user clicked this manually, auto-select OPERATOR level if available
                if (isUserAction && $lvlSelect.length) {
                    var currentVals = $lvlSelect.val() || [];
                    // Find option representing operator (either ID 100006 or text containing OPERATOR)
                    var opVal = null;
                    $lvlSelect.find('option').each(function () {
                        if ($(this).text().toUpperCase().indexOf('OPERATOR') !== -1 || $(this).val() == '100006') {
                            opVal = $(this).val();
                        }
                    });

                    if (opVal) {
                        $lvlSelect.val([opVal]).trigger('change');
                    } else if (!currentVals.length) {
                        $lvlSelect.append(new Option('OPERATOR', 100006, true, true)).trigger('change');
                    }
                }

                // Biarkan checklist berbobot kosong awalnya agar empty state muncul,
                // pengguna dapat menekan 'Tambah 5 Aspek Berbobot' untuk menambahkan 5 baris sekaligus.
            } else {
                // Show Staff tabs
                $tabChecklist.show();
                $tabSlider.show();

                // Hide Operator tabs
                $tabSingle.hide();
                $tabWeighted.hide();

                // If currently on an operator tab, switch to Staff tab
                if ($('#tab-single').hasClass('active') || $('#tab-weighted').hasClass('active')) {
                    $('#tab-slider').tab('show');
                }

                // If user switched to Staff manually, remove operator selection if present
                if (isUserAction && $lvlSelect.length) {
                    var curVals = $lvlSelect.val() || [];
                    var filteredVals = [];
                    $lvlSelect.find('option:selected').each(function () {
                        if ($(this).text().toUpperCase().indexOf('OPERATOR') === -1 && $(this).val() != '100006') {
                            filteredVals.push($(this).val());
                        }
                    });
                    $lvlSelect.val(filteredVals).trigger('change');
                }
            }

            window.tplRefresh();
            window.tplRefreshSingle();
            window.tplRefreshWeighted();

            // Show questionnaire after tab visibility, active tab, and empty states are settled
            $('#tpl_type_unselected_empty').hide();
            $('#tpl_questionnaire_wrap').show();
        };

        function hasFilledItems(type) {
            if (type === 'STAFF') {
                var filledStaff = false;
                $('#tpl_container_checklist, #tpl_container_slider').find('.tpl-card').each(function () {
                    var card = $(this);
                    if ($.trim(card.find('input[name="competency[]"]').val()) !== '' ||
                        filledActions(card).length > 0) {
                        filledStaff = true;
                        return false;
                    }
                });
                return filledStaff;
            } else if (type === 'OPERATOR') {
                var filledOp = false;
                $('#tbody_single_items tr').each(function () {
                    if ($.trim($(this).find('input[name="single_statement[]"]').val()) !== '') {
                        filledOp = true;
                        return false;
                    }
                });
                if (!filledOp) {
                    $('#tbody_weighted_items tr').each(function () {
                        if ($.trim($(this).find('input[name="weighted_statement[]"]').val()) !== '') {
                            filledOp = true;
                            return false;
                        }
                    });
                }
                return filledOp;
            }
            return false;
        }

        function clearTemplateItems(type) {
            if (type === 'STAFF') {
                $('#tpl_container_checklist').empty().removeData('sectionId');
                $('#tpl_container_slider').empty().removeData('sectionId');
                window.tplRefresh();
            } else if (type === 'OPERATOR') {
                $('#tbody_single_items').empty();
                $('#tbody_weighted_items').empty();
                $('#table_single_wrap').removeData('sectionId');
                $('#table_weighted_wrap').removeData('sectionId');
                window.tplRefreshSingle();
                window.tplRefreshWeighted();
            }
        }

        $(document).on('change', 'input[name="tpl_template_type"]', function () {
            var newType = $(this).val();
            var prevType = currentTplType;
            if (newType === prevType) return;

            if (hasFilledItems(prevType)) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Ubah tipe template?',
                        text: 'Mengubah tipe template akan menghapus butir penilaian pada tipe sebelumnya agar tidak tercampur. Lanjutkan?',
                        type: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        confirmButtonText: 'Ya, Ubah & Bersihkan',
                        cancelButtonText: 'Batal',
                        reverseButtons: true
                    }).then(function (result) {
                        if (result.value) {
                            clearTemplateItems(prevType);
                            window.tplSetTemplateType(newType, true);
                        } else {
                            // Revert radio
                            if (prevType === 'OPERATOR') {
                                $('#type_operator').prop('checked', true);
                            } else {
                                $('#type_staff').prop('checked', true);
                            }
                        }
                    });
                } else if (confirm('Mengubah tipe template akan menghapus butir penilaian sebelumnya. Lanjutkan?')) {
                    clearTemplateItems(prevType);
                    window.tplSetTemplateType(newType, true);
                } else {
                    if (prevType === 'OPERATOR') {
                        $('#type_operator').prop('checked', true);
                    } else {
                        $('#type_staff').prop('checked', true);
                    }
                }
            } else {
                clearTemplateItems(prevType);
                window.tplSetTemplateType(newType, true);
            }
        });

        function fieldHtml(label, inner, required) {
            return '<div class="tpl-field"><label>' + label +
                   (required ? ' <span class="text-danger">*</span>' : '') +
                   '</label>' + inner + '</div>';
        }

        function inputHtml(name, value, placeholder, required) {
            return '<input type="text" name="' + name + '" class="form-control form-control-sm line" value="' +
                   esc(value) + '" placeholder="' + esc(placeholder) + '"' + (required ? ' required' : '') + '>';
        }

        function cardHeadHtml(isChecklist) {
            return '<div class="tpl-card-head">' +
                '<a href="javascript:void(0)" role="button" class="tpl-toggle" data-tpl="toggle" aria-expanded="true">' +
                    '<i class="fas fa-chevron-down tpl-chev" aria-hidden="true"></i>' +
                    '<span class="tpl-num" aria-hidden="true"></span>' +
                    '<span class="tpl-titles">' +
                        '<b class="tpl-title-text">Kelompok Kompetensi Baru</b>' +
                        '<small class="tpl-sub"></small>' +
                    '</span>' +
                '</a>' +
                '<a href="javascript:void(0)" role="button" class="tpl-del" data-tpl="del-card" title="Hapus Kelompok">' +
                    '<i class="far fa-trash-alt"></i>' +
                '</a>' +
            '</div>';
        }

        function cardBodyHtml(type, data, isChecklist) {
            var itemId    = data.id != null ? data.id : (data.md_appraisal_template_item_id || '');
            var compName  = data.kompetensi != null ? data.kompetensi : (data.competency || '');
            var descText  = data.desc != null ? data.desc : (data.definition || '');
            var weightVal = data.bobot != null ? data.bobot : (data.weight || '');
            return '<div class="tpl-card-body">' +
                '<input type="hidden" name="md_appraisal_template_item_id[]" class="line" value="' + esc(itemId) + '">' +
                '<input type="hidden" name="input_type[]" class="line" value="' + esc(type) + '">' +
                '<input type="hidden" name="weight[]" class="line" value="' + esc(weightVal) + '">' +
                '<div class="row">' +
                    '<div class="col-12">' + fieldHtml('Nama Kompetensi',
                        inputHtml('competency[]', compName, isChecklist ? 'Contoh: Kepatuhan Regulasi & Standar Operasional' : 'Contoh: Job Knowledge / Problem Solving'), true) + '</div>' +
                    '<div class="col-12">' + fieldHtml('Definisi Kompetensi',
                        '<textarea name="definition[]" class="form-control form-control-sm line" rows="2" placeholder="Jelaskan secara singkat deskripsi atau ekspektasi dari kompetensi ini...">' + esc(descText) + '</textarea>') + '</div>' +
                '</div>' +
                '<div class="tpl-actions">' +
                    '<div class="tpl-actions-head">' +
                        '<label class="mb-0">Daftar Indikator / Key Actions <span class="tpl-count-actions">0</span></label>' +
                        '<small class="text-muted">Tekan <b>Enter</b> untuk menambah baris</small>' +
                    '</div>' +
                    '<div class="tpl-action-list"></div>' +
                    '<textarea name="key_actions[]" class="d-none tpl-hidden-actions line"></textarea>' +
                    '<a href="javascript:void(0)" role="button" class="tpl-add-row" data-tpl="add-row">' +
                        '<i class="fas fa-plus"></i> Tambah Baris Indikator' +
                    '</a>' +
                '</div>' +
            '</div>';
        }

        function filledActions($card) {
            return $card.find('.tpl-action-input').filter(function () { return $.trim($(this).val()) !== ''; });
        }

        window.tplSyncActions = function ($card) {
            var lines = [];
            $card.find('.tpl-action-input').each(function () {
                var val = $.trim($(this).val());
                if (val.length > 0) { lines.push(val); }
            });
            $card.find('.tpl-hidden-actions').val(JSON.stringify(lines));
        };

        window.tplRefresh = function () {
            var total = 0;
            Object.keys(TYPES).forEach(function (t) {
                var $cards = $(TYPES[t].box).children('.tpl-card');
                $cards.each(function (i) {
                    var $c   = $(this);
                    var comp = $.trim($c.find('input[name="competency[]"]').val());
                    var n    = filledActions($c).length;

                    $c.find('.tpl-num').first().text(i + 1);
                    $c.find('.tpl-title-text').text(comp || 'Kelompok Kompetensi Baru');
                    $c.find('.tpl-sub').text(n + ' indikator');
                    $c.find('.tpl-count-actions').text(n);
                    $c.find('.tpl-action-row').each(function (j) {
                        $(this).find('.tpl-row-no').text(j + 1);
                    });
                });

                $('[data-tpl-count="' + t + '"]').text($cards.length);
                $('[data-tpl-empty="' + t + '"]').prop('hidden', $cards.length > 0);
                $('[data-tpl-bottom="' + t + '"]').prop('hidden', $cards.length === 0);
            });
        };

        window.tplToggleCard = function ($card, open) {
            var collapse = (open === undefined) ? !$card.hasClass('is-collapsed') : !open;
            $card.toggleClass('is-collapsed', collapse);
            $card.find('[data-tpl="toggle"]').attr('aria-expanded', collapse ? 'false' : 'true');
        };

        window.tplToggleAll = function (open) {
            $('.tab-pane.active .tpl-card').each(function () {
                window.tplToggleCard($(this), open);
            });
        };

        window.tplAppendActionRow = function ($container, val, skipRefresh) {
            $container.append(
                '<div class="tpl-action-row">' +
                    '<span class="tpl-row-no" aria-hidden="true"></span>' +
                    '<input type="text" class="form-control form-control-sm tpl-action-input line" value="' + esc(val) + '" placeholder="Ketik indikator perilaku kerja, tekan Enter untuk baris baru...">' +
                    '<a href="javascript:void(0)" role="button" class="tpl-row-del" data-tpl="del-row" title="Hapus indikator"><i class="fas fa-times"></i></a>' +
                '</div>'
            );
            if (!skipRefresh) { window.tplRefresh(); }
        };

        window.tplRemoveActionRow = function (elem) {
            var $row  = $(elem).closest('.tpl-action-row');
            var $card = $row.closest('.tpl-card');
            if ($card.find('.tpl-action-row').length > 1) {
                $row.remove();
            } else {
                $row.find('.tpl-action-input').val('').focus();
            }
            window.tplSyncActions($card);
            window.tplRefresh();
        };

        function removeCard($card) {
            $card.remove();
            window.tplRefresh();
        }

        window.tplRemoveCard = function (elem) {
            var $card = $(elem).closest('.tpl-card');
            var filled = $.trim($card.find('input[name="competency[]"], textarea[name="definition[]"]').map(function () { return $(this).val(); }).get().join('')) !== '' ||
                         filledActions($card).length > 0;

            if (!filled) { removeCard($card); return; }

            Swal.fire({
                title: 'Hapus kelompok?',
                text: 'Kelompok kompetensi ini beserta seluruh indikatornya akan dihapus.',
                type: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Hapus',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then(function (r) {
                if (r.value) { removeCard($card); }
            });
        };

        window.tplAddCard = function (type, data, opts) {
            var isNew = !data || $.isEmptyObject(data);
            data = data || {};
            opts = opts || {};
            var t = TYPES[type] || TYPES.SCORE;
            var isChecklist = (type === 'BOOLEAN');

            var $card = $(
                '<div class="card tpl-card tpl-card--' + t.tone + (isNew ? ' is-new' : '') + '">' +
                    cardHeadHtml(isChecklist) + cardBodyHtml(type, data, isChecklist) +
                '</div>'
            );

            $(t.box).append($card);

            var $list = $card.find('.tpl-action-list');
            var rawActions = data.indikator != null ? data.indikator : data.key_actions;
            var actions = [];
            if (typeof rawActions === 'string' && $.trim(rawActions) !== '') {
                try {
                    actions = JSON.parse(rawActions);
                } catch (e) {
                    actions = rawActions.split('\n');
                }
            } else if (Array.isArray(rawActions)) {
                actions = rawActions;
            }
            if (!Array.isArray(actions) || actions.length === 0) { actions = ['']; }
            actions.forEach(function (act) { window.tplAppendActionRow($list, act, true); });

            window.tplSyncActions($card);
            if (opts.collapsed) { window.tplToggleCard($card, false); }
            if (!opts.skipRefresh) { window.tplRefresh(); }

            if (isNew) {
                $card.one('animationend', function () { $card.removeClass('is-new'); });
                requestAnimationFrame(function () {
                    if ($card[0].scrollIntoView) { $card[0].scrollIntoView({ block: 'nearest', behavior: 'smooth' }); }
                    $card.find('input[name="competency[]"]').focus();
                });
            }
            return $card;
        };

        // =========================================================================
        // HANDLER TAB 3: CHECKLIST TUNGGAL (FLAT)
        // =========================================================================
        window.tplRefreshSingle = function () {
            var $rows = $('#tbody_single_items tr');
            var count = $rows.length;

            $rows.each(function (i) {
                $(this).find('.single-row-no').text(i + 1);
            });

            $('#badge_count_single').text(count);
            $('#table_single_wrap').prop('hidden', count === 0);
            $('#empty_single').prop('hidden', count > 0);
            $('#tbody_single_items .tpl-row-del').show();
        };

        window.tplAddSingleRow = function (data) {
            data = data || {};
            var valId = esc(data.id != null ? data.id : (data.md_appraisal_template_item_id || ''));
            var rawTitle = data.parameter != null ? data.parameter : (data.title || data.statement || '');
            var valTitle = esc(rawTitle);

            var trHtml = '<tr>' +
                '<td class="text-center align-middle font-weight-bold single-row-no text-muted"></td>' +
                '<td class="align-middle">' +
                    '<input type="hidden" name="single_item_id[]" class="line" value="' + valId + '">' +
                    '<input type="text" name="single_statement[]" class="form-control form-control-sm line" value="' + valTitle + '" placeholder="Ketik butir pernyataan verifikasi..." required>' +
                '</td>' +
                '<td class="text-center align-middle">' +
                    '<a href="javascript:void(0)" role="button" class="tpl-row-del" onclick="window.tplRemoveSingleRow(this);" title="Hapus Baris">' +
                        '<i class="fas fa-times text-danger"></i>' +
                    '</a>' +
                '</td>' +
            '</tr>';

            var $tr = $(trHtml);
            $('#tbody_single_items').append($tr);
            window.tplRefreshSingle();

            if (!rawTitle) {
                $tr.find('input[name="single_statement[]"]').focus();
            }
        };

        window.tplRemoveSingleRow = function (elem) {
            $(elem).closest('tr').remove();
            window.tplRefreshSingle();
        };

        // =========================================================================
        // HANDLER TAB 4: CHECKLIST BERBOBOT (FLAT)
        // Locked to exactly 5 items with weight = 1 for the 5-15 operator predicate system
        // =========================================================================
        window.tplRefreshWeighted = function () {
            var $rows = $('#tbody_weighted_items tr');
            var count = $rows.length;
            var totalPoints = 0;

            $rows.each(function (i) {
                $(this).find('.weighted-row-no').text(i + 1);
                var pts = parseFloat($(this).find('input[name="weighted_point[]"]').val()) || 1;
                totalPoints += pts;
            });

            $('#badge_count_weighted').text(count + '/5');
            $('#txt_weighted_cnt').text(count + ' Aspek');
            $('#txt_weighted_pts').text(totalPoints + ' Poin');

            if (count > 0) {
                $('#weighted_summary_strip').css('display', 'flex');
                $('#table_weighted_wrap').show().prop('hidden', false);
                $('#empty_weighted').hide().prop('hidden', true);
            } else {
                $('#weighted_summary_strip').hide();
                $('#table_weighted_wrap').hide().prop('hidden', true);
                $('#empty_weighted').show().prop('hidden', false);
            }

            // Cap at 5 rows for Checklist Berbobot
            if (count >= 5) {
                $('.btn-add-weighted').hide();
                $('#tbody_weighted_items .tpl-row-del').hide();
            } else {
                $('.btn-add-weighted').show();
                $('#tbody_weighted_items .tpl-row-del').show();
            }
        };

        window.tplAddWeightedRow = function (data) {
            var currentCount = $('#tbody_weighted_items tr').length;
            if (currentCount >= 5 && (!data || !data.force)) {
                return;
            }

            data = data || {};
            var valId = esc(data.id != null ? data.id : (data.md_appraisal_template_item_id || ''));
            var rawTitle = data.aspek != null ? data.aspek : (data.title || data.statement || '');
            var valTitle = esc(rawTitle);
            var valWeight = 1;

            var trHtml = '<tr>' +
                '<td class="text-center align-middle font-weight-bold weighted-row-no text-muted"></td>' +
                '<td class="align-middle">' +
                    '<input type="hidden" name="weighted_item_id[]" class="line" value="' + valId + '">' +
                    '<input type="text" name="weighted_statement[]" class="form-control form-control-sm line" value="' + valTitle + '" placeholder="Ketik aspek penilaian ' + (currentCount + 1) + ' (contoh: Kepatuhan, Disiplin)..." required>' +
                '</td>' +
                '<td class="align-middle">' +
                    '<div class="input-group input-group-sm">' +
                        '<input type="number" name="weighted_point[]" class="form-control text-center font-weight-bold line bg-light" min="1" max="1" step="1" value="' + valWeight + '" readonly tabindex="-1" title="Bobot dikunci ke 1 agar sesuai rentang predikat 5-15">' +
                    '</div>' +
                '</td>' +
                '<td class="text-center align-middle">' +
                    '<a href="javascript:void(0)" role="button" class="tpl-row-del" onclick="window.tplRemoveWeightedRow(this);" title="Hapus Aspek">' +
                        '<i class="fas fa-times text-danger"></i>' +
                    '</a>' +
                '</td>' +
            '</tr>';

            var $tr = $(trHtml);
            $('#tbody_weighted_items').append($tr);
            window.tplRefreshWeighted();

            if (!rawTitle) {
                $tr.find('input[name="weighted_statement[]"]').focus();
            }
        };

        window.tplAddFiveWeightedRows = function () {
            var current = $('#tbody_weighted_items tr').length;
            if (current === 0) {
                for (var i = 0; i < 5; i++) {
                    window.tplAddWeightedRow();
                }
            } else if (current < 5) {
                while ($('#tbody_weighted_items tr').length < 5) {
                    window.tplAddWeightedRow();
                }
            }
            window.tplRefreshWeighted();
        };

        window.tplEnsureFiveWeightedRows = function () {
            var count = $('#tbody_weighted_items tr').length;
            while (count < 5) {
                window.tplAddWeightedRow();
                count++;
            }
            window.tplRefreshWeighted();
        };

        window.tplRemoveWeightedRow = function (elem) {
            $(elem).closest('tr').remove();
            window.tplRefreshWeighted();
        };

        $(document).on('input change', '#tbody_weighted_items input[name="weighted_point[]"]', function () {
            window.tplRefreshWeighted();
        });

        /**
         * Render builder UI directly from DB schema_json.sections[]
         */
        window.renderTemplateItems = function (sections) {
            $('#tpl_container_checklist').empty().removeData('sectionId');
            $('#tpl_container_slider').empty().removeData('sectionId');
            $('#tbody_single_items').empty();
            $('#tbody_weighted_items').empty();
            $('#table_single_wrap').removeData('sectionId');
            $('#table_weighted_wrap').removeData('sectionId');

            if (Array.isArray(sections) && sections.length > 0) {
                var isOperatorTemplate = sections.some(function (sec) {
                    var sType = String(sec.type || '').toUpperCase();
                    return sType === 'SINGLE_CHECKLIST' || sType === 'WEIGHTED_CHECKLIST';
                });

                window.tplSetTemplateType(isOperatorTemplate ? 'OPERATOR' : 'STAFF', false);

                var seen  = { BOOLEAN: 0, SCORE: 0 };
                var total = { BOOLEAN: 0, SCORE: 0 };

                sections.forEach(function (sec) {
                    var sType = String(sec.type || '').toUpperCase();
                    var items = Array.isArray(sec.items) ? sec.items : [];
                    if (sType === 'BOOLEAN' || sType === 'SCORE') {
                        total[sType] += items.length;
                    }
                });

                sections.forEach(function (sec) {
                    var sType = String(sec.type || '').toUpperCase();
                    var secId = sec.id || null;
                    var items = Array.isArray(sec.items) ? sec.items : [];

                    if (sType === 'SINGLE_CHECKLIST') {
                        $('#table_single_wrap').data('sectionId', secId);
                        items.forEach(function (it) { window.tplAddSingleRow(it); });
                    } else if (sType === 'WEIGHTED_CHECKLIST') {
                        $('#table_weighted_wrap').data('sectionId', secId);
                        items.forEach(function (it) { window.tplAddWeightedRow(it); });
                    } else if (sType === 'BOOLEAN' || sType === 'SCORE') {
                        $(TYPES[sType].box).data('sectionId', secId);
                        items.forEach(function (it) {
                            var collapsed = total[sType] > COLLAPSE_AFTER && seen[sType] > 0;
                            seen[sType]++;
                            window.tplAddCard(sType, it, { collapsed: collapsed, skipRefresh: true });
                        });
                    }
                });
            }

            window.tplRefresh();
            window.tplRefreshSingle();
            window.tplRefreshWeighted();
        };

        /**
         * Preload Select2 scoping options ({ branch_ids, division_ids, levelling_ids, position_ids })
         */
        window.tplRenderScoping = function (scoping) {
            scoping = scoping || {};
            var pairs = [
                ['#md_levelling_id', 'levelling_ids'],
                ['#md_position_id',  'position_ids'],
                ['#md_division_id',  'division_ids'],
                ['#md_branch_id',    'branch_ids']
            ];
            pairs.forEach(function (pair) {
                var $el = $form.find(pair[0]).first();
                if (!$el.length) return;
                $el.empty();
                var list = scoping[pair[1]] || [];
                list.forEach(function (entry) {
                    var id   = (typeof entry === 'object' && entry !== null) ? entry.id : entry;
                    var text = (typeof entry === 'object' && entry !== null) ? (entry.text || entry.name || String(id)) : String(id);
                    if (id !== undefined && id !== null && id !== '') {
                        $el.append(new Option(text, id, true, true));
                    }
                });
                $el.trigger('change');
            });
            window.tplUpdateTargetSummary();
        };

        /**
         * 1. Universal Data Collector
         * Emits the exact canonical DB schema_json contract directly (zero translation).
         */
        window.tplCollectData = function () {
            var form = $('#form_appraisal_template');
            if (!form.length) return null;

            var toIntArray = function (raw) {
                return (Array.isArray(raw) ? raw : [raw])
                    .filter(Boolean)
                    .map(function (v) { return parseInt(v, 10); })
                    .filter(function (v) { return !isNaN(v) && v > 0; });
            };

            var scoping = {
                branch_ids:    toIntArray(form.find('#md_branch_id').val() || []),
                division_ids:  toIntArray(form.find('#md_division_id').val() || []),
                levelling_ids: toIntArray(form.find('#md_levelling_id').val() || []),
                position_ids:  toIntArray(form.find('#md_position_id').val() || [])
            };

            var sections = [];

            if (currentTplType === 'STAFF') {
                var staffConfigs = [
                    { containerId: '#tpl_container_checklist', name: 'KOMPETENSI TAMBAHAN', type: 'BOOLEAN' },
                    { containerId: '#tpl_container_slider',    name: 'PERFORMA',            type: 'SCORE', scale: [0, 4] }
                ];

                staffConfigs.forEach(function (cfg) {
                    var container = form.find(cfg.containerId);
                    var items = [];
                    var sumWeight = 0;

                    container.find('.tpl-card').each(function (idx) {
                        var card = $(this);
                        if (window.tplSyncActions) window.tplSyncActions(card);

                        var getVal = function (name) {
                            return card.find('[name="' + name + '"], [name="' + name + '[]"]').val() || '';
                        };

                        var cardTitleText = card.find('.tpl-title-text').text().trim();
                        var kompetensi    = $.trim(getVal('competency')) || (cardTitleText && cardTitleText !== 'Kelompok Kompetensi Baru' ? cardTitleText : ('Item ' + (idx + 1)));
                        var desc          = $.trim(getVal('definition'));
                        var itemId        = parseInt(getVal('md_appraisal_template_item_id'), 10) || null;

                        var indikator = [];
                        try {
                            var parsed = JSON.parse(getVal('key_actions') || '[]');
                            if (Array.isArray(parsed)) {
                                indikator = parsed.map(function (s) { return $.trim(s); }).filter(Boolean);
                            }
                        } catch (e) {
                            indikator = [];
                        }

                        var entry = {
                            id: itemId,
                            kompetensi: kompetensi
                        };

                        if (cfg.type === 'SCORE') {
                            var bobot = parseFloat(getVal('weight')) || 0;
                            sumWeight += bobot;
                            entry.bobot = bobot;
                        }
                        if (desc !== '') {
                            entry.desc = desc;
                        }
                        if (indikator.length > 0) {
                            entry.indikator = indikator;
                        }

                        items.push(entry);
                    });

                    if (items.length === 0) return;

                    // Auto-distribute equal bobot summing to 100% if weights are unset, incomplete, or don't sum to 100
                    var hasZeroWeight = items.some(function (it) { return !it.bobot || it.bobot <= 0; });
                    if (cfg.type === 'SCORE' && (sumWeight <= 0 || hasZeroWeight || Math.abs(sumWeight - 100.0) > 0.05)) {
                        var equalW = parseFloat((100.0 / items.length).toFixed(2));
                        var running = 0.0;
                        items.forEach(function (it, idx) {
                            if (idx === items.length - 1) {
                                it.bobot = parseFloat((100.0 - running).toFixed(2));
                            } else {
                                it.bobot = equalW;
                                running += equalW;
                            }
                        });
                    }

                    var secObj = {
                        id: container.data('sectionId') || null,
                        name: cfg.name,
                        type: cfg.type
                    };
                    if (cfg.scale) {
                        secObj.scale = cfg.scale;
                    }
                    secObj.items = items;
                    sections.push(secObj);
                });
            }

            if (currentTplType === 'OPERATOR') {
                var singleItems = [];
                $('#tbody_single_items tr').each(function () {
                    var statement = $.trim($(this).find('input[name="single_statement[]"]').val());
                    var itemId    = parseInt($(this).find('input[name="single_item_id[]"]').val(), 10) || null;
                    if (statement) {
                        singleItems.push({
                            id: itemId,
                            parameter: statement
                        });
                    }
                });

                if (singleItems.length > 0) {
                    sections.push({
                        id: $('#table_single_wrap').data('sectionId') || null,
                        name: 'PENILAIAN TAMBAHAN',
                        type: 'SINGLE_CHECKLIST',
                        items: singleItems
                    });
                }

                var weightedItems = [];
                $('#tbody_weighted_items tr').each(function () {
                    var statement = $.trim($(this).find('input[name="weighted_statement[]"]').val());
                    var itemId    = parseInt($(this).find('input[name="weighted_item_id[]"]').val(), 10) || null;
                    if (statement) {
                        weightedItems.push({
                            id: itemId,
                            aspek: statement,
                            bobot: 1
                        });
                    }
                });

                if (weightedItems.length > 0) {
                    sections.push({
                        id: $('#table_weighted_wrap').data('sectionId') || null,
                        name: 'PENILAIAN KINERJA',
                        type: 'WEIGHTED_CHECKLIST',
                        scale: [1, 3],
                        items: weightedItems
                    });
                }
            }

            var rawTemplateId = parseInt($('#md_appraisal_template_id').val(), 10) || null;

            return {
                id: rawTemplateId,
                template_code: $.trim($('#template_code').val() || ''),
                title: $.trim($('#title').val() || ''),
                description: $.trim($('#description').val() || ''),
                version: parseInt($('#version').val(), 10) || 1,
                isactive: $('#isactive').is(':checked') ? 'Y' : 'N',
                target_group: currentTplType === 'OPERATOR' ? 'OPERATOR' : 'PERMANENT',
                scoping: scoping,
                schema: {
                    sections: sections
                }
            };
        };

        /**
         * 2. Frontend Validator
         * Validates header fields, competency cards, indicators, and Operator 5-item rule.
         */
        window.tplValidate = function (data) {
            var fail = function (msg, $el) { return { ok: false, msg: msg, $el: $el || null }; };
            var form = $('#form_appraisal_template');

            if (!$.trim(data.template_code)) return fail('Kode template wajib diisi.', $('#template_code'));
            if (!$.trim(data.title))         return fail('Judul template wajib diisi.', $('#title'));

            if (!currentTplType) {
                return fail('Silakan pilih Tipe Template Penilaian (Staff atau Operator) terlebih dahulu.', $('#type_staff'));
            }

            var sections = (data.schema && Array.isArray(data.schema.sections)) ? data.schema.sections : [];
            if (sections.length === 0) {
                return fail('Template harus memiliki minimal satu butir kriteria atau aspek penilaian.');
            }

            var bad = null;
            form.find('.tpl-card').each(function () {
                var card = $(this);
                var $f;
                if (($f = card.find('input[name="competency[]"]')).length && !$.trim($f.val())) {
                    bad = fail('Nama kompetensi wajib diisi.', $f); return false;
                }
                if (filledActions(card).length === 0) {
                    bad = fail('Minimal satu indikator per kelompok.', card.find('.tpl-action-input').first()); return false;
                }
            });
            if (bad) return bad;

            if (currentTplType === 'OPERATOR') {
                var weightedRows = $('#tbody_weighted_items tr');
                if (weightedRows.length !== 5) {
                    return fail('Checklist Berbobot harus memiliki tepat 5 butir aspek penilaian. Saat ini: ' + weightedRows.length + ' butir.');
                }
            }

            $('#tbody_single_items tr').each(function () {
                var $inp = $(this).find('input[name="single_statement[]"]');
                if (!$.trim($inp.val())) {
                    bad = fail('Pernyataan kriteria checklist tunggal tidak boleh kosong.', $inp);
                    return false;
                }
            });
            if (bad) return bad;

            $('#tbody_weighted_items tr').each(function () {
                var $inp = $(this).find('input[name="weighted_statement[]"]');
                if (!$.trim($inp.val())) {
                    bad = fail('Aspek penilaian checklist berbobot tidak boleh kosong.', $inp);
                    return false;
                }
            });
            if (bad) return bad;

            return { ok: true };
        };

        /**
         * Toggle readonly state across all header, scoping, and builder controls.
         */
        window.tplSetReadonly = function (readonly) {
            var $f = $('#form_appraisal_template');
            $f.find('input, textarea, select').not('#version').prop('disabled', !!readonly);
            $f.find('.tpl-del, .tpl-add-row, .tpl-row-del, .btn-add-single, .btn-add-weighted, #btn_add_checklist_card, #btn_add_slider_card').toggle(!readonly);
            $f.find('[data-tpl="add-card"], [data-tpl="add-row"], [data-tpl="del-card"], [data-tpl="del-row"]').toggle(!readonly);
            $('.card-button .tpl-save-form').toggle(!readonly);
        };

        /**
         * Open inline form card matching Process.js Edit() UI transitions 1:1
         * (.card-main, .card-form, .card-button, div.filter_page, .card-header buttons, breadcrumbs).
         */
        window.tplOpenFormCard = function (titleText, readonly) {
            var $container = $('.container').first();
            var $mainPage  = $container.find('.main_page');
            var $card      = $mainPage.find('.card').first();

            $container.find('div.filter_page').css('display', 'none');
            $mainPage.find('.card-main').css('display', 'none');
            $card.find('.card-header').find('button').css('display', 'none');
            $mainPage.find('.card-form').css('display', 'block');
            $('.card-button').css('display', 'block');

            if (titleText) {
                $card.find('.card-title').first().html(titleText);
            }

            // Mirror Process.js breadcrumb update (and keep global `ul` synced for .close_form)
            var $bc = $container.find('.page-header ul.breadcrumbs');
            if ($bc.length) {
                $bc.find('li').each(function (idx) {
                    if (idx > 2) $(this).remove();
                });
                $bc.find('li.nav-item > a').attr('href', typeof CURRENT_URL !== 'undefined' ? CURRENT_URL : '#');
                $bc.append(
                    '<li class="separator"><i class="flaticon-right-arrow"></i></li>' +
                    '<li class="nav-item"><a class="text-primary font-weight-bold">' + (readonly ? 'Detail' : 'Update') + '</a></li>'
                );
                if (typeof ul !== 'undefined') {
                    ul = $bc;
                }
            }

            window.tplSetReadonly(!!readonly);
        };

        /**
         * Close inline form card matching Process.js .close_form UI transitions 1:1.
         */
        window.tplCloseFormCard = function () {
            var $container = $('.container').first();
            var $mainPage  = $container.find('.main_page');
            var $card      = $mainPage.find('.card').first();
            var oriTitle   = $.trim($container.find('.page-title').first().text());

            $mainPage.find('.card-form').css('display', 'none');
            $('.card-button').css('display', 'none');
            $mainPage.find('.card-main').css('display', 'block');
            $container.find('div.filter_page').css('display', 'block');
            $card.find('.card-header').find('button').show();

            if (oriTitle) {
                $card.find('.card-title').first().html(oriTitle);
            }

            var $bc = $container.find('.page-header ul.breadcrumbs');
            if ($bc.length) {
                $bc.find('li').each(function (idx) {
                    if (idx > 2) $(this).remove();
                });
            }

            $('html, body').animate({ scrollTop: $('.main-panel').offset().top }, 300);
        };

        /**
         * Clear validation error states & inline error labels.
         */
        function clearValidationErrors() {
            var $f = $('#form_appraisal_template');
            $f.find('.is-invalid').removeClass('is-invalid');
            $f.find('[id^="error_"]').text('');
        }

        /**
         * Reset seluruh isi builder form ke kondisi awal (kosong & default Tab 1)
         */
        window.tplResetForm = function () {
            var $f = $('#form_appraisal_template');
            clearValidationErrors();

            $f.find('#md_appraisal_template_id').val('');
            $f.find('#template_code').val('');
            $f.find('#title').val('');
            $f.find('#description').val('');
            $f.find('#isactive').prop('checked', true);
            $f.find('#version').val('1').prop('readonly', true);
            $('#btn_form_clone_version').hide();

            window.tplSetReadonly(false);
            window.tplSetTemplateType(null, false);
            window.renderTemplateItems([]);
            window.tplRenderScoping({});

            $('a#tab-slider[data-toggle="pill"]').tab('show');
            window.tplUpdateTargetSummary();
        };

        /**
         * 3. Direct Edit / View Loader (GET template-penilaian/show/{id})
         * Replaces Process.js Edit() + ajaxSuccess + setTimeout(30) hacks.
         */
        window.tplEdit = function (id, mode) {
            if (!id) return;
            var isViewOnly = (String(mode || '').toUpperCase() === 'VIEW');
            var $card = $('.main_page .card').first();
            $card.addClass('is-loading');

            $.ajax({
                url: ADMIN_URL + 'template-penilaian/show/' + id,
                type: 'GET',
                dataType: 'JSON',
                success: function (res) {
                    $card.removeClass('is-loading');
                    if (!res || !res.status || !res.data) {
                        var errMsg = (res && res.message) ? res.message : 'Gagal memuat detail template.';
                        if (typeof Swal !== 'undefined') {
                            Swal.fire('Error', errMsg, 'error');
                        } else {
                            alert(errMsg);
                        }
                        return;
                    }

                    var d = res.data;
                    window.tplResetForm();

                    var $f = $('#form_appraisal_template');
                    $f.find('#md_appraisal_template_id').val(d.id || '');
                    $f.find('#template_code').val(d.template_code || '');
                    $f.find('#title').val(d.title || '');
                    $f.find('#description').val(d.description || '');
                    $f.find('#version').val(d.version || 1).prop('readonly', true);
                    $f.find('#isactive').prop('checked', d.isactive === 'Y');

                    var sections = (d.schema && Array.isArray(d.schema.sections)) ? d.schema.sections : [];
                    window.renderTemplateItems(sections);
                    window.tplRenderScoping(d.scoping || {});

                    var isDraft     = (d.status === 'DRAFT' || d.status === 'DR');
                    var isPublished = (d.status === 'PUBLISHED' || d.status === 'CO');
                    $('#btn_form_clone_version').toggle(isPublished);

                    var locked = isViewOnly || !!d.in_use || (!isDraft && !isPublished);
                    window.tplOpenFormCard(d.title || '', locked);
                },
                error: function (xhr, err, msg) {
                    $card.removeClass('is-loading');
                    if (typeof Swal !== 'undefined') {
                        Swal.fire('Error', 'Gagal memuat detail template (' + msg + ').', 'error');
                    }
                }
            });
        };

        /**
         * 4. Direct JSON Save Handler (POST template-penilaian/create)
         * Replaces Process.js FormData + .line masking + ajaxPrefilter hijacking.
         */
        window.tplSave = function () {
            var $f = $('#form_appraisal_template');
            if (!$f.length || !$f.is(':visible')) return;

            clearValidationErrors();

            var data = window.tplCollectData();
            if (!data) return;

            var result = window.tplValidate(data);
            if (!result.ok) {
                var $card = result.$el ? result.$el.closest('.tpl-card') : $();
                var $pane = result.$el ? result.$el.closest('.tab-pane') : ($card.closest('.tab-pane'));
                if ($pane.length && !$pane.hasClass('active')) {
                    $('a[data-toggle="pill"][href="#' + $pane.attr('id') + '"]').tab('show');
                }
                if ($card.length && window.tplToggleCard) window.tplToggleCard($card, true);
                if (result.$el && result.$el.length) {
                    result.$el.addClass('is-invalid').one('input', function () { $(this).removeClass('is-invalid'); }).focus();
                }
                if (typeof Toast !== 'undefined') {
                    Toast.fire({ type: 'warning', title: result.msg });
                } else if (typeof Swal !== 'undefined') {
                    Swal.fire({ type: 'warning', title: result.msg });
                }
                return;
            }

            var $btn = $('.card-button .tpl-save-form');
            var origHtml = $btn.html();
            $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-2" role="status" aria-hidden="true"></span>Menyimpan...');

            $.ajax({
                url: ADMIN_URL + 'template-penilaian/create',
                type: 'POST',
                contentType: 'application/json; charset=utf-8',
                data: JSON.stringify(data),
                dataType: 'JSON',
                success: function (res) {
                    $btn.prop('disabled', false).html(origHtml);

                    if (res && res.status) {
                        if (typeof Toast !== 'undefined') {
                            Toast.fire({ type: 'success', title: res.message || 'Template berhasil disimpan.' });
                        }
                        window.tplResetForm();
                        window.tplCloseFormCard();
                        if (typeof reloadTable === 'function') {
                            reloadTable();
                        }
                    } else {
                        if (res && res.errors && typeof res.errors === 'object') {
                            Object.keys(res.errors).forEach(function (field) {
                                $('#error_' + field).text(res.errors[field]);
                                $('#' + field).addClass('is-invalid');
                            });
                        }
                        var errMsg = (res && res.message) ? res.message : 'Gagal menyimpan template penilaian.';
                        if (typeof Toast !== 'undefined') {
                            Toast.fire({ type: 'error', title: errMsg });
                        } else if (typeof Swal !== 'undefined') {
                            Swal.fire('Gagal Menyimpan', errMsg, 'error');
                        }
                    }
                },
                error: function (xhr, err, msg) {
                    $btn.prop('disabled', false).html(origHtml);
                    var errMsg = (xhr && xhr.responseJSON && xhr.responseJSON.message)
                        ? xhr.responseJSON.message
                        : ('Terjadi kesalahan sistem (' + msg + ').');
                    if (typeof Swal !== 'undefined') {
                        Swal.fire('Error', errMsg, 'error');
                    }
                }
            });
        };

        /**
         * 5. Live Target Summary Indicator
         */
        window.tplUpdateTargetSummary = function () {
            var rawLevels     = $('#md_levelling_id').val() || [];
            var rawPositions  = $('#md_position_id').val() || [];
            var rawDivisions  = $('#md_division_id').val() || [];
            var rawBranches   = $('#md_branch_id').val() || [];

            var lvlCount = (Array.isArray(rawLevels) ? rawLevels : [rawLevels]).filter(Boolean).length;
            var posCount = (Array.isArray(rawPositions) ? rawPositions : [rawPositions]).filter(Boolean).length;
            var divCount = (Array.isArray(rawDivisions) ? rawDivisions : [rawDivisions]).filter(Boolean).length;
            var brCount  = (Array.isArray(rawBranches) ? rawBranches : [rawBranches]).filter(Boolean).length;

            var parts = [];
            if (lvlCount) parts.push(lvlCount + ' Level');
            if (posCount) parts.push(posCount + ' Jabatan');
            if (divCount) parts.push(divCount + ' Divisi');
            if (brCount)  parts.push(brCount + ' Cabang');

            if (parts.length === 0) {
                $('#lbl_target_summary').text('Semua Karyawan (Global)');
            } else {
                $('#lbl_target_summary').text(parts.join(' \u00B7 '));
            }
        };

        // Detach Process.js direct .click() handler on the shared Save button (.card-button .save_form)
        function detachProcessSaveButton() {
            $('.card-button .save_form')
                .off('click')
                .removeClass('save_form')
                .addClass('tpl-save-form');
        }
        detachProcessSaveButton();
        $(detachProcessSaveButton);

        if (!window.__tplEventsBound) {
            window.__tplEventsBound = true;

            $(document).on('click', '.tpl-save-form', function (e) {
                e.preventDefault();
                window.tplSave();
            });

            $(document).on('click', '.new_form', function () {
                detachProcessSaveButton();
                window.tplResetForm();
            });

            $(document).on('click', '.close_form, .x_form', function () {
                var $f = $('#form_appraisal_template');
                if (!$f.length) return;
                setTimeout(function () {
                    window.tplResetForm();
                }, 50);
            });

            $(document).off('click', '[data-tpl="toggle"]').on('click', '[data-tpl="toggle"]', function () {
                window.tplToggleCard($(this).closest('.tpl-card'));
            });

            $(document).off('click', '[data-tpl="del-card"]').on('click', '[data-tpl="del-card"]', function () {
                window.tplRemoveCard(this);
            });

            $(document).off('click', '[data-tpl="del-row"]').on('click', '[data-tpl="del-row"]', function () {
                window.tplRemoveActionRow(this);
            });

            $(document).off('click', '[data-tpl="add-row"]').on('click', '[data-tpl="add-row"]', function () {
                var $list = $(this).closest('.tpl-card').find('.tpl-action-list');
                window.tplAppendActionRow($list, '');
                $list.find('.tpl-action-input').last().focus();
            });

            $(document).off('keydown', '.tpl-action-input').on('keydown', '.tpl-action-input', function (e) {
                if (e.key !== 'Enter') return;
                e.preventDefault();
                if ($.trim($(this).val()) === '') return;
                var $list = $(this).closest('.tpl-action-list');
                window.tplAppendActionRow($list, '');
                $list.find('.tpl-action-input').last().focus();
            });

            $(document)
                .off('input change', '.tpl-card input[name="competency[]"], .tpl-card input[name="weight[]"], .tpl-action-input')
                .on('input change', '.tpl-card input[name="competency[]"], .tpl-card input[name="weight[]"], .tpl-action-input', function () {
                    window.tplSyncActions($(this).closest('.tpl-card'));
                    window.tplRefresh();
                });

            $(document).on('change', '#md_position_id, #md_levelling_id, #md_division_id, #md_branch_id', window.tplUpdateTargetSummary);

            // Handler for "Buat Versi Baru" button inside form toolbar
            $(document).on('click', '#btn_form_clone_version', function (e) {
                e.preventDefault();
                var curId = $('#md_appraisal_template_id').val();
                if (curId && window.tplClone) {
                    window.tplClone(curId);
                }
            });
        }

        window.tplUpdateTargetSummary();
        window.tplSetTemplateType(null, false);
        window.tplRefresh();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootAppraisalTemplateForm);
    } else {
        bootAppraisalTemplateForm();
    }
})();
</script>
