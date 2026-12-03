<?php

namespace App\Services;

use App\Entities\AppraisalCycle;
use App\Exceptions\BusinessException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Models\M_AppraisalCycle;
use Exception;

class AppraisalCycleServices extends BaseServices
{
    protected M_AppraisalCycle $cycleModel;

    public function __construct()
    {
        parent::__construct();
        $this->cycleModel = new M_AppraisalCycle();
    }

    /**
     * Transition a cycle from Draft to Open and execute batch generation for active employees.
     *
     * @param int $cycleId
     * @param int $userId
     * @return array Summary of generated, skipped, and errors
     * @throws Exception
     */
    public function openCycle(int $cycleId, int $userId): array
    {
        $cycle = $this->cycleModel->find($cycleId);

        if (! $cycle) {
            throw new NotFoundException('Siklus penilaian tidak ditemukan.');
        }

        if ($cycle->status !== M_AppraisalCycle::STATUS_DRAFT) {
            throw new ValidationException('Hanya siklus berstatus DRAFT yang dapat dibuka.');
        }

        if (! empty($cycle->end_date) && date('Y-m-d') > $cycle->end_date) {
            throw new BusinessException("Tidak dapat membuka siklus: Tanggal akhir periode ({$cycle->end_date}) sudah terlewat.");
        }

        // Ensure there is only one active OPEN cycle at a time
        $activeOpenCycle = $this->cycleModel->where('status', M_AppraisalCycle::STATUS_OPEN)
                                            ->where('isactive', 'Y')
                                            ->first();

        $activeOpenId = $activeOpenCycle ? (is_object($activeOpenCycle) ? (int) $activeOpenCycle->md_appraisal_cycle_id : (int) ($activeOpenCycle['md_appraisal_cycle_id'] ?? 0)) : 0;
        $activeTitle  = $activeOpenCycle ? (is_object($activeOpenCycle) ? ($activeOpenCycle->title ?? '') : ($activeOpenCycle['title'] ?? '')) : '';

        if ($activeOpenCycle && $activeOpenId !== $cycleId) {
            throw new BusinessException("Tidak dapat membuka siklus. Siklus '{$activeTitle}' saat ini sedang AKTIF (OPEN).");
        }

        // Pre-flight readiness check (mirrors Simulasi Distribusi can_blast gate)
        $generator       = new AppraisalGeneratorServices();
        $preview         = $generator->previewBatchForCycle($cycleId);
        $summary         = $preview['summary'] ?? [];
        $conflictCount   = (int) ($summary['template_conflict'] ?? 0);
        $conflictSamples = (array) ($summary['conflict_samples'] ?? []);
        $readyCount      = (int) ($summary['ready'] ?? 0);

        if ($conflictCount > 0) {
            $detail = !empty($conflictSamples) ? ' Contoh: ' . implode('; ', $conflictSamples) : '';
            throw new BusinessException("Tidak dapat membuka siklus: Terdapat {$conflictCount} karyawan yang mengalami konflik template (skor spesifisitas seri). Selesaikan konflik scope template terlebih dahulu.{$detail}");
        }
        if ($readyCount <= 0) {
            throw new BusinessException('Tidak dapat membuka siklus: Tidak ada karyawan yang siap dirilis. Pastikan terdapat template PUBLISHED yang cocok dan atasan langsung terdata.');
        }

        // 1. Atomically lock and transition DRAFT -> OPEN (prevents double-click / concurrent open races)
        $db = \Config\Database::connect();
        $db->transBegin();
        try {
            $lockedRows = $db->query(
                "SELECT md_appraisal_cycle_id, title, status FROM md_appraisal_cycle WHERE (md_appraisal_cycle_id = ? OR status = ?) AND isactive = 'Y' FOR UPDATE",
                [$cycleId, M_AppraisalCycle::STATUS_OPEN]
            )->getResultArray();

            $targetRow = null;
            foreach ($lockedRows as $lr) {
                $lrId = (int) $lr['md_appraisal_cycle_id'];
                if ($lrId === $cycleId) {
                    $targetRow = $lr;
                } elseif (($lr['status'] ?? '') === M_AppraisalCycle::STATUS_OPEN) {
                    throw new BusinessException("Tidak dapat membuka siklus. Siklus '{$lr['title']}' saat ini sedang AKTIF (OPEN).");
                }
            }

            if (! $targetRow || ($targetRow['status'] ?? '') !== M_AppraisalCycle::STATUS_DRAFT) {
                throw new ValidationException('Siklus tidak lagi berstatus DRAFT (kemungkinan sudah dibuka secara bersamaan).');
            }

            $cycle->status     = M_AppraisalCycle::STATUS_OPEN;
            $cycle->updated_by = $userId;
            $this->cycleModel->save($cycle);

            if ($db->transStatus() === false) {
                $db->transRollback();
                throw new BusinessException('Gagal memperbarui status siklus menjadi OPEN.');
            }
            $db->transCommit();
        } catch (\Throwable $lockEx) {
            $db->transRollback();
            throw $lockEx;
        }

        // 2. Trigger batch generation
        try {
            $genResult = $generator->generateBatchForCycle($cycleId, $userId);

            if (($genResult['generated'] ?? 0) === 0 && ($genResult['skipped'] ?? 0) === 0) {
                $errDetail = !empty($genResult['errors']) ? ' Detail: ' . implode('; ', array_slice($genResult['errors'], 0, 3)) : '';
                throw new BusinessException('Tidak ada form penilaian yang berhasil di-generate. Pastikan terdapat template PUBLISHED dan karyawan aktif.' . $errDetail);
            }

            // Trigger Nudge: Notify cycle kickoff to all evaluators
            try {
                $nudgeService = new AppraisalNudgeServices();
                $nudgeService->notifyCycleKickoff($cycleId, $userId);
            } catch (\Throwable $ne) {
                log_message('error', '[AppraisalCycleServices] Kickoff nudge error: ' . $ne->getMessage());
            }

            return $genResult;
        } catch (\Throwable $e) {
            // Revert cycle status back to DRAFT if generation completely failed
            $cycle->status     = M_AppraisalCycle::STATUS_DRAFT;
            $cycle->updated_by = $userId;
            $this->cycleModel->save($cycle);

            throw $e;
        }
    }

    /**
     * Synchronize / generate appraisal forms for newly eligible or previously skipped employees
     * in an already-OPEN cycle without touching existing appraisal records.
     *
     * @param int $cycleId
     * @param int $userId
     * @return array Summary of generated, skipped, failed, and errors
     */
    public function syncCycle(int $cycleId, int $userId): array
    {
        $cycle = $this->cycleModel->find($cycleId);

        if (! $cycle) {
            throw new NotFoundException('Siklus penilaian tidak ditemukan.');
        }

        if (! $cycle->isOpen()) {
            throw new ValidationException('Sinkronisasi karyawan hanya dapat dilakukan pada siklus berstatus OPEN.');
        }

        $generator = new AppraisalGeneratorServices();
        $genResult = $generator->generateBatchForCycle($cycleId, $userId);

        $generatedIds = $genResult['generated_ids'] ?? [];
        if (! empty($generatedIds)) {
            try {
                $nudgeService = new AppraisalNudgeServices();
                $nudgeService->notifyCycleSync($cycleId, $generatedIds, $userId);
            } catch (\Throwable $ne) {
                log_message('error', '[AppraisalCycleServices] Sync nudge error: ' . $ne->getMessage());
            }
        }

        return $genResult;
    }

    /**
     * Transition a cycle from Open to Closed.
     *
     * @param int $cycleId
     * @param int $userId
     * @return bool
     * @throws Exception
     */
    public function closeCycle(int $cycleId, int $userId): bool
    {
        $cycle = $this->cycleModel->find($cycleId);

        if (! $cycle) {
            throw new NotFoundException('Siklus penilaian tidak ditemukan.');
        }

        if (! $cycle->isOpen()) {
            throw new ValidationException('Hanya siklus berstatus OPEN yang dapat ditutup.');
        }

        $cycle->status     = M_AppraisalCycle::STATUS_CLOSED;
        $cycle->updated_by = $userId;

        return (bool) $this->cycleModel->save($cycle);
    }

    /**
     * Get the currently active OPEN cycle.
     * Lazy Auto-Close: If the active cycle's end_date has passed, automatically
     * close it and return null (no active open cycle).
     *
     * @param string|null $currentDate Reference date (Y-m-d), defaults to today
     * @return AppraisalCycle|null
     */
    public function getActiveCycle(?string $currentDate = null): ?AppraisalCycle
    {
        $cycle = $this->cycleModel->where('status', M_AppraisalCycle::STATUS_OPEN)
                                  ->where('isactive', 'Y')
                                  ->first();

        if (! $cycle) {
            return null;
        }

        
        # NOTE: Temporarily disable the lazy close
        // $nowStr  = $currentDate ?: date('Y-m-d');
        // $endDate = is_object($cycle) ? ($cycle->end_date ?? null) : ($cycle['end_date'] ?? null);

        // if (! empty($endDate) && $nowStr > $endDate) {
        //     $cycleId = is_object($cycle) ? (int) $cycle->md_appraisal_cycle_id : (int) ($cycle['md_appraisal_cycle_id'] ?? 0);
        //     try {
        //         $this->closeCycle($cycleId, 1);
        //         log_message('info', "[AppraisalCycleServices::getActiveCycle] Auto-closed expired cycle #{$cycleId} (end_date: {$endDate})");
        //     } catch (Exception $e) {
        //         log_message('error', "[AppraisalCycleServices::getActiveCycle] Failed to auto-close cycle #{$cycleId}: " . $e->getMessage());
        //     }
        //     return null;
        // }

        return $cycle;
    }

    /**
     * Close all OPEN cycles whose end_date has passed.
     * Designed for scheduled cron maintenance.
     *
     * @param int $actorId User ID attributing the closure (1 = System)
     * @return int Number of cycles closed
     */
    public function closeExpiredCycles(int $actorId = 1): int
    {
        $today = date('Y-m-d');
        $expiredCycles = $this->cycleModel
            ->where('status', M_AppraisalCycle::STATUS_OPEN)
            ->where('isactive', 'Y')
            ->where('end_date <', $today)
            ->findAll();

        $closedCount = 0;
        foreach ($expiredCycles as $cycle) {
            $cycleId = is_object($cycle) ? (int) $cycle->md_appraisal_cycle_id : (int) ($cycle['md_appraisal_cycle_id'] ?? 0);
            try {
                $this->closeCycle($cycleId, $actorId);
                log_message('info', "[AppraisalCycleServices::closeExpiredCycles] Auto-closed expired cycle #{$cycleId}");
                $closedCount++;
            } catch (Exception $e) {
                log_message('error', "[AppraisalCycleServices::closeExpiredCycles] Failed to close cycle #{$cycleId}: " . $e->getMessage());
            }
        }

        return $closedCount;
    }

    /**
     * Validate that an appraisal cycle is still open and receptive to modifications.
     * Rejects modifications if the cycle is CLOSED or at/past Stage 6 (Finalisasi / end_date).
     *
     * @param int $cycleId
     * @param string|null $currentDate Reference date (Y-m-d)
     * @throws Exception
     */
    public function assertCycleModifiable(int $cycleId, ?string $currentDate = null): void
    {
        $cycle = $this->cycleModel->find($cycleId);

        if (! $cycle) {
            throw new NotFoundException('Siklus penilaian tidak ditemukan.');
        }

        if (is_object($cycle) && method_exists($cycle, 'isClosed') && $cycle->isClosed()) {
            throw new BusinessException('Siklus penilaian telah ditutup (CLOSED). Form penilaian tidak dapat diubah.');
        }

        $status = is_object($cycle) ? ($cycle->status ?? '') : ($cycle['status'] ?? '');
        if ($status !== M_AppraisalCycle::STATUS_OPEN) {
            throw new BusinessException("Siklus penilaian sedang tidak aktif (Status: {$status}). Form penilaian tidak dapat diubah.");
        }

        $nowStr  = $currentDate ?: date('Y-m-d');
        $endDate = is_object($cycle) ? ($cycle->end_date ?? null) : ($cycle['end_date'] ?? null);

        // Stage 6 / Finalisasi guard
        if (is_object($cycle) && method_exists($cycle, 'getCurrentStage')) {
            if ($cycle->getCurrentStage($nowStr) >= 6) {
                throw new BusinessException('Siklus penilaian sudah memasuki tahap Finalisasi. Pengisian dan perubahan form telah dikunci.');
            }
        } elseif (! empty($endDate) && $nowStr > $endDate) {
            throw new BusinessException('Siklus penilaian telah melewati batas tanggal akhir. Pengisian dan perubahan form telah dikunci.');
        }
    }
}
