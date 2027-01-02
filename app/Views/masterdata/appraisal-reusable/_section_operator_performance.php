<?php
    helper('appraisal_view');

    $displayMode = $display_mode ?? 'edit';
    $userMode    = $user_mode ?? '';

    if ($displayMode === 'compare') {
        $isReviewed    = ! empty($is_reviewer_reviewed);
        $isHr          = ! empty($is_hr_intervened);
        $weightedItems = $weighted_items ?? [];
        $totBobot      = 0.0;
        $totEvalSkor   = 0.0;
        $totEvalNilai  = 0.0;
        $totGmSkor     = 0.0;
        $totGmNilai    = 0.0;
        $totHrSkor     = 0.0;
        $totHrNilai    = 0.0;

        foreach ($weightedItems as $w) {
            $b  = (float) ($w['bobot'] ?? 1.0);
            $es = (float) ($w['eval_score'] ?? 0.0);
            $en = (float) ($w['eval_nilai'] ?? ($b * $es));
            $totBobot     += $b;
            $totEvalSkor  += $es;
            $totEvalNilai += $en;

            if ($isReviewed && isset($w['reviewer_score']) && $w['reviewer_score'] !== null) {
                $gs = (float) $w['reviewer_score'];
                $gn = (float) ($w['reviewer_nilai'] ?? ($b * $gs));
                $totGmSkor  += $gs;
                $totGmNilai += $gn;
            }

            if ($isHr && isset($w['hr_score']) && $w['hr_score'] !== null) {
                $hs = (float) $w['hr_score'];
                $hn = (float) ($w['hr_nilai'] ?? ($b * $hs));
                $totHrSkor  += $hs;
                $totHrNilai += $hn;
            }
        }

        $evalOpRating     = appraisal_rating_meta($totEvalNilai > 0 ? $totEvalNilai : null, true);
        $reviewerOpRating = appraisal_rating_meta(($isReviewed && $totGmNilai > 0) ? $totGmNilai : null, true);
        $hrOpRating       = appraisal_rating_meta(($isHr && $totHrNilai > 0) ? $totHrNilai : null, true);
        $opDelta          = ($isReviewed && $totGmNilai > 0) ? round($totGmNilai - $totEvalNilai, 1) : null;
        $opHrBase         = ($isReviewed && $totGmNilai > 0) ? $totGmNilai : $totEvalNilai;
        $opHrDelta        = ($isHr && $totHrNilai > 0) ? round($totHrNilai - $opHrBase, 1) : null;
    } else {
        $sections      = $template_snapshot['sections'] ?? [];
        $weightedItems = [];
        foreach ($sections as $sec) {
            if (strtoupper((string) ($sec['type'] ?? '')) === 'WEIGHTED_CHECKLIST') {
                foreach ($sec['items'] ?? [] as $it) {
                    $weightedItems[] = $it;
                }
            }
        }

        $canEditScores       = ($displayMode === 'edit') && (in_array($userMode, ['EVALUATOR', 'REVIEWER', 'HR'], true) || ! empty($is_preview));
        $opSummary           = appraisal_extract_complete_summary($template_snapshot ?? [], $responses_by_item_id ?? [], true);
        $hasInitialScore     = ((float) ($opSummary['totNilai'] ?? 0)) > 0;
        $initialOverallScore = $hasInitialScore ? (float) $opSummary['totNilai'] : null;
        $initialDisplayScore = $hasInitialScore ? ($opSummary['displaySkorAkhir'] ?? '0') : '—';
        $initialRating       = appraisal_rating_meta($initialOverallScore, true);

        if ($displayMode === 'readonly') {
            $totBobot = 0.0;
            $totSkor  = 0.0;
            $totNilai = 0.0;
        }
    }
?>

<div class="ap-card mb-4">
    <div class="ap-card-head d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center" style="gap: 12px;">
            <h5 class="ap-card-title mb-0">II. Penilaian Kinerja</h5>
            <span class="ap-category-badge">Sangat Baik / Baik / Kurang</span>
        </div>
        <?php if ($displayMode === 'edit'): ?>
            <span class="text-danger font-weight-bold" style="font-size: 13px;">*Beri tanda centang pada kolom yang ingin diisi</span>
        <?php endif; ?>
    </div>

    <?php if ($displayMode === 'compare'): ?>
        <div class="ap-score-bar" role="status" aria-live="polite">
            <div class="d-flex align-items-center flex-wrap" style="gap: 16px; font-size: 13.5px;">
                <span class="ap-score-label font-weight-bold">Skor Akhir:</span>
                <div class="d-inline-flex align-items-center" style="gap: 8px;">
                    <span class="text-muted font-weight-bold">Penilai =</span>
                    <span class="ap-score-num <?= esc($evalOpRating['class']) ?>"><?= $totEvalNilai > 0 ? (round($totEvalNilai) == $totEvalNilai ? (int) $totEvalNilai : number_format($totEvalNilai, 1)) : '—' ?></span>
                    <span class="ap-rating <?= esc($evalOpRating['class']) ?>"><?= esc($evalOpRating['label']) ?></span>
                </div>
                <span class="text-muted font-weight-bold">|</span>
                <div class="d-inline-flex align-items-center" style="gap: 8px;">
                    <span class="text-muted font-weight-bold">Peninjau =</span>
                    <?php if ($isReviewed && $totGmNilai > 0): ?>
                        <span class="ap-score-num <?= esc($reviewerOpRating['class']) ?>">
                            <?= round($totGmNilai) == $totGmNilai ? (int) $totGmNilai : number_format($totGmNilai, 1) ?>
                        </span>
                        <span class="ap-rating <?= esc($reviewerOpRating['class']) ?>"><?= esc($reviewerOpRating['label']) ?></span>
                        <?php if ($opDelta !== null && $opDelta != 0.0): ?>
                            <span class="ap-delta <?= $opDelta > 0 ? 'is-up' : 'is-down' ?>" style="min-width: auto;">
                                <?= ($opDelta > 0 ? '&uarr;' : '&darr;') . (round(abs($opDelta)) == abs($opDelta) ? (int) abs($opDelta) : number_format(abs($opDelta), 1)) ?>
                            </span>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="ap-score-num score-pill--zero">-</span>
                        <span class="text-muted small">Menunggu Peninjau</span>
                    <?php endif; ?>
                </div>
                <?php if ($isHr && $totHrNilai > 0): ?>
                    <span class="text-muted font-weight-bold">|</span>
                    <div class="d-inline-flex align-items-center" style="gap: 8px;">
                        <span class="text-muted font-weight-bold">HR =</span>
                        <span class="ap-score-num <?= esc($hrOpRating['class']) ?>">
                            <?= round($totHrNilai) == $totHrNilai ? (int) $totHrNilai : number_format($totHrNilai, 1) ?>
                        </span>
                        <span class="ap-rating <?= esc($hrOpRating['class']) ?>"><?= esc($hrOpRating['label']) ?></span>
                        <?php if ($opHrDelta !== null && $opHrDelta != 0.0): ?>
                            <span class="ap-delta <?= $opHrDelta > 0 ? 'is-up' : 'is-down' ?>" style="min-width: auto;">
                                <?= ($opHrDelta > 0 ? '&uarr;' : '&darr;') . (round(abs($opHrDelta)) == abs($opHrDelta) ? (int) abs($opHrDelta) : number_format(abs($opHrDelta), 1)) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php elseif ($displayMode === 'edit' || $displayMode === 'readonly'): ?>
        <div class="ap-score-bar" role="status" aria-live="polite">
            <span class="ap-score-label"><?= $displayMode === 'readonly' ? 'Skor Akhir' : 'Skor Akhir (Pratinjau)' ?></span>
            <span class="ap-score-group">
                <span class="ap-score-num <?= esc($initialRating['class']) ?>"<?= $displayMode === 'edit' ? ' id="badge_total_overall_score"' : '' ?>><?= esc($initialDisplayScore) ?></span>
                <span class="ap-rating <?= esc($initialRating['class']) ?>"<?= $displayMode === 'edit' ? ' id="badge_overall_rating"' : '' ?>><?= esc($initialRating['label']) ?></span>
            </span>
        </div>
    <?php endif; ?>

    <?php if (in_array($displayMode, ['edit', 'readonly'], true)): ?>
        <div class="ap-guide">
            <p class="ap-guide-title">Ringkasan Kategori Penilaian Operator (1–3)</p>
            <ul class="ap-guide-list">
                <li><strong>Nilai 1 (Kurang):</strong> Memerlukan perbaikan signifikan untuk memenuhi standar kinerja yang ditetapkan.</li>
                <li><strong>Nilai 2 (Baik):</strong> Secara konsisten memenuhi standar kinerja yang ditetapkan secara memadai.</li>
                <li><strong>Nilai 3 (Sangat Baik):</strong> Sering melampaui standar kinerja yang ditetapkan.</li>
            </ul>
        </div>
    <?php endif; ?>

    <?= view('Views/masterdata/appraisal-reusable/_score_tier_legend', [
        'legend_is_operator' => true,
        'legend_show_zero'   => true,
    ]) ?>

    <div class="table-responsive<?= $displayMode !== 'compare' ? ' ap-table-wrapper' : '' ?>">
        <?php if ($displayMode === 'compare'): ?>
            <table class="ap-table mb-0">
                <thead>
                    <tr>
                        <th rowspan="2" style="width: 50px; text-align: center; vertical-align: middle;">No</th>
                        <th rowspan="2" style="width: 30%; vertical-align: middle;">Aspek Penilaian</th>
                        <th rowspan="2" style="width: 10%; text-align: center; vertical-align: middle;">Bobot</th>
                        <th colspan="2" style="text-align: center; background: #eff6ff; border-left: 1px solid #bfdbfe;">PENILAI</th>
                        <th colspan="2" style="text-align: center; background: #f0fdf4; border-left: 1px solid #bbf7d0;">REVIEWER</th>
                        <th colspan="2" style="text-align: center; background: #fffbeb; border-left: 1px solid #fde68a;">HR</th>
                    </tr>
                    <tr>
                        <th style="width: 10%; text-align: center; background: #eff6ff; border-left: 1px solid #bfdbfe;">Skor</th>
                        <th style="width: 10%; text-align: center; background: #eff6ff;">Nilai</th>
                        <th style="width: 10%; text-align: center; background: #f0fdf4; border-left: 1px solid #bbf7d0;">Skor</th>
                        <th style="width: 10%; text-align: center; background: #f0fdf4;">Nilai</th>
                        <th style="width: 10%; text-align: center; background: #fffbeb; border-left: 1px solid #fde68a;">Skor</th>
                        <th style="width: 10%; text-align: center; background: #fffbeb;">Nilai</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (! empty($weightedItems)): ?>
                        <?php foreach ($weightedItems as $idx => $row): ?>
                            <?php
                                $b  = (float) ($row['bobot'] ?? 1.0);
                                $es = isset($row['eval_score']) && $row['eval_score'] !== null ? (float) $row['eval_score'] : null;
                                $en = isset($row['eval_nilai']) && $row['eval_nilai'] !== null ? (float) $row['eval_nilai'] : ($es !== null ? ($b * $es) : null);
                                $gs = isset($row['reviewer_score']) && $row['reviewer_score'] !== null ? (float) $row['reviewer_score'] : null;
                                $gn = isset($row['reviewer_nilai']) && $row['reviewer_nilai'] !== null ? (float) $row['reviewer_nilai'] : ($gs !== null ? ($b * $gs) : null);
                                $hs = isset($row['hr_score']) && $row['hr_score'] !== null ? (float) $row['hr_score'] : null;
                                $hn = isset($row['hr_nilai']) && $row['hr_nilai'] !== null ? (float) $row['hr_nilai'] : ($hs !== null ? ($b * $hs) : null);
                            ?>
                            <tr>
                                <td class="text-center align-middle font-weight-bold" style="background: var(--ap-surface);"><?= $idx + 1 ?></td>
                                <td class="align-middle font-weight-600 text-dark"><?= esc($row['title'] ?? ('Aspek ' . ($idx + 1))) ?></td>
                                <td class="text-center align-middle font-weight-bold text-dark"><?= round($b) == $b ? (int) $b : number_format($b, 1) ?></td>
                                <td class="text-center align-middle font-weight-bold" style="background: #f8fafc; border-left: 1px solid var(--ap-line-soft);">
                                    <?php if ($es !== null): ?>
                                        <span class="score-dot score-solid--<?= esc(appraisal_operator_item_tier($es)) ?>" aria-hidden="true"></span><?= round($es) == $es ? (int) $es : number_format($es, 1) ?>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center align-middle font-weight-bold" style="background: #f8fafc;">
                                    <?= $en !== null ? (round($en) == $en ? (int) $en : number_format($en, 1)) : '-' ?>
                                </td>
                                <td class="text-center align-middle font-weight-bold" style="background: #fdfefe; border-left: 1px solid var(--ap-line-soft);">
                                    <?php if ($isReviewed && $gs !== null): ?>
                                        <span class="score-dot score-solid--<?= esc(appraisal_operator_item_tier($gs)) ?>" aria-hidden="true"></span><?= round($gs) == $gs ? (int) $gs : number_format($gs, 1) ?>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center align-middle font-weight-bold" style="background: #fdfefe;">
                                    <?php if ($isReviewed && $gn !== null): ?>
                                        <?= round($gn) == $gn ? (int) $gn : number_format($gn, 1) ?>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center align-middle font-weight-bold" style="background: #fffdf5; border-left: 1px solid var(--ap-line-soft);">
                                    <?php if ($isHr && $hs !== null): ?>
                                        <span class="score-dot score-solid--<?= esc(appraisal_operator_item_tier($hs)) ?>" aria-hidden="true"></span><?= round($hs) == $hs ? (int) $hs : number_format($hs, 1) ?>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center align-middle font-weight-bold" style="background: #fffdf5;">
                                    <?php if ($isHr && $hn !== null): ?>
                                        <?= round($hn) == $hn ? (int) $hn : number_format($hn, 1) ?>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr style="background: #f1f5f9; font-weight: 700; border-top: 2px solid #cbd5e1;">
                            <td colspan="2" class="text-right align-middle text-uppercase" style="letter-spacing: 0.05em; font-size: 13.5px;">TOTAL</td>
                            <td class="text-center align-middle"><?= round($totBobot) == $totBobot ? (int) $totBobot : number_format($totBobot, 1) ?></td>
                            <td class="text-center align-middle" style="border-left: 1px solid #cbd5e1;"><?= round($totEvalSkor) == $totEvalSkor ? (int) $totEvalSkor : number_format($totEvalSkor, 1) ?></td>
                            <td class="text-center align-middle text-primary"><?= round($totEvalNilai) == $totEvalNilai ? (int) $totEvalNilai : number_format($totEvalNilai, 1) ?></td>
                            <td class="text-center align-middle" style="border-left: 1px solid #cbd5e1;"><?= $isReviewed ? (round($totGmSkor) == $totGmSkor ? (int) $totGmSkor : number_format($totGmSkor, 1)) : '-' ?></td>
                            <td class="text-center align-middle text-success"><?= $isReviewed ? (round($totGmNilai) == $totGmNilai ? (int) $totGmNilai : number_format($totGmNilai, 1)) : '-' ?></td>
                            <td class="text-center align-middle" style="border-left: 1px solid #cbd5e1;"><?= $isHr ? (round($totHrSkor) == $totHrSkor ? (int) $totHrSkor : number_format($totHrSkor, 1)) : '-' ?></td>
                            <td class="text-center align-middle text-warning"><?= $isHr ? (round($totHrNilai) == $totHrNilai ? (int) $totHrNilai : number_format($totHrNilai, 1)) : '-' ?></td>
                        </tr>
                    <?php else: ?>
                        <tr><td colspan="9" class="text-center py-4 text-muted">Tidak ada data aspek penilaian.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        <?php elseif ($displayMode === 'readonly'): ?>
            <table class="ap-table mb-0">
                <thead>
                    <tr>
                        <th style="width: 50px; text-align: center;">No</th>
                        <th style="width: 50%;">Aspek Penilaian</th>
                        <th style="width: 15%; text-align: center;">Bobot</th>
                        <th style="width: 15%; text-align: center;">Skor</th>
                        <th style="width: 15%; text-align: center;">Nilai</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (! empty($weightedItems)): ?>
                        <?php foreach ($weightedItems as $idx => $item): ?>
                            <?php
                                $itemId = (int) ($item['id'] ?? ($idx + 1));
                                $title  = ! empty($item['aspek']) ? $item['aspek'] : ('Aspek ' . ($idx + 1));
                                $bobot  = (float) ($item['bobot'] ?? 1.0);
                                if ($bobot <= 0) $bobot = 1.0;

                                $resp  = $responses_by_item_id[$itemId] ?? null;
                                $score = null;
                                if ($resp) {
                                    $payload = appraisal_resolve_active_payload($resp, 'readonly');
                                    $score   = isset($payload['score']) ? (float) $payload['score'] : ($resp->score !== null ? (float) $resp->score : null);
                                }
                                $nilai     = $score !== null ? ($bobot * $score) : 0.0;
                                $totBobot += $bobot;
                                $totSkor  += (float) ($score ?? 0);
                                $totNilai += $nilai;
                            ?>
                            <tr>
                                <td class="text-center align-middle font-weight-bold" style="background: var(--ap-surface);"><?= $idx + 1 ?></td>
                                <td class="align-middle">
                                    <div class="font-weight-600 text-dark"><?= esc($title) ?></div>
                                    <?php if (! empty($item['desc'])): ?>
                                        <small class="text-muted d-block"><?= esc($item['desc']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <?php $opRowTier = appraisal_operator_item_tier($score); ?>
                                <td class="text-center align-middle font-weight-bold"><?= round($bobot) == $bobot ? (int) $bobot : number_format($bobot, 1) ?></td>
                                <td class="text-center align-middle"><span class="ap-row-score"><?php if ($score !== null): ?><span class="score-dot score-solid--<?= esc($opRowTier) ?>" aria-hidden="true"></span><?= round($score) == $score ? (int) $score : number_format($score, 1) ?><?php else: ?>-<?php endif; ?></span></td>
                                <td class="text-center align-middle"><span class="ap-row-score"><?= $score !== null ? (round($nilai) == $nilai ? (int) $nilai : number_format($nilai, 1)) : '-' ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php $totOpClass = appraisal_rating_meta($totNilai > 0 ? $totNilai : null, true)['class']; ?>
                        <tr style="background: #f1f5f9; font-weight: 700; border-top: 2px solid #cbd5e1;">
                            <td colspan="2" class="text-right align-middle text-uppercase" style="letter-spacing: 0.05em; font-size: 13.5px;">TOTAL</td>
                            <td class="text-center align-middle"><?= round($totBobot) == $totBobot ? (int) $totBobot : number_format($totBobot, 1) ?></td>
                            <td class="text-center align-middle"><?= round($totSkor) == $totSkor ? (int) $totSkor : number_format($totSkor, 1) ?></td>
                            <td class="text-center align-middle">
                                <span class="ap-avg-chip <?= esc($totOpClass) ?>">
                                    <span class="ap-avg-num"><?= round($totNilai) == $totNilai ? (int) $totNilai : number_format($totNilai, 1) ?></span>
                                </span>
                            </td>
                        </tr>
                    <?php else: ?>
                        <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada butir Aspek Penilaian Kinerja terdaftar.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        <?php else: ?>
            <table class="ap-table mb-0" id="table_operator_performance">
                <thead>
                    <tr>
                        <th style="width: 50px; text-align: center;">No</th>
                        <th style="width: 50%;">Aspek Penilaian</th>
                        <th style="width: 15%; text-align: center;">Sangat Baik</th>
                        <th style="width: 15%; text-align: center;">Baik</th>
                        <th style="width: 15%; text-align: center;">Kurang</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (! empty($weightedItems)): ?>
                        <?php $scoreOptions = [3 => 'Sangat Baik', 2 => 'Baik', 1 => 'Kurang']; ?>
                        <?php foreach ($weightedItems as $idx => $item): ?>
                            <?php
                                $itemId = (int) ($item['id'] ?? ($idx + 1));
                                $title  = ! empty($item['aspek']) ? $item['aspek'] : ('Aspek ' . ($idx + 1));
                                $weight = (float) ($item['bobot'] ?? 1.0);
                                if ($weight <= 0) $weight = 1.0;

                                $resp       = $responses_by_item_id[$itemId] ?? null;
                                $savedScore = null;
                                if ($resp) {
                                    $payload    = appraisal_resolve_active_payload($resp, $displayMode, $userMode);
                                    $savedScore = isset($payload['score']) ? (float) $payload['score'] : ($resp->score !== null ? (float) $resp->score : null);
                                }
                            ?>
                            <tr class="operator-aspect-row" data-item-id="<?= $itemId ?>" data-weight="<?= $weight ?>">
                                <td class="text-center align-middle font-weight-bold" style="background: var(--ap-surface);"><?= $idx + 1 ?></td>
                                <td class="align-middle">
                                    <div class="font-weight-600 text-dark"><?= esc($title) ?></div>
                                    <?php if (! empty($item['desc'])): ?>
                                        <small class="text-muted d-block"><?= esc($item['desc']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <?php foreach ($scoreOptions as $val => $optLabel): ?>
                                    <td class="text-center align-middle py-3 ap-check-cell">
                                        <?php if ($canEditScores): ?>
                                            <div class="custom-control custom-radio d-inline-flex justify-content-center align-items-center">
                                                <input type="radio"
                                                       id="op_score_<?= $itemId ?>_<?= $val ?>"
                                                       name="operator_score[<?= $itemId ?>]"
                                                       value="<?= $val ?>"
                                                       class="custom-control-input operator-score-radio"
                                                       data-item-id="<?= $itemId ?>"
                                                       data-weight="<?= $weight ?>"
                                                       <?= ($savedScore !== null && round($savedScore) == $val) ? 'checked' : '' ?>>
                                                <label class="custom-control-label" for="op_score_<?= $itemId ?>_<?= $val ?>">
                                                    <span class="sr-only"><?= esc($title . ' - ' . $optLabel) ?></span>
                                                </label>
                                            </div>
                                        <?php else: ?>
                                            <span class="operator-readonly-indicator font-weight-bold <?= ($savedScore !== null && round($savedScore) == $val) ? 'text-success' : 'text-muted-light' ?>">
                                                <?= ($savedScore !== null && round($savedScore) == $val) ? '<i class="fas fa-check text-success" aria-label="' . esc($optLabel) . '"></i>' : '-' ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">
                                <i class="fas fa-info-circle mr-1" aria-hidden="true"></i> Belum ada butir Aspek Penilaian Kinerja terdaftar.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
