<?php

if (! function_exists('appraisal_format_period')) {
    /**
     * Format appraisal cycle period with Indonesian month abbreviations.
     *
     * @param object|array|null $cycle
     */
    function appraisal_format_period($cycle): string
    {
        if (empty($cycle)) {
            return '-';
        }

        $cycleTitle = is_object($cycle) ? ($cycle->title ?? '-') : ($cycle['title'] ?? '-');
        $startDate  = is_object($cycle) ? ($cycle->start_date ?? null) : ($cycle['start_date'] ?? null);
        $endDate    = is_object($cycle) ? ($cycle->end_date ?? null) : ($cycle['end_date'] ?? null);

        if (! empty($startDate) && ! empty($endDate)) {
            $monthMap = ['May' => 'Mei', 'Aug' => 'Agu', 'Oct' => 'Okt', 'Dec' => 'Des'];
            $startFmt = strtr(date('d M Y', strtotime($startDate)), $monthMap);
            $endFmt   = strtr(date('d M Y', strtotime($endDate)), $monthMap);
            return $startFmt . ' s/d ' . $endFmt;
        }

        return ! empty($cycleTitle) ? (string) $cycleTitle : '-';
    }
}

if (! function_exists('appraisal_resolve_active_payload')) {
    /**
     * Resolve the active response payload for an item based on display/user mode.
     * Priority:
     * - readonly / HR: hr_response -> reviewer_response -> evaluator_response
     * - REVIEWER: reviewer_response -> evaluator_response
     * - EVALUATOR (default): evaluator_response
     *
     * @param object|null $resp
     */
    function appraisal_resolve_active_payload($resp, string $displayMode = 'readonly', string $userMode = ''): array
    {
        if (empty($resp)) {
            return [];
        }

        $decode = static function ($raw): array {
            if (empty($raw)) {
                return [];
            }
            $decoded = is_string($raw) ? json_decode($raw, true) : (array) $raw;
            return is_array($decoded) ? $decoded : [];
        };

        $mode = strtoupper(trim($userMode));
        if ($displayMode === 'readonly' || $mode === 'HR') {
            $candidates = [$resp->hr_response ?? null, $resp->reviewer_response ?? null, $resp->evaluator_response ?? null];
        } elseif ($mode === 'REVIEWER') {
            $candidates = [$resp->reviewer_response ?? null, $resp->evaluator_response ?? null];
        } else {
            $candidates = [$resp->evaluator_response ?? null];
        }

        foreach ($candidates as $raw) {
            $payload = $decode($raw);
            if (! empty($payload)) {
                return $payload;
            }
        }

        return [];
    }
}

if (! function_exists('appraisal_parse_actions')) {
    /**
     * Parse key_actions / checklist items from JSON string, newline-delimited text, or array.
     *
     * @param mixed $raw
     */
    function appraisal_parse_actions($raw): array
    {
        if (empty($raw)) {
            return [];
        }
        if (is_array($raw)) {
            return array_values(array_filter(array_map('trim', $raw)));
        }
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return array_values(array_filter(array_map('trim', $decoded)));
            }
            $lines = explode("\n", $raw);
            return array_values(array_filter(array_map('trim', $lines)));
        }
        return [];
    }
}

if (! function_exists('appraisal_parse_checked')) {
    /**
     * Check whether a checklist option at $idx is checked.
     * Operates on canonical zero-based integer index arrays ([0, 1, ...]).
     */
    function appraisal_parse_checked(int $idx, array $checkedList): bool
    {
        if (empty($checkedList)) {
            return false;
        }

        return in_array($idx, array_map('intval', array_filter($checkedList, 'is_numeric')), true);
    }
}

if (! function_exists('appraisal_is_operator')) {
    /**
     * Detect whether a template schema uses Operator/Pelaksana sections.
     */
    function appraisal_is_operator(array $schema): bool
    {
        if (strtoupper((string) ($schema['template']['target_group'] ?? '')) === 'OPERATOR') {
            return true;
        }
        foreach ($schema['sections'] ?? [] as $s) {
            $st = strtoupper((string) ($s['type'] ?? ''));
            if ($st === 'WEIGHTED_CHECKLIST' || $st === 'SINGLE_CHECKLIST') {
                return true;
            }
        }
        return false;
    }
}

if (! function_exists('appraisal_format_operator_suffix')) {
    /**
     * Format Operator SINGLE_CHECKLIST competency suffix.
     * Shows A / AA / AAA for 1-3 checked items, and compact " (+NA)" for 4+ items.
     */
    function appraisal_format_operator_suffix(int $checkedCount): string
    {
        if ($checkedCount <= 0) {
            return '';
        }
        if ($checkedCount <= 3) {
            return str_repeat('A', $checkedCount);
        }
        return ' (+' . $checkedCount . 'A)';
    }
}

if (! function_exists('appraisal_format_operator_score')) {
    /**
     * Format Operator raw total score (5-15) with optional A suffix.
     */
    function appraisal_format_operator_score(?float $totNilai, int $checkedCount = 0): string
    {
        if ($totNilai === null) {
            return '—';
        }
        return ((int) round($totNilai)) . appraisal_format_operator_suffix($checkedCount);
    }
}

if (! function_exists('appraisal_rating_meta')) {
    /**
     * Single source of truth for resolving rating label, badge class, text class, and bucket key.
     * - Permanent/Staff (0.00-4.00): >=3.50 Sangat Baik, >=2.75 Baik, >=2.00 Cukup, <2.00 Kurang.
     * - Operator (5-15, locked to 5 aspects x weight 1): 13-15 Sangat Baik, 8-12 Baik, 5-7 Kurang.
     */
    function appraisal_rating_meta(?float $score, bool $isOperator = false, ?array $ratingScale = null): array
    {
        // Colors come from the 5-tier strict palette (Config\ScoreTiers).
        // Legacy key -> tier: sangat_baik=high, baik=med_high, cukup=med_low, kurang=low, null=zero.
        $makeMeta = static function (string $label, ?string $key): array {
            $tier = \Config\ScoreTiers::LEGACY_MAP[$key ?? ''] ?? 'zero';
            $t    = \Config\ScoreTiers::get($tier);
            return [
                'label'      => $label,
                'tier'       => $tier,
                'class'      => 'score-pill--' . $tier,
                'text_class' => 'score-text--' . $tier,
                'pill_style' => 'background:' . $t['light']['bg'] . ';color:' . $t['light']['text'] . ';border:1px solid ' . $t['light']['border'] . ';',
                'key'        => $key,
            ];
        };

        if ($score === null || is_nan($score) || $score <= 0) {
            return $makeMeta('Belum Dinilai', null);
        }

        if (! $isOperator && ! empty($ratingScale) && is_array($ratingScale)) {
            foreach ($ratingScale as $tier) {
                $min   = isset($tier['min']) ? (float) $tier['min'] : 0.00;
                $max   = isset($tier['max']) ? (float) $tier['max'] : 4.00;
                $label = (string) ($tier['label'] ?? '');

                if ($score >= $min && $score <= $max && $label !== '') {
                    $norm = strtolower($label);
                    if (strpos($norm, 'sangat') !== false) {
                        return $makeMeta($label, 'sangat_baik');
                    }
                    if (strpos($norm, 'baik') !== false) {
                        return $makeMeta($label, 'baik');
                    }
                    if (strpos($norm, 'cukup') !== false) {
                        return $makeMeta($label, 'cukup');
                    }
                    return $makeMeta($label, 'kurang');
                }
            }
        }

        if ($isOperator) {
            $finalScoreInt = (int) round($score);
            if ($finalScoreInt >= 13 && $finalScoreInt <= 15) {
                return $makeMeta('Sangat Baik', 'sangat_baik');
            }
            if ($finalScoreInt >= 8 && $finalScoreInt <= 12) {
                return $makeMeta('Baik', 'baik');
            }
            if ($finalScoreInt >= 5 && $finalScoreInt <= 7) {
                return $makeMeta('Kurang', 'kurang');
            }
            return $makeMeta('-', null);
        }

        if ($score >= 3.50) {
            return $makeMeta('Sangat Baik', 'sangat_baik');
        }
        if ($score >= 2.75) {
            return $makeMeta('Baik', 'baik');
        }
        if ($score >= 2.00) {
            return $makeMeta('Cukup', 'cukup');
        }
        return $makeMeta('Kurang', 'kurang');
    }
}

if (! function_exists('appraisal_extract_complete_summary')) {
    /**
     * Compute summary lists (Nilai 4, Nilai 1, Kompetensi Tambahan) or Operator weighted average
     * for the Complete Appraisal report view.
     */
    function appraisal_extract_complete_summary(array $schema, array $responsesByItemId, bool $isOperator): array
    {
        $sections = $schema['sections'] ?? [];

        if ($isOperator) {
            $totNilai                = 0.0;
            $totBobot                = 0.0;
            $checkedCount            = 0;
            $itemsNilai3             = [];
            $itemsNilai1             = [];
            $itemsKompetensiTambahan = [];
            $cleanText               = static function (string $t): string {
                return preg_replace('/^[a-z0-9][\.\)]\s*/i', '', trim($t));
            };
            foreach ($sections as $sec) {
                $inputType = strtoupper((string) ($sec['type'] ?? ''));
                foreach ($sec['items'] ?? [] as $item) {
                    $itemId = (int) ($item['id'] ?? 0);
                    $resp   = $responsesByItemId[$itemId] ?? null;

                    if ($inputType === 'WEIGHTED_CHECKLIST') {
                        $bobot = (float) ($item['bobot'] ?? 1.0);
                        if ($bobot <= 0) {
                            $bobot = 1.0;
                        }
                        $score = null;
                        if ($resp) {
                            $p     = appraisal_resolve_active_payload($resp, 'readonly');
                            $score = isset($p['score']) ? (float) $p['score'] : ($resp->score !== null ? (float) $resp->score : null);
                        }

                        $rawText  = ! empty($item['desc']) ? $item['desc'] : ($item['aspek'] ?? '');
                        $itemText = $cleanText((string) $rawText);
                        if ($score !== null && $itemText !== '') {
                            if ((int) round($score) === 3) {
                                $itemsNilai3[] = $itemText;
                            } elseif ((int) round($score) === 1) {
                                $itemsNilai1[] = $itemText;
                            }
                        }

                        if ($score !== null) {
                            $totNilai += ($bobot * $score);
                            $totBobot += $bobot;
                        }
                    } elseif ($inputType === 'SINGLE_CHECKLIST' && $resp) {
                        $p = appraisal_resolve_active_payload($resp, 'readonly');
                        $isChecked = (isset($p['boolean_value']) && in_array(strtoupper((string) $p['boolean_value']), ['Y', '1', 'TRUE'], true))
                            || ! empty($p['checked_actions']);
                        if ($isChecked) {
                            $checkedCount++;
                            $rawText  = ! empty($item['desc']) ? $item['desc'] : ($item['parameter'] ?? '');
                            $itemText = $cleanText((string) $rawText);
                            if ($itemText !== '') {
                                $itemsKompetensiTambahan[] = $itemText;
                            }
                        }
                    }
                }
            }
            $hasScored        = $totBobot > 0;
            $suffixA          = appraisal_format_operator_suffix($checkedCount);
            $displaySkorAkhir = $hasScored ? appraisal_format_operator_score($totNilai, $checkedCount) : '—';

            return [
                'totNilai'                => $totNilai,
                'totBobot'                => $totBobot,
                'checkedCount'            => $checkedCount,
                'suffixA'                 => $suffixA,
                'displaySkorAkhir'        => $displaySkorAkhir,
                'itemsNilai3'             => $itemsNilai3,
                'itemsNilai1'             => $itemsNilai1,
                'itemsKompetensiTambahan' => $itemsKompetensiTambahan,
            ];
        }

        $itemsNilai4             = [];
        $itemsNilai1             = [];
        $itemsKompetensiTambahan = [];
        $cleanText               = static function (string $t): string {
            return preg_replace('/^[a-z0-9][\.\)]\s*/i', '', trim($t));
        };

        foreach ($sections as $sec) {
            $inputType = strtoupper((string) ($sec['type'] ?? 'SCORE'));
            foreach ($sec['items'] ?? [] as $item) {
                $itemId  = (int) ($item['id'] ?? 0);
                $actions = appraisal_parse_actions($item['indikator'] ?? null);
                $resp    = $responsesByItemId[$itemId] ?? null;
                $payload = appraisal_resolve_active_payload($resp, 'readonly');

                if ($inputType === 'BOOLEAN') {
                    $checkedActions = $payload['checked_actions'] ?? [];
                    $booleanValue   = $payload['boolean_value'] ?? null;
                    if (! empty($actions)) {
                        foreach ($actions as $kIdx => $ka) {
                            $isChecked = is_array($checkedActions) && appraisal_parse_checked((int) $kIdx, $checkedActions);
                            if ($isChecked) {
                                $itemsKompetensiTambahan[] = $cleanText($ka);
                            }
                        }
                    } elseif (in_array(strtoupper((string) ($booleanValue ?? '')), ['Y', '1', 'TRUE'], true)) {
                        $title = (string) ($item['kompetensi'] ?? '');
                        if ($title !== '') {
                            $itemsKompetensiTambahan[] = $cleanText($title);
                        }
                    }
                } else {
                    $savedActionScores = $payload['action_scores'] ?? [];
                    $savedItemScore    = isset($payload['score']) && $payload['score'] !== ''
                        ? (float) $payload['score']
                        : (($resp && $resp->score !== null) ? (float) $resp->score : null);

                    if (! empty($actions)) {
                        foreach ($actions as $aIdx => $actionText) {
                            $s = $savedActionScores[$aIdx] ?? $savedActionScores[(string) $aIdx] ?? $savedItemScore ?? 0.00;
                            $s = max(0.00, min(4.00, round(((float) $s) / 0.05) * 0.05));
                            if ($s >= 3.99) {
                                $itemsNilai4[] = $cleanText($actionText);
                            } elseif ($s <= 1.01) {
                                $itemsNilai1[] = $cleanText($actionText);
                            }
                        }
                    } else {
                        $s     = max(0.00, min(4.00, round(((float) ($savedItemScore ?? 0.00)) / 0.05) * 0.05));
                        $title = (string) ($item['kompetensi'] ?? '');
                        if ($s >= 3.99 && $title !== '') {
                            $itemsNilai4[] = $cleanText($title);
                        } elseif ($s <= 1.01 && $title !== '') {
                            $itemsNilai1[] = $cleanText($title);
                        }
                    }
                }
            }
        }

        return [
            'itemsNilai4'             => $itemsNilai4,
            'itemsNilai1'             => $itemsNilai1,
            'itemsKompetensiTambahan' => $itemsKompetensiTambahan,
        ];
    }
}

if (! function_exists('appraisal_render_delta')) {
    /**
     * Render directional delta badge (↑X.XX / ↓X.XX / -) comparing score against baseScore.
     */
    function appraisal_render_delta(?float $score, ?float $baseScore, int $decimals = 2, bool $showFlat = true): string
    {
        if ($score === null || $baseScore === null) {
            return '';
        }

        $diff = round($score - $baseScore, $decimals);

        if ($diff > 0) {
            $mag = number_format(abs($diff), $decimals);
            return '<span class="ap-delta is-up" aria-label="Naik ' . $mag . '">&uarr;' . $mag . '</span>';
        }

        if ($diff < 0) {
            $mag = number_format(abs($diff), $decimals);
            return '<span class="ap-delta is-down" aria-label="Turun ' . $mag . '">&darr;' . $mag . '</span>';
        }

        if (! $showFlat) {
            return '';
        }

        return '<span class="ap-delta is-flat" aria-label="Tidak berubah">-</span>';
    }
}

if (! function_exists('appraisal_render_compare_score')) {
    /**
     * Render a comparison score cell with neutral tabular score + inline directional delta.
     */
    function appraisal_render_compare_score(?float $score, ?float $baseScore, int $decimals = 2): string
    {
        if ($score === null) {
            return '<span class="ap-compare-empty">-</span>';
        }

        $val   = number_format($score, $decimals);
        $tier  = appraisal_rating_meta($score, false)['tier'];
        $delta = appraisal_render_delta($score, $baseScore, $decimals, true);
        $dot   = '<span class="score-dot score-solid--' . esc($tier) . '" aria-hidden="true"></span>';

        return '<span class="ap-compare-cell"><span class="ap-compare-val">' . $dot . $val . '</span>' . $delta . '</span>';
    }
}

if (! function_exists('appraisal_operator_item_tier')) {
    /**
     * Resolve tier key for an individual Operator aspect score (1=Kurang, 2=Baik, 3=Sangat Baik).
     */
    function appraisal_operator_item_tier(?float $score): string
    {
        if ($score === null || $score <= 0) {
            return 'zero';
        }
        $sInt = (int) round($score);
        if ($sInt >= 3) {
            return 'high';
        }
        if ($sInt >= 2) {
            return 'med_high';
        }
        return 'low';
    }
}

if (! function_exists('appraisal_operator_item_tier_class')) {
    /**
     * Resolve score-pill--* class for an individual Operator aspect score.
     */
    function appraisal_operator_item_tier_class(?float $score): string
    {
        return 'score-pill--' . appraisal_operator_item_tier($score);
    }
}
