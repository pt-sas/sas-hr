<?php

namespace App\Controllers\Backend;

use App\Controllers\BaseController;
use App\Entities\AppraisalTemplate as AppraisalTemplateEntity;
use App\Models\M_AppraisalTemplate;
use App\Services\AppraisalGeneratorServices;
use App\Services\AppraisalTemplateServices;
use App\Models\M_Employee;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Exception;

class AppraisalTemplate extends BaseController
{
    protected AppraisalTemplateServices $templateService; // Fixed: removed trailing 's' to match usage
    protected M_Employee $mEmployee;                      // Fixed: declared property

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->model           = new M_AppraisalTemplate();
        $this->entity          = new AppraisalTemplateEntity();
        $this->mEmployee       = new M_Employee($this->request);
        $this->templateService = new AppraisalTemplateServices();

        $this->primaryKey      = $this->model->primaryKey;
        $this->db              = \Config\Database::connect();
        $this->menu            = 'appraisal-template';
    }

    /**
     * Render Main Page View & Load Dropdown Data
     */
    public function index()
    {

        return $this->template->render('masterdata/appraisal-template/v_appraisal_template', []);
    
    }
    /**
     * Datatable Processing with Filter Support
     */
    public function showAll()
    {
        if ($this->request->getMethod(true) === 'POST') {
            try {
                $table  = $this->model->table;
                $select = $this->model->getSelect();
                $join   = $this->model->getJoin();
                $order  = $this->model->column_order;
                $sort   = $this->model->order;
                $search = $this->model->column_search;

                // Process Filter Array from Form
                $where       = [];
                $scopeValues = [];
                $formFilter  = $this->request->getPost('form') ?? [];

                $scopeMap = [
                    'md_branch_id'    => ['md_template_branch',    'md_branch_id'],
                    'md_division_id'  => ['md_template_division',  'md_division_id'],
                    'md_levelling_id' => ['md_template_levelling', 'md_levelling_id'],
                    'md_position_id'  => ['md_template_position',  'md_position_id'],
                ];

                if (is_array($formFilter)) {
                    foreach ($formFilter as $row) {
                        $name  = $row['name']  ?? null;
                        $value = $row['value'] ?? null;

                        if ($value === '' || $value === null || $value === '0') {
                            continue;
                        }

                        if (isset($scopeMap[$name])) {
                            $val = (int) $value;
                            if ($val > 0) {
                                $scopeValues[$name][] = $val;
                            }
                        }
                        if ($name === 'status') {
                            $statusMap = [
                                $this->DOCSTATUS_Drafted   => [M_AppraisalTemplate::STATUS_DRAFT, $this->DOCSTATUS_Drafted, 'DRAFT'],
                                $this->DOCSTATUS_Completed => [M_AppraisalTemplate::STATUS_PUBLISHED, $this->DOCSTATUS_Completed, 'PUBLISHED'],
                                $this->DOCSTATUS_Voided    => [M_AppraisalTemplate::STATUS_ARCHIVED, $this->DOCSTATUS_Voided, 'ARCHIVED'],
                            ];
                            if (isset($statusMap[$value])) {
                                $where['md_appraisal_template.status'] = $statusMap[$value];
                            } else {
                                $where['md_appraisal_template.status'] = $value;
                            }
                        }
                    }
                }

                foreach ($scopeValues as $name => $vals) {
                    $ids = array_values(array_unique($vals));
                    if (! empty($ids)) {
                        [$scopeTable, $fk] = $scopeMap[$name];
                        $inList            = implode(',', $ids);
                        $where[]           = "EXISTS (SELECT 1 FROM {$scopeTable} f WHERE f.md_appraisal_template_id = md_appraisal_template.md_appraisal_template_id AND f.{$fk} IN ({$inList}) AND f.isactive = 'Y')";
                    }
                }

                $data   = [];
                $start  = (int) ($this->request->getPost('start') ?? 0);
                $length = (int) ($this->request->getPost('length') ?? 10);
                $number = $start;

                $builder = $this->db->table($table)->select($select);
                foreach ($join as $j) {
                    $builder->join($j['tableJoin'], $j['columnJoin'], $j['typeJoin']);
                }

                foreach ($where as $key => $val) {
                    if (is_numeric($key)) {
                        $builder->where($val, null, false);
                    } elseif (is_array($val)) {
                        $builder->whereIn($key, $val);
                    } else {
                        $builder->where($key, $val);
                    }
                }

                $recordsTotal = (clone $builder)->countAllResults(false);

                $searchValue = $this->request->getPost('search')['value'] ?? null;
                M_AppraisalTemplate::applyDatatableSearch($builder, $this->db, $table, $searchValue);

                $recordsFiltered = (clone $builder)->countAllResults(false);

                $postOrder = $this->request->getPost('order');
                if (! empty($postOrder) && isset($order[$postOrder[0]['column']]) && $order[$postOrder[0]['column']] !== null) {
                    $dir = strtolower((string) ($postOrder[0]['dir'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';
                    $builder->orderBy($order[$postOrder[0]['column']], $dir);
                } else {
                    foreach ($sort as $col => $dir) {
                        $builder->orderBy($col, $dir);
                    }
                }

                if ($length > 0) {
                    $builder->limit($length, $start);
                }

                $list = $builder->get()->getResult();

                foreach ($list as $value) {
                    $row = [];

                    // Fixed: md_appraisal_template_id instead of appraisal_template_id
                    $ID           = is_object($value) ? ($value->md_appraisal_template_id ?? null) : ($value['md_appraisal_template_id'] ?? null);
                    $branchName   = is_object($value) ? ($value->branch_name ?? 'Semua Cabang') : ($value['branch_name'] ?? 'Semua Cabang');
                    $divisionName = is_object($value) ? ($value->division_name ?? 'Semua Divisi') : ($value['division_name'] ?? 'Semua Divisi');
                    $levelName    = is_object($value) ? ($value->level_name ?? 'Semua Level') : ($value['level_name'] ?? 'Semua Level');
                    $positionName = is_object($value) ? ($value->position_name ?? 'Semua Jabatan') : ($value['position_name'] ?? 'Semua Jabatan');
                    $templateCode = is_object($value) ? ($value->template_code ?? '-') : ($value['template_code'] ?? '-');
                    $version      = is_object($value) ? ($value->version ?? '1') : ($value['version'] ?? '1');
                    $status       = is_object($value) ? ($value->status ?? M_AppraisalTemplate::STATUS_DRAFT) : ($value['status'] ?? M_AppraisalTemplate::STATUS_DRAFT);

                    $number++;

                    // Contextual Action & Usage Check
                    $usageCount   = (int) (is_object($value) ? ($value->appraisal_usage_count ?? 0) : ($value['appraisal_usage_count'] ?? 0));
                    $latestPubVer = (int) (is_object($value) ? ($value->latest_published_version ?? 0) : ($value['latest_published_version'] ?? 0));
                    $inUse        = ($usageCount > 0);

                    $isDraft     = ($status === M_AppraisalTemplate::STATUS_DRAFT);
                    $isPublished = ($status === M_AppraisalTemplate::STATUS_PUBLISHED);
                    $isArchived  = ($status === M_AppraisalTemplate::STATUS_ARCHIVED);

                    // Pure single-line Status badge (matching filter & AppraisalCycle style)
                    if ($isDraft) {
                        $statusCol = '<center><span class="badge badge-warning px-2 py-1">DRAFT</span></center>';
                    } elseif ($isPublished) {
                        $statusCol = '<center><span class="badge badge-success px-2 py-1">PUBLISHED</span></center>';
                    } elseif ($isArchived) {
                        $statusCol = '<center><span class="badge badge-secondary px-2 py-1">ARCHIVED</span></center>';
                    } else {
                        $statusCol = '<center><span class="badge badge-light px-2 py-1">' . esc(mb_strtoupper((string) $status, 'UTF-8')) . '</span></center>';
                    }

                    // Version column with lock indicator when referenced by appraisals
                    $versionCol = 'v' . esc($version);
                    if ($inUse) {
                        $versionCol .= ' <i class="fas fa-lock text-muted ml-1" data-toggle="tooltip" title="Terkunci (' . $usageCount . ' Penilaian)"></i>';
                    }

                    $row[] = $ID;
                    $row[] = $number;
                    $row[] = mb_strtoupper((string) $branchName, 'UTF-8');
                    $row[] = mb_strtoupper((string) $divisionName, 'UTF-8');
                    $row[] = mb_strtoupper((string) $levelName, 'UTF-8');
                    $row[] = mb_strtoupper((string) $positionName, 'UTF-8');
                    $row[] = $templateCode;
                    $row[] = $versionCol;
                    $row[] = $statusCol;

                    // Contextual Action Buttons based on Template Status & Usage
                    $row[] = $this->template->appraisalTableButton('template', $ID, [
                        'status'      => $status,
                        'usage_count' => $usageCount,
                    ]);

                    $data[] = $row;
                }

                $result = [
                    'draw'            => (int) ($this->request->getPost('draw') ?? 1),
                    'recordsTotal'    => $recordsTotal,
                    'recordsFiltered' => $recordsFiltered,
                    'data'            => $data,
                ];

                return $this->response->setJSON($result);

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
     * Create / Update Appraisal Template via direct JSON payload
     */
    public function create()
    {
        if ($this->request->getMethod(true) === 'POST') {
            try {
                // 1. Accept direct application/json body (with fallback to legacy form payload)
                $payload = $this->request->getJSON(true);
                if (!is_array($payload)) {
                    $post    = (array) $this->request->getVar();
                    $payload = json_decode((string) ($post['payload'] ?? ''), true);
                }
                if (!is_array($payload)) {
                    return $this->response->setJSON([
                        'status'  => false,
                        'message' => 'Payload template tidak valid.',
                    ]);
                }

                $rawId = $payload['id'] ?? $payload['md_appraisal_template_id'] ?? null;
                $id    = !empty($rawId) && (int) $rawId > 0 ? (int) $rawId : null;

                // 2. Immutability Check (Draft / Unused-Published & Zero-Usage Immunity)
                if (!empty($id)) {
                    $existing = $this->model->find($id);
                    if ($existing && ((! $existing->isDraft() && ! $existing->isPublished()) || $this->templateService->isTemplateInUse((int) $id))) {
                        return $this->response->setJSON([
                            'status'  => false,
                            'message' => 'Template yang sudah dipublish, diarsipkan, atau digunakan oleh data penilaian tidak dapat diubah secara langsung. Silakan buat Versi Baru.',
                        ]);
                    }
                }

                // 3. Centralized validation via Config\Validation ($appraisal_template)
                $validationData = [
                    'template_code' => $payload['template_code'] ?? null,
                    'title'         => $payload['title'] ?? null,
                    'description'   => $payload['description'] ?? null,
                ];

                $this->validation->reset();
                if (!$this->validation->run($validationData, 'appraisal_template')) {
                    $errors = $this->validation->getErrors();
                    return $this->response->setJSON([
                        'status'  => false,
                        'message' => reset($errors) ?: 'Validasi template gagal.',
                        'errors'  => $errors,
                    ]);
                }

                // 4. Persist template, scoping, and normalized schema_json via Service layer
                $userId     = (int) $this->access->getSessionUser();
                $templateId = $this->templateService->saveTemplate($payload, $userId, $id);

                return $this->response->setJSON([
                    'status'  => true,
                    'message' => notification(!empty($id) ? 'updated' : 'insert'),
                    'data'    => ['id' => $templateId],
                ]);
            } catch (\Exception $e) {
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Fetch Record Details as direct JSON (header + scoping + raw schema_json)
     */
    public function show($id = null)
    {
        if ($this->request->isAJAX()) {
            try {
                $record = $this->model->find($id);

                if (!empty($record)) {
                    // Scoping from the 4 mapping tables (id + text for Select2)
                    $scoping = [];
                    foreach (AppraisalTemplateServices::SCOPE_TABLES as $key => $cfg) {
                        $fk = $cfg['fk'];
                        $scoping[$key] = $this->db->table("{$cfg['table']} x")
                            ->select("m.{$fk} AS id, m.name AS text")
                            ->join("{$cfg['master']} m", "m.{$fk} = x.{$fk}")
                            ->where('x.md_appraisal_template_id', $id)
                            ->where('x.isactive', 'Y')
                            ->get()->getResultArray();
                    }

                    // Raw DB schema_json directly (no expand/re-nest round-trip)
                    $schema = is_string($record->schema_json ?? null)
                        ? (json_decode($record->schema_json, true) ?: [])
                        : ((array) ($record->schema_json ?? []));

                    return $this->response->setJSON([
                        'status' => true,
                        'data'   => [
                            'id'            => (int) $record->md_appraisal_template_id,
                            'template_code' => (string) ($record->template_code ?? ''),
                            'title'         => (string) ($record->title ?? ''),
                            'description'   => (string) ($record->description ?? ''),
                            'version'       => (int) ($record->version ?? 1),
                            'status'        => (string) ($record->status ?? M_AppraisalTemplate::STATUS_DRAFT),
                            'isactive'      => (string) ($record->isactive ?? 'Y'),
                            'target_group'  => (string) ($record->target_group ?? 'PERMANENT'),
                            'in_use'        => $this->templateService->isTemplateInUse((int) $record->md_appraisal_template_id),
                            'scoping'       => $scoping,
                            'schema'        => [
                                'sections' => is_array($schema['sections'] ?? null) ? $schema['sections'] : [],
                            ],
                        ],
                    ]);
                }

                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Template Appraisal tidak ditemukan.',
                ]);
            } catch (\Exception $e) {
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Publish Template (DRAFT -> PUBLISHED)
     */
    public function publish($id = null)
    {
        if ($this->request->isAJAX()) {
            try {
                $userId = $this->access->getSessionUser();
                $this->templateService->publishTemplate((int) $id, $userId);

                $response = message('success', true, 'Template appraisal berhasil dipublish dan dikunci.');
            } catch (Exception $e) {
                $response = message('error', false, $e->getMessage());
            }

            return $this->response->setJSON($response);
        }
    }

    /**
     * Clone Published Template into New Version Draft (DRAFT)
     */
    public function cloneVersion($id = null)
    {
        if ($this->request->isAJAX()) {
            try {
                $userId      = $this->access->getSessionUser();
                $newTemplate = $this->templateService->createNewVersion((int) $id, $userId);

                $response = [
                    'status'  => true,
                    'message' => "Versi baru template ({$newTemplate->version}) berhasil dibuat sebagai DRAFT.",
                    'data'    => $newTemplate,
                ];
            } catch (Exception $e) {
                $response = message('error', false, $e->getMessage());
            }

            return $this->response->setJSON($response);
        }
    }

    /**
     * Unpublish Template (PUBLISHED -> DRAFT)
     * Allowed only if 0 employee appraisals have snapshotted it.
     */
    public function unpublish($id = null)
    {
        if ($this->request->isAJAX()) {
            try {
                $templateId = (int) ($id ?? $this->request->getVar('id') ?? 0);
                if ($templateId <= 0) {
                    return $this->response->setJSON(message('error', false, 'ID template tidak valid.'));
                }

                $userId = (int) ($this->access->getSessionUser() ?? 0);
                $this->templateService->unpublishTemplate($templateId, $userId);

                $response = message('success', true, 'Publish template berhasil dibatalkan. Template dikembalikan ke status DRAFT.');
            } catch (Exception $e) {
                $response = message('error', false, $e->getMessage());
            }

            return $this->response->setJSON($response);
        }
    }

    /**
     * Delete Header & Lines with M_ChangeLog Integration & Safe Cleanup
     */
    public function destroy($id = null)
    {
        if ($this->request->isAJAX()) {
            try {
                $templateId = (int) ($id ?? $this->request->getVar('id') ?? 0);
                if ($templateId <= 0) {
                    return $this->response->setJSON(message('error', false, 'ID template tidak valid.'));
                }

                $this->templateService->deleteTemplate($templateId);
                $response = message('success', true, 'Template appraisal berhasil dihapus.');
            } catch (Exception $e) {
                $response = message('error', false, $e->getMessage());
            }

            return $this->response->setJSON($response);
        }
    }

    /**
     * Archive Template (PUBLISHED -> ARCHIVED) / Deactivate
     */
    public function archive($id = null)
    {
        if ($this->request->isAJAX()) {
            try {
                $templateId = (int) ($id ?? $this->request->getVar('id') ?? 0);
                if ($templateId <= 0) {
                    return $this->response->setJSON(message('error', false, 'ID template tidak valid.'));
                }
                $userId = (int) ($this->access->getSessionUser() ?? 0);
                $this->templateService->archiveTemplate($templateId, $userId);

                $response = message('success', true, 'Template appraisal berhasil dinonaktifkan (diarsipkan).');
            } catch (\Exception $e) {
                $response = message('error', false, $e->getMessage());
            }

            return $this->response->setJSON($response);
        }
    }

    /**
     * Activate / Reactivate Template (ARCHIVED -> PUBLISHED)
     */
    public function activate($id = null)
    {
        if ($this->request->isAJAX()) {
            try {
                $templateId = (int) ($id ?? $this->request->getVar('id') ?? 0);
                if ($templateId <= 0) {
                    return $this->response->setJSON(message('error', false, 'ID template tidak valid.'));
                }
                $userId = (int) ($this->access->getSessionUser() ?? 0);
                $this->templateService->activateTemplate($templateId, $userId);

                $response = message('success', true, 'Template appraisal berhasil diaktifkan kembali.');
            } catch (\Exception $e) {
                $response = message('error', false, $e->getMessage());
            }

            return $this->response->setJSON($response);
        }
    }

    /**
     * Preview participants matching target scoping (branch_ids, division_ids, levelling_ids)
     */
    public function previewParticipants()
    {
        try {
            $post = (array) $this->request->getVar();
            if (empty($post)) {
                $post = $_POST;
            }
            if (empty($post['payload']) && !empty($_POST['payload'])) {
                $post['payload'] = $_POST['payload'];
            }
            if (!empty($post['payload'])) {
                $decoded = is_string($post['payload']) ? json_decode($post['payload'], true) : $post['payload'];
                if (is_array($decoded)) {
                    $post = array_merge($post, $decoded);
                }
            }

            $scoping = is_array($post['scoping'] ?? null) ? $post['scoping'] : $post;

            $branchIds    = $this->normalizeIdArray($scoping['branch_ids'] ?? $scoping['md_branch_id'] ?? []);
            $divisionIds  = $this->normalizeIdArray($scoping['division_ids'] ?? $scoping['md_division_id'] ?? []);
            $levellingIds = $this->normalizeIdArray($scoping['levelling_ids'] ?? $scoping['md_levelling_id'] ?? $scoping['leveling_ids'] ?? []);
            $positionIds  = $this->normalizeIdArray($scoping['position_ids'] ?? $scoping['md_position_id'] ?? []);

            // If template_id provided and no scoping params, load from the 4 mapping tables
            $templateId = (int) ($post['md_appraisal_template_id'] ?? $post['id'] ?? 0);
            if ($templateId > 0 && empty($branchIds) && empty($divisionIds) && empty($levellingIds) && empty($positionIds)) {
                $loadedScopes = [];
                foreach (AppraisalTemplateServices::SCOPE_TABLES as $key => $cfg) {
                    $rows = $this->db->table($cfg['table'])
                        ->select($cfg['fk'])
                        ->where('md_appraisal_template_id', $templateId)
                        ->where('isactive', 'Y')
                        ->get()->getResultArray();
                    $loadedScopes[$key] = array_column($rows, $cfg['fk']);
                }
                $branchIds    = $this->normalizeIdArray($loadedScopes['branch_ids'] ?? []);
                $divisionIds  = $this->normalizeIdArray($loadedScopes['division_ids'] ?? []);
                $levellingIds = $this->normalizeIdArray($loadedScopes['levelling_ids'] ?? []);
                $positionIds  = $this->normalizeIdArray($loadedScopes['position_ids'] ?? []);
            }

            $minTenureMonths = 6;
            $today           = date('Y-m-d');
            $cutoffDate      = date('Y-m-d', strtotime("-{$minTenureMonths} months"));

            $builder = $this->db->table('md_employee e')
                ->select(
                    'e.md_employee_id, e.nik, e.fullname, e.md_levelling_id, e.superior_id, '
                    . "GROUP_CONCAT(DISTINCT b.name ORDER BY b.name SEPARATOR ', ') AS branch_name, "
                    . "GROUP_CONCAT(DISTINCT d.name ORDER BY d.name SEPARATOR ', ') AS division_name, "
                    . 'l.name AS level_name, p.name AS position_name'
                )
                ->join('md_employee_branch eb', "eb.md_employee_id = e.md_employee_id AND eb.isactive = 'Y'", 'left')
                ->join('md_branch b', 'b.md_branch_id = eb.md_branch_id', 'left')
                ->join('md_employee_division ed', "ed.md_employee_id = e.md_employee_id AND ed.isactive = 'Y'", 'left')
                ->join('md_division d', 'd.md_division_id = ed.md_division_id', 'left')
                ->join('md_levelling l', 'l.md_levelling_id = e.md_levelling_id', 'left')
                ->join('md_position p', 'p.md_position_id = e.md_position_id', 'left')
                ->join('md_status s', 's.md_status_id = e.md_status_id', 'left')
                ->where('e.isactive', 'Y')
                ->whereIn('UPPER(s.name)', ['PERMANENT', 'KONTRAK'])
                ->where('(l.name IS NULL OR UPPER(l.name) != "DIREKSI")')
                ->where('(e.resigndate IS NULL OR e.resigndate > CURDATE() OR CAST(e.resigndate AS CHAR) = "0000-00-00")')
                ->where('e.registerdate IS NOT NULL')
                ->where("CAST(e.registerdate AS CHAR) != '0000-00-00'")
                ->where('e.registerdate <=', $cutoffDate);

            if (!empty($branchIds)) {
                $builder->whereIn('eb.md_branch_id', $branchIds);
            }
            if (!empty($divisionIds)) {
                $builder->whereIn('ed.md_division_id', $divisionIds);
            }
            if (!empty($levellingIds)) {
                $builder->whereIn('e.md_levelling_id', $levellingIds);
            } else {
                // Global template defaults to PERMANENT target_group — exclude OPERATOR levelling to match resolver
                $opRows = $this->db->table('md_levelling')
                    ->select('md_levelling_id')
                    ->where('UPPER(name)', 'OPERATOR')
                    ->where('isactive', 'Y')
                    ->get()
                    ->getResultArray();
                $opIds = array_values(array_filter(array_map('intval', array_column($opRows, 'md_levelling_id'))));
                $opIds = ! empty($opIds) ? $opIds : [100006];
                $opList = implode(',', $opIds);
                $builder->where("(e.md_levelling_id IS NULL OR e.md_levelling_id NOT IN ({$opList}))");
            }
            if (!empty($positionIds)) {
                $builder->whereIn('e.md_position_id', $positionIds);
            }

            $list = $builder
                ->groupBy('e.md_employee_id, e.nik, e.fullname, e.md_levelling_id, e.superior_id, l.name, p.name')
                ->orderBy('e.fullname', 'ASC')
                ->get()
                ->getResultArray();

            // Reuse shared in-memory hierarchy lookup from AppraisalGeneratorServices
            [$empMap, $managerLevelId] = AppraisalGeneratorServices::buildHierarchyLookup($this->db);

            $data = [];
            $no   = 1;
            foreach ($list as $row) {
                $hier      = AppraisalGeneratorServices::resolveHierarchyFromMap((int) $row['md_employee_id'], $empMap, $managerLevelId, (int) ($row['superior_id'] ?? 0), $today);
                $evalId    = (int) ($hier['manager_id'] ?? 0);
                $revId     = (int) ($hier['reviewer_id'] ?? 0);
                $evalName  = ($evalId > 0 && isset($empMap[$evalId])) ? (string) ($empMap[$evalId]['fullname'] ?? '') : '';
                $revName   = ($revId > 0 && isset($empMap[$revId])) ? (string) ($empMap[$revId]['fullname'] ?? '') : '';

                $data[] = [
                    'no'             => $no++,
                    'nik'            => $row['nik'] ?? '-',
                    'employee_name'  => !empty($row['fullname']) ? mb_strtoupper($row['fullname'], 'UTF-8') : '-',
                    'branch_name'    => mb_strtoupper((string) ($row['branch_name'] ?? 'Pusat / Semua Cabang'), 'UTF-8'),
                    'division_name'  => mb_strtoupper((string) ($row['division_name'] ?? 'Semua Divisi'), 'UTF-8'),
                    'position_name'  => mb_strtoupper((string) ($row['position_name'] ?? '-'), 'UTF-8'),
                    'level_name'     => mb_strtoupper((string) ($row['level_name'] ?? '-'), 'UTF-8'),
                    'evaluator_name' => $evalName !== '' ? mb_strtoupper($evalName, 'UTF-8') : '(Belum ditentukan)',
                    'reviewer_name'  => $revName !== '' ? mb_strtoupper($revName, 'UTF-8') : '-',
                ];
            }

            return $this->response->setJSON([
                'status'  => true,
                'total'   => count($data),
                'data'    => $data,
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'status'  => false,
                'total'   => 0,
                'data'    => [],
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Preview questionnaire form evaluation sheet (live builder payload or saved template)
     * Reuses form_appraisal mode VIEW components
     */
    public function previewForm($id = null)
    {
        try {
            $templateId = (int) ($id ?? $this->request->getVar('id') ?? ($_POST['id'] ?? 0));
            $post       = (array) $this->request->getVar();
            if (empty($post)) {
                $post = $_POST;
            }
            if (empty($post['payload']) && !empty($_POST['payload'])) {
                $post['payload'] = $_POST['payload'];
            }

            $templateTitle = 'Preview Evaluasi Kinerja';
            $templateCode  = '-';
            $version       = 1;
            $targetGroup   = 'PERMANENT';
            $sections      = [];
            $items         = [];

            // Contextual preview info for simulated employee
            $sampleBranch   = 'Semua Cabang (Global)';
            $sampleDivision = 'Semua Divisi';
            $samplePosition = 'Semua Level / Posisi';

            if (!empty($post['payload'])) {
                // Live form builder preview via canonical compact -> expand contract
                $payload = is_string($post['payload']) ? json_decode($post['payload'], true) : $post['payload'];
                if (is_array($payload)) {
                    $templateTitle = !empty($payload['title']) ? $payload['title'] : $templateTitle;
                    $templateCode  = !empty($payload['template_code']) ? $payload['template_code'] : $templateCode;
                    $version       = (int) ($payload['version'] ?? 1);
                    $targetGroup   = strtoupper((string) ($payload['target_group'] ?? 'PERMANENT'));

                    $rawSections = (array) ($payload['schema']['sections'] ?? $payload['sections'] ?? []);
                    if (empty($payload['target_group'])) {
                        foreach ($rawSections as $rawSec) {
                            $st = strtoupper((string) ($rawSec['type'] ?? $rawSec['section_type'] ?? ''));
                            if ($st === 'WEIGHTED_CHECKLIST' || $st === 'SINGLE_CHECKLIST') {
                                $targetGroup = 'OPERATOR';
                                break;
                            }
                        }
                    }

                    $schema   = AppraisalTemplateServices::normalizeSchema(['sections' => $rawSections], $targetGroup);
                    $sections = $schema['sections'];
                }
            } elseif ($templateId > 0) {
                // Existing saved template preview
                $tpl = $this->model->find($templateId);
                if ($tpl) {
                    $templateTitle = $tpl->title;
                    $templateCode  = $tpl->template_code;
                    $version       = (int) $tpl->version;
                    $targetGroup   = strtoupper((string) ($tpl->target_group ?? 'PERMANENT'));
                }

                $schema = is_string($tpl->schema_json ?? null)
                    ? (json_decode($tpl->schema_json, true) ?: [])
                    : ((array) ($tpl->schema_json ?? []));

                if (!empty($schema['sections'])) {
                    $sections = array_values((array) $schema['sections']);
                }
            }

            // Compact schema format consumed directly by form_appraisal components
            $templateSnapshot = [
                'template' => [
                    'title'         => $templateTitle,
                    'template_code' => $templateCode,
                    'version'       => $version,
                    'target_group'  => $targetGroup,
                ],
                'sections' => $sections,
            ];

            // Pre-seed simulated responses so preview immediately renders a live colored predicate (Baik)
            $simulatedResponses = [];
            $isOperatorPreview  = ($targetGroup === 'OPERATOR');
            foreach ($sections as $sec) {
                $secType = strtoupper((string) ($sec['type'] ?? 'SCORE'));
                foreach ((array) ($sec['items'] ?? []) as $idx => $it) {
                    $itemId = (int) ($it['id'] ?? ($idx + 1));
                    if ($itemId <= 0) {
                        continue;
                    }
                    if ($isOperatorPreview && $secType === 'WEIGHTED_CHECKLIST') {
                        $payloadJson = json_encode(['score' => 2]);
                        $simulatedResponses[$itemId] = (object) [
                            'score'              => 2,
                            'evaluator_response' => $payloadJson,
                            'reviewer_response'  => null,
                            'hr_response'        => null,
                        ];
                    } elseif (! $isOperatorPreview && $secType === 'SCORE') {
                        $payloadJson = json_encode(['score' => 3.00]);
                        $simulatedResponses[$itemId] = (object) [
                            'score'              => 3.00,
                            'evaluator_response' => $payloadJson,
                            'reviewer_response'  => null,
                            'hr_response'        => null,
                        ];
                    }
                }
            }

            // Simulated appraisal payload for VIEW mode
            $viewData = [
                'appraisal_id'         => 0,
                'is_preview'           => true,
                'user_mode'            => 'VIEW',
                'has_reviewer'         => true,
                'template_snapshot'    => $templateSnapshot,
                'responses_by_item_id' => $simulatedResponses,
                'appraisal'            => (object) [
                    'md_appraisal_id'   => 0,
                    'final_score'       => $isOperatorPreview ? 10.00 : 3.00,
                    'status'            => 'PREVIEW',
                    'evaluator_comment' => '',
                    'development_plan'  => '',
                    'pass_to'           => '',
                    'reviewer_comment'  => '',
                ],
                'employee'             => [
                    'nik'           => '123456',
                    'name'          => 'Karyawan Simulasi',
                    'division_name' => $sampleDivision,
                    'position_name' => $samplePosition,
                    'branch_name'   => $sampleBranch,
                ],
                'cycle'                => (object) [
                    'title'      => 'Pratinjau Siklus Penilaian',
                    'start_date' => date('Y-m-d'),
                    'end_date'   => date('Y-m-d', strtotime('+30 days')),
                ],
                'evaluator'            => [
                    'name' => 'Penilai',
                ],
                'reviewer'             => [
                    'name' => 'Peninjau',
                ],
            ];

            // If requested directly via browser (non-AJAX)
            if (! $this->request->isAJAX() && $this->request->getMethod(true) === 'GET' && empty($_POST['payload'])) {
                return $this->template->render('masterdata/appraisal-filling/form_appraisal_filling', $viewData);
            }

            $html = view('masterdata/appraisal-filling/form_appraisal_filling_inner', $viewData);

            return $this->response->setJSON([
                'status'      => true,
                'title'       => $templateTitle . ' (' . $templateCode . ' v' . $version . ')',
                'html'        => $html,
                'template'    => [
                    'title'         => $templateTitle,
                    'template_code' => $templateCode,
                    'version'       => $version,
                ],
                'sections'    => $sections,
                'total_items' => count($items),
            ]);
        } catch (\Throwable $e) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Helper to normalize ID array
     *
     * @param mixed $raw
     * @return int[]
     */
    private function normalizeIdArray($raw): array
    {
        if (is_string($raw)) {
            $raw = array_filter(array_map('trim', explode(',', $raw)), static fn($v) => $v !== '');
        }
        if (!is_array($raw)) {
            return [];
        }

        $ids = [];
        foreach ($raw as $item) {
            $val = is_array($item) ? (int) ($item['id'] ?? 0) : (int) $item;
            if ($val > 0) {
                $ids[$val] = $val;
            }
        }

        return array_values($ids);
    }

    public function getOptionsByParent()
    {
        $levellingIds = $this->request->getVar('md_levelling_id');
        $positionIds  = $this->request->getVar('md_position_id');
        $divisionIds  = $this->request->getVar('md_division_id');
        $branchIds    = $this->request->getVar('md_branch_id');
        $search       = $this->request->getVar('search') ?? $this->request->getVar('term');
        $type         = $this->request->getVar('type');

        // Pastikan input berupa array bersih jika multi-select
        $levellingIds = !empty($levellingIds) && $levellingIds !== '0' ? (array) $levellingIds : [];
        $positionIds  = !empty($positionIds) && $positionIds !== '0'   ? (array) $positionIds  : [];
        $divisionIds  = !empty($divisionIds) && $divisionIds !== '0'   ? (array) $divisionIds  : [];
        $branchIds    = !empty($branchIds) && $branchIds !== '0'       ? (array) $branchIds    : [];

        $mEmployee = new \App\Models\M_Employee($this->request);
        $data      = [];

        switch ($type) {
            case 'levelling':
                $builder = $this->db->table('md_levelling')
                    ->select('md_levelling_id as id, name as text')
                    ->where('isactive', 'Y');
                if (!empty(trim($search))) {
                    $builder->like('name', trim($search));
                }
                $data = $builder->orderBy('name', 'ASC')->get()->getResultArray();
                break;

            case 'position':
                // Ambil jabatan aktif yang difilter oleh level jika ada
                $builder = $this->db->table('md_position')
                    ->select('md_position_id as id, name as text')
                    ->where('isactive', 'Y');
                if (!empty($levellingIds)) {
                    $builder->whereIn('md_levelling_id', $levellingIds);
                }
                if (!empty(trim($search)) && $search !== 'undefined' && $search !== 'null') {
                    $builder->like('name', trim($search));
                }
                $data = $builder->orderBy('name', 'ASC')->get()->getResultArray();
                break;

            case 'division':
                // Position -> Division
                $data = $mEmployee->getDivisionsByPosition($positionIds, $search);
                break;

            case 'branch':
                // (Position + Division) -> Branch
                $data = $mEmployee->getBranchesByPositionAndDivision($positionIds, $divisionIds, $search);
                break;

            case 'employee':
                // Format hasil karyawan menjadi id & text untuk Select2
                $rawEmployees = $mEmployee->getFilteredEmployees($branchIds, $divisionIds, $positionIds, $search);
                foreach ($rawEmployees as $emp) {
                    $data[] = [
                        'id'   => $emp['md_employee_id'],
                        'text' => $emp['value'] . ' - ' . $emp['fullname'],
                    ];
                }
                break;

            default:
                $data = [];
                break;
        }

        return $this->response->setJSON([
            'status' => 'success',
            'data'   => $data,
        ]);
    }
    /**
     * AJAX Endpoint: Auto-resolve Penilai (Manager) & Reviewer (GM)
     * Route: GET /template-penilaian/getHierarchyInfo
     */
    public function getHierarchyInfo()
    {
        $positionId = $this->request->getVar('md_position_id');
        $divisionId = $this->request->getVar('md_division_id');
        $branchId   = $this->request->getVar('md_branch_id');
        $employeeId = $this->request->getVar('md_employee_id');

        $hierarchy = ['manager_id' => 0, 'reviewer_id' => 0];

        if (!empty($employeeId) && $employeeId !== '0') {
            $hierarchy = $this->mEmployee->getAppraisalHierarchy($employeeId);
        } else if (!empty($positionId) && $positionId !== '0') {
            $hierarchy = $this->mEmployee->getHierarchyByPosition($positionId, $divisionId, $branchId);
        }

        $manager  = !empty($hierarchy['manager_id']) ? $this->mEmployee->find($hierarchy['manager_id']) : null;
        $reviewer = !empty($hierarchy['reviewer_id']) ? $this->mEmployee->find($hierarchy['reviewer_id']) : null;

        return $this->response->setJSON([
            'status'   => 'success',
            'penilai'  => [
                'id'   => $hierarchy['manager_id'] ?? 0,
                'text' => $manager ? ($manager->fullname ?? $manager->value) : 'Pilih Penilai'
            ],
            'reviewer' => [
                'id'   => $hierarchy['reviewer_id'] ?? 0,
                'text' => $reviewer ? ($reviewer->fullname ?? $reviewer->value) : 'Pilih Reviewer'
            ]
        ]);
    }
}