<?php
    $cycleTitle = is_object($cycle) ? ($cycle->title ?? '-') : ($cycle['title'] ?? '-');
    $startDate  = is_object($cycle) ? ($cycle->start_date ?? null) : ($cycle['start_date'] ?? null);
    $endDate    = is_object($cycle) ? ($cycle->end_date ?? null) : ($cycle['end_date'] ?? null);

    $periodeText = '-';
    if (!empty($startDate) && !empty($endDate)) {
        $periodeText = date('d M Y', strtotime($startDate)) . ' s/d ' . date('d M Y', strtotime($endDate));
    } elseif (!empty($cycleTitle)) {
        $periodeText = $cycleTitle;
    }

    $empName     = esc(mb_strtoupper($employee['name'] ?? '-', 'UTF-8'));
    $empNik      = esc($employee['nik'] ?? '-');
    $statusCode  = $appraisal->status ?? \App\Models\M_Appraisal::STATUS_PENILAIAN;
    $statusLabel = \App\Models\M_Appraisal::getStatusLabel($statusCode);

    $isReviewed = !empty($is_reviewer_reviewed);

    // Totals for Rekap
    $totBobot    = 0.0;
    $totEvalSkor = 0.0;
    $totEvalNilai = 0.0;
    $totGmSkor   = 0.0;
    $totGmNilai  = 0.0;

    foreach ($weighted_items ?? [] as $w) {
        $b = (float) ($w['bobot'] ?? 1.0);
        $es = (float) ($w['eval_score'] ?? 0.0);
        $en = (float) ($w['eval_nilai'] ?? ($b * $es));
        $totBobot += $b;
        $totEvalSkor += $es;
        $totEvalNilai += $en;

        if ($isReviewed && isset($w['reviewer_score']) && $w['reviewer_score'] !== null) {
            $gs = (float) $w['reviewer_score'];
            $gn = (float) ($w['reviewer_nilai'] ?? ($b * $gs));
            $totGmSkor += $gs;
            $totGmNilai += $gn;
        }
    }
?>

<div class="ap-wrap" style="max-width: 100%;">

    <!-- MODAL TOP BAR -->
    <div class="modal-header d-flex justify-content-between align-items-center" style="border-bottom: 2px solid #94a3b8; padding: 14px 20px; background: #e2eaf4;">
        <h5 class="modal-title font-weight-bold d-flex align-items-center mb-0" style="font-size: 16px; color: #0f172a; text-transform: uppercase; letter-spacing: 0.3px;">
            <i class="far fa-file-alt text-primary mr-2" aria-hidden="true"></i>Riwayat &amp; Komparasi Skor Penilaian (Operator / Pelaksana)
        </h5>
        <button type="button" class="btn btn-sm btn-close-preview" data-dismiss="modal" aria-label="Tutup">
            <i class="fas fa-times mr-1"></i> Tutup
        </button>
    </div>

    <!-- MODAL BODY -->
    <div class="modal-body p-3 p-md-4 ap-modal-uniform-body">

        <!-- 1. INFORMASI KARYAWAN & SIKLUS EVALUASI -->
        <div class="ap-card mb-4">
            <div class="ap-card-head d-flex justify-content-between align-items-center">
                <div class="ap-card-title-group d-flex align-items-center">
                    <h5 class="ap-card-title d-inline-block mb-0 mr-2">I. Informasi Karyawan &amp; Siklus Evaluasi PA</h5>
                    <span class="ap-mode is-reviewer">STATUS: <?= esc(mb_strtoupper($statusLabel, 'UTF-8')) ?></span>
                </div>
            </div>
            <div class="ap-card-body">
                <div class="ap-info-grid">
                    <div class="ap-info-item">
                        <div class="ap-info-label">NIK / Nama</div>
                        <div class="ap-info-value highlight"><?= $empNik ?> &middot; <?= mb_strtoupper($empName, 'UTF-8') ?></div>
                    </div>
                    <div class="ap-info-item">
                        <div class="ap-info-label">Siklus Penilaian</div>
                        <div class="ap-info-value"><?= esc($cycleTitle) ?></div>
                    </div>
                    <div class="ap-info-item">
                        <div class="ap-info-label">Divisi / Posisi</div>
                        <div class="ap-info-value"><?= esc($employee['division_name'] ?? '-') ?> / <?= esc($employee['position_name'] ?? '-') ?></div>
                    </div>
                    <div class="ap-info-item">
                        <div class="ap-info-label">Periode Evaluasi</div>
                        <div class="ap-info-value"><?= esc($periodeText) ?></div>
                    </div>
                    <div class="ap-info-item">
                        <div class="ap-info-label">Cabang</div>
                        <div class="ap-info-value"><?= esc($employee['branch_name'] ?? '-') ?></div>
                    </div>
                    <div class="ap-info-item">
                        <div class="ap-info-label">Penilai</div>
                        <div class="ap-info-value"><?= esc(mb_strtoupper($evaluator['name'] ?? '-', 'UTF-8')) ?></div>
                    </div>
                    <div class="ap-info-item">
                        <div class="ap-info-label">Status Penilaian</div>
                        <div class="ap-info-value">
                            <span class="badge badge-light border text-dark font-weight-bold"><?= $statusText ?></span>
                        </div>
                    </div>
                    <div class="ap-info-item">
                        <div class="ap-info-label">Peninjau</div>
                        <div class="ap-info-value"><?= esc(mb_strtoupper($reviewer['name'] ?? '-', 'UTF-8')) ?></div>
                    </div>

                </div>
            </div>
        </div>

        <!-- 2. KOMPARASI REKAP PENILAIAN KINERJA (WITHOUT STATUS COLUMN) -->
        <div class="ap-card mb-4">
            <div class="ap-card-head d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center" style="gap: 12px;">
                    <h5 class="ap-card-title mb-0">II. Penilaian Kinerja</h5>
                    <span class="ap-category-badge">Sangat Baik / Baik / Kurang</span>
                </div>
            </div>

            <?= view('Views/masterdata/appraisal-reusable/_score_tier_legend', [
                'legend_is_operator' => true,
                'legend_show_zero'   => true,
            ]) ?>

            <div class="table-responsive">
                <table class="ap-table mb-0">
                    <thead>
                        <tr>
                            <th rowspan="2" style="width: 50px; text-align: center; vertical-align: middle;">No</th>
                            <th rowspan="2" style="width: 35%; vertical-align: middle;">Aspek Penilaian</th>
                            <th rowspan="2" style="width: 10%; text-align: center; vertical-align: middle;">Bobot</th>
                            <th colspan="2" style="text-align: center; background: #f1f5f9; border-left: 1px solid #cbd5e1;">PENILAI</th>
                            <th colspan="2" style="text-align: center; background: #f1f5f9; border-left: 1px solid #cbd5e1;">REVIEWER</th>
                        </tr>
                        <tr>
                            <th style="width: 12.5%; text-align: center; background: #f1f5f9; border-left: 1px solid #cbd5e1;">Skor</th>
                            <th style="width: 12.5%; text-align: center; background: #f1f5f9;">Nilai</th>
                            <th style="width: 12.5%; text-align: center; background: #f1f5f9; border-left: 1px solid #cbd5e1;">Skor</th>
                            <th style="width: 12.5%; text-align: center; background: #f1f5f9;">Nilai</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($weighted_items)): ?>
                            <?php foreach ($weighted_items as $idx => $row): ?>
                                <?php
                                    $b  = (float) ($row['bobot'] ?? 1.0);
                                    $es = isset($row['eval_score']) && $row['eval_score'] !== null ? (float) $row['eval_score'] : null;
                                    $en = isset($row['eval_nilai']) && $row['eval_nilai'] !== null ? (float) $row['eval_nilai'] : ($es !== null ? ($b * $es) : null);

                                    $gs = isset($row['reviewer_score']) && $row['reviewer_score'] !== null ? (float) $row['reviewer_score'] : null;
                                    $gn = isset($row['reviewer_nilai']) && $row['reviewer_nilai'] !== null ? (float) $row['reviewer_nilai'] : ($gs !== null ? ($b * $gs) : null);
                                ?>
                                <tr>
                                    <td class="text-center align-middle font-weight-bold" style="background: var(--ap-surface);">
                                        <?= $idx + 1 ?>
                                    </td>
                                    <td class="align-middle font-weight-600 text-dark">
                                        <?= esc($row['title'] ?? ('Aspek ' . ($idx + 1))) ?>
                                    </td>
                                    <td class="text-center align-middle font-weight-bold text-dark">
                                        <?= round($b) == $b ? (int)$b : number_format($b, 1) ?>
                                    </td>

                                    <!-- PENILAI -->
                                    <td class="text-center align-middle font-weight-bold" style="background: #f8fafc; border-left: 1px solid var(--ap-line-soft);">
                                        <?php if ($es !== null): ?>
                                            <span class="score-dot score-solid--<?= esc(appraisal_operator_item_tier($es)) ?>" aria-hidden="true"></span><?= round($es) == $es ? (int)$es : number_format($es, 1) ?>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center align-middle font-weight-bold" style="background: #f8fafc;">
                                        <?= $en !== null ? (round($en) == $en ? (int)$en : number_format($en, 1)) : '-' ?>
                                    </td>

                                    <!-- REVIEWER -->
                                    <td class="text-center align-middle font-weight-bold" style="background: #fdfefe; border-left: 1px solid var(--ap-line-soft);">
                                        <?php if ($isReviewed && $gs !== null): ?>
                                            <span class="score-dot score-solid--<?= esc(appraisal_operator_item_tier($gs)) ?>" aria-hidden="true"></span><?= round($gs) == $gs ? (int)$gs : number_format($gs, 1) ?>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center align-middle font-weight-bold" style="background: #fdfefe;">
                                        <?php if ($isReviewed && $gn !== null): ?>
                                            <?= round($gn) == $gn ? (int)$gn : number_format($gn, 1) ?>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                            <!-- TOTAL ROW -->
                            <tr style="background: #f1f5f9; font-weight: 700; border-top: 2px solid #cbd5e1;">
                                <td colspan="2" class="text-center align-middle text-uppercase" style="letter-spacing: 0.05em; font-size: 13px;">
                                    TOTAL
                                </td>
                                <td class="text-center align-middle">
                                    <?= round($totBobot) == $totBobot ? (int)$totBobot : number_format($totBobot, 1) ?>
                                </td>
                                <td class="text-center align-middle" style="border-left: 1px solid #cbd5e1;">
                                    <?= round($totEvalSkor) == $totEvalSkor ? (int)$totEvalSkor : number_format($totEvalSkor, 1) ?>
                                </td>
                                <td class="text-center align-middle <?= esc(appraisal_rating_meta($totEvalNilai > 0 ? (float) $totEvalNilai : null, true)['text_class']) ?>">
                                    <?= round($totEvalNilai) == $totEvalNilai ? (int)$totEvalNilai : number_format($totEvalNilai, 1) ?>
                                </td>
                                <td class="text-center align-middle" style="border-left: 1px solid #cbd5e1;">
                                    <?= $isReviewed ? (round($totGmSkor) == $totGmSkor ? (int)$totGmSkor : number_format($totGmSkor, 1)) : '-' ?>
                                </td>
                                <td class="text-center align-middle <?= esc(appraisal_rating_meta($isReviewed && $totGmNilai > 0 ? (float) $totGmNilai : null, true)['text_class']) ?>">
                                    <?= $isReviewed ? (round($totGmNilai) == $totGmNilai ? (int)$totGmNilai : number_format($totGmNilai, 1)) : '-' ?>
                                </td>
                            </tr>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">
                                    Tidak ada data aspek penilaian.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 3. KOMPARASI KRITERIA TAMBAHAN -->
        <div class="ap-card mb-4">
            <div class="ap-card-head d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center" style="gap: 12px;">
                    <h5 class="ap-card-title mb-0">III. Penilaian Tambahan</h5>
                    <span class="ap-category-badge">Ya / Tidak</span>
                </div>
            </div>

            <div class="table-responsive">
                <table class="ap-table mb-0">
                    <thead>
                        <tr>
                            <th style="width: 50px; text-align: center;">No</th>
                            <th style="width: 65%;">Kriteria</th>
                            <th style="width: 15%; text-align: center; background: #f1f5f9;">Penilai</th>
                            <th style="width: 15%; text-align: center; background: #f1f5f9;">Peninjau</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($single_items)): ?>
                            <?php foreach ($single_items as $idx => $row): ?>
                                <?php
                                    $isOtherRow      = !empty($row['is_other']);
                                    $evalChecked     = !empty($row['eval_checked']);
                                    $reviewerChecked = !empty($row['reviewer_checked']);
                                    $evalOther       = $row['eval_other_text'] ?? '';
                                    $reviewerOther   = $row['reviewer_other_text'] ?? '';
                                ?>
                                <tr>
                                    <td class="text-center align-middle font-weight-bold" style="background: var(--ap-surface);">
                                        <?= $idx + 1 ?>
                                    </td>
                                    <td class="align-middle">
                                        <?php if ($isOtherRow): ?>
                                            <div>
                                                <span class="font-weight-600 text-dark">Lainnya :</span>
                                                <?php if (!empty($evalOther) || !empty($reviewerOther)): ?>
                                                    <div class="small mt-1 text-muted">
                                                        <?php if (!empty($evalOther)): ?>
                                                            <div><span class="font-weight-bold">Penilai:</span> <?= esc($evalOther) ?></div>
                                                        <?php endif; ?>
                                                        <?php if ($isReviewed && !empty($reviewerOther) && $reviewerOther !== $evalOther): ?>
                                                            <div><span class="font-weight-bold">Reviewer:</span> <?= esc($reviewerOther) ?></div>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-muted font-italic">-</span>
                                                <?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="font-weight-600 text-dark"><?= esc($row['title'] ?? ('Kriteria ' . ($idx + 1))) ?></span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Penilai Checked -->
                                    <td class="text-center align-middle py-3" style="background: #f8fafc; border-left: 1px solid var(--ap-line-soft);">
                                        <span class="operator-comparison-chip <?= $evalChecked ? 'is-checked' : 'is-empty' ?>">
                                            <?= $evalChecked ? 'v' : '-' ?>
                                        </span>
                                    </td>

                                    <!-- Reviewer Checked -->
                                    <td class="text-center align-middle py-3" style="background: #fdfefe; border-left: 1px solid var(--ap-line-soft);">
                                        <?php if ($isReviewed): ?>
                                            <span class="operator-comparison-chip <?= $reviewerChecked ? 'is-checked-reviewer' : 'is-empty' ?>">
                                                <?= $reviewerChecked ? 'v' : '-' ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">
                                    Tidak ada data kriteria tambahan.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 4. CATATAN & FEEDBACK -->
        <div class="ap-card mb-2">
            <div class="ap-card-head">
                <h5 class="ap-card-title">IV. Catatan</h5>
            </div>
            <div class="ap-card-body p-0">
                <div class="ap-feedback-section">
                    <div class="ap-feedback-card">
                        <div class="ap-feedback-item">
                            <div class="ap-feedback-q">
                                1. Apakah kompetensi yang paling menonjol dan sudah baik dari karyawan yang bersangkutan?
                            </div>
                            <div class="ap-feedback-block"><?= !empty($evaluator_comment) ? esc(trim($evaluator_comment)) : '<span class="text-muted font-italic">(Tidak ada catatan)</span>' ?></div>
                        </div>

                        <div class="ap-feedback-item">
                            <div class="ap-feedback-q">
                                2. Apakah kompetensi yang masih perlu ditingkatkan dari karyawan yang bersangkutan?
                            </div>
                            <div class="ap-feedback-block"><?= !empty($development_plan) ? esc(trim($development_plan)) : '<span class="text-muted font-italic">(Tidak ada catatan)</span>' ?></div>
                        </div>

                        <div class="ap-feedback-item">
                            <div class="ap-feedback-q">
                                3. Catatan untuk Diteruskan
                            </div>
                            <div class="ap-feedback-block"><?= !empty($pass_to) ? esc(trim($pass_to)) : '<span class="text-muted font-italic">(Tidak ada catatan)</span>' ?></div>
                        </div>
                    </div>

                    <?php if (!empty($appraisal->employee_comment)): ?>
                    <div class="ap-feedback-card">
                        <div class="ap-feedback-header">
                            <i class="fas fa-signature text-success mr-1"></i>
                            <span>Tanggapan / Catatan Konfirmasi Karyawan (<?= mb_strtoupper($empName, 'UTF-8') ?>)</span>
                        </div>
                        <div class="ap-feedback-item">
                            <div class="ap-feedback-block"><?= esc(trim($appraisal->employee_comment)) ?></div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>

    <!-- MODAL FOOTER -->
    <!-- <div class="modal-footer d-flex justify-content-end" style="border-top: 2px solid #94a3b8; padding: 12px 24px; background: #e2eaf4;">
        <button type="button" class="btn btn-sm btn-close-preview" data-dismiss="modal">
            <i class="fas fa-times mr-1"></i> Tutup (Esc)
        </button>
    </div> -->
</div>

<style>
.operator-comparison-chip {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 28px;
    height: 28px;
    border-radius: 4px;
    font-weight: 800;
    font-size: 14px;
}
.operator-comparison-chip.is-checked {
    background: #f1f5f9;
    border: 2px solid #3b82f6;
    color: #1e40af;
}
.operator-comparison-chip.is-checked-reviewer {
    background: #f1f5f9;
    border: 2px solid #22c55e;
    color: #166534;
}
.operator-comparison-chip.is-empty {
    color: #94a3b8;
}
</style>
