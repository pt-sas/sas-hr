<div class="row filter_page<?= empty($show_filter) ? ' d-none' : '' ?>">
    <div class="col-md-12">
        <div class="card">
            <div class="card-body card-filter">
                <form class="form-horizontal" id="filter_task_list">
                    <input type="hidden" name="role_tab" id="filter_role_tab" value="<?= esc($default_tab ?? 'EVALUATOR') ?>">
                    <div class="row align-items-center">
                        <!-- Filter Posisi -->
                        <div class="col-md">
                            <div class="form-group mb-md-0">
                                <div class="select2-input select2-primary">
                                    <select class="form-control multiple-select-branch access" name="md_branch_id"></select>
                                </div>
                            </div>
                        </div>
                        <div class="col-md">
                            <div class="form-group mb-md-0">
                                <div class="select2-input select2-primary">
                                    <select class="form-control multiple-select-division access" name="md_division_id"></select>
                                </div>
                            </div>
                        </div>
                        <div class="col-md">
                            <div class="form-group mb-md-0">
                                <div class="select2-input select2-primary">
                                    <select class="form-control multiple-select-levelling" name="md_levelling_id"></select>
                                </div>
                            </div>
                        </div>
                        <div class="col-md">
                            <div class="form-group mb-md-0">
                                <div class="select2-input select2-primary">
                                    <select class="form-control multiple-select-position" name="md_position_id"></select>
                                </div>
                            </div>
                        </div>
                        <!-- Filter Status -->
                        <div class="col-md" id="filter_status_col">
                            <div class="form-group mb-md-0">
                                <div class="select2-input select2-primary">
                                    <select class="form-control select2" id="filter_status" name="status" data-placeholder="Pilih opsi status">
                                        <option value="">Semua Status</option>
                                        <?php foreach (($status_labels ?? \App\Models\M_Appraisal::getStatusLabels()) as $statusCode => $statusName) : ?>
                                            <option value="<?= esc($statusCode) ?>"><?= esc($statusName) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <!-- Filter Button -->
                        <div class="col-md-auto">
                            <div class="form-group mb-md-0">
                                <button type="button" class="btn btn-primary btn-sm btn-round btn_filter" title="Filter">
                                    <i class="fas fa-search fa-fw"></i> Filter
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>