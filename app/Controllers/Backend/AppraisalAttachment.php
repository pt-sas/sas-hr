<?php

namespace App\Controllers\Backend;

use App\Controllers\BaseController;
use App\Models\M_SysFile;
use App\Models\M_Appraisal;
use App\Entities\SysFile;
use App\Services\AppraisalCycleServices;
use App\Services\FileStorageServices;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class AppraisalAttachment extends BaseController{
    public const MAX_FILE_SIZE = 2 * 1024 * 1024;
    public const MAX_FILES = 5;
    public const ALLOWED_EXT = ['pdf', 'jpg', 'jpeg', 'png', 'xlsx', 'xls', 'doc', 'docx'];

    protected M_Appraisal $appraisalModel;
    protected AppraisalCycleServices $cycleService;
    protected FileStorageServices $fileStorage;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->appraisalModel = new M_Appraisal();
        $this->cycleService = new AppraisalCycleServices();
        $this->fileStorage = new FileStorageServices();
        $this->db = \Config\Database::connect(); 
    }

    protected function getCurrentActor(): array{
        $userId = (int) ($this->session->get('sys_user_id') ?? $this->access->getSessionUser() ?? 0);
        $empId = (int) ($this->session->get('md_employee_id') ?? 0);

        if($empId <= 0 && $userId > 0){
            $row = $this->db->table('sys_user')
                ->select('md_employee_id')
                ->where('sys_user_id', $userId)
                ->get()
                ->getRowArray();
            $empId = (int) ($row['md_employee_id'] ?? 0);
        }

        $isAdmin = $userId > 0 && (bool) $this->access->getUserRoleName($userId, 'W_Emp_Admin');
        $isAllData = $userId > 0 && (bool) $this->access->getUserRoleName($userId, 'W_Emp_All_Data');

        return compact('userId', 'empId', 'isAdmin', 'isAllData');
    }

    protected function canView($appraisal, array $actor): bool{
        if($actor['isAdmin'] || $actor['isAllData']){
            return true;
        }
        $empId = $actor['empId'];
        if($empId <= 0){
            return false;
        }

        return $empId === (int) $appraisal->snapshot_evaluator_id || $empId === (int) $appraisal->snapshot_reviewer_id;
    }

    protected function canEdit($appraisal, array $actor): bool{
        if($appraisal->status !== M_Appraisal::STATUS_PENILAIAN){
            return false;
        }

        if($actor['isAdmin']){
            return true;
        }

        return $actor['empId'] > 0 && $actor['empId'] === (int) $appraisal->snapshot_evaluator_id;
    }

    protected function formatItem(SysFile $file): array{    
        return [
            'id' => $file->file_uuid,
            'name' => $file->original_name,
            'size' => $file->file_size,
            'mime' => $file->mime_type,
            'url' => site_url("sas/penilaian/attachments/preview/{$file->file_uuid}"),
            'created_at' => (string) $file->created_at,
        ];
    }

    public function list($appraisalId = null){
        $appraisal = $this->appraisalModel->find((int) $appraisalId);
        if (! $appraisal || $appraisal->isactive !== 'Y'){
            return $this->response->setStatusCode(404)
                -> setJSON(message('error', false, 'Form penilaian tidak ditemukan.'));
        }

        $actor = $this->getCurrentActor();
        if(! $this->canView($appraisal, $actor)){
            return $this->response->setStatusCode(403)
                ->setJSON(message('error', false, 'Anda tidak memiliki akses ke lampiran ini'));
        }

        $rows = $this->fileStorage->list(SysFile::ENTITY_APPRAISAL, (int) $appraisalId, 'ATTACHMENT');
        $items = array_map([$this, 'formatItem'], $rows);

        return $this->response->setJSON(message('success', true, 'OK', $items));
    }

    public function upload($appraisalId = null){
        $appraisal = $this->appraisalModel->find((int) $appraisalId);
        if(! $appraisal || $appraisal->isactive !== 'Y'){
            return $this->response->setStatusCode(404)
                ->setJSON(message('error', false, 'Form penilaian tidak ditemukan'));
        }

        $actor = $this->getCurrentActor();
        if(! $this->canEdit($appraisal, $actor)){
            return $this->response->setStatusCode(403)
                ->setJSON(message('error', false, 'Hanya Penilai pada tahap Penilaian yang dapat mengunggah lampiran.'));
        }

        try{
            $this->cycleService->assertCycleModifiable((int) $appraisal->md_appraisal_cycle_id);
        } catch (\Throwable $e){
            return $this->response->setStatusCode(400)
                ->setJSON(message('error', false, $e->getMessage()));
        }

        $uploaded = $this->request->getFiles();
        $files = [];
        if(! empty($uploaded['files'])){
            $files = is_array($uploaded['files']) ? $uploaded['files'] : [$uploaded['files']];
        } else if (!empty($uploaded['file'])){
            $files = is_array($uploaded['file'])? $uploaded['file'] : [$uploaded['file']];
        }

        if(empty($files)){
            return $this->response->setStatusCode(400)
                ->setJSON(message('error', false, 'Tidak ada file yang terpilih'));
        }

        $existingCount = $this->fileStorage->count(SysFile::ENTITY_APPRAISAL, (int) $appraisalId, 'ATTACHMENT');
        if($existingCount + count($files) > self::MAX_FILES){
            return $this->response->setStatusCode(400)
                ->setJSON(message('error', false, 'Maksimal ' . self::MAX_FILES . ' lampiran per penilaian'));
        }

        $saved = [];
        try{
            foreach($files as $idx => $file){
                $sysFile = $this->fileStorage->upload($file, SysFile::ENTITY_APPRAISAL, (int) $appraisalId, [
                    'category' => 'ATTACHMENT',
                    'visibility' => SysFile::VISIBILITY_RESTRICTED,
                    'sort_order' => $existingCount + $idx + 1,
                    'max_size'  => self::MAX_FILE_SIZE,
                    'allowed_ext' => self::ALLOWED_EXT,
                    'user_id' => $actor['userId'],
                ]);
                $saved[] = $this->formatItem($sysFile);
            }
        } catch(\Throwable $e){
            return $this->response->setStatusCode(400)
                ->setJSON(message('error', false, $e->getMessage()));
        }

        return $this->response->setJSON(message('success', true, count($saved) . ' lampiran berhasil diunggah.', $saved));
    }

    public function preview(?string $uuid=null){
        if(empty($uuid)){
            return $this->response->setStatusCode(400)
                ->setBody('Lampiran tidak ditemukan.');
        }

        $file = $this->fileStorage->findForEntity($uuid, SysFile::ENTITY_APPRAISAL);
        if(!$file){
            return $this->response->setStatusCode(404)
                ->setBody('Lampiran tidak ditemukan.');
        }

        $appraisal = $this->appraisalModel->find((int) $file->entity_id);
        $actor = $this->getCurrentActor();
        if(!$appraisal || !$this->canView($appraisal, $actor)){
            return $this->response->setStatusCode(403)->setBody('Akses ditolak.');
        }

        return $this->fileStorage->streamResponse($file, $this->request, $this->response);
    }

    public function destroy(?string $uuid=null){
        if(empty($uuid)){
            return $this->response->setStatusCode(400)
                ->setJSON(message('error', false, 'Lampiran tidak ditemukan.'));
        }
        $file = $this->fileStorage->findForEntity($uuid, SysFile::ENTITY_APPRAISAL);
        if(!$file){
            return $this->response->setStatusCode(404)
                ->setJSON(message('error', false, 'Lampiran tidak ditemukan.'));
        }

        $appraisal = $this->appraisalModel->find((int) $file->entity_id);
        $actor = $this->getCurrentActor();
        if(!$appraisal || !$this->canEdit($appraisal, $actor)){
            return $this->response->setStatusCode(403)
                ->setJSON(message('error', false, 'Anda tidak memiliki izin untuk menghapus lampiran ini.'));
        }

        try{
            $this->cycleService->assertCycleModifiable((int) $appraisal->md_appraisal_cycle_id);
        } catch(\Throwable $e){
            return $this->response->setStatusCode(400)
                ->setJSON(message('error', false, $e->getMessage()));
        }

        $this->fileStorage->delete($file, $actor['userId']);
        return $this->response->setJSON(message('success', true, 'Lampiran berhasil terhapus.'));
    }
}