<?php
/**
 * Reusable inline legend for the 5-tier green score gradient palette.
 * Backed by Config\ScoreTiers & public/css/score-tiers.css.
 *
 * Optional vars:
 * - $legend_is_operator (bool)  defaults to $is_operator ?? false
 * - $legend_show_zero   (bool)  defaults to true
 * - $legend_rating_scale (array|null) optional custom staff rating scale
 */
$legendIsOperator = isset($legend_is_operator)
    ? (bool) $legend_is_operator
    : (bool) ($is_operator ?? false);
$legendShowZero   = isset($legend_show_zero) ? (bool) $legend_show_zero : true;
$legendScale      = $legend_rating_scale ?? ($template_snapshot['rating_scale'] ?? null);

$legendItems = [];

if ($legendShowZero) {
    $legendItems[] = [
        'tier'  => 'zero',
        'label' => 'Belum Dinilai',
        'range' => $legendIsOperator ? '0' : '0.00',
    ];
}

if ($legendIsOperator) {
    $legendItems[] = ['tier' => 'low',      'label' => 'Kurang',      'range' => '5–7'];
    $legendItems[] = ['tier' => 'med_high', 'label' => 'Baik',        'range' => '8–12'];
    $legendItems[] = ['tier' => 'high',     'label' => 'Sangat Baik', 'range' => '13–15'];
} else {
    $customRanges = [];
    if (is_array($legendScale) && ! empty($legendScale)) {
        foreach ($legendScale as $entry) {
            $lbl = trim((string) ($entry['label'] ?? ''));
            if ($lbl === '' || ! isset($entry['min'], $entry['max'])) {
                continue;
            }
            $norm = strtolower($lbl);
            $tier = 'low';
            if (strpos($norm, 'sangat') !== false) {
                $tier = 'high';
            } elseif (strpos($norm, 'baik') !== false) {
                $tier = 'med_high';
            } elseif (strpos($norm, 'cukup') !== false) {
                $tier = 'med_low';
            }
            $customRanges[$tier] = [
                'tier'  => $tier,
                'label' => $lbl,
                'range' => number_format((float) $entry['min'], 2) . '–' . number_format((float) $entry['max'], 2),
            ];
        }
    }

    if (count($customRanges) >= 3) {
        foreach (['low', 'med_low', 'med_high', 'high'] as $tierKey) {
            if (isset($customRanges[$tierKey])) {
                $legendItems[] = $customRanges[$tierKey];
            }
        }
    } else {
        $legendItems[] = ['tier' => 'low',      'label' => 'Kurang',      'range' => '< 2.00'];
        $legendItems[] = ['tier' => 'med_low',  'label' => 'Cukup',       'range' => '2.00–2.74'];
        $legendItems[] = ['tier' => 'med_high', 'label' => 'Baik',        'range' => '2.75–3.49'];
        $legendItems[] = ['tier' => 'high',     'label' => 'Sangat Baik', 'range' => '≥ 3.50'];
    }
}
?>
<div class="score-legend" role="note" aria-label="Keterangan warna skala nilai">
    <?php foreach ($legendItems as $item): ?>
        <span class="score-legend-item">
            <span class="score-legend-swatch score-solid--<?= esc($item['tier']) ?>" aria-hidden="true"></span>
            <span class="score-legend-label"><?= esc($item['label']) ?></span>
            <?php if (! empty($item['range'])): ?>
                <span class="score-legend-range">(<?= esc($item['range']) ?>)</span>
            <?php endif; ?>
        </span>
    <?php endforeach; ?>
</div>
