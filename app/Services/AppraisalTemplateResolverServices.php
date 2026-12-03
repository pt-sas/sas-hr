<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Exceptions\NotFoundException;
use App\Models\M_AppraisalTemplate;
use CodeIgniter\Database\BaseConnection;

class AppraisalTemplateResolverServices extends BaseServices
{
    protected BaseConnection $db;
    protected M_AppraisalTemplate $templateModel;

    /** @var array<string, array{candidates: array, scopesByTpl: array}> */
    private array $candidateCache = [];

    /** @var int[]|null */
    private ?array $operatorLevellingIds = null;

    public function __construct()
    {
        parent::__construct();
        $this->db            = \Config\Database::connect();
        $this->templateModel = new M_AppraisalTemplate();
    }

    /**
     * Clear in-memory caches (useful when template statuses/scopes change mid-request).
     */
    public function clearCache(): void
    {
        $this->candidateCache       = [];
        $this->operatorLevellingIds = null;
    }

    /**
     * Resolve the appropriate template ID for a given branch, division, levelling, and position.
     *
     * Specificity Hierarchy:
     * - Position:  8 points
     * - Levelling: 4 points
     * - Division:  2 points
     * - Branch:    1 point
     * - Global:    0 points
     *
     * @param int|array $branchId
     * @param int|array $divisionId
     * @param int       $levellingId
     * @param int       $positionId
     * @param bool      $includeDraft Whether to consider DRAFT templates (e.g. for simulations)
     * @return int
     */
    public function resolveTemplateId($branchId, $divisionId, int $levellingId, int $positionId = 0, bool $includeDraft = false): int
    {
        $resolved = $this->resolveTemplateDetails($branchId, $divisionId, $levellingId, $positionId, $includeDraft);

        return (int) $resolved['template']['md_appraisal_template_id'];
    }

    /**
     * Resolve the matching template row and its specificity score.
     *
     * @param int|array $branchId
     * @param int|array $divisionId
     * @param int       $levellingId
     * @param int       $positionId
     * @param bool      $includeDraft
     * @return array{template: array, score: int}
     */
    public function resolveTemplateDetails($branchId, $divisionId, int $levellingId, int $positionId = 0, bool $includeDraft = false): array
    {
        $branchIds   = is_array($branchId) ? array_filter(array_map('intval', $branchId)) : ($branchId > 0 ? [(int) $branchId] : []);
        $divisionIds = is_array($divisionId) ? array_filter(array_map('intval', $divisionId)) : ($divisionId > 0 ? [(int) $divisionId] : []);

        $cacheData   = $this->loadCandidateData($includeDraft);
        $candidates  = $cacheData['candidates'];
        $scopesByTpl = $cacheData['scopesByTpl'];

        if (empty($candidates)) {
            $statusLabel = $includeDraft ? 'aktif' : 'PUBLISHED yang aktif';
            throw new NotFoundException("Tidak ada template appraisal {$statusLabel} di sistem.");
        }

        // Isolate OPERATOR vs PERMANENT templates so OPERATOR employees never fall back to Staff/SPV templates
        $operatorIds         = $this->getOperatorLevellingIds();
        $expectedTargetGroup = ($levellingId > 0 && in_array($levellingId, $operatorIds, true))
            ? M_AppraisalTemplate::TARGET_GROUP_OPERATOR
            : M_AppraisalTemplate::TARGET_GROUP_PERMANENT;

        // Evaluate PUBLISHED templates first so DRAFTs never shadow live templates in simulation
        $publishedCandidates = array_values(array_filter(
            $candidates,
            static fn(array $tpl): bool => ($tpl['status'] ?? '') === M_AppraisalTemplate::STATUS_PUBLISHED
        ));

        $best = $this->selectBestMatch($publishedCandidates, $scopesByTpl, $branchIds, $divisionIds, $levellingId, $positionId, $expectedTargetGroup, true);

        if (! $best && $includeDraft) {
            $draftCandidates = array_values(array_filter(
                $candidates,
                static fn(array $tpl): bool => ($tpl['status'] ?? '') === M_AppraisalTemplate::STATUS_DRAFT
            ));
            $best = $this->selectBestMatch($draftCandidates, $scopesByTpl, $branchIds, $divisionIds, $levellingId, $positionId, $expectedTargetGroup, false);
        }

        if (! $best) {
            $branchStr   = implode(',', $branchIds);
            $divisionStr = implode(',', $divisionIds);
            throw new NotFoundException("No published appraisal template ({$expectedTargetGroup}) found matching Branch: [{$branchStr}], Division: [{$divisionStr}], Levelling: {$levellingId}, Position: {$positionId}.");
        }

        return $best;
    }

    /**
     * Load and cache candidate templates and their 4 scope mapping tables.
     *
     * @return array{candidates: array, scopesByTpl: array}
     */
    private function loadCandidateData(bool $includeDraft): array
    {
        $cacheKey = $includeDraft ? 'with_draft' : 'published_only';
        if (isset($this->candidateCache[$cacheKey])) {
            return $this->candidateCache[$cacheKey];
        }

        $allowedStatuses = [M_AppraisalTemplate::STATUS_PUBLISHED];
        if ($includeDraft) {
            $allowedStatuses[] = M_AppraisalTemplate::STATUS_DRAFT;
        }

        // 1. Fetch active templates, prioritizing PUBLISHED over DRAFT, then most recently published
        $candidates = $this->db->table('md_appraisal_template')
            ->select('md_appraisal_template_id, template_code, title, version, status, target_group, published_at')
            ->whereIn('status', $allowedStatuses)
            ->where('isactive', 'Y')
            ->orderBy("CASE WHEN status = 'PUBLISHED' THEN 0 ELSE 1 END", 'ASC', false)
            ->orderBy('published_at', 'DESC')
            ->orderBy('md_appraisal_template_id', 'DESC')
            ->get()
            ->getResultArray();

        $scopesByTpl = [];
        if (! empty($candidates)) {
            $candidateIds = array_column($candidates, 'md_appraisal_template_id');
            foreach (AppraisalTemplateServices::SCOPE_TABLES as $cfg) {
                $rows = $this->db->table($cfg['table'])
                    ->select("md_appraisal_template_id, {$cfg['fk']} AS scope_id")
                    ->whereIn('md_appraisal_template_id', $candidateIds)
                    ->where('isactive', 'Y')
                    ->get()
                    ->getResultArray();

                foreach ($rows as $row) {
                    $tId = (int) $row['md_appraisal_template_id'];
                    $scopesByTpl[$tId][$cfg['type']][] = (int) $row['scope_id'];
                }
            }
        }

        $this->candidateCache[$cacheKey] = [
            'candidates'  => $candidates,
            'scopesByTpl' => $scopesByTpl,
        ];

        return $this->candidateCache[$cacheKey];
    }

    /**
     * Load and cache Operator levelling ID(s) from md_levelling.
     *
     * @return int[]
     */
    private function getOperatorLevellingIds(): array
    {
        if ($this->operatorLevellingIds !== null) {
            return $this->operatorLevellingIds;
        }

        $rows = $this->db->table('md_levelling')
            ->select('md_levelling_id')
            ->where('UPPER(name)', 'OPERATOR')
            ->where('isactive', 'Y')
            ->get()
            ->getResultArray();

        $ids = array_values(array_filter(array_map('intval', array_column($rows, 'md_levelling_id'))));
        $this->operatorLevellingIds = ! empty($ids) ? $ids : [100006];

        return $this->operatorLevellingIds;
    }

    /**
     * Select the highest-scoring matching template from an ordered candidate list.
     * When $throwOnTie is true and multiple templates tie at the highest score,
     * throws a BusinessException instead of silently picking one.
     *
     * @return array{template: array, score: int, scopes: array}|null
     */
    private function selectBestMatch(
        array $candidates,
        array $scopesByTpl,
        array $branchIds,
        array $divisionIds,
        int $levellingId,
        int $positionId,
        string $expectedTargetGroup,
        bool $throwOnTie = true
    ): ?array {
        $bestMatches = [];
        $bestScore   = -1;

        foreach ($candidates as $tpl) {
            $tplGroup = strtoupper(trim((string) ($tpl['target_group'] ?? '')));
            if ($tplGroup === '') {
                $tplGroup = M_AppraisalTemplate::TARGET_GROUP_PERMANENT;
            }
            if ($tplGroup !== $expectedTargetGroup) {
                continue;
            }

            $tplId         = (int) $tpl['md_appraisal_template_id'];
            $tplScopes     = $scopesByTpl[$tplId] ?? [];
            $tplBranches   = $tplScopes['BRANCH'] ?? [];
            $tplDivisions  = $tplScopes['DIVISION'] ?? [];
            $tplLevellings = $tplScopes['LEVELLING'] ?? [];
            $tplPositions  = $tplScopes['POSITION'] ?? [];

            // Filtering: If template has specific scoping in a dimension, the employee must match
            if (! empty($tplPositions) && ($positionId <= 0 || ! in_array($positionId, $tplPositions, true))) {
                continue;
            }
            if (! empty($tplLevellings) && ($levellingId <= 0 || ! in_array($levellingId, $tplLevellings, true))) {
                continue;
            }
            if (! empty($tplDivisions)) {
                if (empty($divisionIds) || empty(array_intersect($divisionIds, $tplDivisions))) {
                    continue;
                }
            }
            if (! empty($tplBranches)) {
                if (empty($branchIds) || empty(array_intersect($branchIds, $tplBranches))) {
                    continue;
                }
            }

            // Specificity score: Position (8) > Levelling (4) > Division (2) > Branch (1) > Global (0)
            $score = (! empty($tplPositions) ? 8 : 0)
                + (! empty($tplLevellings) ? 4 : 0)
                + (! empty($tplDivisions) ? 2 : 0)
                + (! empty($tplBranches) ? 1 : 0);

            if ($score > $bestScore) {
                $bestScore   = $score;
                $bestMatches = [$tpl];
            } elseif ($score === $bestScore) {
                $bestMatches[] = $tpl;
            }
        }

        if (empty($bestMatches)) {
            return null;
        }

        if ($throwOnTie && count($bestMatches) > 1) {
            $labels = array_map(static function (array $t): string {
                $code  = $t['template_code'] ?? ('#' . ($t['md_appraisal_template_id'] ?? '?'));
                $title = $t['title'] ?? '';
                $ver   = (int) ($t['version'] ?? 1);
                return "[{$code}] {$title} (v{$ver})";
            }, $bestMatches);

            throw new BusinessException(
                'Konflik template (skor spesifisitas seri ' . $bestScore . '): ' . implode(' vs ', $labels)
            );
        }

        $bestMatch = $bestMatches[0];
        $bestId    = (int) $bestMatch['md_appraisal_template_id'];

        return [
            'template' => $bestMatch,
            'score'    => $bestScore,
            'scopes'   => $scopesByTpl[$bestId] ?? [],
        ];
    }
}
