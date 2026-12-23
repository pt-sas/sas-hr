<?php

namespace Config;

/**
 * Single source of truth for score predicate colors (5-tier strict scale).
 * CSS mirror: public/css/score-tiers.css. Keep both in sync.
 */
class ScoreTiers
{
    public const TIERS = [
        'zero'     => ['label' => '0',           'solid' => '#9CA3AF', 'onSolid' => '#111827', 'light' => ['bg' => '#F3F4F6', 'border' => '#D1D5DB', 'text' => '#4B5563'], 'dark' => ['bg' => '#1F2937', 'text' => '#D1D5DB']],
        'low'      => ['label' => 'Low',         'solid' => '#ADEBAF', 'onSolid' => '#14591A', 'light' => ['bg' => '#EAFAEB', 'border' => '#ADEBAF', 'text' => '#14591A'], 'dark' => ['bg' => '#0D290F', 'text' => '#D4F7D6']],
        'med_low'  => ['label' => 'Medium-Low',  'solid' => '#72DD76', 'onSolid' => '#0F4513', 'light' => ['bg' => '#ADEBAF', 'border' => '#72DD76', 'text' => '#0F4513'], 'dark' => ['bg' => '#123B15', 'text' => '#ADEBAF']],
        'med_high' => ['label' => 'Medium-High', 'solid' => '#31CE36', 'onSolid' => '#06280A', 'light' => ['bg' => '#31CE36', 'border' => '#25A829', 'text' => '#06280A'], 'dark' => ['bg' => '#164E1A', 'text' => '#72DD76']],
        'high'     => ['label' => 'High',        'solid' => '#1B7A1F', 'onSolid' => '#FFFFFF', 'light' => ['bg' => '#1B7A1F', 'border' => '#14591A', 'text' => '#FFFFFF'], 'dark' => ['bg' => '#1B7A1F', 'text' => '#FFFFFF']],
    ];

    /** Legacy bucket key (used by dashboard counts) => tier key. */
    public const LEGACY_MAP = [
        'sangat_baik' => 'high',
        'baik'        => 'med_high',
        'cukup'       => 'med_low',
        'kurang'      => 'low',
    ];

    public static function get(?string $tier): array
    {
        return self::TIERS[$tier ?? 'zero'] ?? self::TIERS['zero'];
    }
}
