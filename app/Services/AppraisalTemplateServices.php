<?php

namespace App\Services;

use App\Entities\Appraisal;
use App\Entities\AppraisalTemplate;
use App\Exceptions\BusinessException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Models\M_AppraisalTemplate;
use CodeIgniter\Database\Exceptions\DatabaseException;

class AppraisalTemplateServices extends BaseServices
{
    public const SCOPE_TABLES = [
        'branch_ids'    => ['table' => 'md_template_branch',    'fk' => 'md_branch_id',    'master' => 'md_branch',    'type' => 'BRANCH'],
        'division_ids'  => ['table' => 'md_template_division',  'fk' => 'md_division_id',  'master' => 'md_division',  'type' => 'DIVISION'],
        'levelling_ids' => ['table' => 'md_template_levelling', 'fk' => 'md_levelling_id', 'master' => 'md_levelling', 'type' => 'LEVELLING'],
        'position_ids'  => ['table' => 'md_template_position',  'fk' => 'md_position_id',  'master' => 'md_position',  'type' => 'POSITION'],
    ];

    protected M_AppraisalTemplate $templateModel;

    public function __construct()
    {
        parent::__construct();
        $this->templateModel = new M_AppraisalTemplate();
    }

    /**
     * Persist or update an appraisal template with its scoping, sections, and items.
     *
     * @param array $payload Validated template payload
     * @param int $userId Current user ID
     * @param int|null $templateId Optional template ID if updating existing draft/unused template
     * @return int Persisted template ID
     * @throws Exception
     */
    public function saveTemplate(array $payload, int $userId, ?int $templateId = null): int
    {
        $rawSections = $payload['schema']['sections'] ?? $payload['sections'] ?? [];
        $sections = array_values(array_filter(
            (array) $rawSections,
            static fn($s) => !empty($s['items']) && is_array($s['items'])
        ));
        $scoping = (array) ($payload['scoping'] ?? []);

        if (trim((string) ($payload['template_code'] ?? '')) === '' || trim((string) ($payload['title'] ?? '')) === '') {
            throw new ValidationException('Kode dan judul template wajib diisi.');
        }
        if (empty($sections)) {
            throw new ValidationException('Template harus memiliki minimal satu kelompok kompetensi.');
        }

        // Scoping & Section compatibility validation
        $rawLevellingIds      = $scoping['levelling_ids'] ?? $scoping['leveling_ids'] ?? [];
        $levellingIds         = array_unique(array_filter(array_map('intval', (array) $rawLevellingIds)));
        $operatorLevellingIds = $this->getOperatorLevellingIds();
        $hasOperator          = !empty(array_intersect($levellingIds, $operatorLevellingIds));
        $hasNonOperator       = !empty(array_diff($levellingIds, $operatorLevellingIds));

        if ($hasOperator && $hasNonOperator) {
            throw new ValidationException('Jenjang Operator tidak dapat digabungkan dengan jenjang jabatan lainnya.');
        }

        if ($hasOperator) {
            $weightedItemCount = 0;
            foreach ($sections as &$sec) {
                $secType = strtoupper((string) ($sec['type'] ?? $sec['section_type'] ?? ''));
                if (in_array($secType, ['SCORE', 'BOOLEAN'], true)) {
                    throw new ValidationException('Template Operator hanya boleh menggunakan Single Checklist dan Weighted Checklist.');
                }
                if ($secType === 'WEIGHTED_CHECKLIST') {
                    foreach ($sec['items'] as &$item) {
                        $weightedItemCount++;
                        // Lock Operator weight to 1 to preserve the 5-15 predicate range
                        $item['bobot'] = 1;
                    }
                    unset($item);
                }
            }
            unset($sec);

            if ($weightedItemCount !== 5) {
                throw new ValidationException('Template Operator wajib memiliki tepat 5 butir Checklist Berbobot (bobot 1 per butir). Saat ini: ' . $weightedItemCount . ' butir.');
            }
        } else {
            foreach ($sections as $sec) {
                $secType = strtoupper((string) ($sec['type'] ?? $sec['section_type'] ?? ''));
                if (in_array($secType, ['SINGLE_CHECKLIST', 'WEIGHTED_CHECKLIST'], true)) {
                    throw new ValidationException('Template Staff/Supervisor hanya boleh menggunakan Checklist dan Skala.');
                }
            }
        }

        $targetGroup = $hasOperator ? 'OPERATOR' : 'PERMANENT';
        $schemaJson  = self::normalizeSchema(['sections' => $sections], $targetGroup);

        $totalScoreWeight = 0.0;
        $hasScore         = false;
        foreach ($schemaJson['sections'] as $sec) {
            if (($sec['type'] ?? '') === 'SCORE') {
                foreach ($sec['items'] as $item) {
                    $hasScore          = true;
                    $totalScoreWeight += (float) ($item['bobot'] ?? 0);
                }
            }
        }
        if ($hasScore && abs($totalScoreWeight - 100.0) > 0.05) {
            throw new ValidationException('Total bobot kelompok skala harus tepat 100%. Total saat ini: ' . $totalScoreWeight . '%');
        }

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            // 1. Header persistence (with target_group & normalized schema_json)
            $code        = trim((string) ($payload['template_code'] ?? ''));
            $title       = trim((string) ($payload['title'] ?? ''));
            $description = trim((string) ($payload['description'] ?? ''));
            $isactive    = (($payload['isactive'] ?? 'N') === 'Y') ? 'Y' : 'N';

            $existing = null;
            if (!empty($templateId)) {
                $existing = $this->templateModel->find($templateId);
                if (!$existing) {
                    throw new NotFoundException('Template tidak ditemukan.');
                }
                if ((! $existing->isDraft() && ! $existing->isPublished()) || $this->isTemplateInUse($templateId)) {
                    throw new BusinessException('Template yang sudah dipublish, diarsipkan, atau digunakan oleh data penilaian tidak dapat diubah secara langsung. Silakan buat Versi Baru.');
                }

                if ($existing->isPublished() && $isactive === 'Y') {
                    $sameCodeConflict = $db->table('md_appraisal_template')
                        ->where('template_code', $code)
                        ->where('md_appraisal_template_id !=', $templateId)
                        ->where('status', M_AppraisalTemplate::STATUS_PUBLISHED)
                        ->where('isactive', 'Y')
                        ->countAllResults();

                    if ($sameCodeConflict > 0) {
                        throw new BusinessException("Sudah terdapat template PUBLISHED aktif dengan kode [{$code}]. Gunakan kode lain atau arsipkan template tersebut terlebih dahulu.");
                    }
                }

                $this->templateModel->update($templateId, [
                    'template_code' => $code,
                    'title'         => $title,
                    'description'   => $description,
                    'target_group'  => $targetGroup,
                    'schema_json'   => json_encode($schemaJson, JSON_UNESCAPED_UNICODE),
                    'isactive'      => $isactive,
                    'updated_by'    => $userId,
                    'updated_at'    => date('Y-m-d H:i:s'),
                ]);
            } else {
                // Guard against multiple active drafts for the same template_code (matching createNewVersion)
                $existingDraft = $this->templateModel
                    ->where('template_code', $code)
                    ->where('status', M_AppraisalTemplate::STATUS_DRAFT)
                    ->where('isactive', 'Y')
                    ->first();

                if ($existingDraft) {
                    throw new BusinessException("Draft versi {$existingDraft->version} sudah ada untuk template {$existingDraft->template_code}. Selesaikan atau hapus draft tersebut terlebih dahulu.");
                }

                // Auto-increment version if template_code already exists
                $existingMax = $this->templateModel
                    ->selectMax('version')
                    ->where('template_code', $code)
                    ->first();
                $maxVer = $existingMax ? (int) $existingMax->version : 0;
                $version = ($maxVer > 0) ? ($maxVer + 1) : 1;

                $templateId = (int) $this->templateModel->insert([
                    'template_code' => $code,
                    'version'       => $version,
                    'title'         => $title,
                    'description'   => $description,
                    'target_group'  => $targetGroup,
                    'schema_json'   => json_encode($schemaJson, JSON_UNESCAPED_UNICODE),
                    'status'        => M_AppraisalTemplate::STATUS_DRAFT,
                    'isactive'      => $isactive,
                    'created_by'    => $userId,
                    'updated_by'    => $userId,
                ], true);

                if (empty($templateId)) {
                    throw new DatabaseException('Gagal membuat header template baru.');
                }
            }

            // 2. Sync scoping across the 4 mapping tables
            foreach (self::SCOPE_TABLES as $key => $cfg) {
                $db->table($cfg['table'])->where('md_appraisal_template_id', $templateId)->delete();
                $rawIds = $scoping[$key] ?? [];
                if ($key === 'levelling_ids' && empty($rawIds)) {
                    $rawIds = $scoping['leveling_ids'] ?? [];
                }
                $ids = array_unique(array_filter(array_map('intval', (array) $rawIds)));
                foreach ($ids as $scopeId) {
                    $db->table($cfg['table'])->insert([
                        'md_appraisal_template_id' => $templateId,
                        $cfg['fk']                 => $scopeId,
                        'isactive'                 => 'Y',
                        'created_by'               => $userId,
                        'updated_by'               => $userId,
                    ]);
                }
            }

            // Re-validate scope conflict when editing an unused PUBLISHED template
            if ($existing && $existing->isPublished() && $isactive === 'Y') {
                $refreshed = $this->templateModel->find($templateId);
                if ($refreshed) {
                    $this->assertNoScopeConflict($refreshed);
                }
            }

            if ($db->transStatus() === false) {
                $db->transRollback();
                throw new DatabaseException('Gagal menyimpan template penilaian.');
            }

            $db->transCommit();

            return $templateId;
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    /**
     * Publish a draft appraisal template ("DR" -> "CO").
     */
    public function publishTemplate(int $templateId, int $userId): bool
    {
        $template = $this->templateModel->find($templateId);

        if (! $template) {
            throw new NotFoundException('Template penilaian tidak ditemukan.');
        }

        if ($template->status !== M_AppraisalTemplate::STATUS_DRAFT) {
            throw new ValidationException('Hanya template berstatus DRAFT yang dapat dipublish.');
        }

        // Verify template has at least one active item in schema_json
        $itemCount = 0;
        $schema    = is_string($template->schema_json)
            ? json_decode($template->schema_json, true)
            : (array) ($template->schema_json ?? []);
        foreach ($schema['sections'] ?? [] as $sec) {
            $itemCount += count($sec['items'] ?? []);
        }

        if ($itemCount === 0) {
            throw new ValidationException('Template tidak dapat dipublish karena belum memiliki item penilaian.');
        }

        $this->assertNoScopeConflict($template);

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $template->status       = M_AppraisalTemplate::STATUS_PUBLISHED;
            $template->isactive     = 'Y';
            $template->published_at = date('Y-m-d H:i:s');
            $template->updated_by   = $userId;

            $this->templateModel->save($template);

            // Auto-archive previous published versions for this template_code
            $db->table('md_appraisal_template')
                ->where('template_code', $template->template_code)
                ->where('md_appraisal_template_id !=', $templateId)
                ->where('status', M_AppraisalTemplate::STATUS_PUBLISHED)
                ->update([
                    'status'     => M_AppraisalTemplate::STATUS_ARCHIVED,
                    'updated_by' => $userId,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);

            if ($db->transStatus() === false) {
                $db->transRollback();
                return false;
            }

            $db->transCommit();
            return true;
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    /**
     * Check if an appraisal template has any generated appraisals.
     */
    public function isTemplateInUse(int $templateId): bool
    {
        $db = \Config\Database::connect();
        return $db->table('md_appraisal')
            ->where('md_appraisal_template_id', $templateId)
            ->countAllResults() > 0;
    }

    /**
     * Get the count of appraisals using this template.
     */
    public function getAppraisalUsageCount(int $templateId): int
    {
        $db = \Config\Database::connect();
        return $db->table('md_appraisal')
            ->where('md_appraisal_template_id', $templateId)
            ->countAllResults();
    }

    /**
     * Clone a PUBLISHED ("CO") template into a new DRAFT ("DR") version (version + 1).
     */
    public function createNewVersion(int $templateId, int $userId): AppraisalTemplate
    {
        $sourceTemplate = $this->templateModel->find($templateId);

        if (! $sourceTemplate) {
            throw new NotFoundException('Template sumber tidak ditemukan.');
        }

        if ($sourceTemplate->status !== M_AppraisalTemplate::STATUS_PUBLISHED) {
            throw new ValidationException('Versi baru hanya dapat dibuat dari template berstatus PUBLISHED.');
        }

        // Guard against multiple active drafts for the same template code
        $existingDraft = $this->templateModel
            ->where('template_code', $sourceTemplate->template_code)
            ->where('status', M_AppraisalTemplate::STATUS_DRAFT)
            ->where('isactive', 'Y')
            ->first();

        if ($existingDraft) {
            throw new BusinessException("Draft versi {$existingDraft->version} sudah ada untuk template {$existingDraft->template_code}. Selesaikan atau hapus draft tersebut terlebih dahulu.");
        }

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            // Determine next version number for this template_code
            $maxVersionRow = $this->templateModel
                ->selectMax('version')
                ->where('template_code', $sourceTemplate->template_code)
                ->first();

            $nextVersion = ($maxVersionRow->version ?? $sourceTemplate->version) + 1;

            // 1. Duplicate Template Header (including target_group & compact schema_json)
            $newTemplate = new AppraisalTemplate();
            $newTemplate->template_code   = $sourceTemplate->template_code;
            $newTemplate->version         = $nextVersion;
            $newTemplate->title           = $sourceTemplate->title;
            $newTemplate->description     = $sourceTemplate->description;
            $newTemplate->target_group    = $sourceTemplate->target_group ?? 'PERMANENT';
            $newTemplate->schema_json     = $sourceTemplate->schema_json;
            $newTemplate->status          = M_AppraisalTemplate::STATUS_DRAFT;
            $newTemplate->isactive        = 'Y';
            $newTemplate->created_by      = $userId;
            $newTemplate->updated_by      = $userId;

            $newTemplateId = $this->templateModel->insert($newTemplate, true);

            // 2. Duplicate scoping mappings across the 4 tables
            foreach (self::SCOPE_TABLES as $cfg) {
                $rows = $db->table($cfg['table'])
                    ->where('md_appraisal_template_id', $templateId)
                    ->where('isactive', 'Y')
                    ->get()
                    ->getResultArray();

                foreach ($rows as $row) {
                    $db->table($cfg['table'])->insert([
                        'md_appraisal_template_id' => $newTemplateId,
                        $cfg['fk']                 => (int) $row[$cfg['fk']],
                        'isactive'                 => 'Y',
                        'created_by'               => $userId,
                        'updated_by'               => $userId,
                    ]);
                }
            }

            if ($db->transStatus() === false) {
                $db->transRollback();
                throw new DatabaseException('Gagal membuat versi baru template penilaian.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        return $this->templateModel->find($newTemplateId);
    }

    /**
     * Archive an appraisal template.
     *
     * @param int $templateId
     * @param int $userId
     * @return bool
     * @throws Exception
     */
    public function archiveTemplate(int $templateId, int $userId): bool
    {
        $template = $this->templateModel->find($templateId);

        if (! $template) {
            throw new NotFoundException('Template penilaian tidak ditemukan.');
        }

        if ($template->status === M_AppraisalTemplate::STATUS_ARCHIVED) {
            throw new ValidationException('Template sudah berstatus arsip.');
        }

        $template->status     = M_AppraisalTemplate::STATUS_ARCHIVED;
        $template->updated_by = $userId;
        $template->updated_at = date('Y-m-d H:i:s');

        return $this->templateModel->save($template);
    }

    /**
     * Activate / Reactivate an archived template back to PUBLISHED.
     *
     * @param int $templateId
     * @param int $userId
     * @return bool
     */
    public function activateTemplate(int $templateId, int $userId): bool
    {
        $template = $this->templateModel->find($templateId);

        if (! $template) {
            throw new NotFoundException('Template appraisal tidak ditemukan.');
        }

        if ($template->status === M_AppraisalTemplate::STATUS_PUBLISHED) {
            throw new ValidationException('Template sudah berstatus PUBLISHED (aktif).');
        }

        $this->assertNoScopeConflict($template);

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $template->status     = M_AppraisalTemplate::STATUS_PUBLISHED;
            $template->isactive   = 'Y';
            $template->updated_by = $userId;
            $template->updated_at = date('Y-m-d H:i:s');

            $this->templateModel->save($template);

            // Auto-archive any other PUBLISHED versions of the same template_code
            $db->table('md_appraisal_template')
                ->where('template_code', $template->template_code)
                ->where('md_appraisal_template_id !=', $templateId)
                ->where('status', M_AppraisalTemplate::STATUS_PUBLISHED)
                ->update([
                    'status'     => M_AppraisalTemplate::STATUS_ARCHIVED,
                    'updated_by' => $userId,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);

            if ($db->transStatus() === false) {
                $db->transRollback();
                return false;
            }

            $db->transCommit();
            return true;
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    /**
     * Sync target scoping across the 4 mapping tables for a template,
     * enforcing immutability for in-use PUBLISHED templates and scope-conflict checks.
     *
     * @param int   $templateId
     * @param array $scoping Map of branch_ids, division_ids, levelling_ids, position_ids
     * @param int   $userId
     * @return void
     */
    public function syncTemplateScoping(int $templateId, array $scoping, int $userId): void
    {
        $template = $this->templateModel->find($templateId);
        if (! $template) {
            throw new NotFoundException('Template tidak ditemukan.');
        }

        if ($template->isPublished() && $this->isTemplateInUse($templateId)) {
            throw new BusinessException('Template berstatus PUBLISHED yang sudah digunakan dalam penilaian karyawan tidak dapat diubah target scope-nya. Buat versi baru terlebih dahulu.');
        }

        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');
        $db->transBegin();

        try {
            foreach (self::SCOPE_TABLES as $key => $cfg) {
                $db->table($cfg['table'])->where('md_appraisal_template_id', $templateId)->delete();
                $rawIds = $scoping[$key] ?? [];
                if ($key === 'levelling_ids' && empty($rawIds)) {
                    $rawIds = $scoping['leveling_ids'] ?? [];
                }
                $ids = array_unique(array_filter(array_map('intval', (array) $rawIds)));
                foreach ($ids as $scopeId) {
                    $db->table($cfg['table'])->insert([
                        'md_appraisal_template_id' => $templateId,
                        $cfg['fk']                 => $scopeId,
                        'isactive'                 => 'Y',
                        'created_by'               => $userId,
                        'updated_by'               => $userId,
                        'created_at'               => $now,
                        'updated_at'               => $now,
                    ]);
                }
            }

            if ($template->isPublished() && ($template->isactive ?? 'Y') === 'Y') {
                $this->assertNoScopeConflict($template);
            }

            if ($db->transStatus() === false) {
                $db->transRollback();
                throw new DatabaseException('Gagal menyimpan target scoping template.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    /**
     * Guard against publishing/activating a template whose scope overlaps another active
     * PUBLISHED template (with a different template_code and same target_group) at the exact same specificity score.
     */
    private function assertNoScopeConflict(AppraisalTemplate $template): void
    {
        $conflict = $this->findScopeConflict($template);
        if ($conflict !== null) {
            throw new BusinessException(
                "Konflik scope dengan template PUBLISHED [{$conflict['template_code']}] {$conflict['title']} (v{$conflict['version']}) yang memiliki tingkat spesifisitas yang sama. Arsipkan template tersebut terlebih dahulu atau sesuaikan target scope."
            );
        }
    }

    /**
     * Return the first conflicting active PUBLISHED template (different template_code, same target_group,
     * same specificity score, overlapping across all 4 dimensions), or null if none.
     */
    private function findScopeConflict(AppraisalTemplate $template): ?array
    {
        $templateId  = (int) $template->md_appraisal_template_id;
        $targetGroup = strtoupper(trim((string) ($template->target_group ?? '')));
        if ($targetGroup === '') {
            $targetGroup = M_AppraisalTemplate::TARGET_GROUP_PERMANENT;
        }

        $db = \Config\Database::connect();

        $otherPublished = $db->table('md_appraisal_template')
            ->select('md_appraisal_template_id, template_code, title, version, target_group')
            ->where('status', M_AppraisalTemplate::STATUS_PUBLISHED)
            ->where('isactive', 'Y')
            ->where('template_code !=', (string) $template->template_code)
            ->where('md_appraisal_template_id !=', $templateId)
            ->get()
            ->getResultArray();

        $sameGroupPublished = array_values(array_filter(
            $otherPublished,
            static function (array $row) use ($targetGroup): bool {
                $rowGroup = strtoupper(trim((string) ($row['target_group'] ?? '')));
                if ($rowGroup === '') {
                    $rowGroup = M_AppraisalTemplate::TARGET_GROUP_PERMANENT;
                }
                return $rowGroup === $targetGroup;
            }
        ));

        if (empty($sameGroupPublished)) {
            return null;
        }

        $allIds      = array_merge([$templateId], array_map(static fn(array $r): int => (int) $r['md_appraisal_template_id'], $sameGroupPublished));
        $scopesByTpl = [];

        foreach (self::SCOPE_TABLES as $cfg) {
            $rows = $db->table($cfg['table'])
                ->select("md_appraisal_template_id, {$cfg['fk']} AS scope_id")
                ->whereIn('md_appraisal_template_id', $allIds)
                ->where('isactive', 'Y')
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $tId = (int) $row['md_appraisal_template_id'];
                $scopesByTpl[$tId][$cfg['type']][] = (int) $row['scope_id'];
            }
        }

        $targetScopes = $scopesByTpl[$templateId] ?? [];
        $targetScore  = $this->computeScopeSpecificityScore($targetScopes);

        foreach ($sameGroupPublished as $other) {
            $otherId     = (int) $other['md_appraisal_template_id'];
            $otherScopes = $scopesByTpl[$otherId] ?? [];
            $otherScore  = $this->computeScopeSpecificityScore($otherScopes);

            if ($targetScore !== $otherScore) {
                continue;
            }

            if ($this->scopesOverlap($targetScopes, $otherScopes)) {
                return $other;
            }
        }

        return null;
    }

    /**
     * Compute specificity score matching AppraisalTemplateResolverServices:
     * Position (8) > Levelling (4) > Division (2) > Branch (1) > Global (0).
     */
    private function computeScopeSpecificityScore(array $scopes): int
    {
        return (! empty($scopes['POSITION']) ? 8 : 0)
            + (! empty($scopes['LEVELLING']) ? 4 : 0)
            + (! empty($scopes['DIVISION']) ? 2 : 0)
            + (! empty($scopes['BRANCH']) ? 1 : 0);
    }

    /**
     * Return true if two scope maps overlap across all 4 dimensions (empty = wildcard).
     */
    private function scopesOverlap(array $a, array $b): bool
    {
        foreach (['POSITION', 'LEVELLING', 'DIVISION', 'BRANCH'] as $dim) {
            $setA = $a[$dim] ?? [];
            $setB = $b[$dim] ?? [];
            if (! empty($setA) && ! empty($setB) && empty(array_intersect($setA, $setB))) {
                return false;
            }
        }

        return true;
    }

    /**
     * Unpublish a PUBLISHED template back to DRAFT (Zero-Usage Undo).
     * Allowed only if no employee appraisal transactions have been generated from it.
     *
     * @param int $templateId
     * @param int $userId
     * @return bool
     */
    public function unpublishTemplate(int $templateId, int $userId): bool
    {
        $template = $this->templateModel->find($templateId);

        if (! $template) {
            throw new NotFoundException('Template penilaian tidak ditemukan.');
        }

        if ($template->status !== M_AppraisalTemplate::STATUS_PUBLISHED) {
            throw new ValidationException('Hanya template berstatus PUBLISHED yang dapat dibatalkan publish-nya.');
        }

        $usageCount = $this->getAppraisalUsageCount($templateId);
        if ($usageCount > 0) {
            throw new BusinessException("Tidak dapat membatalkan publish: Template ini sudah digunakan oleh {$usageCount} penilaian karyawan aktif.");
        }

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $template->status       = M_AppraisalTemplate::STATUS_DRAFT;
            $template->published_at = null;
            $template->updated_by   = $userId;

            $this->templateModel->save($template);

            // If publishing this template had auto-archived a previous version, restore the most recent one
            $lastArchived = $this->templateModel
                ->where('template_code', $template->template_code)
                ->where('md_appraisal_template_id !=', $templateId)
                ->where('status', M_AppraisalTemplate::STATUS_ARCHIVED)
                ->where('isactive', 'Y')
                ->orderBy('version', 'DESC')
                ->first();

            if ($lastArchived && $this->findScopeConflict($lastArchived) === null) {
                $lastArchived->status     = M_AppraisalTemplate::STATUS_PUBLISHED;
                $lastArchived->updated_by = $userId;
                $this->templateModel->save($lastArchived);
            }

            if ($db->transStatus() === false) {
                $db->transRollback();
                return false;
            }

            $db->transCommit();
            return true;
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    /**
     * Safely delete a template, scoping, sections, and items.
     * Allowed if template is DRAFT, or PUBLISHED/ARCHIVED with 0 appraisals linked.
     *
     * @param int $templateId
     * @return bool
     */
    public function deleteTemplate(int $templateId): bool
    {
        $template = $this->templateModel->find($templateId);

        if (! $template) {
            throw new NotFoundException('Template appraisal tidak ditemukan.');
        }

        $usageCount = $this->getAppraisalUsageCount($templateId);
        if ($usageCount > 0) {
            throw new BusinessException("Template tidak dapat dihapus karena sudah memiliki {$usageCount} data penilaian karyawan. Silakan gunakan fungsi Arsip.");
        }

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            // 1. Delete scoping mappings across the 4 tables
            foreach (self::SCOPE_TABLES as $cfg) {
                $db->table($cfg['table'])->where('md_appraisal_template_id', $templateId)->delete();
            }

            // 2. Delete header
            $this->templateModel->delete($templateId, true); // true for permanent delete

            if ($db->transStatus() === false) {
                $db->transRollback();
                return false;
            }

            $db->transCommit();
            return true;
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    /**
     * Resolve Operator md_levelling_id(s) dynamically from md_levelling.
     *
     * @return int[]
     */
    protected function getOperatorLevellingIds(): array
    {
        $db   = \Config\Database::connect();
        $rows = $db->table('md_levelling')
            ->select('md_levelling_id')
            ->where('UPPER(name)', 'OPERATOR')
            ->where('isactive', 'Y')
            ->get()
            ->getResultArray();

        $ids = array_values(array_filter(array_map('intval', array_column($rows, 'md_levelling_id'))));

        return ! empty($ids) ? $ids : [100006];
    }

    /**
     * Normalize and sanitize a direct schema_json payload (['sections' => [...]]):
     * - Enforces canonical section names & default scales
     * - Preserves existing unique section/item IDs and assigns new unique IDs only when missing
     * - Auto-distributes SCORE bobot to sum to 100 when omitted
     * - Trims text fields and omits empty optional keys (desc, indikator)
     */
    public static function normalizeSchema(array $schema, string $targetGroup = 'PERMANENT'): array
    {
        $rawSections = (array) ($schema['sections'] ?? []);

        $secNameMap = [
            'SCORE'              => 'PERFORMA',
            'BOOLEAN'            => 'KOMPETENSI TAMBAHAN',
            'WEIGHTED_CHECKLIST' => 'PENILAIAN KINERJA',
            'SINGLE_CHECKLIST'   => 'PENILAIAN TAMBAHAN',
        ];

        $maxSecId  = 0;
        $maxItemId = 100;
        foreach ($rawSections as $sec) {
            $sid = (int) ($sec['id'] ?? $sec['md_appraisal_section_id'] ?? 0);
            if ($sid > $maxSecId) {
                $maxSecId = $sid;
            }
            foreach ((array) ($sec['items'] ?? []) as $it) {
                $iid = (int) ($it['id'] ?? $it['md_appraisal_template_item_id'] ?? 0);
                if ($iid > $maxItemId) {
                    $maxItemId = $iid;
                }
            }
        }

        $nextSecId   = max(1, $maxSecId + 1);
        $nextItemId  = max(101, $maxItemId + 1);
        $usedSecIds  = [];
        $usedItemIds = [];
        $sections    = [];

        foreach ($rawSections as $sec) {
            $rawItems = (array) ($sec['items'] ?? []);
            if (empty($rawItems)) {
                continue;
            }

            $secType = strtoupper(trim((string) ($sec['type'] ?? $sec['section_type'] ?? 'SCORE')));

            $secId = (int) ($sec['id'] ?? $sec['md_appraisal_section_id'] ?? 0);
            if ($secId <= 0 || isset($usedSecIds[$secId])) {
                while (isset($usedSecIds[$nextSecId])) {
                    $nextSecId++;
                }
                $secId = $nextSecId++;
            }
            $usedSecIds[$secId] = true;

            // Compute auto-distributed weights if SCORE items have no explicit bobot
            $itemCount  = count($rawItems);
            $sumWeights = 0.0;
            foreach ($rawItems as $it) {
                $sumWeights += (float) ($it['bobot'] ?? $it['weight'] ?? 0);
            }
            $autoDistributeScore = ($secType === 'SCORE' && $sumWeights <= 0 && $itemCount > 0);
            $equalScoreWeight    = $autoDistributeScore ? round(100.0 / $itemCount, 2) : 0.0;
            $runningScoreWeight  = 0.0;

            $items = [];
            foreach (array_values($rawItems) as $idx => $it) {
                $itemId = (int) ($it['id'] ?? $it['md_appraisal_template_item_id'] ?? 0);
                if ($itemId <= 0 || isset($usedItemIds[$itemId])) {
                    while (isset($usedItemIds[$nextItemId])) {
                        $nextItemId++;
                    }
                    $itemId = $nextItemId++;
                }
                $usedItemIds[$itemId] = true;

                $rawIndikator = $it['indikator'] ?? [];
                if (is_string($rawIndikator)) {
                    $rawIndikator = json_decode($rawIndikator, true) ?: explode("\n", $rawIndikator);
                }
                $indikator = is_array($rawIndikator)
                    ? array_values(array_filter(array_map('trim', $rawIndikator), static fn($v) => $v !== ''))
                    : [];

                $desc = trim((string) ($it['desc'] ?? $it['description'] ?? ''));

                if ($secType === 'SCORE') {
                    if ($autoDistributeScore) {
                        $w = ($idx === $itemCount - 1)
                            ? round(100.0 - $runningScoreWeight, 2)
                            : $equalScoreWeight;
                        $runningScoreWeight += $w;
                    } else {
                        $w = (float) ($it['bobot'] ?? $it['weight'] ?? 0);
                    }
                    $entry = [
                        'id'         => $itemId,
                        'kompetensi' => trim((string) ($it['kompetensi'] ?? $it['title'] ?? '')),
                        'bobot'      => ($w == (int) $w) ? (int) $w : $w,
                    ];
                    if ($desc !== '') {
                        $entry['desc'] = $desc;
                    }
                    if (!empty($indikator)) {
                        $entry['indikator'] = $indikator;
                    }
                    $items[] = $entry;
                } elseif ($secType === 'BOOLEAN') {
                    $entry = [
                        'id'         => $itemId,
                        'kompetensi' => trim((string) ($it['kompetensi'] ?? $it['title'] ?? '')),
                    ];
                    if ($desc !== '') {
                        $entry['desc'] = $desc;
                    }
                    if (!empty($indikator)) {
                        $entry['indikator'] = $indikator;
                    }
                    $items[] = $entry;
                } elseif ($secType === 'WEIGHTED_CHECKLIST') {
                    $w = (float) ($it['bobot'] ?? $it['weight'] ?? 1);
                    if ($w <= 0) {
                        $w = 1.0;
                    }
                    $entry = [
                        'id'    => $itemId,
                        'aspek' => trim((string) ($it['aspek'] ?? $it['title'] ?? '')),
                        'bobot' => ($w == (int) $w) ? (int) $w : $w,
                    ];
                    if ($desc !== '') {
                        $entry['desc'] = $desc;
                    }
                    $items[] = $entry;
                } else {
                    // SINGLE_CHECKLIST
                    $entry = [
                        'id'        => $itemId,
                        'parameter' => trim((string) ($it['parameter'] ?? $it['title'] ?? '')),
                    ];
                    if (!empty($indikator)) {
                        $entry['indikator'] = $indikator;
                    }
                    $items[] = $entry;
                }
            }

            $secObj = [
                'id'   => $secId,
                'name' => $secNameMap[$secType] ?? trim((string) ($sec['name'] ?? 'Section')),
                'type' => $secType,
            ];
            if ($secType === 'SCORE') {
                $scale = is_array($sec['scale'] ?? null) && count($sec['scale']) >= 2
                    ? [(int) $sec['scale'][0], (int) $sec['scale'][1]]
                    : [0, 4];
                $secObj['scale'] = $scale;
            } elseif ($secType === 'WEIGHTED_CHECKLIST') {
                $scale = is_array($sec['scale'] ?? null) && count($sec['scale']) >= 2
                    ? [(int) $sec['scale'][0], (int) $sec['scale'][1]]
                    : [1, 3];
                $secObj['scale'] = $scale;
            }
            $secObj['items'] = $items;

            $sections[] = $secObj;
        }

        return ['sections' => $sections];
    }

    /**
     * @deprecated Use normalizeSchema(['sections' => $sections], $targetGroup) instead.
     */
    public static function compactSchema(array $sections, string $targetGroup = 'PERMANENT'): array
    {
        return self::normalizeSchema(['sections' => $sections], $targetGroup);
    }

    /**
     * Read-only adapter for Evaluation / Scoring / PDF consumers:
     * Expand compact schema_json into the legacy {template, sections, items} shape
     * consumed by AppraisalScoringServices, AppraisalEvaluation, and PDF/filling views.
     * Template CRUD (show/save) does NOT use this method and operates on schema_json directly.
     */
    public static function expandSchema(array $data, ?AppraisalTemplate $template = null): array
    {
        // Already in legacy flat format
        if (isset($data['items']) && is_array($data['items']) && isset($data['sections']) && !isset($data['sections'][0]['items'])) {
            return $data;
        }

        $sections    = [];
        $items       = [];
        $usedSecIds  = [];
        $usedItemIds = [];
        $nextSecId   = 1;
        $nextItemId  = 101;
        $tplId       = $template ? (int) $template->md_appraisal_template_id : (int) ($data['template']['md_appraisal_template_id'] ?? 0);

        foreach ($data['sections'] ?? [] as $sIdx => $sec) {
            $secId   = (int) ($sec['id'] ?? ($sIdx + 1));
            if ($secId <= 0 || isset($usedSecIds[$secId])) {
                while (isset($usedSecIds[$nextSecId])) {
                    $nextSecId++;
                }
                $secId = $nextSecId++;
            }
            $usedSecIds[$secId] = true;

            $secType = strtoupper((string) ($sec['type'] ?? 'SCORE'));
            $scale   = $sec['scale'] ?? ($secType === 'SCORE' ? [0, 4] : ($secType === 'WEIGHTED_CHECKLIST' ? [1, 3] : [0, 1]));
            $minS    = (int) ($scale[0] ?? 0);
            $maxS    = (int) ($scale[1] ?? ($secType === 'SCORE' ? 4 : ($secType === 'WEIGHTED_CHECKLIST' ? 3 : 1)));

            $secWeight = 0.0;
            $secItems  = (array) ($sec['items'] ?? []);

            foreach ($secItems as $iIdx => $it) {
                $itemId = (int) ($it['id'] ?? (($sIdx + 1) * 100 + $iIdx + 1));
                if ($itemId <= 0 || isset($usedItemIds[$itemId])) {
                    while (isset($usedItemIds[$nextItemId])) {
                        $nextItemId++;
                    }
                    $itemId = $nextItemId++;
                }
                $usedItemIds[$itemId] = true;
                $bobot  = (float) ($it['bobot'] ?? 0);
                $secWeight += $bobot;

                $title = (string) ($it['kompetensi'] ?? $it['aspek'] ?? $it['parameter'] ?? '');
                $desc  = (string) ($it['desc'] ?? '');
                $actions = (array) ($it['indikator'] ?? []);

                $cfg = [
                    'min_score' => $minS,
                    'max_score' => $maxS,
                ];
                if ($secType === 'SCORE' || $secType === 'BOOLEAN') {
                    $cfg['competency'] = $title;
                    if (!empty($actions)) {
                        $cfg['key_actions'] = $actions;
                    }
                } elseif ($secType === 'WEIGHTED_CHECKLIST') {
                    $cfg['aspect'] = $title;
                    $cfg['bobot']  = $bobot;
                    if ($desc !== '') {
                        $cfg['description'] = $desc;
                    }
                } elseif ($secType === 'SINGLE_CHECKLIST' && !empty($actions)) {
                    $cfg['key_actions'] = $actions;
                }

                $items[] = [
                    'md_appraisal_template_item_id' => $itemId,
                    'md_appraisal_section_id'       => $secId,
                    'input_type'                    => $secType,
                    'title'                         => $title,
                    'description'                   => $desc,
                    'weight'                        => $bobot,
                    'sequence_order'                => $iIdx + 1,
                    'is_required'                   => 'Y',
                    'config'                        => $cfg,
                ];
            }

            $sections[] = [
                'md_appraisal_section_id'  => $secId,
                'md_appraisal_template_id' => $tplId,
                'name'                     => (string) ($sec['name'] ?? ''),
                'section_type'             => $secType,
                'weight'                   => $secWeight,
                'sequence_order'           => $sIdx + 1,
                'description'              => '',
            ];
        }

        $tplArr = $data['template'] ?? [];
        if ($template) {
            $tplArr = [
                'md_appraisal_template_id' => (int) $template->md_appraisal_template_id,
                'template_code'            => $template->template_code,
                'title'                    => $template->title,
                'version'                  => (int) $template->version,
                'status'                   => $template->status,
                'target_group'             => $template->target_group ?? 'PERMANENT',
            ];
        }

        $result = [
            'template' => $tplArr,
            'sections' => $sections,
            'items'    => $items,
        ];
        if (isset($data['config'])) {
            $result['config'] = $data['config'];
        }

        return $result;
    }

    /**
     * Resolve and expand the immutable schema_json from md_appraisal_template
     * for a given Appraisal record via md_appraisal_template_id.
     */
    public static function resolveExpandedSchemaForAppraisal(Appraisal $appraisal): array
    {
        static $cache = [];

        $templateId = (int) ($appraisal->md_appraisal_template_id ?? 0);
        if ($templateId <= 0) {
            return ['template' => [], 'sections' => [], 'items' => []];
        }

        if (! isset($cache[$templateId])) {
            $template = (new M_AppraisalTemplate())->find($templateId);
            if (! $template) {
                $cache[$templateId] = ['template' => [], 'sections' => [], 'items' => []];
            } else {
                $raw    = $template->schema_json ?? [];
                $schema = is_string($raw) ? (json_decode($raw, true) ?: []) : (array) $raw;
                $cache[$templateId] = self::expandSchema(is_array($schema) ? $schema : [], $template);
            }
        }

        return $cache[$templateId];
    }
}