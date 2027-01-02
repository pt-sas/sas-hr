<?php
    helper('appraisal_view');

    $displayMode = $display_mode ?? 'edit';
    $userMode    = $user_mode ?? '';

    if ($displayMode === 'compare') {
        $scoreSections = $scoreSections ?? [];
    } else {
        $sections      = $template_snapshot['sections'] ?? [];
        $allScoreItems = [];
        foreach ($sections as $sec) {
            if (strtoupper((string) ($sec['type'] ?? 'SCORE')) === 'SCORE') {
                foreach ($sec['items'] ?? [] as $it) {
                    $allScoreItems[] = $it;
                }
            }
        }

        $canEditScores       = ($displayMode === 'edit') && (in_array($userMode, ['EVALUATOR', 'REVIEWER', 'HR'], true) || ! empty($is_preview));
        $initialOverallScore = $appraisal->final_score !== null ? (float) $appraisal->final_score : null;
        $initialRating       = appraisal_rating_meta($initialOverallScore, false);

        if ($displayMode === 'readonly') {
            $itemsNilai4 = $itemsNilai4 ?? [];
            $itemsNilai1 = $itemsNilai1 ?? [];
        }
    }
?>

<!-- II. PERFORMA -->
<div class="ap-card<?= $displayMode === 'compare' ? ' mb-4' : '' ?>">
    <div class="ap-card-head d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center" style="gap: 12px;">
            <h5 class="ap-card-title mb-0">II. Performa</h5>
            <span class="ap-category-badge">Skala 0.00 – 4.00</span>
        </div>
        <?php if ($displayMode === 'edit'): ?>
            <span class="text-danger font-weight-bold" style="font-size: 13px;">*Geser slider atau sesuaikan nilai target</span>
        <?php endif; ?>
    </div>

    <?php if ($displayMode === 'compare'): ?>
        <div class="ap-score-bar" role="status" aria-live="polite">
            <div class="d-flex align-items-center flex-wrap" style="gap: 16px; font-size: 13.5px;">
                <span class="ap-score-label font-weight-bold">Skor Akhir:</span>
                <div class="d-inline-flex align-items-center" style="gap: 8px;">
                    <span class="text-muted font-weight-bold">Penilai =</span>
                    <span class="ap-score-num <?= esc($eval_rating['class']) ?>"><?= number_format((float) $eval_overall_score, 2) ?></span>
                    <span class="ap-rating <?= esc($eval_rating['class']) ?>"><?= esc($eval_rating['label']) ?></span>
                </div>
                <span class="text-muted font-weight-bold">|</span>
                <div class="d-inline-flex align-items-center" style="gap: 8px;">
                    <span class="text-muted font-weight-bold">Peninjau =</span>
                    <?php if (! empty($is_reviewer_reviewed) && $reviewer_overall_score !== null): ?>
                        <span class="ap-score-num <?= esc($reviewer_rating['class']) ?>">
                            <?= number_format((float) $reviewer_overall_score, 2) ?>
                        </span>
                        <span class="ap-rating <?= esc($reviewer_rating['class']) ?>"><?= esc($reviewer_rating['label']) ?></span>
                        <?php if ($delta !== null && round($delta, 2) != 0.0): ?>
                            <?= appraisal_render_delta((float) $reviewer_overall_score, (float) $eval_overall_score, 2, false) ?>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="ap-score-num score-pill--zero">-</span>
                        <span class="text-muted small">Menunggu Peninjau</span>
                    <?php endif; ?>
                </div>
                <?php if (! empty($is_hr_intervened) && ($hr_overall_score ?? null) !== null): ?>
                    <?php
                        $hrBaseOverall = (! empty($is_reviewer_reviewed) && $reviewer_overall_score !== null)
                            ? (float) $reviewer_overall_score
                            : (float) $eval_overall_score;
                        $hrDelta       = round((float) $hr_overall_score - $hrBaseOverall, 2);
                    ?>
                    <span class="text-muted font-weight-bold">|</span>
                    <div class="d-inline-flex align-items-center" style="gap: 8px;">
                        <span class="text-muted font-weight-bold">HR =</span>
                        <span class="ap-score-num <?= esc($hr_rating['class'] ?? 'score-pill--zero') ?>">
                            <?= number_format((float) $hr_overall_score, 2) ?>
                        </span>
                        <span class="ap-rating <?= esc($hr_rating['class'] ?? 'score-pill--zero') ?>"><?= esc($hr_rating['label'] ?? '-') ?></span>
                        <?php if ($hrDelta != 0.0): ?>
                            <?= appraisal_render_delta((float) $hr_overall_score, $hrBaseOverall, 2, false) ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php elseif ($displayMode === 'edit' || $displayMode === 'readonly'): ?>
        <div class="ap-score-bar" role="status" aria-live="polite">
            <span class="ap-score-label"><?= $displayMode === 'readonly' ? 'Skor Akhir' : 'Skor Akhir (Pratinjau)' ?></span>
            <span class="ap-score-group">
                <span class="ap-score-num <?= esc($initialRating['class']) ?>"<?= $displayMode === 'edit' ? ' id="badge_total_overall_score"' : '' ?>><?= $initialOverallScore !== null ? number_format($initialOverallScore, 2) : '—' ?></span>
                <span class="ap-rating <?= esc($initialRating['class']) ?>"<?= $displayMode === 'edit' ? ' id="badge_overall_rating"' : '' ?>><?= esc($initialRating['label']) ?></span>
            </span>
        </div>
    <?php endif; ?>

    <?php if (in_array($displayMode, ['edit', 'readonly'], true)): ?>
        <div class="ap-guide">
            <p class="ap-guide-title">Skala Penilaian Dasar (0–4)</p>
            <ul class="ap-guide-list">
                <li><strong>Nilai 0:</strong> Tidak menunjukkan standar kinerja yang ditetapkan sama sekali.</li>
                <li><strong>Nilai 1:</strong> Memerlukan perbaikan signifikan untuk memenuhi standar kinerja yang ditetapkan.</li>
                <li><strong>Nilai 2:</strong> Memenuhi standar kinerja secara memadai, namun belum konsisten.</li>
                <li><strong>Nilai 3:</strong> Secara konsisten memenuhi standar kinerja yang ditetapkan.</li>
                <li><strong>Nilai 4:</strong> Sering melampaui standar kinerja yang ditetapkan.</li>
            </ul>
        </div>
    <?php endif; ?>

    <?= view('Views/masterdata/appraisal-reusable/_score_tier_legend', [
        'legend_is_operator'  => false,
        'legend_show_zero'    => true,
        'legend_rating_scale' => $template_snapshot['rating_scale'] ?? null,
    ]) ?>

    <div class="table-responsive<?= $displayMode !== 'compare' ? ' ap-table-wrapper' : '' ?>">
        <?php if ($displayMode === 'compare'): ?>
            <table class="ap-table ap-compare-table mb-0">
                <thead>
                    <tr>
                        <th rowspan="2" style="width: 50px; text-align: center; vertical-align: middle;">No</th>
                        <th rowspan="2" style="width: 19%; vertical-align: middle;">Kompetensi</th>
                        <th rowspan="2" style="width: 33%; vertical-align: middle;">Indikator Perilaku</th>
                        <th colspan="3" class="ap-compare-group-th">Penilaian</th>
                    </tr>
                    <tr>
                        <th class="ap-compare-sub-th" style="width: 12%;">Skor Penilai</th>
                        <th class="ap-compare-sub-th" style="width: 16%;">Skor Peninjau</th>
                        <th class="ap-compare-sub-th" style="width: 16%;">Skor Intervensi HR</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (! empty($scoreSections)): ?>
                        <?php $scoreItemNumber = 0; ?>
                        <?php foreach ($scoreSections as $sec): ?>
                            <?php foreach ($sec['items'] as $item): ?>
                                <?php
                                    $scoreItemNumber++;
                                    $actions      = $item['actions'] ?? [];
                                    $hasActions   = ! empty($actions);
                                    $actionCount  = count($actions);
                                    $itemTitle    = esc($item['title'] ?? ('Kompetensi ' . $scoreItemNumber));
                                    $itemDef      = esc($item['definition'] ?? '-');
                                    $evalSubtotal = (float) ($item['eval_avg'] ?? 0.00);
                                    $gmSubtotal   = isset($item['reviewer_avg']) && $item['reviewer_avg'] !== null ? (float) $item['reviewer_avg'] : null;
                                    $hrSubtotal   = isset($item['hr_avg']) && $item['hr_avg'] !== null ? (float) $item['hr_avg'] : null;
                                    $totalRowSpan = $hasActions ? $actionCount : 1;
                                ?>
                                <?php if ($hasActions): ?>
                                    <?php foreach ($actions as $aIdx => $act): ?>
                                        <?php
                                            $evalScore = (float) ($act['eval_score'] ?? 0.00);
                                            $gmScore   = isset($act['reviewer_score']) && $act['reviewer_score'] !== null ? (float) $act['reviewer_score'] : null;
                                            $hrScore   = isset($act['hr_score']) && $act['hr_score'] !== null ? (float) $act['hr_score'] : null;
                                            $hrBase    = $gmScore !== null ? $gmScore : $evalScore;
                                        ?>
                                        <tr>
                                            <?php if ($aIdx === 0): ?>
                                                <td rowspan="<?= $totalRowSpan ?>" class="text-center font-weight-bold align-top ap-comp-cell" style="width: 50px;">
                                                    <?= $scoreItemNumber ?>.
                                                </td>
                                                <td rowspan="<?= $totalRowSpan ?>" class="ap-comp-cell">
                                                    <div class="ap-comp-name mb-1"><?= $itemTitle ?></div>
                                                    <?php if ($itemDef !== '-' && ! empty($itemDef)): ?>
                                                        <div class="ap-def"><?= $itemDef ?></div>
                                                    <?php endif; ?>
                                                </td>
                                            <?php endif; ?>
                                            <td>
                                                <?php $hasLetterPrefix = preg_match('/^[a-z0-9][\.\)]\s*/i', (string) ($act['text'] ?? '')); ?>
                                                <div class="ap-action-text">
                                                    <?php if (! $hasLetterPrefix): ?>
                                                        <span class="ap-action-letter"><?= esc($act['letter']) ?>.</span>
                                                    <?php endif; ?>
                                                    <?= esc($act['text']) ?>
                                                </div>
                                            </td>
                                            <td class="text-center align-middle">
                                                <span class="ap-compare-val"><span class="score-dot score-solid--<?= esc(appraisal_rating_meta($evalScore, false)['tier']) ?>" aria-hidden="true"></span><?= number_format($evalScore, 2) ?></span>
                                            </td>
                                            <td class="text-center align-middle">
                                                <?= appraisal_render_compare_score($gmScore, $evalScore, 2) ?>
                                            </td>
                                            <td class="text-center align-middle">
                                                <?= appraisal_render_compare_score($hrScore, $hrBase, 2) ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <?php $hrBaseSub = $gmSubtotal !== null ? $gmSubtotal : $evalSubtotal; ?>
                                    <tr>
                                        <td class="text-center font-weight-bold align-top ap-comp-cell" style="width: 50px;"><?= $scoreItemNumber ?>.</td>
                                        <td class="ap-comp-cell">
                                            <div class="ap-comp-name mb-1"><?= $itemTitle ?></div>
                                            <?php if ($itemDef !== '-' && ! empty($itemDef)): ?>
                                                <div class="ap-def"><?= $itemDef ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td><div class="ap-action-text text-muted font-italic">Indikator umum</div></td>
                                        <td class="text-center align-middle">
                                            <span class="ap-compare-val"><span class="score-dot score-solid--<?= esc(appraisal_rating_meta($evalSubtotal, false)['tier']) ?>" aria-hidden="true"></span><?= number_format($evalSubtotal, 2) ?></span>
                                        </td>
                                        <td class="text-center align-middle">
                                            <?= appraisal_render_compare_score($gmSubtotal, $evalSubtotal, 2) ?>
                                        </td>
                                        <td class="text-center align-middle">
                                            <?= appraisal_render_compare_score($hrSubtotal, $hrBaseSub, 2) ?>
                                        </td>
                                    </tr>
                                <?php endif; ?>

                                <tr class="ap-subtotal">
                                    <td colspan="3" class="ap-subtotal-label font-weight-bold text-dark">Rata-rata <?= $itemTitle ?></td>
                                    <td class="text-center">
                                        <span class="ap-avg-chip font-weight-bold <?= esc(appraisal_rating_meta($evalSubtotal, false)['class']) ?>"><?= number_format($evalSubtotal, 2) ?></span>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($gmSubtotal !== null): ?>
                                            <?php $gmChipCls = appraisal_rating_meta($gmSubtotal, false)['class']; ?>
                                            <span class="ap-compare-cell">
                                                <span class="ap-avg-chip <?= esc($gmChipCls) ?>">
                                                    <span class="ap-avg-num"><?= number_format($gmSubtotal, 2) ?></span>
                                                </span>
                                                <?= appraisal_render_delta($gmSubtotal, $evalSubtotal, 2, true) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="ap-compare-empty">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($hrSubtotal !== null): ?>
                                            <?php
                                                $hrBaseChip = $gmSubtotal !== null ? $gmSubtotal : $evalSubtotal;
                                                $hrChipCls  = appraisal_rating_meta($hrSubtotal, false)['class'];
                                            ?>
                                            <span class="ap-compare-cell">
                                                <span class="ap-avg-chip <?= esc($hrChipCls) ?>">
                                                    <span class="ap-avg-num"><?= number_format($hrSubtotal, 2) ?></span>
                                                </span>
                                                <?= appraisal_render_delta($hrSubtotal, $hrBaseChip, 2, true) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="ap-compare-empty">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                Tidak ada butir indikator performa dalam template penilaian ini.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            <div class="ap-compare-note">
                Panah membandingkan skor peninjau dengan skor penilai (serta skor intervensi HR dengan skor sebelumnya). Angka selisih di sebelahnya membantu membaca besarnya perubahan tanpa menghitung.
            </div>
        <?php else: ?>
            <table class="ap-table">
                <thead>
                    <tr>
                        <th style="width: 20%;">Kompetensi</th>
                        <th style="width: 25%;">Definisi</th>
                        <th style="width: 30%;">Indikator Perilaku</th>
                        <th style="width: 25%;<?= $displayMode === 'readonly' ? ' text-align: center;' : '' ?>">Skor Penilaian</th>
                    </tr>
                </thead>

                <?php if (! empty($allScoreItems)): ?>
                    <?php foreach ($allScoreItems as $cIdx => $item): ?>
                        <?php
                            $itemId      = (int) ($item['id'] ?? 0);
                            $compTitle   = ! empty($item['kompetensi']) ? $item['kompetensi'] : ('Kompetensi ' . ($cIdx + 1));
                            $definition  = ! empty($item['desc']) ? $item['desc'] : '-';
                            $actions     = appraisal_parse_actions($item['indikator'] ?? null);
                            $itemWeight  = (float) ($item['bobot'] ?? 1.0);

                            $resp          = $responses_by_item_id[$itemId] ?? null;
                            $activePayload = appraisal_resolve_active_payload($resp, $displayMode, $userMode);

                            $savedActionScores = $activePayload['action_scores'] ?? [];
                            $savedItemScore    = null;
                            if (isset($activePayload['score']) && $activePayload['score'] !== '') {
                                $savedItemScore = (float) $activePayload['score'];
                            } elseif ($resp && $resp->score !== null) {
                                $savedItemScore = (float) $resp->score;
                            }

                            $hasKeyActions = ! empty($actions);
                            $totalActions  = $hasKeyActions ? count($actions) : 1;
                            $actionSum     = 0;
                        ?>
                        <tbody class="competency-block" id="competency_block_<?= $itemId ?>" data-item-id="<?= $itemId ?>" data-weight="<?= $itemWeight ?>">
                            <?php if ($hasKeyActions): ?>
                                <?php foreach ($actions as $aIdx => $actionText): ?>
                                    <?php
                                        if (isset($savedActionScores[$aIdx]) && $savedActionScores[$aIdx] !== '') {
                                            $actionScore = (float) $savedActionScores[$aIdx];
                                        } elseif (isset($savedActionScores[(string) $aIdx]) && $savedActionScores[(string) $aIdx] !== '') {
                                            $actionScore = (float) $savedActionScores[(string) $aIdx];
                                        } elseif ($savedItemScore !== null) {
                                            $actionScore = $savedItemScore;
                                        } else {
                                            $actionScore = 0.00;
                                        }
                                        $actionScore = round($actionScore / 0.05) * 0.05;
                                        $actionScore = max(0.00, min(4.00, $actionScore));
                                        $actionSum  += $actionScore;

                                        if ($displayMode === 'readonly') {
                                            $cleanText = preg_replace('/^[a-z0-9][\.\)]\s*/i', '', trim($actionText));
                                            if ($actionScore >= 3.99) {
                                                $itemsNilai4[] = $cleanText;
                                            } elseif ($actionScore <= 1.01) {
                                                $itemsNilai1[] = $cleanText;
                                            }
                                        }

                                        $letter          = chr(97 + $aIdx);
                                        $hasLetterPrefix = preg_match('/^[a-z0-9][\.\)]\s*/i', $actionText);
                                    ?>
                                    <tr>
                                        <?php if ($aIdx === 0): ?>
                                            <td rowspan="<?= $totalActions ?>" class="ap-comp-cell">
                                                <div class="ap-comp-name">
                                                    <span class="ap-comp-index"><?= ($cIdx + 1) ?></span><?= esc($compTitle) ?>
                                                </div>
                                            </td>
                                            <td rowspan="<?= $totalActions ?>" class="ap-comp-cell">
                                                <div class="ap-def"><?= esc($definition) ?></div>
                                            </td>
                                        <?php endif; ?>

                                        <td>
                                            <div class="ap-action-text">
                                                <?php if (! $hasLetterPrefix): ?>
                                                    <span class="ap-action-letter"><?= $letter ?>.</span>
                                                <?php endif; ?>
                                                <?= esc($actionText) ?>
                                            </div>
                                        </td>

                                        <?php if ($displayMode === 'readonly'): ?>
                                            <td class="text-center align-middle">
                                                <span class="ap-row-score"><span class="score-dot score-solid--<?= esc(appraisal_rating_meta($actionScore, false)['tier']) ?>" aria-hidden="true"></span><?= number_format($actionScore, 2) ?></span>
                                            </td>
                                        <?php else: ?>
                                            <?php
                                                $pct          = round(($actionScore / 4.0) * 100, 1);
                                                $roundedScore = round($actionScore);
                                                $sliderTier   = appraisal_rating_meta($actionScore, false)['tier'];
                                            ?>
                                            <td>
                                                <div class="ap-slider-wrap" data-tier="<?= esc($sliderTier) ?>">
                                                    <div class="ap-slider-col">
                                                        <input type="range"
                                                            class="ap-range action-slider"
                                                            min="0" max="4" step="1"
                                                            value="<?= number_format($actionScore, 2, '.', '') ?>"
                                                            data-item-id="<?= $itemId ?>"
                                                            data-action-idx="<?= $aIdx ?>"
                                                            style="--fill: <?= $pct ?>%;"
                                                            aria-label="Skor <?= esc($actionText) ?>"
                                                            <?= ! $canEditScores ? 'disabled' : '' ?>>
                                                        <input type="hidden"
                                                            class="action-score-hidden"
                                                            id="action_score_hidden_<?= $itemId ?>_<?= $aIdx ?>"
                                                            value="<?= number_format($actionScore, 2, '.', '') ?>">
                                                        <div class="ap-ticks" aria-hidden="true">
                                                            <?php for ($t = 0; $t <= 4; $t++): ?>
                                                                <span data-val="<?= $t ?>" class="<?= $roundedScore == $t ? 'is-active' : '' ?>"><?= $t ?></span>
                                                            <?php endfor; ?>
                                                        </div>
                                                    </div>
                                                    <div class="ap-val-box ml-2">
                                                        <input type="number"
                                                            class="form-control form-control-sm action-score-input has-score"
                                                            id="badge_val_<?= $itemId ?>_<?= $aIdx ?>"
                                                            min="0" max="4" step="1"
                                                            value="<?= number_format($actionScore, 2, '.', '') ?>"
                                                            data-item-id="<?= $itemId ?>"
                                                            data-action-idx="<?= $aIdx ?>"
                                                            aria-label="Nilai angka <?= esc($actionText) ?>"
                                                            <?= ! $canEditScores ? 'readonly disabled' : '' ?>>
                                                    </div>
                                                </div>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <?php
                                    $actionScore = ($savedItemScore !== null) ? $savedItemScore : 0.00;
                                    $actionScore = round($actionScore / 0.05) * 0.05;
                                    $actionScore = max(0.00, min(4.00, $actionScore));
                                    $actionSum   = $actionScore;

                                    if ($displayMode === 'readonly') {
                                        $cleanTitle = preg_replace('/^[a-z0-9][\.\)]\s*/i', '', trim($compTitle));
                                        if ($actionScore >= 3.99) {
                                            $itemsNilai4[] = $cleanTitle;
                                        } elseif ($actionScore <= 1.01) {
                                            $itemsNilai1[] = $cleanTitle;
                                        }
                                    }
                                ?>
                                <tr>
                                    <td class="ap-comp-cell">
                                        <div class="ap-comp-name">
                                            <span class="ap-comp-index"><?= ($cIdx + 1) ?></span><?= esc($compTitle) ?>
                                        </div>
                                    </td>
                                    <td class="ap-comp-cell">
                                        <div class="ap-def"><?= esc($definition) ?></div>
                                    </td>
                                    <td>
                                        <div class="ap-action-text text-muted font-italic">Indikator umum</div>
                                    </td>
                                    <?php if ($displayMode === 'readonly'): ?>
                                        <td class="text-center align-middle">
                                            <span class="ap-row-score"><span class="score-dot score-solid--<?= esc(appraisal_rating_meta($actionScore, false)['tier']) ?>" aria-hidden="true"></span><?= number_format($actionScore, 2) ?></span>
                                        </td>
                                    <?php else: ?>
                                        <?php
                                            $pct0          = round(($actionScore / 4.0) * 100, 1);
                                            $roundedScore0 = round($actionScore);
                                            $sliderTier0   = appraisal_rating_meta($actionScore, false)['tier'];
                                        ?>
                                        <td>
                                            <div class="ap-slider-wrap" data-tier="<?= esc($sliderTier0) ?>">
                                                <div class="ap-slider-col">
                                                    <input type="range"
                                                        class="ap-range action-slider"
                                                        min="0" max="4" step="1"
                                                        value="<?= number_format($actionScore, 2, '.', '') ?>"
                                                        data-item-id="<?= $itemId ?>"
                                                        data-action-idx="0"
                                                        style="--fill: <?= $pct0 ?>%;"
                                                        aria-label="Skor <?= esc($compTitle) ?>"
                                                        <?= ! $canEditScores ? 'disabled' : '' ?>>
                                                    <input type="hidden"
                                                        class="action-score-hidden"
                                                        id="action_score_hidden_<?= $itemId ?>_0"
                                                        value="<?= number_format($actionScore, 2, '.', '') ?>">
                                                    <div class="ap-ticks" aria-hidden="true">
                                                        <?php for ($t = 0; $t <= 4; $t++): ?>
                                                            <span data-val="<?= $t ?>" class="<?= $roundedScore0 == $t ? 'is-active' : '' ?>"><?= $t ?></span>
                                                        <?php endfor; ?>
                                                    </div>
                                                </div>
                                                <div class="ap-val-box ml-2">
                                                    <input type="number"
                                                        class="form-control form-control-sm action-score-input has-score"
                                                        id="badge_val_<?= $itemId ?>_0"
                                                        min="0" max="4" step="1"
                                                        value="<?= number_format($actionScore, 2, '.', '') ?>"
                                                        data-item-id="<?= $itemId ?>"
                                                        data-action-idx="0"
                                                        aria-label="Nilai angka <?= esc($compTitle) ?>"
                                                        <?= ! $canEditScores ? 'readonly disabled' : '' ?>>
                                                </div>
                                            </div>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endif; ?>

                            <?php
                                $compAvg = $totalActions > 0 ? ($actionSum / $totalActions) : 0.00;
                                if ($savedItemScore !== null && ! $hasKeyActions) {
                                    $compAvg = $savedItemScore;
                                }
                                $compAvgClass = appraisal_rating_meta($compAvg, false)['class'];
                            ?>
                            <tr class="ap-subtotal">
                                <td colspan="3" class="ap-subtotal-label">Rata-rata <?= esc($compTitle) ?></td>
                                <td class="<?= $displayMode === 'readonly' ? 'text-center' : '' ?>">
                                    <span class="ap-avg-chip <?= esc($compAvgClass) ?>">
                                        <span class="ap-avg-num" id="avg_display_<?= $itemId ?>"><?= number_format($compAvg, 2) ?></span>
                                    </span>
                                    <?php if ($displayMode === 'edit'): ?>
                                        <input type="hidden" id="item_score_<?= $itemId ?>" value="<?= number_format($compAvg, 2) ?>">
                                    <?php endif; ?>
                                </td>
                            </tr>
                        </tbody>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tbody>
                        <tr>
                            <td colspan="4" class="text-center py-5 text-muted">
                                <i class="fas fa-clipboard-list fa-2x mb-2 d-block" aria-hidden="true"></i>
                                Tidak ada butir indikator performa dalam template penilaian ini.
                            </td>
                        </tr>
                    </tbody>
                <?php endif; ?>
            </table>
        <?php endif; ?>
    </div>
</div>
