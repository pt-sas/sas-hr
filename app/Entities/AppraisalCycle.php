<?php

namespace App\Entities;

use CodeIgniter\Entity\Entity;
use App\Models\M_AppraisalCycle;

class AppraisalCycle extends Entity
{
    protected $dates = [
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'md_appraisal_cycle_id' => 'integer',
        'semester'              => 'string',
        'created_by'            => 'integer',
        'updated_by'            => 'integer',
    ];

    public function getAppraisalCycleId()
    {
        return $this->attributes['md_appraisal_cycle_id'] ?? null;
    }

    public function getTitle()
    {
        return $this->attributes['title'] ?? '';
    }

    public function setTitle($title)
    {
        $this->attributes['title'] = $title;
        return $this;
    }

    public function getStartDate()
    {
        return $this->attributes['start_date'] ?? null;
    }

    public function setStartDate($startDate)
    {
        $this->attributes['start_date'] = $startDate;
        return $this;
    }

    public function getEndDate()
    {
        return $this->attributes['end_date'] ?? null;
    }

    public function setEndDate($endDate)
    {
        $this->attributes['end_date'] = $endDate;
        return $this;
    }

    public function getDeadlineFilling()
    {
        return $this->attributes['deadline_filling'] ?? null;
    }

    public function setDeadlineFilling($date)
    {
        $this->attributes['deadline_filling'] = $date;
        return $this;
    }

    public function getDeadlineReview()
    {
        return $this->attributes['deadline_review'] ?? null;
    }

    public function setDeadlineReview($date)
    {
        $this->attributes['deadline_review'] = $date;
        return $this;
    }

    public function getDeadlineReading()
    {
        return $this->attributes['deadline_reading'] ?? null;
    }

    public function setDeadlineReading($date)
    {
        $this->attributes['deadline_reading'] = $date;
        return $this;
    }

    public function getDeadlineOverride()
    {
        return $this->attributes['deadline_override'] ?? null;
    }

    public function setDeadlineOverride($date)
    {
        $this->attributes['deadline_override'] = $date;
        return $this;
    }

    public function getEvaluatorDueDate()
    {
        return $this->getDeadlineFilling();
    }

    public function setEvaluatorDueDate($date)
    {
        return $this->setDeadlineFilling($date);
    }

    public function getStatus()
    {
        return $this->attributes['status'] ?? M_AppraisalCycle::STATUS_DRAFT;
    }

    public function setStatus($status)
    {
        $this->attributes['status'] = $status;
        return $this;
    }

    public function isOpen(): bool
    {
        return ($this->attributes['status'] ?? null) === M_AppraisalCycle::STATUS_OPEN;
    }

    public function isClosed(): bool
    {
        return ($this->attributes['status'] ?? null) === M_AppraisalCycle::STATUS_CLOSED;
    }

    public function isDraft(): bool
    {
        return ($this->attributes['status'] ?? null) === M_AppraisalCycle::STATUS_DRAFT;
    }

    public function getAttendanceStartDate(){
        return ($this->attributes['attendance_start_date'] ?? null);
    }
    
    public function setAttendanceStartDate($date){
        $this->attributes['attendance_start_date'] = $date;
        return $this;
    }

    public function getAttendanceEndDate(){
        return ($this->attributes['attendance_end_date'] ?? null);
    }

    public function setAttendanceEndDate($date){
        $this->attributes['attendance_end_date'] = $date;
        return $this;
    }

    /**
     * Retrieve date limits for the 5 appraisal workflow stages.
     * Excludes state flags and legacy due_date columns.
     *
     * @return array<int, array{name: string, sub: string, key: string, date: ?string, date_fmt: string}>
     */
    public function getStageDeadlines(): array
    {
        $start   = $this->getStartDate();
        $end     = $this->getEndDate();
        
        $fill     = $this->getDeadlineFilling();
        $review   = $this->getDeadlineReview();
        $reading  = $this->getDeadlineReading();
        $override = $this->getDeadlineOverride();

        $stages = [
            1 => ['name' => 'Penugasan & Perencanaan', 'sub' => 'HR memulai siklus',           'key' => 'start_date',        'date' => $start],
            2 => ['name' => 'Pengisian Evaluasi',      'sub' => 'Pengisian penilaian',         'key' => 'deadline_filling',  'date' => $fill],
            3 => ['name' => 'Pemeriksaan Atasan',      'sub' => 'Peninjauan atasan',    'key' => 'deadline_review',   'date' => $review],
            4 => ['name' => 'Persetujuan Karyawan',    'sub' => 'Pembacaan & konfirmasi karyawan','key' => 'deadline_reading',  'date' => $reading],
            5 => ['name' => 'Masa Tenggang HR',        'sub' => 'Intervensi & penyesuaian HR', 'key' => 'deadline_override', 'date' => $override],
            6 => ['name' => 'Finalisasi',              'sub' => 'Penetapan hasil akhir',        'key' => 'end_date',          'date' => $end],
        ];

        $result = [];
        foreach ($stages as $step => $st) {
            $rawDate = $st['date'];
            $ts      = !empty($rawDate) ? strtotime($rawDate) : null;

            $result[$step] = [
                'name'     => $st['name'],
                'sub'      => $st['sub'],
                'key'      => $st['key'],
                'date'     => $rawDate,
                'date_fmt' => $ts ? date('d M Y', $ts) : '-',
            ];
        }

        return $result;
    }

    /**
     * Alias for getStageDeadlines()
     */
    public function getStagedDeadline(): array
    {
        return $this->getStageDeadlines();
    }

    /**
     * Alias for getStageDeadlines()
     */
    public function getStagedDeadlines(): array
    {
        return $this->getStageDeadlines();
    }

    /**
     * Resolve the active stage (1 to 6) based on the supplied date (or today).
     *
     * @param string|null $currentDate Format: Y-m-d
     * @return int Stage number (1 to 6)
     */
    public function getCurrentStage(?string $currentDate = null): int
    {
        $todayStr = $currentDate ?: date('Y-m-d');
        $today    = strtotime($todayStr);

        $startStr = $this->getStartDate();
        $fillStr  = $this->getDeadlineFilling();
        $revStr   = $this->getDeadlineReview();
        $readStr  = $this->getDeadlineReading();
        $overStr  = $this->getDeadlineOverride();
        $endStr   = $this->getEndDate();

        $start    = ! empty($startStr) ? strtotime($startStr) : null;
        $fill     = ! empty($fillStr) ? strtotime($fillStr) : null;
        $rev      = ! empty($revStr) ? strtotime($revStr) : null;
        $read     = ! empty($readStr) ? strtotime($readStr) : null;
        $override = ! empty($overStr) ? strtotime($overStr) : null;
        $end      = ! empty($endStr) ? strtotime($endStr) : null;

        // If before start date
        if ($start && $today < $start) {
            return 1; // Assignment
        }
        // If within or at filling deadline
        if ($fill && $today <= $fill) {
            return 2; // Form filling
        }
        // If within or at review deadline
        if ($rev && $today <= $rev) {
            return 3; // Review superior
        }
        // If within or at reading deadline
        if ($read && $today <= $read) {
            return 4; // Pembacaan karyawan
        }
        // If within or at HR override grace period deadline
        if ($override && $today <= $override) {
            return 5; // Masa Tenggang HR
        }
        // Explicitly past override deadline or past cycle end date -> Finalisasi
        if (($override && $today > $override) || ($end && $today > $end)) {
            return 6; // Finalisasi
        }

        // Still within cycle end_date (or no end_date) with optional intermediate deadlines left NULL
        if ($read) {
            return 5; // Past reading deadline, override deadline omitted -> HR grace window until end_date
        }
        if ($rev) {
            return 4; // Past review deadline, reading deadline omitted -> reading window until end_date
        }
        if ($fill) {
            return 3; // Past filling deadline, review deadline omitted -> review window until end_date
        }

        return 2; // Active filling window when all intermediate deadlines are omitted
    }

    /**
     * Get a target calendar date representing a specific stage for jumping/debugging.
     *
     * @param int $stage Stage number 1 to 6
     * @return string Format: Y-m-d
     */
    public function getStageTargetDate(int $stage): string
    {
        $startStr = $this->getStartDate() ?: date('Y-m-d');
        $fillStr  = $this->getDeadlineFilling();
        $revStr   = $this->getDeadlineReview();
        $readStr  = $this->getDeadlineReading();
        $overStr  = $this->getDeadlineOverride();
        $endStr   = $this->getEndDate() ?: date('Y-m-d', strtotime('+30 days', strtotime($startStr)));

        switch ($stage) {
            case 1:
                return $startStr;
            case 2:
                if (! empty($fillStr)) {
                    return $fillStr;
                }
                return date('Y-m-d', strtotime('+2 days', strtotime($startStr)));
            case 3:
                if (! empty($revStr)) {
                    return $revStr;
                }
                $base = ! empty($fillStr) ? $fillStr : $startStr;
                return date('Y-m-d', strtotime('+3 days', strtotime($base)));
            case 4:
                if (! empty($readStr)) {
                    return $readStr;
                }
                $base = ! empty($revStr) ? $revStr : (! empty($fillStr) ? $fillStr : $startStr);
                return date('Y-m-d', strtotime('+3 days', strtotime($base)));
            case 5:
                if (! empty($overStr)) {
                    return $overStr;
                }
                $base = ! empty($readStr) ? $readStr : (! empty($revStr) ? $revStr : $startStr);
                return date('Y-m-d', strtotime('+3 days', strtotime($base)));
            case 6:
            default:
                return $endStr;
        }
    }
}