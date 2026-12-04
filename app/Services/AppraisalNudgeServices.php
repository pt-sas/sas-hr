<?php

namespace App\Services;

use App\Models\M_Appraisal;
use App\Models\M_AppraisalAuditLog;
use Config\Database;
use Throwable;

/**
 * Cycle-stage driven service to dispatch Performance Appraisal notifications
 * leveraging SAS-HR's core broadcast queue (`trx_broadcast` & `trx_broadcast_queue`).
 */
class AppraisalNudgeServices extends BaseServices
{
    protected $db;

    /**
     * Deadline reminder offsets (in days relative to stage deadline):
     *   2  = H-2 (2 days before deadline)
     *   0  = H-0 (due today)
     *  -1  = H+1 (1 day overdue, final automated reminder)
     */
    private const REMINDER_DAY_OFFSETS = [2, 0, -1];

    /**
     * Cooldown window (in seconds) for HR manual nudge per appraisal form.
     */
    private const MANUAL_NUDGE_COOLDOWN_SECONDS = 86400; // 24 hours

    public function __construct()
    {
        parent::__construct();
        $this->db = Database::connect();
    }

    /**
     * Enqueue a message directly into SAS-HR's broadcast engine.
     *
     * @param int    $employeeId  Target employee ID (0 if targeting branch/division)
     * @param string $title       Message subject
     * @param string $messageHtml HTML formatted message
     * @param int    $createdBy   Actor user ID
     * @param string $sentMethod  Delivery channels: 'T,E,N' (Telegram, Email, In-app Notification)
     * @return int|false The created trx_broadcast_id or false on failure
     */
    public function enqueueBroadcast(
        int $employeeId,
        string $title,
        string $messageHtml,
        int $createdBy = 100000,
        string $sentMethod = 'T,E,N'
    ) {
        try {
            $encodedMessage = htmlentities($messageHtml, ENT_QUOTES, 'UTF-8');
            $now            = date('Y-m-d H:i:s');

            $broadcastData = [
                'title'          => $title,
                'message'        => $encodedMessage,
                'md_employee_id' => $employeeId,
                'md_branch_id'   => 0,
                'md_division_id' => 0,
                'sentmethod'     => $sentMethod,
                'effective_date' => null,
                'isactive'       => 'Y',
                'is_sent'        => 'Y',
                'created_by'     => $createdBy,
                'created_at'     => $now,
                'updated_by'     => $createdBy,
                'updated_at'     => $now,
            ];

            $this->db->table('trx_broadcast')->insert($broadcastData);
            $broadcastId = (int) $this->db->insertID();

            if ($broadcastId > 0) {
                $queueData = [
                    'trx_broadcast_id' => $broadcastId,
                    'status'           => 'PE',
                    'starttime'        => $now,
                    'isactive'         => 'Y',
                    'created_by'       => $createdBy,
                    'created_at'       => $now,
                    'updated_by'       => $createdBy,
                    'updated_at'       => $now,
                ];
                $this->db->table('trx_broadcast_queue')->insert($queueData);
                return $broadcastId;
            }

            return false;
        } catch (Throwable $e) {
            log_message('error', '[AppraisalNudgeServices::enqueueBroadcast] ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Notify cycle kickoff (Stage 2: Filling) to all evaluators with assigned forms.
     *
     * If HR opens the cycle BEFORE `start_date` (Stage 1), this method defers
     * notification so the daily cron sends the Filling kickoff on `start_date`.
     *
     * @param int         $cycleId
     * @param int         $actorUserId
     * @param string|null $referenceDate Optional Y-m-d override for testing
     * @return int Number of notifications enqueued
     */
    public function notifyCycleKickoff(int $cycleId, int $actorUserId = 100000, ?string $referenceDate = null): int
    {
        try {
            $cycle = $this->db->table('md_appraisal_cycle')
                ->where('md_appraisal_cycle_id', $cycleId)
                ->get()
                ->getRowArray();

            if (! $cycle) {
                return 0;
            }

            $todayStr  = $referenceDate ?: date('Y-m-d');
            $startDate = ! empty($cycle['start_date']) ? date('Y-m-d', strtotime($cycle['start_date'])) : null;

            // Stage 1 guard: if opened before start_date, defer to daily cron on start_date
            if ($startDate !== null && $todayStr < $startDate) {
                return 0;
            }

            $evaluators = $this->db->table('md_appraisal')
                ->select('snapshot_evaluator_id, COUNT(*) as form_count')
                ->where('md_appraisal_cycle_id', $cycleId)
                ->where('isactive', 'Y')
                ->where('snapshot_evaluator_id >', 0)
                ->groupBy('snapshot_evaluator_id')
                ->get()
                ->getResultArray();

            $dlStr     = ! empty($cycle['deadline_filling']) ? date('d-M-Y', strtotime($cycle['deadline_filling'])) : '-';
            $title     = "Siklus Penilaian Dibuka: {$cycle['title']}";
            $sentCount = 0;

            foreach ($evaluators as $ev) {
                $evaluatorId = (int) $ev['snapshot_evaluator_id'];
                $count       = (int) $ev['form_count'];

                $html = "<p>Halo,</p>"
                    . "<p>Siklus penilaian kinerja <b>{$cycle['title']}</b> telah resmi <b>DIBUKA</b>.</p>"
                    . "<p>Anda ditugaskan untuk melakukan penilaian terhadap <b>{$count} anggota tim / bawahan</b>.</p>"
                    . "<p><b>Batas Waktu Pengisian:</b> {$dlStr}</p>"
                    . "<p>Mohon segera melengkapi penilaian melalui menu Task List Penilaian pada sistem SAS-HR.</p>"
                    . "<p><small>Pesan otomatis sistem SAS-HR.</small></p>";

                if ($this->enqueueBroadcast($evaluatorId, $title, $html, $actorUserId)) {
                    $sentCount++;
                }
            }

            return $sentCount;
        } catch (Throwable $e) {
            log_message('error', '[AppraisalNudgeServices::notifyCycleKickoff] ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Manual Nudge for a specific appraisal initiated by HR from the dashboard.
     * Enforces a 24-hour cooldown per appraisal form to prevent accidental spam.
     *
     * @param int $appraisalId
     * @param int $actorUserId
     * @return array{success: bool, message: string}
     */
    public function manualNudge(int $appraisalId, int $actorUserId = 100000): array
    {
        try {
            // 24-hour cooldown guard per appraisal form
            $cutoff = date('Y-m-d H:i:s', time() - self::MANUAL_NUDGE_COOLDOWN_SECONDS);
            $recentNudge = $this->db->table('md_appraisal_audit_log')
                ->where('md_appraisal_id', $appraisalId)
                ->where('action', M_AppraisalAuditLog::ACTION_NUDGED)
                ->where('created_at >=', $cutoff)
                ->orderBy('created_at', 'DESC')
                ->get()
                ->getRowArray();

            if ($recentNudge) {
                return [
                    'success' => false,
                    'message' => 'Pengingat untuk form ini sudah dikirim dalam 24 jam terakhir. Silakan coba lagi nanti.',
                ];
            }

            $row = $this->db->table('md_appraisal a')
                ->select('a.*, e.fullname as employee_name, e.nik as employee_nik, c.title as cycle_title, c.deadline_filling, c.deadline_review, c.deadline_reading')
                ->join('md_employee e', 'e.md_employee_id = a.md_employee_id', 'left')
                ->join('md_appraisal_cycle c', 'c.md_appraisal_cycle_id = a.md_appraisal_cycle_id', 'left')
                ->where('a.md_appraisal_id', $appraisalId)
                ->get()
                ->getRowArray();

            if (! $row) {
                return ['success' => false, 'message' => 'Data penilaian tidak ditemukan.'];
            }

            $status  = $row['status'];
            $empName = $row['employee_name'] ?? 'Karyawan';
            $cycle   = $row['cycle_title'] ?? 'Siklus Penilaian';

            $targetId  = 0;
            $roleLabel = '';
            $dlStr     = '-';

            if ($status === M_Appraisal::STATUS_PENILAIAN || $status === M_Appraisal::STATUS_SUBMIT_PENILAIAN) {
                $targetId  = (int) ($row['snapshot_evaluator_id'] ?? 0);
                $roleLabel = 'Atasan Langsung (Penilai)';
                $dlStr     = ! empty($row['deadline_filling']) ? date('d-M-Y', strtotime($row['deadline_filling'])) : '-';
            } elseif ($status === M_Appraisal::STATUS_REVIEW) {
                $targetId  = (int) ($row['snapshot_reviewer_id'] ?? 0);
                $roleLabel = 'Peninjau (Reviewer)';
                $dlStr     = ! empty($row['deadline_review']) ? date('d-M-Y', strtotime($row['deadline_review'])) : '-';
            } elseif ($status === M_Appraisal::STATUS_SUBMIT_REVIEW) {
                $empId   = (int) ($row['md_employee_id'] ?? 0);
                $hasUser = (bool) $this->db->table('sys_user')
                    ->where('md_employee_id', $empId)
                    ->where('isactive', 'Y')
                    ->countAllResults();

                if (! $hasUser) {
                    $dutaRow = $this->db->table('sys_emp_delegation ed')
                        ->select('u.md_employee_id as duta_emp_id, u.name as duta_name')
                        ->join('sys_user u', 'u.sys_user_id = ed.sys_user_id', 'left')
                        ->where('ed.md_employee_id', $empId)
                        ->where('ed.isactive', 'Y')
                        ->where('u.isactive', 'Y')
                        ->get()
                        ->getRowArray();

                    $dutaEmpId = (int) ($dutaRow['duta_emp_id'] ?? 0);
                    if ($dutaEmpId > 0) {
                        $targetId  = $dutaEmpId;
                        $roleLabel = 'Duta Karyawan (Konfirmasi / TTD atas nama ' . $empName . ')';
                    } else {
                        $targetId  = $empId;
                        $roleLabel = 'Karyawan (Konfirmasi / TTD)';
                    }
                } else {
                    $targetId  = $empId;
                    $roleLabel = 'Karyawan (Konfirmasi / TTD)';
                }
                $dlStr = ! empty($row['deadline_reading']) ? date('d-M-Y', strtotime($row['deadline_reading'])) : '-';
            } else {
                return ['success' => false, 'message' => "Form dengan status '{$status}' sudah selesai atau tidak memerlukan pengingat."];
            }

            if ($targetId <= 0) {
                return ['success' => false, 'message' => "Penerima tugas untuk peran {$roleLabel} tidak terdata pada form ini."];
            }

            $title = "Pengingat: Form Evaluasi Kinerja ({$empName})";
            $html  = "<p>Halo,</p>"
                . "<p>Ini adalah pengingat dari HR untuk menyelesaikan form evaluasi kinerja <b>{$empName}</b> pada siklus <b>{$cycle}</b>.</p>"
                . "<p><b>Peran Anda:</b> {$roleLabel}<br>"
                . "<b>Batas Waktu:</b> {$dlStr}</p>"
                . "<p>Mohon segera memproses form tersebut melalui menu Penilaian Kinerja pada sistem SAS-HR.</p>"
                . "<p><small>Pesan otomatis dikirim oleh HR melalui SAS-HR.</small></p>";

            $ok = $this->enqueueBroadcast($targetId, $title, $html, $actorUserId);

            if ($ok) {
                $auditLogModel = new M_AppraisalAuditLog();
                $auditLogModel->logEvent(
                    $appraisalId,
                    $actorUserId,
                    M_AppraisalAuditLog::ACTION_NUDGED,
                    $status,
                    $status,
                    "Pengingat manual dikirim oleh HR ke ID Karyawan #{$targetId} ({$roleLabel})."
                );

                return ['success' => true, 'message' => "Pengingat berhasil dimasukkan ke antrean broadcast untuk {$roleLabel}."];
            }

            return ['success' => false, 'message' => 'Gagal memasukkan pesan ke antrean broadcast.'];
        } catch (Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Daily cycle-stage notification check invoked via cron URL: /cron-appraisal-nudge
     *
     * Sends at most 1 grouped message per (cycle, recipient, stage) on:
     *   - Stage start dates:
     *       * Filling: start_date (only if cycle was opened before start_date and not yet kicked off)
     *       * Review:  deadline_filling + 1 day
     *       * Reading: deadline_review + 1 day (routes non-user employees to their Duta)
     *   - Deadline reminders: H-2, H-0 (due today), and H+1 (1 day overdue, final reminder).
     *
     * Stops all automated reminders in Stage 1 (< start_date), Stage 5 past Reading H+1,
     * Stage 6 (> deadline_override / > end_date), and CLOSED cycles.
     *
     * @param string|null $referenceDate Optional Y-m-d override for deterministic testing
     * @return array Summary of processed and sent notifications
     */
    public function runDailyNudge(?string $referenceDate = null): array
    {
        $todayStr          = $referenceDate ?: date('Y-m-d');
        $todayTs           = strtotime($todayStr);
        $kickoffSent       = 0;
        $reminderSent      = 0;
        $closedCyclesCount = 0;

        try {
            // 1. Load active non-FINAL appraisals in OPEN cycles
            $appraisals = $this->db->table('md_appraisal a')
                ->select(
                    'a.md_appraisal_id, a.md_appraisal_cycle_id, a.status, '
                    . 'a.snapshot_evaluator_id, a.snapshot_reviewer_id, a.md_employee_id, '
                    . 'e.fullname as emp_name, '
                    . 'c.title as cycle_title, c.start_date, c.end_date, '
                    . 'c.deadline_filling, c.deadline_review, c.deadline_reading, c.deadline_override'
                )
                ->join('md_appraisal_cycle c', 'c.md_appraisal_cycle_id = a.md_appraisal_cycle_id', 'inner')
                ->join('md_employee e', 'e.md_employee_id = a.md_employee_id', 'left')
                ->where('c.status', 'OPEN')
                ->where('a.isactive', 'Y')
                ->where('a.status !=', M_Appraisal::STATUS_FINAL)
                ->get()
                ->getResultArray();

            if (empty($appraisals)) {
                return [
                    'status'         => 'success',
                    'reference_date' => $todayStr,
                    'closed_cycles'  => $closedCyclesCount,
                    'kickoff_sent'   => 0,
                    'reminder_sent'  => 0,
                    'reminded'       => 0,
                    'total_groups'   => 0,
                ];
            }

            // 2. Preload active sys_user employee IDs & Duta delegation map (avoid N+1 queries)
            $activeUserEmpIds = $this->loadActiveUserEmployeeIds();
            $dutaMap          = $this->loadActiveDutaMap();
            $kickoffSentCache = [];

            // 3. Group notifications by (cycle_id, target_id, stage_key)
            $groups = [];

            foreach ($appraisals as $app) {
                $cycleId   = (int) $app['md_appraisal_cycle_id'];
                $startDate = ! empty($app['start_date']) ? date('Y-m-d', strtotime($app['start_date'])) : null;
                $endDate   = ! empty($app['end_date']) ? date('Y-m-d', strtotime($app['end_date'])) : null;
                $dlOver    = ! empty($app['deadline_override']) ? date('Y-m-d', strtotime($app['deadline_override'])) : null;

                // Stage 1 guard (before cycle start) & Stage 6 guard (past override/end date)
                if ($startDate !== null && $todayStr < $startDate) {
                    continue;
                }
                if (($dlOver !== null && $todayStr > $dlOver) || ($endDate !== null && $todayStr > $endDate)) {
                    continue;
                }

                $dlFill = ! empty($app['deadline_filling']) ? date('Y-m-d', strtotime($app['deadline_filling'])) : null;
                $dlRev  = ! empty($app['deadline_review']) ? date('Y-m-d', strtotime($app['deadline_review'])) : null;
                $dlRead = ! empty($app['deadline_reading']) ? date('Y-m-d', strtotime($app['deadline_reading'])) : null;

                $status     = $app['status'];
                $targetId   = 0;
                $stageKey   = '';
                $stageName  = '';
                $stageStart = null;
                $deadline   = null;
                $isDuta     = false;

                if ($status === M_Appraisal::STATUS_PENILAIAN || $status === M_Appraisal::STATUS_SUBMIT_PENILAIAN) {
                    $targetId   = (int) $app['snapshot_evaluator_id'];
                    $stageKey   = 'filling';
                    $stageName  = 'Pengisian Atasan';
                    $stageStart = $startDate;
                    $deadline   = $dlFill;
                } elseif ($status === M_Appraisal::STATUS_REVIEW) {
                    $targetId   = (int) $app['snapshot_reviewer_id'];
                    $stageKey   = 'review';
                    $stageName  = 'Review Peninjau';
                    $stageStart = $dlFill !== null ? date('Y-m-d', strtotime($dlFill . ' +1 day')) : null;
                    $deadline   = $dlRev;
                } elseif ($status === M_Appraisal::STATUS_SUBMIT_REVIEW) {
                    $empId      = (int) $app['md_employee_id'];
                    $stageStart = $dlRev !== null ? date('Y-m-d', strtotime($dlRev . ' +1 day')) : null;
                    $deadline   = $dlRead;

                    if (isset($activeUserEmpIds[$empId])) {
                        $targetId  = $empId;
                        $stageKey  = 'reading';
                        $stageName = 'Pembacaan / TTD';
                    } elseif (isset($dutaMap[$empId])) {
                        $targetId  = $dutaMap[$empId];
                        $stageKey  = 'reading_duta';
                        $stageName = 'Konfirmasi / TTD Duta';
                        $isDuta    = true;
                    } else {
                        $targetId  = $empId;
                        $stageKey  = 'reading';
                        $stageName = 'Pembacaan / TTD';
                    }
                } else {
                    continue;
                }

                if ($targetId <= 0) {
                    continue;
                }

                // Determine if today is a stage-start kickoff day
                $isKickoff = ($stageStart !== null && $todayStr === $stageStart);
                if ($isKickoff && $stageKey === 'filling') {
                    // Avoid duplicate Filling kickoff if HR already opened the cycle today
                    if (! array_key_exists($cycleId, $kickoffSentCache)) {
                        $kickoffTitle = "Siklus Penilaian Dibuka: {$app['cycle_title']}";
                        $kickoffSentCache[$cycleId] = (bool) $this->db->table('trx_broadcast')
                            ->where('title', $kickoffTitle)
                            ->where('created_at >=', $todayStr . ' 00:00:00')
                            ->countAllResults();
                    }
                    if ($kickoffSentCache[$cycleId]) {
                        $isKickoff = false;
                    }
                }

                // Determine if today is a deadline reminder day (H-2, H-0, H+1)
                $diffDays   = $deadline !== null ? (int) floor((strtotime($deadline) - $todayTs) / 86400) : null;
                $isReminder = ($diffDays !== null && in_array($diffDays, self::REMINDER_DAY_OFFSETS, true));

                if (! $isKickoff && ! $isReminder) {
                    continue;
                }

                // Deduplicate same-day collision (stage start wins over reminder so max 1 message/stage/day)
                $type     = $isKickoff ? 'kickoff' : 'reminder';
                $groupKey = "{$cycleId}_{$targetId}_{$stageKey}";

                if (! isset($groups[$groupKey])) {
                    $groups[$groupKey] = [
                        'type'        => $type,
                        'target_id'   => $targetId,
                        'cycle_title' => $app['cycle_title'],
                        'stage_key'   => $stageKey,
                        'stage_name'  => $stageName,
                        'is_duta'     => $isDuta,
                        'deadline'    => $deadline,
                        'days_left'   => $diffDays,
                        'count'       => 0,
                    ];
                }
                $groups[$groupKey]['count']++;
            }

            // 4. Dispatch 1 grouped broadcast per (cycle, target, stage)
            foreach ($groups as $info) {
                $dlStr = ! empty($info['deadline']) ? date('d-M-Y', strtotime($info['deadline'])) : '-';

                if ($info['type'] === 'kickoff') {
                    [$title, $html] = $this->buildStageKickoffMessage($info, $dlStr);
                } else {
                    [$title, $html] = $this->buildDeadlineReminderMessage($info, $dlStr);
                }

                if ($this->enqueueBroadcast($info['target_id'], $title, $html, 100000)) {
                    if ($info['type'] === 'kickoff') {
                        $kickoffSent++;
                    } else {
                        $reminderSent++;
                    }
                }
            }

            return [
                'status'         => 'success',
                'reference_date' => $todayStr,
                'closed_cycles'  => $closedCyclesCount,
                'kickoff_sent'   => $kickoffSent,
                'reminder_sent'  => $reminderSent,
                'reminded'       => $kickoffSent + $reminderSent,
                'total_groups'   => count($groups),
            ];
        } catch (Throwable $e) {
            log_message('error', '[AppraisalNudgeServices::runDailyNudge] ' . $e->getMessage());
            return [
                'status'  => 'error',
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Build subject and HTML body for a stage-start kickoff notification.
     *
     * @param array  $info
     * @param string $dlStr Formatted deadline string
     * @return array{0: string, 1: string}
     */
    private function buildStageKickoffMessage(array $info, string $dlStr): array
    {
        $cycle = $info['cycle_title'];
        $count = $info['count'];

        switch ($info['stage_key']) {
            case 'filling':
                $title = "Siklus Penilaian Dibuka: {$cycle}";
                $html  = "<p>Halo,</p>"
                    . "<p>Siklus penilaian kinerja <b>{$cycle}</b> telah resmi <b>DIBUKA</b>.</p>"
                    . "<p>Anda ditugaskan untuk melakukan penilaian terhadap <b>{$count} anggota tim / bawahan</b>.</p>"
                    . "<p><b>Batas Waktu Pengisian:</b> {$dlStr}</p>"
                    . "<p>Mohon segera melengkapi penilaian melalui menu Task List Penilaian pada sistem SAS-HR.</p>"
                    . "<p><small>Pesan otomatis sistem SAS-HR.</small></p>";
                return [$title, $html];

            case 'review':
                $title = "Tahap Review Dimulai: {$cycle}";
                $html  = "<p>Halo,</p>"
                    . "<p>Tahap peninjauan (review) untuk siklus penilaian kinerja <b>{$cycle}</b> telah dimulai.</p>"
                    . "<p>Terdapat <b>{$count} form evaluasi</b> yang menunggu peninjauan Anda.</p>"
                    . "<p><b>Batas Waktu Review:</b> {$dlStr}</p>"
                    . "<p>Silakan periksa dan berikan tanggapan melalui menu Task List Penilaian pada sistem SAS-HR.</p>"
                    . "<p><small>Pesan otomatis sistem SAS-HR.</small></p>";
                return [$title, $html];

            case 'reading_duta':
                $title = "Tahap Konfirmasi Duta Dimulai: {$cycle}";
                $html  = "<p>Halo,</p>"
                    . "<p>Hasil evaluasi kinerja untuk <b>{$count} karyawan perwakilan Anda</b> (tanpa akun sistem) pada siklus <b>{$cycle}</b> telah siap untuk dikonfirmasi dan ditandatangani selaku Duta.</p>"
                    . "<p><b>Batas Waktu Konfirmasi:</b> {$dlStr}</p>"
                    . "<p>Silakan tinjau dan bubuhkan tanda tangan digital melalui tab <i>Penilaian Saya & Delegasi Duta</i> pada sistem SAS-HR.</p>"
                    . "<p><small>Pesan otomatis sistem SAS-HR.</small></p>";
                return [$title, $html];

            case 'reading':
            default:
                $title = "Evaluasi Kinerja Siap Dibaca & Ditandatangani: {$cycle}";
                $html  = "<p>Halo,</p>"
                    . "<p>Hasil evaluasi kinerja Anda untuk siklus <b>{$cycle}</b> telah selesai direview dan siap untuk Anda baca serta bubuhkan tanda tangan.</p>"
                    . "<p><b>Batas Waktu Konfirmasi:</b> {$dlStr}</p>"
                    . "<p>Silakan baca hasil penilaian dan berikan konfirmasi melalui menu Penilaian Kinerja pada sistem SAS-HR.</p>"
                    . "<p><small>Pesan otomatis sistem SAS-HR.</small></p>";
                return [$title, $html];
        }
    }

    /**
     * Build subject and HTML body for a deadline / overdue reminder notification.
     *
     * @param array  $info
     * @param string $dlStr Formatted deadline string
     * @return array{0: string, 1: string}
     */
    private function buildDeadlineReminderMessage(array $info, string $dlStr): array
    {
        $daysLeft   = (int) ($info['days_left'] ?? 0);
        $statusDesc = ($daysLeft < 0)
            ? 'Terlambat ' . abs($daysLeft) . ' hari'
            : (($daysLeft === 0) ? 'Jatuh tempo HARI INI' : "Tersisa {$daysLeft} hari");

        $title = "Pengingat Evaluasi Kinerja ({$statusDesc})";
        $html  = "<p>Halo,</p>"
            . "<p>Anda memiliki <b>{$info['count']} form evaluasi</b> yang menunggu penyelesaian pada siklus <b>{$info['cycle_title']}</b>.</p>"
            . "<p><b>Tahap:</b> {$info['stage_name']}<br>"
            . "<b>Batas Waktu:</b> {$dlStr} (<b>{$statusDesc}</b>)</p>"
            . "<p>Mohon segera memproses form terkait melalui menu Penilaian Kinerja pada sistem SAS-HR.</p>"
            . "<p><small>Pesan otomatis terjadwal sistem SAS-HR.</small></p>";

        return [$title, $html];
    }

    /**
     * Load lookup set of md_employee_id values that have an active sys_user account.
     *
     * @return array<int, true>
     */
    private function loadActiveUserEmployeeIds(): array
    {
        $rows = $this->db->table('sys_user')
            ->select('md_employee_id')
            ->where('isactive', 'Y')
            ->where('md_employee_id IS NOT NULL')
            ->where('md_employee_id >', 0)
            ->get()
            ->getResultArray();

        $set = [];
        foreach ($rows as $row) {
            $set[(int) $row['md_employee_id']] = true;
        }
        return $set;
    }

    /**
     * Load active employee -> Duta employee ID map from sys_emp_delegation.
     *
     * @return array<int, int>
     */
    private function loadActiveDutaMap(): array
    {
        $rows = $this->db->table('sys_emp_delegation ed')
            ->select('ed.md_employee_id as emp_id, u.md_employee_id as duta_emp_id')
            ->join('sys_user u', 'u.sys_user_id = ed.sys_user_id', 'inner')
            ->where('ed.isactive', 'Y')
            ->where('u.isactive', 'Y')
            ->where('u.md_employee_id IS NOT NULL')
            ->where('u.md_employee_id >', 0)
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $empId     = (int) $row['emp_id'];
            $dutaEmpId = (int) $row['duta_emp_id'];
            if ($empId > 0 && $dutaEmpId > 0 && ! isset($map[$empId])) {
                $map[$empId] = $dutaEmpId;
            }
        }
        return $map;
    }
}
