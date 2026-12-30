<?php

namespace App\Controllers\Backend;

use App\Controllers\BaseController;
use App\Entities\Appraisal;
use App\Models\M_Appraisal;
use App\Models\M_AppraisalAuditLog;
use App\Models\M_AppraisalCycle;
use App\Models\M_AppraisalResponse;
use App\Models\M_Employee;
use App\Services\AppraisalCycleServices;
use App\Services\AppraisalScoringServices;
use App\Services\AppraisalTemplateServices;
use App\Services\AppraisalWorkflowServices;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Exception;
use TCPDF;

/**
 * Custom TCPDF class for Performance Appraisal Report
 * Automatically renders a clean 1-line running header on Page 2 and later
 */
class AppraisalPdfReport extends TCPDF
{
    public string $docNo        = '';
    public string $employeeName = '';
    public string $employeeNik  = '';

    public function Header()
    {
        // Only render running header on page 2 and later
        if ($this->getPage() > 1) {
            $this->SetY(6);
            $this->SetFont('helvetica', '', 7.5);
            $this->SetTextColor(15, 23, 42); // #0f172a (dark ink, not gray)

            $html = '
            <table width="100%" cellpadding="3" cellspacing="0" border="0" style="border-bottom: 1px solid #0f172a; font-family: helvetica, sans-serif; font-size: 7.5pt; color: #0f172a;">
                <tr>
                    <td width="30%" align="left" style="vertical-align: middle;">
                        <b>PT. SAHABAT ABADI SEJAHTERA</b>
                    </td>
                    <td width="40%" align="center" style="vertical-align: middle;">
                        <b>' . esc($this->employeeName) . '</b> (' . esc($this->employeeNik) . ')
                    </td>
                    <td width="30%" align="right" style="vertical-align: middle;">
                        ' . esc($this->docNo) . ' | Hal ' . $this->getAliasNumPage() . ' dari ' . $this->getAliasNbPages() . '
                    </td>
                </tr>
            </table>';

            $this->writeHTML($html, true, false, true, false, '');
        }
    }
}

class AppraisalEvaluation extends BaseController
{
    protected AppraisalScoringServices $scoringService;
    protected AppraisalWorkflowServices $workflowService;
    protected AppraisalCycleServices $cycleService;
    protected M_AppraisalCycle $cycleModel;
    protected M_Employee $mEmployee;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->model           = new M_Appraisal();
        $this->modelDetail     = new M_AppraisalResponse();
        $this->entity          = new Appraisal();
        $this->scoringService  = new AppraisalScoringServices();
        $this->workflowService = new AppraisalWorkflowServices();
        $this->cycleService    = new AppraisalCycleServices();
        $this->cycleModel      = new M_AppraisalCycle();
        $this->mEmployee       = new M_Employee();
        $this->primaryKey      = $this->model->primaryKey ?? 'md_appraisal_id';
        $this->db              = \Config\Database::connect();
    }

    /**
     * Helper to resolve current logged-in employee ID.
     */
    protected function getCurrentEmployeeId(): int
    {
        $empId = (int) ($this->session->get('md_employee_id') ?? 0);
        if ($empId <= 0) {
            $userId = (int) ($this->access->getSessionUser() ?? 0);
            if ($userId > 0) {
                $user = $this->db->table('sys_user')
                    ->select('md_employee_id')
                    ->where('sys_user_id', $userId)
                    ->get()
                    ->getRowArray();
                $empId = (int) ($user['md_employee_id'] ?? 0);
            }
        }
        return $empId;
    }

    /**
     * Retrieve delegated employee IDs for a user where the employees have no user account.
     */
    protected function getDelegatedEmployeesWithoutUser(int $userId): array
    {
        return $this->workflowService->getDelegatedEmployeesWithoutUser($userId);
    }

    /**
     * Check if a user is the authorized Duta for an employee without a user account.
     */
    protected function isDutaForEmployeeWithoutUser(int $userId, int $targetEmployeeId): bool
    {
        return $this->workflowService->isDutaForEmployeeWithoutUser($userId, $targetEmployeeId);
    }

    /**
     * Check if the current user has HRD/Admin privilege for appraisal operations.
     * Uses W_Emp_Admin only so Direksi/GM with W_Emp_All_Data use their role tabs.
     */
    protected function isAppraisalAdmin(int $empId = 0): bool
    {
        $userId = (int) ($this->session->get('sys_user_id') ?? $this->access->getSessionUser() ?? 0);
        if ($userId <= 0) {
            return false;
        }

        return (bool) $this->access->getUserRoleName($userId, 'W_Emp_Admin');
    }

    /**
     * Resolve workflow stage (1 to 5) for a given cycle.
     */
    protected function resolveCycleStage($cycle = null): int
    {
        $currentDate = date('Y-m-d');

        if (! $cycle) {
            $cycle = $this->cycleService->getActiveCycle($currentDate);
        }
        if (! $cycle || ! method_exists($cycle, 'getCurrentStage')) {
            return 2;
        }
        return $cycle->getCurrentStage($currentDate);
    }

    /**
     * GET /penilaian
     * Entry point: Renders Task List Hub or Empty State
     */
    public function index()
    {
        $empId = $this->getCurrentEmployeeId();

        // Resolve active workflow stage
        $currentDate  = date('Y-m-d');

        // 1. Fetch active OPEN cycle (lazily auto-closes if expired)
        $activeCycle = $this->cycleService->getActiveCycle($currentDate);

        $currentStage = ($activeCycle && method_exists($activeCycle, 'getCurrentStage')) 
            ? $activeCycle->getCurrentStage($currentDate) 
            : 2;

        $userId = (int) ($this->session->get('sys_user_id') ?? 0);
        $roleId = (int) ($this->session->get('sys_role_id') ?? 0);
        $isAdmin = $this->isAppraisalAdmin($empId);
        $activeCycleId = $activeCycle ? (int) $activeCycle->md_appraisal_cycle_id : 0;

        // 2. Count tasks per role (scoped strictly to current active cycle)
        if ($activeCycleId > 0) {
            $countEvaluator = $this->model->where('md_appraisal_cycle_id', $activeCycleId)
                                          ->where('snapshot_evaluator_id', $empId)
                                          ->where('isactive', 'Y')
                                          ->where('status', M_Appraisal::STATUS_PENILAIAN)
                                          ->countAllResults();

            $countReviewer = $this->model->where('md_appraisal_cycle_id', $activeCycleId)
                                         ->where('snapshot_reviewer_id', $empId)
                                         ->where('isactive', 'Y')
                                         ->where('status', M_Appraisal::STATUS_REVIEW)
                                         ->countAllResults();
        } else {
            $countEvaluator = 0;
            $countReviewer  = 0;
        }

        $userId = (int) ($this->access->getSessionUser() ?? $this->session->get('sys_user_id') ?? 0);
        $delegatedEmpIdsWithoutUser = $this->getDelegatedEmployeesWithoutUser($userId);
        $empIdsForAck = array_values(array_unique(array_filter(array_merge([$empId], $delegatedEmpIdsWithoutUser))));

        // Count employee active tasks: active-cycle pending ack when Stage >= 4 (finalized history lives in HISTORY tab)
        $countEmp = 0;
        if (! empty($empIdsForAck) && $activeCycleId > 0 && ($isAdmin || $currentStage >= 4)) {
            $countEmp = $this->model->where('md_appraisal_cycle_id', $activeCycleId)
                                    ->whereIn('md_employee_id', $empIdsForAck)
                                    ->where('isactive', 'Y')
                                    ->where('status', M_Appraisal::STATUS_SUBMIT_REVIEW)
                                    ->countAllResults();
        }

        // Count history (Completed-by-role appraisals scoped strictly to current active cycle)
        $countHistory = 0;
        if ($activeCycleId > 0) {
            $historyBuilder = $this->db->table($this->model->table)
                ->where("{$this->model->table}.isactive", 'Y');
            $this->applyHistoryScope($historyBuilder, $this->model->table, $isAdmin, $empId, $empIdsForAck, $activeCycleId);
            $countHistory = $historyBuilder->countAllResults();
        }

        // Count active (non-final) appraisals for Admin / Super HRD overview, scoped strictly to active cycle
        $countAll = 0;
        if ($isAdmin && $activeCycle) {
            $countAll = $this->model->where('isactive', 'Y')
                ->where('md_appraisal_cycle_id', $activeCycleId)
                ->where('status !=', M_Appraisal::STATUS_FINAL)
                ->countAllResults();
        }

        $totalActiveTasks = $countEvaluator + $countReviewer;

        // 3. Resolve user levelling and tab permissions
        $empLevel = null;
        if ($empId > 0) {
            $empRow = $this->db->table('md_employee e')
                ->select('l.name as level_name')
                ->join('md_levelling l', 'l.md_levelling_id = e.md_levelling_id', 'left')
                ->where('e.md_employee_id', $empId)
                ->get()->getRow();
            $empLevel = strtoupper($empRow->level_name ?? '');
        }

        $hasActive              = (bool) $activeCycle;
        $hasEvaluatorAssignment = ! $isAdmin && $hasActive && $empId > 0 && (
            $countEvaluator > 0
            || $this->model->where('md_appraisal_cycle_id', $activeCycleId)
                ->where('snapshot_evaluator_id', $empId)
                ->where('isactive', 'Y')
                ->countAllResults() > 0
        );
        $canEvaluator   = ! $isAdmin && $hasActive && ($empLevel === 'MANAGER' || $hasEvaluatorAssignment);
        $canReviewer    = ! $isAdmin && $hasActive && (in_array($empLevel, ['GM', 'DIREKSI']) || $countReviewer > 0);
        $isPureEmployee = ! $isAdmin && ! $canEvaluator && ! $canReviewer && ! in_array($empLevel, ['MANAGER', 'GM', 'DIREKSI'], true);

        if ($isPureEmployee && ! empty($empIdsForAck) && $activeCycleId > 0) {
            $countEmpHistory = $this->model->where('md_appraisal_cycle_id', $activeCycleId)
                ->whereIn('md_employee_id', $empIdsForAck)
                ->where('isactive', 'Y')
                ->where('status', M_Appraisal::STATUS_FINAL)
                ->countAllResults();
            $countEmp += $countEmpHistory;
        }

        // Render empty state when there is no active cycle and no accessible tasks/history
        $showAdminEmpty    = $isAdmin && ! $activeCycle;
        $showEmployeeEmpty = ! $isAdmin && ! $activeCycle && $totalActiveTasks === 0 && $countEmp === 0 && $countHistory === 0;

        if ($showAdminEmpty || $showEmployeeEmpty) {
            return $this->template->render('masterdata/appraisal-filling/v_appraisal_empty');
        }

        // Tab permissions
        // For Admin / Super HRD roles, show "Penilaian Berjalan" (ALL) + "Riwayat Penilaian" (HISTORY)
        if ($isAdmin) {
            $canAll       = $hasActive;
            $canEvaluator = false;
            $canReviewer  = false;
            $canEmployee  = false;
            $canHistory   = $hasActive;
            $defaultTab   = 'ALL';
        } else {
            $canAll = false;

            if ($isPureEmployee) {
                // Regular employee: single "Penilaian Saya" tab scoped strictly to current active cycle
                $canEmployee = $hasActive && ($empId > 0 || ! empty($delegatedEmpIdsWithoutUser));
                $canHistory  = false;
                $defaultTab  = 'EMPLOYEE';
            } else {
                $canEmployee = $hasActive && ($empId > 0 || ! empty($delegatedEmpIdsWithoutUser));
                $canHistory  = $hasActive && ($empId > 0 || ! empty($delegatedEmpIdsWithoutUser));

                $defaultTab = 'EVALUATOR';
                if ($countEvaluator === 0 && $countReviewer > 0) {
                    $defaultTab = 'REVIEWER';
                } elseif ($countEvaluator === 0 && $countReviewer === 0 && $countEmp > 0) {
                    $defaultTab = 'EMPLOYEE';
                } elseif (! $canEvaluator && $canReviewer) {
                    $defaultTab = 'REVIEWER';
                } elseif (! $canEvaluator && $canEmployee) {
                    $defaultTab = ($countEmp > 0 || $currentStage >= 4) ? 'EMPLOYEE' : ($canReviewer ? 'REVIEWER' : 'EMPLOYEE');
                } elseif (! $canEvaluator && ! $canReviewer && ! $canEmployee) {
                    $defaultTab = 'HISTORY';
                }
            }
        }

        $showFilter = ($isAdmin || $canEvaluator || $canReviewer || ! empty($delegatedEmpIdsWithoutUser));

        $data = [
            'active_cycle'      => $activeCycle,
            'count_all'         => $countAll,
            'count_evaluator'   => $countEvaluator,
            'count_reviewer'    => $countReviewer,
            'count_employee'    => $countEmp,
            'count_history'     => $countHistory,
            'current_emp_id'    => $empId,
            'can_all'           => $canAll,
            'can_evaluator'     => $canEvaluator,
            'can_reviewer'      => $canReviewer,
            'can_employee'      => $canEmployee,
            'can_history'       => $canHistory,
            'is_admin'          => $isAdmin,
            'show_filter'       => $showFilter,
            'has_delegated_emp' => ! empty($delegatedEmpIdsWithoutUser),
            'delegated_emp_ids' => $delegatedEmpIdsWithoutUser,
            'default_tab'       => $defaultTab,
            'current_date'      => $currentDate,
            'is_debug_date'     => ! empty($debugDate),
            'current_stage'     => $currentStage,
        ];

        return $this->template->render('masterdata/appraisal-filling/v_appraisal_task_list', $data);
    }

    /**
     * GET/POST /penilaian/showAll
     * Supports both Action F GET header queries and Datatable POST fetches
     */
    public function showAll()
    {
        if ($this->request->getMethod(true) === 'GET') {
            return $this->response->setJSON(message('success', true, ['header' => []]));
        }

        if ($this->request->getMethod(true) === 'POST') {
            try {
                $empId = $this->getCurrentEmployeeId();

                // 1. Early parse of DataTable form filters (Process.js sends form: [ {name, value}, ... ])
                $formFilter = $this->request->getPost('form') ?? [];
                $formValues = [];
                $formMulti  = [];
                if (is_array($formFilter)) {
                    foreach ($formFilter as $row) {
                        $name  = $row['name']  ?? null;
                        $value = $row['value'] ?? null;
                        if ($name && $value !== '' && $value !== null && $value !== '0') {
                            $formValues[$name]  = $value;
                            $formMulti[$name][] = $value;
                        }
                    }
                }

                $roleTab = $formValues['role_tab'] ?? $this->request->getPost('role_tab') ?? 'EVALUATOR';

                $table   = $this->model->table;
                $builder = $this->db->table($table)
                    ->select($this->model->getSelect() . ", t.target_group as template_target_group, {$table}.evaluator_comment, {$table}.development_plan, {$table}.pass_to, {$table}.reviewer_comment, {$table}.evaluator_submitted_at, {$table}.reviewer_reviewed_at, eval.nik as evaluator_nik, rev.nik as reviewer_nik");
                foreach ($this->model->getJoin() as $join) {
                    $builder->join($join['tableJoin'], $join['columnJoin'], $join['typeJoin']);
                }
                $builder->join('md_appraisal_template t', "t.md_appraisal_template_id = {$table}.md_appraisal_template_id", 'left');
                $builder->where("{$table}.isactive", 'Y');

                // Role Tab Scope (If Admin/System $empId <= 0 or roleTab is ALL, don't filter to single user)
                $isAdmin = $this->isAppraisalAdmin($empId);

                $currentDate   = date('Y-m-d');
                $activeCycle   = $this->cycleService->getActiveCycle($currentDate);
                $activeCycleId = $activeCycle ? (int) $activeCycle->md_appraisal_cycle_id : 0;

                if ($roleTab !== 'HISTORY' && $roleTab !== 'EMPLOYEE') {
                    if ($activeCycleId > 0) {
                        $builder->where("{$table}.md_appraisal_cycle_id", $activeCycleId);
                    } else {
                        $builder->where('1 = 0', null, false);
                    }
                }

                if ($roleTab === 'ALL') {
                    if (! $isAdmin) {
                        $builder->where('1 = 0', null, false);
                    } else {
                        $builder->where("{$table}.status !=", M_Appraisal::STATUS_FINAL);
                    }
                } elseif ($roleTab === 'HISTORY') {
                    $userId       = (int) ($this->access->getSessionUser() ?? $this->session->get('sys_user_id') ?? 0);
                    $delegatedIds = $this->getDelegatedEmployeesWithoutUser($userId);
                    $ackEmpIds    = array_values(array_unique(array_filter(array_merge([$empId], $delegatedIds))));
                    $this->applyHistoryScope($builder, $table, $isAdmin, $empId, $ackEmpIds, $activeCycleId);
                } elseif ($empId > 0) {
                    if (! $isAdmin) {
                        $empRow = $this->db->table('md_employee e')
                            ->select('l.name as level_name')
                            ->join('md_levelling l', 'l.md_levelling_id = e.md_levelling_id', 'left')
                            ->where('e.md_employee_id', $empId)
                            ->get()->getRow();
                            
                        $empLevel = strtoupper($empRow->level_name ?? '');

                        $canEvaluator = in_array($empLevel, ['MANAGER', 'GM', 'DIREKSI']);
                        $canReviewer  = in_array($empLevel, ['GM', 'DIREKSI']);

                        if ($roleTab === 'EVALUATOR' && ! $canEvaluator) {
                            $hasEvalTasks = $this->model->where('snapshot_evaluator_id', $empId)->countAllResults() > 0;
                            if (! $hasEvalTasks) {
                                $roleTab = 'EMPLOYEE';
                            }
                        } elseif ($roleTab === 'REVIEWER' && ! $canReviewer) {
                            $hasReviewerTasks = $this->model->where('snapshot_reviewer_id', $empId)->countAllResults() > 0;
                            if (! $hasReviewerTasks) {
                                $roleTab = 'EMPLOYEE';
                            }
                        }
                    }

                    if ($roleTab === 'REVIEWER') {
                        $builder->where("{$table}.snapshot_reviewer_id", $empId)
                                ->where("{$table}.status", M_Appraisal::STATUS_REVIEW);
                    } elseif ($roleTab === 'EMPLOYEE') {
                        $userId       = (int) ($this->access->getSessionUser() ?? $this->session->get('sys_user_id') ?? 0);
                        $delegatedIds = $this->getDelegatedEmployeesWithoutUser($userId);
                        $ackEmpIds    = array_values(array_unique(array_filter(array_merge([$empId], $delegatedIds))));

                        if (! empty($ackEmpIds)) {
                            $builder->whereIn("{$table}.md_employee_id", $ackEmpIds);
                        } else {
                            $builder->where("{$table}.md_employee_id", $empId);
                        }

                        $activeCycleStage = $this->resolveCycleStage();
                        $activeCycleId    = $activeCycle ? (int) $activeCycle->md_appraisal_cycle_id : 0;
                        $isPureEmployee   = ! $isAdmin && empty($canEvaluator) && empty($canReviewer);

                        if ($isPureEmployee) {
                            // Pure employee has no separate HISTORY tab: scope strictly to current active cycle
                            if ($activeCycleId > 0) {
                                $builder->where("{$table}.md_appraisal_cycle_id", $activeCycleId);
                                if ($activeCycleStage >= 4) {
                                    $builder->whereIn("{$table}.status", [M_Appraisal::STATUS_FINAL, M_Appraisal::STATUS_SUBMIT_REVIEW]);
                                } else {
                                    $builder->where("{$table}.status", M_Appraisal::STATUS_FINAL);
                                }
                            } else {
                                $builder->where('1 = 0', null, false);
                            }
                        } elseif ($activeCycleId > 0 && ($isAdmin || $activeCycleStage >= 4)) {
                            $builder->where("{$table}.md_appraisal_cycle_id", $activeCycleId)
                                    ->where("{$table}.status", M_Appraisal::STATUS_SUBMIT_REVIEW);
                        } else {
                            // Before READING phase (Stage < 4) or no active cycle: finalized history lives in HISTORY tab
                            $builder->where('1 = 0', null, false);
                        }
                    } elseif ($roleTab === 'EVALUATOR') {
                        $builder->where("{$table}.snapshot_evaluator_id", $empId)
                                ->where("{$table}.status", M_Appraisal::STATUS_PENILAIAN);
                    }
                }

                // Filter search
                M_Appraisal::applyDatatableSearch($builder, $table, $this->request->getPost('search')['value'] ?? null, true);

                // Form Filters (Branch, Division, Levelling, Position, Status, Cycle ID)
                $scopeColumnMap = [
                    'md_branch_id'    => "{$table}.snapshot_branch_id",
                    'md_division_id'  => "{$table}.snapshot_division_id",
                    'md_levelling_id' => "{$table}.snapshot_levelling_id",
                    'md_position_id'  => "{$table}.snapshot_position_id",
                ];
                foreach ($scopeColumnMap as $field => $column) {
                    if (! empty($formMulti[$field])) {
                        $ids = array_values(array_unique(array_filter(
                            array_map('intval', $formMulti[$field]),
                            static fn(int $v): bool => $v > 0
                        )));
                        if (! empty($ids)) {
                            $builder->whereIn($column, $ids);
                        }
                    }
                }

                if (isset($formValues['status']) && $formValues['status'] !== 'ALL') {
                    $builder->where("{$table}.status", $formValues['status']);
                }
                if (isset($formValues['cycle_id'])) {
                    $builder->where("{$table}.md_appraisal_cycle_id", (int) $formValues['cycle_id']);
                }

                $totalFiltered = (clone $builder)->countAllResults(false);

                // Sorting: prioritize actionable tasks by role urgency, then newest first
                $this->applyUrgencyOrder($builder, $table, $roleTab);

                // Pagination
                $start  = (int) ($this->request->getPost('start') ?? 0);
                $length = (int) ($this->request->getPost('length') ?? 10);
                if ($length > 0) {
                    $builder->limit($length, $start);
                }

                $list = $builder->get()->getResultArray();
                $data = [];
                $number = $start;

                // Batched draft detection for current page's PENILAIAN / REVIEW rows
                $draftIds     = [];
                $candidateIds = [];
                foreach ($list as $item) {
                    $st = $item['status'] ?? '';
                    if ($st === M_Appraisal::STATUS_PENILAIAN || $st === M_Appraisal::STATUS_REVIEW) {
                        $candidateIds[] = (int) $item['md_appraisal_id'];
                    }
                }
                if (! empty($candidateIds)) {
                    $respRows = $this->db->table('md_appraisal_response')
                        ->select('md_appraisal_id, MAX(CASE WHEN evaluator_response IS NOT NULL AND evaluator_response != "" THEN 1 ELSE 0 END) as has_eval, MAX(CASE WHEN reviewer_response IS NOT NULL AND reviewer_response != "" THEN 1 ELSE 0 END) as has_rev', false)
                        ->whereIn('md_appraisal_id', $candidateIds)
                        ->where('isactive', 'Y')
                        ->groupBy('md_appraisal_id')
                        ->get()
                        ->getResultArray();

                    $respMap = [];
                    foreach ($respRows as $r) {
                        $respMap[(int) $r['md_appraisal_id']] = [
                            'eval' => (int) $r['has_eval'] === 1,
                            'rev'  => (int) $r['has_rev'] === 1,
                        ];
                    }

                    foreach ($list as $item) {
                        $aid = (int) $item['md_appraisal_id'];
                        $st  = $item['status'] ?? '';
                        if ($st === M_Appraisal::STATUS_PENILAIAN) {
                            if (! empty($respMap[$aid]['eval'])
                                || trim((string) ($item['evaluator_comment'] ?? '')) !== ''
                                || trim((string) ($item['development_plan'] ?? '')) !== ''
                                || trim((string) ($item['pass_to'] ?? '')) !== ''
                            ) {
                                $draftIds[$aid] = true;
                            }
                        } elseif ($st === M_Appraisal::STATUS_REVIEW) {
                            if (! empty($respMap[$aid]['rev'])
                                || trim((string) ($item['reviewer_comment'] ?? '')) !== ''
                            ) {
                                $draftIds[$aid] = true;
                            }
                        }
                    }
                }

                $userId       = (int) ($this->access->getSessionUser() ?? $this->session->get('sys_user_id') ?? 0);
                $delegatedIds = $this->getDelegatedEmployeesWithoutUser($userId);

                helper('appraisal_view');

                foreach ($list as $value) {
                    $number++;
                    $id     = $value['md_appraisal_id'];
                    $status = $value['status'] ?? M_Appraisal::STATUS_PENILAIAN;
                    $score  = $value['final_score'] !== null ? number_format((float) $value['final_score'], 2) : '-';
                    $rating = $value['rating'] ?? '-';

                    // Score & Grade Badge (Single Line with hyphen, matching Monitoring Penilaian)
                    $scoreCol = '<div class="text-center">';
                    if ($score !== '-') {
                        $numScore   = (float) $value['final_score'];
                        $rowGroup   = strtoupper((string) ($value['template_target_group'] ?? 'PERMANENT'));
                        $ratingMeta = appraisal_rating_meta($numScore, $rowGroup === 'OPERATOR');
                        $scoreColor = $ratingMeta['text_class'];
                        $scoreCol  .= '<span class="font-weight-bold ' . $scoreColor . '">' . $score . '</span>';
                        if (!empty($rating) && $rating !== '-') {
                            $shortRating = esc(trim(explode('(', $rating)[0]));
                            $scoreCol   .= ' <span class="badge ml-1" style="' . $ratingMeta['pill_style'] . 'font-size:11px;font-weight:700;padding:3px 7px;border-radius:4px;">' . $shortRating . '</span>';
                        }
                    } else {
                        $scoreCol .= '<span class="text-muted">-</span>';
                    }
                    $scoreCol .= '</div>';

                    // Status Badge
                    $statusBadge = $this->renderStatusBadge($status);

                    // Workflow Stage progress dots / Stage label
                    $isDraft       = ! empty($draftIds[(int) $id]);
                    $stageProgress = $this->renderStageProgress($status, $value, $isDraft);

                    // Contextual Action Buttons based on Role & Status
                    $actionBtn = $this->renderActionButton($value, $roleTab, $empId);

                    // Avatar Initials
                    $empName  = esc(mb_strtoupper($value['employee_name'] ?? '-', 'UTF-8'));
                    $nik      = esc($value['nik'] ?? '-');
                    $level    = esc(mb_strtoupper($value['level_name'] ?? '', 'UTF-8'));
                    $divName  = esc(mb_strtoupper($value['division_name'] ?? '-', 'UTF-8'));
                    $posName  = esc(mb_strtoupper($value['position_name'] ?? '-', 'UTF-8'));
                    $cycTitle = esc($value['cycle_title'] ?? '-');

                    $isDelegatedRow = (! empty($delegatedIds) && in_array((int) $value['md_employee_id'], $delegatedIds, true) && (int) $value['md_employee_id'] !== $empId);
                    $delegatedBadge = $isDelegatedRow ? ' <span class="badge badge-info ml-1" style="font-size: 10px; font-weight: normal;" title="Delegasi Duta"><i class="fas fa-user-friends mr-1"></i>Duta</span>' : '';

                    $karyawanCol = '<span class="font-weight-bold text-dark" title="' . $nik . '">' . $empName . '</span>' . $delegatedBadge;
                    $posisiCol   = '<span class="text-dark">' . $posName . '</span>';
                    $levelCol    = '<span class="text-dark">' . ($level ?: '-') . '</span>';
                    $cabangCol   = '<span class="text-dark">' . esc(mb_strtoupper($value['branch_name'] ?: '-', 'UTF-8')) . '</span>';
                    $divisiCol   = '<span class="text-dark">' . $divName . '</span>';

                    $row = [];
                    $row[] = $id;                                    // [0] ID (hidden)
                    $row[] = $number;                                // [1] No
                    $row[] = $karyawanCol;                           // [2] Karyawan
                    $row[] = $posisiCol;                             // [3] Jabatan
                    $row[] = $levelCol;                              // [4] Level
                    $row[] = $cabangCol;                             // [5] Cabang
                    $row[] = $divisiCol;                             // [6] Divisi
                    $row[] = '<strong>' . $cycTitle . '</strong>';   // [7] Siklus Penilaian
                    $row[] = $scoreCol;                              // [8] Nilai
                    $row[] = $stageProgress;                         // [9] Tahapan (Plain Text)
                    $row[] = $actionBtn;                             // [10] Aksi Buttons

                    $data[] = $row;
                }

                return $this->response->setJSON([
                    'draw'            => (int) ($this->request->getPost('draw') ?? 1),
                    'recordsTotal'    => $totalFiltered,
                    'recordsFiltered' => $totalFiltered,
                    'data'            => $data,
                ]);

            } catch (\Throwable $e) {
                return $this->response->setJSON([
                    'draw'            => (int) ($this->request->getPost('draw') ?? 1),
                    'recordsTotal'    => 0,
                    'recordsFiltered' => 0,
                    'data'            => [],
                    'error'           => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Apply role-aware scope for the Riwayat Penilaian (HISTORY) tab,
     * strictly scoped to the current active cycle:
     * - Admin/HRD: all FINAL records in the active cycle.
     * - Non-admin: records in the active cycle past the user's own privilege stage
     *   (Employee -> FINAL, Evaluator -> post-PENILAIAN, Reviewer -> SUBMIT_REVIEW/FINAL).
     */
    protected function applyHistoryScope($builder, string $table, bool $isAdmin, int $empId, array $ackEmpIds, int $activeCycleId): void
    {
        if ($activeCycleId <= 0) {
            $builder->where('1 = 0', null, false);
            return;
        }

        $builder->where("{$table}.md_appraisal_cycle_id", $activeCycleId);

        if ($isAdmin) {
            $builder->where("{$table}.status", M_Appraisal::STATUS_FINAL);
            return;
        }

        if (empty($ackEmpIds) && $empId <= 0) {
            $builder->where('1 = 0', null, false);
            return;
        }

        $evaluatorHistoryStatuses = [
            M_Appraisal::STATUS_SUBMIT_PENILAIAN,
            M_Appraisal::STATUS_REVIEW,
            M_Appraisal::STATUS_SUBMIT_REVIEW,
            M_Appraisal::STATUS_FINAL,
        ];
        $reviewerHistoryStatuses = [
            M_Appraisal::STATUS_SUBMIT_REVIEW,
            M_Appraisal::STATUS_FINAL,
        ];

        $builder->groupStart();
        $hasBranch = false;

        if (! empty($ackEmpIds)) {
            $builder->groupStart()
                ->whereIn("{$table}.md_employee_id", $ackEmpIds)
                ->where("{$table}.status", M_Appraisal::STATUS_FINAL)
                ->groupEnd();
            $hasBranch = true;
        }

        if ($empId > 0) {
            $method = $hasBranch ? 'orGroupStart' : 'groupStart';
            $builder->{$method}()
                ->where("{$table}.snapshot_evaluator_id", $empId)
                ->whereIn("{$table}.status", $evaluatorHistoryStatuses)
                ->groupEnd()
                ->orGroupStart()
                ->where("{$table}.snapshot_reviewer_id", $empId)
                ->whereIn("{$table}.status", $reviewerHistoryStatuses)
                ->groupEnd();
        }

        $builder->groupEnd();
    }

    /**
     * Order appraisal tasks by role-specific urgency so actionable items appear first.
     */
    protected function applyUrgencyOrder($builder, string $table, string $roleTab): void
    {
        $col = "{$table}.status";

        if ($roleTab === 'EVALUATOR') {
            $case = "CASE {$col} "
                . "WHEN '" . M_Appraisal::STATUS_PENILAIAN . "' THEN 1 "
                . "WHEN '" . M_Appraisal::STATUS_REVIEW . "' THEN 2 "
                . "WHEN '" . M_Appraisal::STATUS_SUBMIT_PENILAIAN . "' THEN 2 "
                . "WHEN '" . M_Appraisal::STATUS_SUBMIT_REVIEW . "' THEN 3 "
                . "WHEN '" . M_Appraisal::STATUS_FINAL . "' THEN 4 "
                . "ELSE 5 END";
            $builder->orderBy($case, 'ASC', false);
        } elseif ($roleTab === 'REVIEWER') {
            $case = "CASE {$col} "
                . "WHEN '" . M_Appraisal::STATUS_REVIEW . "' THEN 1 "
                . "WHEN '" . M_Appraisal::STATUS_PENILAIAN . "' THEN 2 "
                . "WHEN '" . M_Appraisal::STATUS_SUBMIT_PENILAIAN . "' THEN 2 "
                . "WHEN '" . M_Appraisal::STATUS_SUBMIT_REVIEW . "' THEN 3 "
                . "WHEN '" . M_Appraisal::STATUS_FINAL . "' THEN 4 "
                . "ELSE 5 END";
            $builder->orderBy($case, 'ASC', false);
        } elseif ($roleTab === 'EMPLOYEE') {
            $case = "CASE {$col} "
                . "WHEN '" . M_Appraisal::STATUS_SUBMIT_REVIEW . "' THEN 1 "
                . "WHEN '" . M_Appraisal::STATUS_FINAL . "' THEN 2 "
                . "ELSE 3 END";
            $builder->orderBy($case, 'ASC', false);
        } elseif ($roleTab === 'ALL') {
            $case = "CASE {$col} "
                . "WHEN '" . M_Appraisal::STATUS_PENILAIAN . "' THEN 1 "
                . "WHEN '" . M_Appraisal::STATUS_REVIEW . "' THEN 2 "
                . "WHEN '" . M_Appraisal::STATUS_SUBMIT_REVIEW . "' THEN 3 "
                . "WHEN '" . M_Appraisal::STATUS_SUBMIT_PENILAIAN . "' THEN 4 "
                . "WHEN '" . M_Appraisal::STATUS_FINAL . "' THEN 5 "
                . "ELSE 6 END";
            $builder->orderBy($case, 'ASC', false);
        }

        $builder->orderBy("{$table}.md_appraisal_id", 'DESC');
    }

    /**
     * Fetch employee identity and frozen organizational snapshot fields for an appraisal.
     */
    protected function getSnapshotEmployeeInfo(Appraisal $appraisal): array
    {
        return $this->db->table('md_appraisal a')
            ->select(
                'e.md_employee_id, e.nik as nik, e.fullname as name, '
                . 'a.snapshot_branch_id as md_branch_id, b.name as branch_name, '
                . 'a.snapshot_division_id as md_division_id, d.name as division_name, '
                . 'a.snapshot_levelling_id as md_levelling_id, l.name as level_name, '
                . 'a.snapshot_position_id as md_position_id, p.name as position_name'
            )
            ->join('md_employee e', 'e.md_employee_id = a.md_employee_id', 'left')
            ->join('md_branch b', 'b.md_branch_id = a.snapshot_branch_id', 'left')
            ->join('md_division d', 'd.md_division_id = a.snapshot_division_id', 'left')
            ->join('md_levelling l', 'l.md_levelling_id = a.snapshot_levelling_id', 'left')
            ->join('md_position p', 'p.md_position_id = a.snapshot_position_id', 'left')
            ->where('a.md_appraisal_id', (int) $appraisal->md_appraisal_id)
            ->get()
            ->getRowArray() ?: [];
    }

    /**
     * GET /penilaian/fill/(:num)
     * Screen: Dynamic Form Filling Page
     */
    public function fill($id = null)
    {
        $appraisal = $this->model->find((int) $id);

        if (! $appraisal) {
            return redirect()->to(base_url('penilaian'))->with('error', 'Form penilaian tidak ditemukan.');
        }

        if ($appraisal->status === M_Appraisal::STATUS_FINAL) {
            return redirect()->to(base_url('sas/penilaian/complete/' . $id));
        }

        $empId = $this->getCurrentEmployeeId();

        // 1. Fetch Employee (frozen org snapshot), Hierarchy & Cycle info
        $employee = $this->getSnapshotEmployeeInfo($appraisal);

        $evaluator = $this->db->table('md_employee')->select('fullname as name')->where('md_employee_id', $appraisal->snapshot_evaluator_id)->get()->getRowArray();
        $reviewer  = $appraisal->snapshot_reviewer_id ? $this->db->table('md_employee')->select('fullname as name')->where('md_employee_id', $appraisal->snapshot_reviewer_id)->get()->getRowArray() : null;
        $cycle     = $this->cycleModel->find($appraisal->md_appraisal_cycle_id);

        $userId  = (int) ($this->access->getSessionUser() ?? $this->session->get('sys_user_id') ?? 0);
        $isDuta  = (! empty($userId) && $this->isDutaForEmployeeWithoutUser($userId, (int) $appraisal->md_employee_id));

        // Authorization & Reading Phase Guard for reviewed employees and their Duta
        $isAdmin = $this->isAppraisalAdmin($empId);

        if (($empId === (int) $appraisal->md_employee_id || $isDuta) && ! $isAdmin) {
            $stage = $this->resolveCycleStage($cycle);
            if ($stage < 4) {
                return redirect()->to(base_url('sas/penilaian'))->with('appraisal_toast_error', 'Form penilaian belum dapat diakses sebelum tahap pembacaan karyawan dimulai.');
            }
            if (! in_array($appraisal->status, [M_Appraisal::STATUS_SUBMIT_REVIEW, M_Appraisal::STATUS_FINAL], true)) {
                return redirect()->to(base_url('sas/penilaian'))->with('appraisal_toast_error', 'Penilaian kinerja belum siap untuk dibaca.');
            }
        }

        // 2. Resolve immutable template schema via md_appraisal_template_id
        $snapshot = AppraisalTemplateServices::resolveSchemaForAppraisal($appraisal);

        // 3. Load pre-seeded or existing responses
        $responses = $this->modelDetail->where('md_appraisal_id', (int) $id)
                                       ->where('isactive', 'Y')
                                       ->findAll();

        $responsesByItemId = [];
        foreach ($responses as $resp) {
            $responsesByItemId[(int) $resp->md_appraisal_template_item_id] = $resp;
        }

        // 4. Determine user viewing mode
        $mode = 'VIEW';
        $cycleStage = $this->resolveCycleStage($cycle);

        if ($cycleStage < 6) {
            if ($empId === (int) $appraisal->snapshot_evaluator_id && $appraisal->status === M_Appraisal::STATUS_PENILAIAN) {
                $mode = 'EVALUATOR';
            } elseif ($empId === (int) $appraisal->snapshot_reviewer_id && $appraisal->status === M_Appraisal::STATUS_REVIEW) {
                $mode = 'REVIEWER';
            } elseif ($isAdmin) {
                // If HR is acting as the direct reviewed employee or has selected EMPLOYEE mode
                if ($empId === (int) $appraisal->md_employee_id && $appraisal->status === M_Appraisal::STATUS_SUBMIT_REVIEW) {
                    $mode = 'EMPLOYEE';
                } elseif ($appraisal->status === M_Appraisal::STATUS_PENILAIAN) {
                    $mode = 'EVALUATOR';
                } elseif ($appraisal->status === M_Appraisal::STATUS_REVIEW) {
                    $mode = 'REVIEWER';
                } elseif ($appraisal->status === M_Appraisal::STATUS_SUBMIT_REVIEW) {
                    // Intervensi HR is after pembacaan (Stage 5)
                    $mode = ($cycleStage === 5) ? 'HR' : 'EMPLOYEE';
                }
            } elseif (($empId === (int) $appraisal->md_employee_id || $isDuta) && $appraisal->status === M_Appraisal::STATUS_SUBMIT_REVIEW) {
                $mode = 'EMPLOYEE';
            }
        }

        if ($mode === 'VIEW') {
            return redirect()->to(base_url('sas/penilaian/complete/' . $id));
        }

        $dutaName = null;
        if ($isDuta) {
            $userRow  = $this->db->table('sys_user')->select('name')->where('sys_user_id', $userId)->get()->getRow();
            $dutaName = $userRow->name ?? null;
        }

        $attPerms = $this->resolveAttachmentPermissions($appraisal, $cycle, $empId, $userId, $isAdmin);

        $data = [
            'appraisal_id'           => (int) $id,
            'appraisal'              => $appraisal,
            'employee'               => $employee ?: [],
            'evaluator'              => $evaluator ?: ['name' => '-'],
            'reviewer'               => $reviewer ?: ['name' => '-'],
            'has_reviewer'           => ! empty($appraisal->snapshot_reviewer_id),
            'cycle'                  => $cycle,
            'template_snapshot'      => $snapshot,
            'responses_by_item_id'   => $responsesByItemId,
            'user_mode'              => $mode,
            'is_duta_acknowledgment' => $isDuta,
            'duta_name'              => $dutaName,
            'can_edit_attachment'    => $attPerms['can_edit_attachment'],
            'can_view_attachment'    => $attPerms['can_view_attachment'],
        ];

        return $this->template->render('masterdata/appraisal-filling/form_appraisal_filling', $data);
    }

    /**
     * Resolve attachment button permissions (1-to-1 with AppraisalAttachment controller):
     * - Edit (upload/delete): actual Evaluator OR HR Admin (W_Emp_Admin), while status === PENILAIAN and cycle is OPEN (< Stage 6).
     * - View (readonly): actual Evaluator, actual Reviewer, HR Admin (W_Emp_Admin), or All-Data (W_Emp_All_Data).
     * - Appraised Employee / Duta: always hidden.
     */
    protected function resolveAttachmentPermissions($appraisal, $cycle, int $empId, int $userId, bool $isAdmin): array
    {
        $isAllData         = $userId > 0 && (bool) $this->access->getUserRoleName($userId, 'W_Emp_All_Data');
        $isActualEvaluator = $empId > 0 && $empId === (int) $appraisal->snapshot_evaluator_id;
        $isActualReviewer  = $empId > 0 && $empId === (int) $appraisal->snapshot_reviewer_id;
        $cycleStage        = $this->resolveCycleStage($cycle);
        $isCycleOpen       = $cycle && $cycle->status === M_AppraisalCycle::STATUS_OPEN && $cycleStage < 6;

        $canEdit = ($isActualEvaluator || $isAdmin)
            && $appraisal->status === M_Appraisal::STATUS_PENILAIAN
            && $isCycleOpen;

        $canView = ! $canEdit
            && ($isActualEvaluator || $isActualReviewer || $isAdmin || $isAllData);

        return [
            'can_edit_attachment' => $canEdit,
            'can_view_attachment' => $canView,
        ];
    }

    /**
     * Helper to prepare appraisal form data
     */
    protected function getAppraisalFormData($id, $mode = null): ?array
    {
        $appraisal = $this->model->find((int) $id);
        if (! $appraisal) {
            return null;
        }

        $empId = $this->getCurrentEmployeeId();

        $employee = $this->getSnapshotEmployeeInfo($appraisal);

        $evaluator = $this->db->table('md_employee')->select('fullname as name')->where('md_employee_id', $appraisal->snapshot_evaluator_id)->get()->getRowArray();
        $reviewer  = $appraisal->snapshot_reviewer_id ? $this->db->table('md_employee')->select('fullname as name')->where('md_employee_id', $appraisal->snapshot_reviewer_id)->get()->getRowArray() : null;
        $cycle     = $this->cycleModel->find($appraisal->md_appraisal_cycle_id);

        $isAdmin = $this->isAppraisalAdmin($empId);
        $userId  = (int) ($this->access->getSessionUser() ?? $this->session->get('sys_user_id') ?? 0);
        $isDuta  = (! empty($userId) && $this->isDutaForEmployeeWithoutUser($userId, (int) $appraisal->md_employee_id));

        // Guard: reviewed employee or their Duta cannot view form data before READING phase
        if (($empId === (int) $appraisal->md_employee_id || $isDuta) && ! $isAdmin) {
            $stage = $this->resolveCycleStage($cycle);
            if ($stage < 4 || ! in_array($appraisal->status, [M_Appraisal::STATUS_SUBMIT_REVIEW, M_Appraisal::STATUS_FINAL], true)) {
                return null;
            }
        }

        $snapshot = AppraisalTemplateServices::resolveSchemaForAppraisal($appraisal);

        $responses = $this->modelDetail->where('md_appraisal_id', (int) $id)
                                       ->where('isactive', 'Y')
                                       ->findAll();

        $responsesByItemId = [];
        foreach ($responses as $resp) {
            $responsesByItemId[(int) $resp->md_appraisal_template_item_id] = $resp;
        }

        $cycleStage = $this->resolveCycleStage($cycle);

        if (! $mode) {
            $mode = 'VIEW';

            // Once the cycle reaches Stage 6 (Finalisasi), all evaluations are locked (read-only for everyone)
            if ($cycleStage < 6) {
                if ($empId === (int) $appraisal->snapshot_evaluator_id && $appraisal->status === M_Appraisal::STATUS_PENILAIAN) {
                    $mode = 'EVALUATOR';
                } elseif ($empId === (int) $appraisal->snapshot_reviewer_id && $appraisal->status === M_Appraisal::STATUS_REVIEW) {
                    $mode = 'REVIEWER';
                } elseif ($isAdmin) {
                    if ($empId === (int) $appraisal->md_employee_id && $appraisal->status === M_Appraisal::STATUS_SUBMIT_REVIEW) {
                        $mode = 'EMPLOYEE';
                    } elseif ($appraisal->status === M_Appraisal::STATUS_PENILAIAN) {
                        $mode = 'EVALUATOR';
                    } elseif ($appraisal->status === M_Appraisal::STATUS_REVIEW) {
                        $mode = 'REVIEWER';
                    } elseif ($appraisal->status === M_Appraisal::STATUS_SUBMIT_REVIEW) {
                        // Intervensi HR is after pembacaan (Stage 5)
                        $mode = ($cycleStage === 5) ? 'HR' : 'EMPLOYEE';
                    }
                } elseif (($empId === (int) $appraisal->md_employee_id || $isDuta) && $appraisal->status === M_Appraisal::STATUS_SUBMIT_REVIEW) {
                    $mode = 'EMPLOYEE';
                }
            }
        } else {
            $mode = ($cycleStage >= 6) ? 'VIEW' : strtoupper($mode);
        }

        $dutaName = null;
        if ($isDuta) {
            $userRow  = $this->db->table('sys_user')->select('name')->where('sys_user_id', $userId)->get()->getRow();
            $dutaName = $userRow->name ?? null;
        }

        $attPerms = $this->resolveAttachmentPermissions($appraisal, $cycle, $empId, $userId, $isAdmin);

        return [
            'appraisal_id'           => (int) $id,
            'appraisal'              => $appraisal,
            'employee'               => $employee ?: [],
            'evaluator'              => $evaluator ?: ['name' => '-'],
            'reviewer'               => $reviewer ?: ['name' => '-'],
            'has_reviewer'           => ! empty($appraisal->snapshot_reviewer_id),
            'cycle'                  => $cycle,
            'template_snapshot'      => $snapshot,
            'responses_by_item_id'   => $responsesByItemId,
            'user_mode'              => $mode,
            'is_duta_acknowledgment' => $isDuta,
            'duta_name'              => $dutaName,
            'can_edit_attachment'    => $attPerms['can_edit_attachment'],
            'can_view_attachment'    => $attPerms['can_view_attachment'],
        ];
    }

    /**
     * GET /penilaian/form/(:num)
     * AJAX: Form Filling Inner HTML for Action T Single Page Mode
     */
    public function form($id = null)
    {
        $data = $this->getAppraisalFormData($id, $this->request->getGet('mode'));
        if (! $data) {
            return $this->response->setStatusCode(403)->setBody('<div class="alert alert-danger m-3"><i class="fas fa-lock mr-2"></i>Form penilaian belum dapat diakses sebelum tahap pembacaan karyawan dimulai.</div>');
        }

        return view('masterdata/appraisal-filling/form_appraisal_filling_inner', $data);
    }


    /**
     * GET /penilaian/complete/(:num)
     * Screen: Completed Read-Only Rapor View
     */
    public function complete($id = null)
    {
        $appraisal = $this->model->find((int) $id);

        if (! $appraisal) {
            return redirect()->to(base_url('penilaian'))->with('error', 'Form penilaian tidak ditemukan.');
        }

        $employee = $this->getSnapshotEmployeeInfo($appraisal);

        $evaluator = $this->db->table('md_employee')->select('fullname as name')->where('md_employee_id', $appraisal->snapshot_evaluator_id)->get()->getRowArray();
        $reviewer  = $appraisal->snapshot_reviewer_id ? $this->db->table('md_employee')->select('fullname as name')->where('md_employee_id', $appraisal->snapshot_reviewer_id)->get()->getRowArray() : null;
        $cycle     = $this->cycleModel->find($appraisal->md_appraisal_cycle_id);

        $empId   = $this->getCurrentEmployeeId();
        $isAdmin = $this->isAppraisalAdmin($empId);
        $userId  = (int) ($this->access->getSessionUser() ?? $this->session->get('sys_user_id') ?? 0);
        $isDuta  = (! empty($userId) && $this->isDutaForEmployeeWithoutUser($userId, (int) $appraisal->md_employee_id));

        // Guard: reviewed employee or their Duta cannot view complete screen before READING phase
        if (($empId === (int) $appraisal->md_employee_id || $isDuta) && ! $isAdmin) {
            $stage = $this->resolveCycleStage($cycle);
            if ($stage < 4) {
                return redirect()->to(base_url('sas/penilaian'))->with('appraisal_toast_error', 'Rapor kinerja belum dapat diakses sebelum tahap pembacaan karyawan dimulai.');
            }
        }

        $snapshot = AppraisalTemplateServices::resolveSchemaForAppraisal($appraisal);

        $responses = $this->modelDetail->where('md_appraisal_id', (int) $id)
                                       ->where('isactive', 'Y')
                                       ->findAll();
        $responsesByItemId = [];
        foreach ($responses as $resp) {
            $responsesByItemId[(int) $resp->md_appraisal_template_item_id] = $resp;
        }

        // Check if employee acknowledgment was signed by Duta
        $ackLog = $this->db->table('md_appraisal_audit_log l')
            ->select('l.*, u.name as actor_name')
            ->join('sys_user u', 'u.sys_user_id = l.actor_id', 'left')
            ->where('l.md_appraisal_id', $appraisal->md_appraisal_id)
            ->whereIn('l.action', [
                M_AppraisalAuditLog::ACTION_ACKNOWLEDGE_DUTA,
                M_AppraisalAuditLog::ACTION_ACKNOWLEDGE_EMPLOYEE,
            ])
            ->orderBy('l.created_at', 'DESC')
            ->get()
            ->getRow();

        $dutaAckName = null;
        if ($ackLog && ($ackLog->action === M_AppraisalAuditLog::ACTION_ACKNOWLEDGE_DUTA || strpos($ackLog->notes ?? '', 'Duta') !== false)) {
            $dutaAckName = $ackLog->actor_name ?? 'Duta';
        }

        $attPerms = $this->resolveAttachmentPermissions($appraisal, $cycle, $empId, $userId, $isAdmin);

        $data = [
            'appraisal_id'         => (int) $id,
            'appraisal'            => $appraisal,
            'employee'             => $employee ?: [],
            'evaluator'            => $evaluator ?: ['name' => '-'],
            'reviewer'             => $reviewer ?: ['name' => '-'],
            'cycle'                => $cycle,
            'template_snapshot'    => $snapshot,
            'responses_by_item_id' => $responsesByItemId,
            'duta_ack_name'        => $dutaAckName,
            'can_edit_attachment'  => $attPerms['can_edit_attachment'],
            'can_view_attachment'  => $attPerms['can_view_attachment'],
        ];

        helper('appraisal_view');
        $isOperator = appraisal_is_operator($snapshot);
        $data['is_operator'] = $isOperator;

        return $this->template->render('masterdata/appraisal-filling/v_appraisal_complete', $data);
    }

    /**
     * GET /penilaian/scoreComparison/(:num)
     * AJAX modal view: Riwayat & Komparasi Skor Penilaian (Evaluator vs Reviewer)
     */
    public function scoreComparison($id = null)
    {
        $id = (int) $id;
        $formData = $this->getAppraisalFormData($id);
        if (! $formData) {
            return $this->response->setStatusCode(403)->setBody(
                '<div class="p-4 text-center text-muted"><i class="fas fa-lock fa-2x mb-2 d-block text-warning"></i><p class="mb-0 font-weight-bold">Komparasi skor belum dapat diakses sebelum tahap pembacaan karyawan dimulai.</p></div>'
            );
        }

        $appraisal         = $formData['appraisal'];
        $employee          = $formData['employee'];
        $evaluator         = $formData['evaluator'];
        $reviewer          = $formData['reviewer'];
        $cycle             = $formData['cycle'];
        $snapshot          = $formData['template_snapshot'];
        $responsesByItemId = $formData['responses_by_item_id'];

        helper('appraisal_view');

        $sections = $snapshot['sections'] ?? [];

        $isReviewerReviewed = ! empty($appraisal->reviewer_reviewed_at) || ! empty($appraisal->reviewer_comment);
        $isHrIntervened     = false;
        foreach ($responsesByItemId as $r) {
            if (! empty($r->reviewer_response)) {
                $isReviewerReviewed = true;
            }
            if (! empty($r->hr_response)) {
                $isHrIntervened = true;
            }
        }

        $isOperator = appraisal_is_operator($snapshot);

        if ($isOperator) {
            $weightedItems = [];
            $singleItems   = [];

            foreach ($sections as $sec) {
                $inputType = strtoupper((string) ($sec['type'] ?? 'SCORE'));
                foreach ($sec['items'] ?? [] as $idx => $item) {
                    $itemId = (int) ($item['id'] ?? 0);
                    $title  = (string) ($item['aspek'] ?? $item['parameter'] ?? $item['kompetensi'] ?? ('Butir ' . ($idx + 1)));

                    $resp = $responsesByItemId[$itemId] ?? null;

                    $evalPayload = ($resp && ! empty($resp->evaluator_response))
                        ? (is_string($resp->evaluator_response) ? json_decode($resp->evaluator_response, true) : $resp->evaluator_response)
                        : [];
                    $reviewerPayload = ($resp && ! empty($resp->reviewer_response))
                        ? (is_string($resp->reviewer_response) ? json_decode($resp->reviewer_response, true) : $resp->reviewer_response)
                        : [];
                    $hrPayload = ($resp && ! empty($resp->hr_response))
                        ? (is_string($resp->hr_response) ? json_decode($resp->hr_response, true) : $resp->hr_response)
                        : [];

                    if ($inputType === 'WEIGHTED_CHECKLIST') {
                        $bobot = (float) ($item['bobot'] ?? 1.0);
                        if ($bobot <= 0) $bobot = 1.0;

                        $evalScore = null;
                        if (isset($evalPayload['score']) && $evalPayload['score'] !== '') {
                            $evalScore = (float) $evalPayload['score'];
                        } elseif ($resp && $resp->score !== null) {
                            $evalScore = (float) $resp->score;
                        }

                        $reviewerScore = null;
                        if ($isReviewerReviewed) {
                            if (isset($reviewerPayload['score']) && $reviewerPayload['score'] !== '') {
                                $reviewerScore = (float) $reviewerPayload['score'];
                            } elseif ($evalScore !== null) {
                                $reviewerScore = $evalScore;
                            }
                        }

                        $hrScore = null;
                        if ($isHrIntervened) {
                            if (isset($hrPayload['score']) && $hrPayload['score'] !== '') {
                                $hrScore = (float) $hrPayload['score'];
                            } elseif ($reviewerScore !== null) {
                                $hrScore = $reviewerScore;
                            } elseif ($evalScore !== null) {
                                $hrScore = $evalScore;
                            }
                        }

                        $weightedItems[] = [
                            'item_id'        => $itemId,
                            'title'          => $title,
                            'bobot'          => $bobot,
                            'eval_score'     => $evalScore,
                            'eval_nilai'     => $evalScore !== null ? ($bobot * $evalScore) : null,
                            'reviewer_score' => $reviewerScore,
                            'reviewer_nilai' => $reviewerScore !== null ? ($bobot * $reviewerScore) : null,
                            'hr_score'       => $hrScore,
                            'hr_nilai'       => $hrScore !== null ? ($bobot * $hrScore) : null,
                        ];
                    } elseif ($inputType === 'SINGLE_CHECKLIST') {
                        $evalChecked = false;
                        if (isset($evalPayload['boolean_value'])) {
                            $evalChecked = in_array(strtoupper((string) $evalPayload['boolean_value']), ['Y', '1', 'TRUE'], true);
                        } elseif (! empty($evalPayload['checked_actions'])) {
                            $evalChecked = true;
                        }

                        $reviewerChecked = false;
                        if ($isReviewerReviewed) {
                            if (isset($reviewerPayload['boolean_value'])) {
                                $reviewerChecked = in_array(strtoupper((string) $reviewerPayload['boolean_value']), ['Y', '1', 'TRUE'], true);
                            } elseif (! empty($reviewerPayload['checked_actions'])) {
                                $reviewerChecked = true;
                            } else {
                                $reviewerChecked = $evalChecked;
                            }
                        }

                        $hrChecked = false;
                        if ($isHrIntervened) {
                            if (isset($hrPayload['boolean_value'])) {
                                $hrChecked = in_array(strtoupper((string) $hrPayload['boolean_value']), ['Y', '1', 'TRUE'], true);
                            } elseif (! empty($hrPayload['checked_actions'])) {
                                $hrChecked = true;
                            } else {
                                $hrChecked = $isReviewerReviewed ? $reviewerChecked : $evalChecked;
                            }
                        }

                        $isOther = (stripos(trim($title), 'lainnya') === 0 || stripos(trim($title), 'lain-lain') === 0);

                        $singleItems[] = [
                            'item_id'             => $itemId,
                            'title'               => $title,
                            'is_other'            => $isOther,
                            'eval_checked'        => $evalChecked,
                            'eval_other_text'     => $evalPayload['other_text'] ?? '',
                            'reviewer_checked'    => $reviewerChecked,
                            'reviewer_other_text' => $reviewerPayload['other_text'] ?? ($evalPayload['other_text'] ?? ''),
                            'hr_checked'          => $hrChecked,
                            'hr_other_text'       => $hrPayload['other_text'] ?? ($reviewerPayload['other_text'] ?? ($evalPayload['other_text'] ?? '')),
                        ];
                    }
                }
            }

            $opViewData = [
                'display_mode'         => 'compare',
                'is_operator'          => true,
                'appraisal_id'         => $id,
                'appraisal'            => $appraisal,
                'employee'             => $employee,
                'evaluator'            => $evaluator,
                'reviewer'             => $reviewer,
                'cycle'                => $cycle,
                'weighted_items'       => $weightedItems,
                'single_items'         => $singleItems,
                'is_reviewer_reviewed' => $isReviewerReviewed,
                'is_hr_intervened'     => $isHrIntervened,
                'evaluator_comment'    => $appraisal->evaluator_comment ?? '',
                'development_plan'     => $appraisal->development_plan ?? '',
                'pass_to'              => $appraisal->pass_to ?? '',
                'reviewer_comment'     => $appraisal->reviewer_comment ?? '',
            ];

            return view('masterdata/appraisal-reusable/modal_score_comparison_content', $opViewData);
        }

        $comparisonSections         = [];
        $evalTotalWeightedScore     = 0.0;
        $evalTotalWeight            = 0.0;
        $reviewerTotalWeightedScore = 0.0;
        $reviewerTotalWeight        = 0.0;
        $hrTotalWeightedScore       = 0.0;
        $hrTotalWeight              = 0.0;
        $hasOverride                = false;

        foreach ($sections as $sIdx => $sec) {
            $secId    = (int) ($sec['id'] ?? ($sIdx + 1));
            $secType  = strtoupper((string) ($sec['type'] ?? 'SCORE'));
            $secItems = (array) ($sec['items'] ?? []);
            if (empty($secItems)) continue;

            $processedItems = [];

            foreach ($secItems as $itIdx => $item) {
                $itemId    = (int) ($item['id'] ?? 0);
                $weight    = (float) ($item['bobot'] ?? 1.0);
                $inputType = $secType;

                $compTitle  = !empty($item['kompetensi']) ? $item['kompetensi'] : ('Kompetensi ' . ($itIdx + 1));
                $definition = !empty($item['desc']) ? $item['desc'] : '-';
                $actions    = appraisal_parse_actions($item['indikator'] ?? null);

                $resp = $responsesByItemId[$itemId] ?? null;

                $evalPayload = ($resp && !empty($resp->evaluator_response))
                    ? (is_string($resp->evaluator_response) ? json_decode($resp->evaluator_response, true) : $resp->evaluator_response)
                    : [];
                $evalActionScores   = $evalPayload['action_scores'] ?? [];
                $evalCheckedActions = $evalPayload['checked_actions'] ?? [];

                $reviewerPayload = ($resp && !empty($resp->reviewer_response))
                    ? (is_string($resp->reviewer_response) ? json_decode($resp->reviewer_response, true) : $resp->reviewer_response)
                    : [];
                $reviewerActionScores   = $reviewerPayload['action_scores'] ?? [];
                $reviewerCheckedActions = $reviewerPayload['checked_actions'] ?? [];

                $hrPayload = ($resp && !empty($resp->hr_response))
                    ? (is_string($resp->hr_response) ? json_decode($resp->hr_response, true) : $resp->hr_response)
                    : [];
                $hrActionScores   = $hrPayload['action_scores'] ?? [];
                $hrCheckedActions = $hrPayload['checked_actions'] ?? [];

                if ($inputType === 'SCORE') {
                    $hasKeyActions = !empty($actions);
                    $totalActions  = $hasKeyActions ? count($actions) : 1;

                    $evalActionSum     = 0.0;
                    $reviewerActionSum = 0.0;
                    $hrActionSum       = 0.0;
                    $actionRows        = [];

                    if ($hasKeyActions) {
                        foreach ($actions as $aIdx => $actionText) {
                            $evalActScore = 0.00;
                            if (isset($evalActionScores[$aIdx]) && $evalActionScores[$aIdx] !== '') {
                                $evalActScore = (float) $evalActionScores[$aIdx];
                            } elseif (isset($evalActionScores[(string) $aIdx]) && $evalActionScores[(string) $aIdx] !== '') {
                                $evalActScore = (float) $evalActionScores[(string) $aIdx];
                            } elseif ($resp && $resp->score !== null) {
                                $evalActScore = (float) $resp->score;
                            }
                            $evalActionSum += $evalActScore;

                            $reviewerActScore = $evalActScore;
                            $isOverridden     = false;
                            if ($isReviewerReviewed) {
                                if (isset($reviewerActionScores[$aIdx]) && $reviewerActionScores[$aIdx] !== '') {
                                    $reviewerActScore = (float) $reviewerActionScores[$aIdx];
                                    if (round($reviewerActScore, 2) !== round($evalActScore, 2)) {
                                        $isOverridden = true;
                                        $hasOverride  = true;
                                    }
                                } elseif (isset($reviewerActionScores[(string) $aIdx]) && $reviewerActionScores[(string) $aIdx] !== '') {
                                    $reviewerActScore = (float) $reviewerActionScores[(string) $aIdx];
                                    if (round($reviewerActScore, 2) !== round($evalActScore, 2)) {
                                        $isOverridden = true;
                                        $hasOverride  = true;
                                    }
                                }
                            }
                            $reviewerActionSum += $reviewerActScore;

                            $hrActScore = $isReviewerReviewed ? $reviewerActScore : $evalActScore;
                            if ($isHrIntervened) {
                                if (isset($hrActionScores[$aIdx]) && $hrActionScores[$aIdx] !== '') {
                                    $hrActScore = (float) $hrActionScores[$aIdx];
                                } elseif (isset($hrActionScores[(string) $aIdx]) && $hrActionScores[(string) $aIdx] !== '') {
                                    $hrActScore = (float) $hrActionScores[(string) $aIdx];
                                }
                            }
                            $hrActionSum += $hrActScore;

                            $actionRows[] = [
                                'index'          => $aIdx,
                                'letter'         => chr(97 + $aIdx),
                                'text'           => $actionText,
                                'eval_score'     => $evalActScore,
                                'reviewer_score' => $isReviewerReviewed ? $reviewerActScore : null,
                                'hr_score'       => $isHrIntervened ? $hrActScore : null,
                                'is_overridden'  => $isOverridden,
                                'delta'          => $isReviewerReviewed ? round($reviewerActScore - $evalActScore, 2) : 0,
                            ];
                        }

                        $evalAvg     = $totalActions > 0 ? ($evalActionSum / $totalActions) : 0.00;
                        $reviewerAvg = $totalActions > 0 ? ($reviewerActionSum / $totalActions) : 0.00;
                        $hrAvg       = $totalActions > 0 ? ($hrActionSum / $totalActions) : 0.00;
                    } else {
                        $evalAvg      = (isset($evalPayload['score']) && $evalPayload['score'] !== '')
                            ? (float) $evalPayload['score']
                            : (($resp && $resp->score !== null) ? (float) $resp->score : 0.00);
                        $reviewerAvg  = $evalAvg;
                        $isOverridden = false;
                        if ($isReviewerReviewed && isset($reviewerPayload['score']) && $reviewerPayload['score'] !== '') {
                            $reviewerAvg = (float) $reviewerPayload['score'];
                            if (round($reviewerAvg, 2) !== round($evalAvg, 2)) {
                                $isOverridden = true;
                                $hasOverride  = true;
                            }
                        }

                        $hrAvg = $isReviewerReviewed ? $reviewerAvg : $evalAvg;
                        if ($isHrIntervened && isset($hrPayload['score']) && $hrPayload['score'] !== '') {
                            $hrAvg = (float) $hrPayload['score'];
                        }

                        $actionRows[] = [
                            'index'          => 0,
                            'letter'         => 'a',
                            'text'           => 'Indikator umum',
                            'eval_score'     => $evalAvg,
                            'reviewer_score' => $isReviewerReviewed ? $reviewerAvg : null,
                            'hr_score'       => $isHrIntervened ? $hrAvg : null,
                            'is_overridden'  => $isOverridden,
                            'delta'          => $isReviewerReviewed ? round($reviewerAvg - $evalAvg, 2) : 0,
                        ];
                    }

                    $evalAvg     = round($evalAvg, 2);
                    $reviewerAvg = round($reviewerAvg, 2);
                    $hrAvg       = round($hrAvg, 2);

                    $effectiveWeight = $weight > 0 ? $weight : 1.0;
                    $evalTotalWeightedScore     += ($evalAvg * $effectiveWeight);
                    $evalTotalWeight            += $effectiveWeight;
                    $reviewerTotalWeightedScore += ($reviewerAvg * $effectiveWeight);
                    $reviewerTotalWeight        += $effectiveWeight;
                    $hrTotalWeightedScore       += ($hrAvg * $effectiveWeight);
                    $hrTotalWeight              += $effectiveWeight;

                    $processedItems[] = [
                        'item_id'       => $itemId,
                        'title'         => $compTitle,
                        'definition'    => $definition,
                        'weight'        => $weight,
                        'input_type'    => 'SCORE',
                        'actions'       => $actionRows,
                        'eval_avg'      => $evalAvg,
                        'reviewer_avg'  => $isReviewerReviewed ? $reviewerAvg : null,
                        'hr_avg'        => $isHrIntervened ? $hrAvg : null,
                        'is_overridden' => $isReviewerReviewed && (round($reviewerAvg, 2) !== round($evalAvg, 2)),
                    ];
                } else {
                    // BOOLEAN / CHECKLIST
                    $actionRows = [];
                    if (!empty($actions)) {
                        foreach ($actions as $aIdx => $actionText) {
                            $evalChecked = is_array($evalCheckedActions) && appraisal_parse_checked((int) $aIdx, $evalCheckedActions);

                            $reviewerChecked = null;
                            $isOverridden    = false;

                            if ($isReviewerReviewed) {
                                if (isset($reviewerPayload['checked_actions'])) {
                                    $reviewerChecked = is_array($reviewerCheckedActions) && appraisal_parse_checked((int) $aIdx, $reviewerCheckedActions);
                                    if ($reviewerChecked !== $evalChecked) {
                                        $isOverridden = true;
                                        $hasOverride  = true;
                                    }
                                } else {
                                    $reviewerChecked = $evalChecked;
                                }
                            }

                            $hrChecked = null;
                            if ($isHrIntervened) {
                                if (isset($hrPayload['checked_actions'])) {
                                    $hrChecked = is_array($hrCheckedActions) && appraisal_parse_checked((int) $aIdx, $hrCheckedActions);
                                } else {
                                    $hrChecked = $isReviewerReviewed ? $reviewerChecked : $evalChecked;
                                }
                            }

                            $actionRows[] = [
                                'index'            => $aIdx,
                                'letter'           => chr(97 + $aIdx),
                                'text'             => $actionText,
                                'eval_checked'     => $evalChecked,
                                'reviewer_checked' => $isReviewerReviewed ? $reviewerChecked : null,
                                'hr_checked'       => $isHrIntervened ? $hrChecked : null,
                                'is_overridden'    => $isOverridden,
                            ];
                        }
                    } else {
                        $evalChecked     = in_array(strtoupper((string) ($evalPayload['boolean_value'] ?? '')), ['Y', '1', 'TRUE'], true);
                        $reviewerChecked = null;
                        $isOverridden    = false;

                        if ($isReviewerReviewed) {
                            if (isset($reviewerPayload['boolean_value'])) {
                                $reviewerChecked = in_array(strtoupper((string) $reviewerPayload['boolean_value']), ['Y', '1', 'TRUE'], true);
                                if ($reviewerChecked !== $evalChecked) {
                                    $isOverridden = true;
                                    $hasOverride  = true;
                                }
                            } else {
                                $reviewerChecked = $evalChecked;
                            }
                        }

                        $hrChecked = null;
                        if ($isHrIntervened) {
                            if (isset($hrPayload['boolean_value'])) {
                                $hrChecked = in_array(strtoupper((string) $hrPayload['boolean_value']), ['Y', '1', 'TRUE'], true);
                            } else {
                                $hrChecked = $isReviewerReviewed ? $reviewerChecked : $evalChecked;
                            }
                        }

                        $actionRows[] = [
                            'index'            => 0,
                            'letter'           => 'a',
                            'text'             => $compTitle,
                            'eval_checked'     => $evalChecked,
                            'reviewer_checked' => $isReviewerReviewed ? $reviewerChecked : null,
                            'hr_checked'       => $isHrIntervened ? $hrChecked : null,
                            'is_overridden'    => $isOverridden,
                        ];
                    }

                    $processedItems[] = [
                        'item_id'    => $itemId,
                        'title'      => $compTitle,
                        'definition' => $definition,
                        'weight'     => $weight,
                        'input_type' => 'BOOLEAN',
                        'actions'    => $actionRows,
                    ];
                }
            }

            $comparisonSections[] = [
                'section_id'   => $secId,
                'title'        => $sec['name'] ?? 'Section',
                'section_type' => $secType,
                'items'        => $processedItems,
            ];
        }

        $evalFinalOverall = $evalTotalWeight > 0 ? ($evalTotalWeightedScore / $evalTotalWeight) : 0.00;
        $evalFinalOverall = max(0.00, min(4.00, round($evalFinalOverall, 2)));

        if ($isReviewerReviewed) {
            $reviewerFinalOverall = $reviewerTotalWeight > 0 ? ($reviewerTotalWeightedScore / $reviewerTotalWeight) : 0.00;
            if (! $isHrIntervened && $appraisal->final_score !== null && !empty($appraisal->reviewer_reviewed_at) && (float) $appraisal->final_score > 0) {
                $reviewerFinalOverall = (float) $appraisal->final_score;
            }
            $reviewerFinalOverall = max(0.00, min(4.00, round($reviewerFinalOverall, 2)));
            $delta                = round($reviewerFinalOverall - $evalFinalOverall, 2);
        } else {
            $reviewerFinalOverall = null;
            $delta                = null;
        }

        if ($isHrIntervened) {
            $hrFinalOverall = $hrTotalWeight > 0 ? ($hrTotalWeightedScore / $hrTotalWeight) : 0.00;
            if ($appraisal->final_score !== null && (float) $appraisal->final_score > 0) {
                $hrFinalOverall = (float) $appraisal->final_score;
            }
            $hrFinalOverall = max(0.00, min(4.00, round($hrFinalOverall, 2)));
        } else {
            $hrFinalOverall = null;
        }

        $evalRating     = appraisal_rating_meta($evalFinalOverall, false);
        $reviewerRating = appraisal_rating_meta($reviewerFinalOverall, false);
        $hrRating       = appraisal_rating_meta($hrFinalOverall, false);

        $scoreSections   = [];
        $booleanSections = [];
        foreach ($comparisonSections as $cs) {
            if (($cs['section_type'] ?? '') === 'BOOLEAN') {
                $booleanSections[] = $cs;
            } else {
                $scoreSections[] = $cs;
            }
        }

        $viewData = [
            'display_mode'           => 'compare',
            'is_operator'            => false,
            'appraisal_id'           => $id,
            'appraisal'              => $appraisal,
            'employee'               => $employee,
            'evaluator'              => $evaluator,
            'reviewer'               => $reviewer,
            'cycle'                  => $cycle,
            'sections'               => $comparisonSections,
            'scoreSections'          => $scoreSections,
            'booleanSections'        => $booleanSections,
            'eval_overall_score'     => $evalFinalOverall,
            'eval_rating'            => $evalRating,
            'reviewer_overall_score' => $reviewerFinalOverall,
            'reviewer_rating'        => $reviewerRating,
            'hr_overall_score'       => $hrFinalOverall,
            'hr_rating'              => $hrRating,
            'delta'                  => $delta,
            'is_reviewer_reviewed'   => $isReviewerReviewed,
            'is_hr_intervened'       => $isHrIntervened,
            'has_override'           => $hasOverride,
            'evaluator_comment'      => $appraisal->evaluator_comment ?? '',
            'development_plan'       => $appraisal->development_plan ?? '',
            'pass_to'                => $appraisal->pass_to ?? '',
            'reviewer_comment'       => $appraisal->reviewer_comment ?? '',
        ];

        return view('masterdata/appraisal-reusable/modal_score_comparison_content', $viewData);
    }

    /**
     * GET /penilaian/attendanceSummary/(:num)
     * Call a wrapper function of attendance summary (submenu of 'Laporan Kehadiran (Rekap))
     */
    public function attendanceSummary($id = null){
        $formData = $this->getAppraisalFormData((int) $id);
        if(!$formData){
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Akses ditolak atau form penilaian tidak ditemukan.'
            ]);
        }

        $appraisal = $formData['appraisal'];
        $employee = $formData['employee'];
        $cycle = $formData['cycle'];
        $employeeId = (int) ($appraisal->md_employee_id ?? $employee['md_employee_id'] ?? 0);
        
        $empPayload = [
            'fullname' => $employee['name'] ?? "-",
            'nik' => $employee['nik'] ?? "-",
            'position' => $employee['position_name'] ?? "-",
            'division' => $employee['division_name'] ?? "-",
        ];

        if(empty($cycle->attendance_start_date) || empty($cycle->attendance_end_date)){
            return $this->response->setJSON([
                'success' => true,
                'employee' => $empPayload,
                'period_label' => '-',
                'export_url' => null,
                'months' => [],
                'rows' => []
            ]);
        }
        $attService = new \App\Services\AttendanceServices((int) ($this->access->getSessionUser() ?? 0), $employeeId);
        $summary = $attService->getSummaryMatrix([$employeeId], $cycle->attendance_start_date, $cycle->attendance_end_date);
        $empMatrix = $summary['matrix'][$employeeId] ?? [];

        $rows = [];
        foreach ($summary['categories'] as $cat){
            $values = [];
            $total = 0;
            foreach ($summary['months'] as $m){
                $v = $empMatrix[$m['key']][$cat['key']] ?? 0;
                $values[$m['key']] = $v;
                $total += $v;
            }
            $rows[] = [
                'group' => $cat['group'],
                'key' => $cat['key'],
                'label' => $cat['label'],
                'values' => $values,
                'total' => $total
            ];
        }
        return $this->response->setJSON([
            'success'      => true,
            'employee'     => $empPayload,
            'period_label' => $summary['period_label'],
            'export_url'   => null,
            'months'       => $summary['months'],
            'rows'         => $rows,
        ]);
    }

    /**
     * GET /penilaian/exportPDF/(:num)
     * Generate Performance Appraisal (PA) PDF Report using TCPDF (A4 Portrait)
     */
    public function exportPDF($id = null)
    {
        $id = (int) $id;
        $appraisal = $this->model->find($id);

        if (! $appraisal) {
            return redirect()->to(base_url('penilaian'))->with('error', 'Form penilaian tidak ditemukan.');
        }

        $empId   = $this->getCurrentEmployeeId();
        $isAdmin = $this->isAppraisalAdmin($empId);

        if ($empId === (int) $appraisal->md_employee_id && ! $isAdmin) {
            $cycle = $this->cycleModel->find($appraisal->md_appraisal_cycle_id);
            $stage = $this->resolveCycleStage($cycle);
            if ($stage < 4 || ! in_array($appraisal->status, [M_Appraisal::STATUS_SUBMIT_REVIEW, M_Appraisal::STATUS_FINAL], true)) {
                return redirect()->to(base_url('sas/penilaian'))->with('appraisal_toast_error', 'Laporan penilaian belum dapat diunduh sebelum tahap pembacaan karyawan dimulai.');
            }
        }

        // Fetch Employee (frozen org snapshot), Evaluator, and Reviewer Details
        $employee = $this->getSnapshotEmployeeInfo($appraisal);

        $evaluator = $this->db->table('md_employee e')
            ->select('e.fullname as name, p.name as position_name')
            ->join('md_position p', 'p.md_position_id = e.md_position_id', 'left')
            ->where('e.md_employee_id', $appraisal->snapshot_evaluator_id)
            ->get()
            ->getRowArray();

        $reviewer = null;
        if (!empty($appraisal->snapshot_reviewer_id)) {
            $reviewer = $this->db->table('md_employee e')
                ->select('e.fullname as name, p.name as position_name')
                ->join('md_position p', 'p.md_position_id = e.md_position_id', 'left')
                ->where('e.md_employee_id', $appraisal->snapshot_reviewer_id)
                ->get()
                ->getRowArray();
        }

        $cycle = $this->cycleModel->find($appraisal->md_appraisal_cycle_id);

        $snapshot = AppraisalTemplateServices::resolveSchemaForAppraisal($appraisal);

        $responses = $this->modelDetail->where('md_appraisal_id', $id)
            ->where('isactive', 'Y')
            ->findAll();

        $responsesByItemId = [];
        foreach ($responses as $resp) {
            $responsesByItemId[(int) $resp->md_appraisal_template_item_id] = $resp;
        }

        // Detect if report is for Operator level or Checklist-based template
        helper('appraisal_view');
        $levelName  = strtoupper(trim($employee['level_name'] ?? ''));
        $isOperator = ($levelName === 'OPERATOR') || appraisal_is_operator($snapshot);

        $finalScoreVal = (float) ($appraisal->final_score ?? 0);
        $rawRating     = !empty($appraisal->rating) ? $appraisal->rating : 'Baik';
        $ratingText    = trim(preg_replace('/\s*\([^)]*\)/', '', $rawRating));

        $createdYear   = !empty($appraisal->created_at) ? date('Y', strtotime($appraisal->created_at)) : date('Y');
        $semesterVal   = is_object($cycle) ? ($cycle->semester ?? '1') : ($cycle['semester'] ?? '1');
        if (empty($semesterVal)) {
            $semesterVal = '1';
        }

        // Hitung no urut form di dalam siklus/semester ini
        $urutan = $this->model->where('md_appraisal_cycle_id', $appraisal->md_appraisal_cycle_id)
            ->where('isactive', 'Y')
            ->where('md_appraisal_id <=', $appraisal->md_appraisal_id)
            ->countAllResults();
        $noUrut = sprintf("%03d", max(1, (int) $urutan));

        // Format: PA/Tahun/Semester/No Urut (Contoh: PA/2026/1/001)
        $docNo = 'PA/' . $createdYear . '/' . $semesterVal . '/' . $noUrut;

        $empAckDate      = !empty($appraisal->employee_acknowledged_at) ? date('d/m/Y H:i', strtotime($appraisal->employee_acknowledged_at)) . ' WIB' : null;
        $evalSubDate     = !empty($appraisal->evaluator_submitted_at) ? date('d/m/Y H:i', strtotime($appraisal->evaluator_submitted_at)) . ' WIB' : null;
        $reviewerRevDate = !empty($appraisal->reviewer_reviewed_at) ? date('d/m/Y H:i', strtotime($appraisal->reviewer_reviewed_at)) . ' WIB' : null;

        $empDateStr      = !empty($appraisal->employee_acknowledged_at) ? date('d M Y', strtotime($appraisal->employee_acknowledged_at)) : '-';
        $evalDateStr     = !empty($appraisal->evaluator_submitted_at) ? date('d M Y', strtotime($appraisal->evaluator_submitted_at)) : (!empty($appraisal->created_at) ? date('d M Y', strtotime($appraisal->created_at)) : '-');
        $reviewerDateStr = !empty($appraisal->reviewer_reviewed_at) ? date('d M Y', strtotime($appraisal->reviewer_reviewed_at)) : (!empty($appraisal->snapshot_reviewer_id) ? '-' : 'N/A');

        $pdf = new AppraisalPdfReport('P', PDF_UNIT, 'A4', true, 'UTF-8', false);
        $pdf->docNo        = (string) $docNo;
        $pdf->employeeName = (string) ($employee['name'] ?? '-');
        $pdf->employeeNik  = (string) ($employee['nik'] ?? '-');
        $pdf->setPrintHeader(true);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(10, 16, 10);
        $pdf->SetHeaderMargin(6);
        $pdf->SetAutoPageBreak(true, 10);
        $pdf->AddPage();

        $viewData = [
            'appraisal'            => $appraisal,
            'employee'             => $employee ?: [],
            'evaluator'            => $evaluator ?: ['name' => '-'],
            'reviewer'             => $reviewer,
            'cycle'                => $cycle,
            'snapshot'             => $snapshot,
            'responses_by_item_id' => $responsesByItemId,
            'pdf'                  => $pdf,
            'docNo'                => $docNo,
            'finalScoreVal'        => $finalScoreVal,
            'ratingText'           => $ratingText,
            'empAckDate'           => $empAckDate,
            'evalSubDate'          => $evalSubDate,
            'reviewerRevDate'      => $reviewerRevDate,
            'empDateStr'           => $empDateStr,
            'evalDateStr'          => $evalDateStr,
            'reviewerDateStr'      => $reviewerDateStr,
        ];

        $safeDocNo = preg_replace('/[^A-Za-z0-9]+/', '_', trim((string) $docNo));
        $safeNik   = preg_replace('/[^A-Za-z0-9]+/', '_', trim((string) ($employee['nik'] ?? '')));
        $safeName  = preg_replace('/[^A-Za-z0-9]+/', '_', trim((string) ($employee['name'] ?? '')));
        $filenameParts = array_filter([$safeDocNo, $safeNik, $safeName], static fn($v) => $v !== '' && $v !== '_');
        $pdfFilename   = trim(implode('_', $filenameParts), '_') . '.pdf';

        if ($isOperator) {
            $html = view('masterdata/appraisal-pdf/pdf_operator', $viewData);
            $pdf->writeHTML($html, true, false, true, false, '');

            $this->response->setContentType('application/pdf');
            return $pdf->Output($pdfFilename, 'I');
        }

        $html = view('masterdata/appraisal-pdf/pdf_staff', $viewData);
        $pdf->writeHTML($html, true, false, true, false, '');

        $this->response->setContentType('application/pdf');
        return $pdf->Output($pdfFilename, 'I');
    }

    /**
     * GET /penilaian/show/(:num)
     * JSON API returning appraisal metadata, snapshot items, and responses
     */
    public function show($id = null)
    {
        if ($this->request->isAJAX()) {
            try {
                $list = $this->model->where($this->model->primaryKey, $id)->findAll();

                if (!empty($list)) {
                    $row = $list[0];
                    $title = 'Detail Penilaian';
                    if (is_object($row)) {
                        $title = method_exists($row, 'getTitle') ? $row->getTitle() : ($row->title ?? ('Penilaian #' . ($row->md_appraisal_id ?? $id)));
                    } elseif (is_array($row)) {
                        $title = $row['title'] ?? ('Penilaian #' . ($row['md_appraisal_id'] ?? $id));
                    }

                    $fieldHeader = new \App\Entities\Table();
                    $fieldHeader->setTitle($title);
                    $fieldHeader->setTable($this->model->table);
                    $fieldHeader->setList($list);

                    $formData = $this->getAppraisalFormData($id, $this->request->getGet('mode'));

                    if (! $formData) {
                        $response = message('error', false, 'Form penilaian belum dapat diakses sebelum tahap pembacaan karyawan dimulai.');
                    } else {
                        $result = [
                            'header' => $this->field->store($fieldHeader),
                            'html'   => view('masterdata/appraisal-filling/form_appraisal_filling_inner', $formData),
                        ];

                        $response = message('success', true, $result);
                    }
                } else {
                    $response = message('error', false, 'Data penilaian tidak ditemukan.');
                }
            } catch (\Throwable $e) {
                $response = message('error', false, $e->getMessage());
            }

            return $this->response->setJSON($response);
        }
    }

    /**
     * POST /penilaian/create
     * Action F Standard save endpoint triggered by template .save_form
     */
    public function create()
    {
        if ($this->request->getMethod(true) !== 'POST') {
            return $this->response->setStatusCode(405)->setJSON(message('error', false, 'Method not allowed.'));
        }

        $post        = $this->request->getVar();
        $appraisalId = (int) ($post['md_appraisal_id'] ?? $this->request->getPost('id') ?? 0);

        if ($appraisalId <= 0) {
            return $this->response->setJSON(message('error', false, 'ID Penilaian tidak valid.'));
        }

        $appraisal = $this->model->find($appraisalId);
        if (! $appraisal) {
            return $this->response->setJSON(message('error', false, 'Form penilaian tidak ditemukan.'));
        }

        if ($appraisal->status === M_Appraisal::STATUS_FINAL) {
            return $this->response->setJSON(message('error', false, 'Form penilaian sudah berstatus FINAL dan tidak dapat diubah.'));
        }

        try {
            $this->cycleService->assertCycleModifiable((int) $appraisal->md_appraisal_cycle_id);
        } catch (Exception $ce) {
            return $this->response->setJSON(message('error', false, $ce->getMessage()));
        }

        $userId  = (int) ($this->access->getSessionUser() ?? 1);
        $empId   = (int) ($this->getCurrentEmployeeId() ?? 0);
        $isAdmin = $this->isAppraisalAdmin($empId);
        $isDuta  = (! empty($userId) && $this->isDutaForEmployeeWithoutUser($userId, (int) $appraisal->md_employee_id));

        // Determine userMode strictly
        $userMode = 'VIEW';
        $cycle = $this->cycleModel->find($appraisal->md_appraisal_cycle_id);
        $cycleStage = $this->resolveCycleStage($cycle);

        if ($cycleStage < 6) {
            if ($empId === (int) $appraisal->snapshot_evaluator_id && $appraisal->status === M_Appraisal::STATUS_PENILAIAN) {
                $userMode = 'EVALUATOR';
            } elseif ($empId === (int) $appraisal->snapshot_reviewer_id && $appraisal->status === M_Appraisal::STATUS_REVIEW) {
                $userMode = 'REVIEWER';
            } elseif ($isAdmin) {
                if ($empId === (int) $appraisal->md_employee_id && $appraisal->status === M_Appraisal::STATUS_SUBMIT_REVIEW && ($post['user_mode'] ?? '') === 'EMPLOYEE') {
                    $userMode = 'EMPLOYEE';
                } elseif ($appraisal->status === M_Appraisal::STATUS_PENILAIAN) {
                    $userMode = 'EVALUATOR';
                } elseif ($appraisal->status === M_Appraisal::STATUS_REVIEW) {
                    $userMode = 'REVIEWER';
                } elseif ($appraisal->status === M_Appraisal::STATUS_SUBMIT_REVIEW) {
                    // Intervensi HR is after pembacaan (Stage 5)
                    $userMode = ($cycleStage === 5) ? 'HR' : 'EMPLOYEE';
                }
            } elseif (($empId === (int) $appraisal->md_employee_id || $isDuta) && $appraisal->status === M_Appraisal::STATUS_SUBMIT_REVIEW) {
                $userMode = 'EMPLOYEE';
            }
        }

        // Guard against unauthorized saves
        if ($userMode === 'VIEW') {
            return $this->response->setJSON(message('error', false, 'Anda tidak memiliki hak akses untuk mengubah penilaian ini pada status saat ini.'));
        }

        // Normalize action type (supports submit, Y, 1, or is_finalize flag from Process.js checkboxes)
        $rawAction  = strtolower(trim((string) ($post['action_type'] ?? 'save_draft')));
        $isFinalize = in_array(strtolower(trim((string) ($post['is_finalize'] ?? ''))), ['y', '1', 'true', 'submit'], true);

        if ($isFinalize || in_array($rawAction, ['submit', 'y', '1', 'true'], true)) {
            $actionType = 'submit';
        } elseif ($rawAction === 'kickback') {
            $actionType = 'kickback';
        } else {
            $actionType = 'save_draft';
        }

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            // Extract and normalize responses
            $rawResponses = $post['responses_json'] ?? $post['responses'] ?? null;
            $responseList = $this->normalizeResponseList($rawResponses);

            if ($userMode === 'EVALUATOR') {
                $evaluatorComment = isset($post['evaluator_comment']) ? trim($post['evaluator_comment']) : $appraisal->evaluator_comment;
                $developmentPlan  = isset($post['development_plan']) ? trim($post['development_plan']) : $appraisal->development_plan;
                $passTo           = isset($post['pass_to']) ? trim($post['pass_to']) : $appraisal->pass_to;

                $appraisal->evaluator_comment = $evaluatorComment;
                $appraisal->development_plan  = $developmentPlan;
                $appraisal->pass_to           = $passTo;
                $appraisal->updated_by        = $userId;
                $this->model->save($appraisal);

                if (! empty($responseList)) {
                    $this->scoringService->saveResponses($appraisalId, $responseList, $userId, 'EVALUATOR');
                } else {
                    $this->scoringService->calculateAndUpdateScores($appraisalId, $userId);
                }

                if ($actionType === 'submit') {
                    $this->workflowService->submitByEvaluator($appraisalId, $userId, $evaluatorComment, $developmentPlan, $passTo);
                }

            } elseif ($userMode === 'REVIEWER') {
                $evaluatorComment = isset($post['evaluator_comment']) ? trim($post['evaluator_comment']) : $appraisal->evaluator_comment;
                $developmentPlan  = isset($post['development_plan']) ? trim($post['development_plan']) : $appraisal->development_plan;
                $passTo           = isset($post['pass_to']) ? trim($post['pass_to']) : $appraisal->pass_to;
                $reviewerComment  = isset($post['reviewer_comment']) ? trim($post['reviewer_comment']) : $appraisal->reviewer_comment;

                $appraisal->evaluator_comment = $evaluatorComment;
                $appraisal->development_plan  = $developmentPlan;
                $appraisal->pass_to           = $passTo;
                $appraisal->reviewer_comment  = $reviewerComment;
                $appraisal->updated_by        = $userId;
                $this->model->save($appraisal);

                if (! empty($responseList)) {
                    $this->scoringService->saveResponses($appraisalId, $responseList, $userId, 'REVIEWER');
                }

                if ($actionType === 'submit') {
                    $this->workflowService->reviewByReviewer($appraisalId, $userId, $reviewerComment);
                }

            } elseif ($userMode === 'EMPLOYEE') {
                $employeeComment = isset($post['employee_comment']) ? trim($post['employee_comment']) : $appraisal->employee_comment;
                if ($actionType === 'submit') {
                    $this->workflowService->acknowledgeByEmployee($appraisalId, $userId, $employeeComment);
                } else {
                    if ($employeeComment !== null) {
                        $appraisal->employee_comment = $employeeComment;
                    }
                    $appraisal->updated_by = $userId;
                    $this->model->save($appraisal);
                }
            } elseif ($userMode === 'HR') {
                // Intervensi HR mode: HR can edit responses, evaluator comment, development plan, pass_to, or finalize
                $evaluatorComment = isset($post['evaluator_comment']) ? trim($post['evaluator_comment']) : $appraisal->evaluator_comment;
                $developmentPlan  = isset($post['development_plan']) ? trim($post['development_plan']) : $appraisal->development_plan;
                $passTo           = isset($post['pass_to']) ? trim($post['pass_to']) : $appraisal->pass_to;
                $reviewerComment  = isset($post['reviewer_comment']) ? trim($post['reviewer_comment']) : $appraisal->reviewer_comment;
                $employeeComment  = isset($post['employee_comment']) ? trim($post['employee_comment']) : $appraisal->employee_comment;

                $appraisal->evaluator_comment = $evaluatorComment;
                $appraisal->development_plan  = $developmentPlan;
                $appraisal->pass_to           = $passTo;
                $appraisal->reviewer_comment  = $reviewerComment;
                if ($employeeComment !== null) {
                    $appraisal->employee_comment = $employeeComment;
                }
                $appraisal->updated_by = $userId;
                $this->model->save($appraisal);

                if (! empty($responseList)) {
                    $this->scoringService->saveResponses($appraisalId, $responseList, $userId, 'HR');
                } else {
                    $this->scoringService->calculateAndUpdateScores($appraisalId, $userId);
                }

                if ($actionType === 'submit') {
                    // HR finalizes / acknowledges on behalf of reading completion
                    $this->workflowService->acknowledgeByEmployee($appraisalId, $userId, $employeeComment);
                } else {
                    (new M_AppraisalAuditLog())->logEvent(
                        $appraisalId,
                        $userId,
                        M_AppraisalAuditLog::ACTION_HR_INTERVENTION,
                        $appraisal->status,
                        $appraisal->status,
                        'HR melakukan intervensi/penyesuaian pada penilaian.'
                    );
                }
            }

            if ($db->transStatus() === false) {
                $db->transRollback();
                throw new \RuntimeException('Gagal memproses transaksi database penyimpanan penilaian.');
            }

            $db->transCommit();

            if ($actionType === 'submit') {
                $msg = ($userMode === 'EMPLOYEE') ? 'Penilaian berhasil dikonfirmasi dan difinalisasi.' : 'Penilaian berhasil disubmit.';
            } else {
                $msg = ($userMode === 'EMPLOYEE') ? 'Form tersimpan. Centang konfirmasi untuk menyelesaikan tahap pembacaan.' : 'Data penilaian berhasil disimpan.';
            }
            return $this->response->setJSON(message('success', true, $msg));

        } catch (\Throwable $e) {
            $db->transRollback();
            return $this->response->setJSON(message('error', false, $e->getMessage()));
        }
    }

    /**
     * POST /penilaian/saveDraft/(:num)
     * Auto-save or draft save of item responses without changing workflow status
     */
    public function saveDraft($id = null)
    {
        if (strpos($this->request->getHeaderLine('Content-Type'), 'application/json') !== false) {
            $json = $this->request->getJSON(true);
            if (is_array($json)) {
                if (isset($json['responses']) && is_array($json['responses'])) {
                    $json['responses'] = json_encode($json['responses']);
                }
                $_POST = $json;
            }
        }

        $post        = $this->request->getPost();
        $appraisalId = (int) $id;

        $appraisal = $this->model->find($appraisalId);

        if (! $appraisal) {
            return $this->response->setJSON(message('error', false, 'Form penilaian tidak ditemukan.'));
        }

        if ($appraisal->status === M_Appraisal::STATUS_FINAL) {
            return $this->response->setJSON(message('error', false, 'Form penilaian terkunci karena sudah berstatus FINALIZED.'));
        }

        try {
            $this->cycleService->assertCycleModifiable((int) $appraisal->md_appraisal_cycle_id);

            $userId = (int) ($this->access->getSessionUser() ?? 1);
            $empId  = $this->getCurrentEmployeeId();

            if (isset($post['evaluator_comment'])) {
                $appraisal->evaluator_comment = $post['evaluator_comment'];
            }
            if (isset($post['development_plan'])) {
                $appraisal->development_plan = $post['development_plan'];
            }
            if (isset($post['pass_to'])) {
                $appraisal->pass_to = $post['pass_to'];
            }
            if (isset($post['reviewer_comment'])) {
                $appraisal->reviewer_comment = $post['reviewer_comment'];
            }

            $appraisal->updated_by = $userId;
            $this->model->save($appraisal);

            // Save individual item responses
            $rawList      = $post['responses_json'] ?? $post['responses'] ?? (! empty($post['table']) ? $post['table'] : null);
            $responseList = $this->normalizeResponseList($rawList);

            $actorRole = ($empId === (int) $appraisal->snapshot_reviewer_id && $appraisal->status === M_Appraisal::STATUS_REVIEW) ? 'REVIEWER' : 'EVALUATOR';

            if (is_array($responseList) && ! empty($responseList)) {
                $this->scoringService->saveResponses($appraisalId, $responseList, $userId, $actorRole);
            } else {
                $this->scoringService->calculateAndUpdateScores($appraisalId, $userId);
            }

            $updatedAppraisal = $this->model->find($appraisalId);

            return $this->response->setJSON(message('success', true, 'Draft penilaian berhasil disimpan.', $updatedAppraisal));
        } catch (Exception $e) {
            return $this->response->setJSON(message('error', false, $e->getMessage()));
        }
    }

    /**
     * POST /penilaian/submit/(:num)
     * Evaluator submits form to Reviewer or Employee sign-off
     */
    public function submit($id = null)
    {
        if (strpos($this->request->getHeaderLine('Content-Type'), 'application/json') !== false) {
            $json = $this->request->getJSON(true);
            if (is_array($json)) {
                if (isset($json['responses']) && is_array($json['responses'])) {
                    $json['responses'] = json_encode($json['responses']);
                }
                $_POST = $json;
            }
        }

        $post        = $this->request->getPost();
        $appraisalId = (int) $id;

        $appraisal = $this->model->find($appraisalId);

        if (! $appraisal) {
            return $this->response->setJSON(message('error', false, 'Form penilaian tidak ditemukan.'));
        }

        try {
            $this->cycleService->assertCycleModifiable((int) $appraisal->md_appraisal_cycle_id);

            $userId = (int) ($this->access->getSessionUser() ?? 1);
            $empId  = $this->getCurrentEmployeeId();

            // Validate authorization
            if ($empId > 0 && (int) $appraisal->snapshot_evaluator_id !== $empId) {
                return $this->response->setJSON(message('error', false, 'Anda bukan atasan penilai yang ditugaskan untuk form ini.'));
            }

            // Save item responses first
            $rawList = ! empty($post['responses_json']) ? $post['responses_json'] : (! empty($post['responses']) ? $post['responses'] : (! empty($post['table']) ? $post['table'] : null));
            $responseList = $this->normalizeResponseList($rawList);

            if (is_array($responseList) && ! empty($responseList)) {
                $this->scoringService->saveResponses($appraisalId, $responseList, $userId, 'EVALUATOR');
            } else {
                $this->scoringService->calculateAndUpdateScores($appraisalId, $userId);
            }

            $evaluatorComment = $post['evaluator_comment'] ?? $appraisal->evaluator_comment;
            $developmentPlan  = $post['development_plan'] ?? $appraisal->development_plan;
            $passTo           = $post['pass_to'] ?? $appraisal->pass_to;

            // Transition status via workflow service
            $this->workflowService->submitByEvaluator($appraisalId, $userId, $evaluatorComment, $developmentPlan, $passTo);

            return $this->response->setJSON(message('success', true, 'Evaluasi kinerja berhasil disubmit!'));
        } catch (Exception $e) {
            return $this->response->setJSON(message('error', false, $e->getMessage()));
        }
    }

    protected function renderStageProgress(string $status, array $row = [], bool $isDraft = false): string
    {
        $cycleStage = M_Appraisal::resolveCycleStageFromRow($row);
        $label      = esc(M_Appraisal::getStageDisplayLabel($status, $cycleStage));

        if ($isDraft) {
            $label .= ' <span class="atl-draft-pill" data-draft="1" title="Draft tersimpan, belum disubmit">'
                . '<i class="fas fa-pen" aria-hidden="true"></i> Pengisian</span>';
        }

        return $label;
    }

    protected function renderStatusBadge(string $status): string
    {
        return esc(M_Appraisal::getStatusLabel($status));
    }

    protected function renderActionButton(array $row, string $roleTab, int $empId): string
    {
        $id      = $row['md_appraisal_id'];
        $empId   = $this->getCurrentEmployeeId();
        $isAdmin = $this->isAppraisalAdmin($empId);
        $userId  = (int) ($this->access->getSessionUser() ?? $this->session->get('sys_user_id') ?? 0);
        $isDuta  = (! empty($userId) && $this->isDutaForEmployeeWithoutUser($userId, (int) ($row['md_employee_id'] ?? 0)));

        return $this->template->appraisalTableButton('evaluation', $id, [
            'row'      => $row,
            'role_tab' => $roleTab,
            'emp_id'   => $empId,
            'is_admin' => $isAdmin,
            'is_duta'  => $isDuta,
        ]);
    }

    /**
     * Normalize responses payload whether submitted as JSON string or nested array
     */
    protected function normalizeResponseList($raw): array
    {
        $list = [];
        if (! empty($raw)) {
            $list = is_string($raw) ? json_decode($raw, true) : $raw;
        }
        if (! is_array($list)) {
            $list = [];
        }

        $itemsById = [];
        foreach ($list as $k => $row) {
            if (! is_array($row)) {
                continue;
            }
            $itemId = (int) ($row['md_appraisal_template_item_id'] ?? (is_numeric($k) ? $k : 0));
            if ($itemId <= 0) {
                continue;
            }
            $row['md_appraisal_template_item_id'] = $itemId;
            $itemsById[$itemId] = $row;
        }

        $normalized = [];
        foreach ($itemsById as $itemId => $row) {
            $isBooleanItem = isset($row['checked_actions']) || isset($row['boolean_value']);
            if ($isBooleanItem) {
                unset($row['score']);
                if (isset($row['checked_actions']) && is_array($row['checked_actions'])) {
                    $row['checked_actions'] = array_values(array_map('intval', array_filter($row['checked_actions'], 'is_numeric')));
                }
            } elseif (! empty($row['action_scores']) && is_array($row['action_scores'])) {
                $row['action_scores'] = array_values(array_map(function ($s) {
                    return round((float) $s, 2);
                }, $row['action_scores']));
                unset($row['score']);
            } elseif (isset($row['score']) && $row['score'] !== '') {
                $row['score'] = round((float) $row['score'], 2);
            }

            $normalized[] = $row;
        }

        return $normalized;
    }
}
