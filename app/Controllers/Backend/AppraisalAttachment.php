<?php

namespace App\Controllers\Backend;

use App\Controllers\BaseController;
use App\Models\M_Appraisal;
use App\Models\M_AppraisalAttachment;
use App\Services\AppraisalCycleServices;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Override;
use Psr\Log\LoggerInterface;

class AppraisalAttachment extends BaseController{
    private const MAX_FILE_SIZE = 3 * 1024 * 1024;
    private const MAX_FILES = 5;
    private const ALLOWED_EXT = ['pdf', 'jpg', 'jpeg', 'png', 'xlsx', 'xls', 'doc', 'docx'];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->appraisalModel = new M_Appraisal();
        $this->attachmentModel = new M_AppraisalAttachment();
        $this->cycleService = new AppraisalCycleServices();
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
        if($actor['isAdmin'] || $actor['allData']){
            return true;
        }
        $empId = $actor['empId'];
        if($empId <= 0){
            return false;
        }

        return $empId === (int) $appraisal->snapshot_evaluator_id || $empId === (int) $appraisal->snapshot_reviewer_id;
    }

    protected function canEdit($appraisal, array $actor): bool{
        if($actor['empId'] <= 0){
            return false;
        }

        return $actor['empId'] === (int) $appraisal->snapshot_evaluator_id && $appraisal->status === M_Appraisal::STATUS_PENILAIAN;
    }

    protected function formatItem($att): array{
        $id = (int) $att->md_appraisal_attachment_id;

        return [
            'id' => $id,
            'name' => $att->file_name,
            'size' => $att->file_size,
            'mime' => $att->mime_type,
            'description' => $att->description,
            'url' => $site_url("sas/penilaian/attachments/preview/{$id}"),
            'created_at' => (string) $att->created_at,
        ];
    }

    public function list($appraisalId = null){
        $appraisal = $this->appraisalModel->find((int) $appraisalId);
        if (! $appraisal || $appraisal->isActive !== 'Y'){
            return $this->response->setStatusCode(404)
                -> setJSON(message('error', false, 'Form penilaian tidak ditemukan.'));
        }

        $actor = $this->getCurrentActor();
        if(! $this->canView($appraisal, $actor)){
            return $this->response->setStatusCode(403)
                ->setJSON(message('error', false, 'Anda tidak memiliki akses ke lampuran ini'));
        }

        $rows = $this->attachmentModel->getMetadataByAppraisal((int) $appraisalId);
        $items = array_map([$this, 'formatItem'], $rows);

        return $this->response->setJSON(message('success', true, 'OK', $items));
    }

    public function upload($appraisalId = null){
        $appraisal = $this->appraisalModel->find((int) $appraisalId);
        if(! $appraisal || $appraisal->isActive !== 'Y'){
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
            $files = is_array($uploaded['file'])? $uploaded['file'] : [$uploaded['files']];
        }

        if(empty($files)){
            return $this->response->setStatusCode(400)
                ->setJSON(message('error', false, 'Tidak ada file yang terpilih'));
        }

        $existingCount = $this->attachmentModel->countByAppraisal((int) $appraisalId);
        if($existingCount + count($files) > self::MAX_FILES){
            return $this->response->setStatusCode(400)
                ->setJSON(message('error', false, 'Maksimal ' . self::MAX_FILES . ' lampiran per penilaian'));
        }

        $saved = [];
        foreach($files as $file){
            if(!$file->isValid()){
                return $this->response->setStatusCode(400)
                    ->setJSON(message('error', false, 'Upload gagal: '. $file->getErrorString()));
            }
            $ext = strtolower((string) $file->getClientExtension());
            if(!in_array($ext, self::ALLOWED_EXT, true)){
                return $this->response->setStatusCode(400)
                    ->setJSON(message('error', false, "Tipe file '{$file->getClientName()}' tidak didukung."));
            }
            if($file->getSize() > self::MAX_FILE_SIZE){
                return $this->response->setStatusCode(400)
                    ->setJSON(message('error', false, "Ukuran file '{$file->getClientName()}' melebihi batas."));
            }
            $binary = file_get_contents($file->getTempName());
            if($binary === false){
                return $this->response->setStatusCode(400)
                    ->setJSOn(message('error', false, 'Gagal membaca konten file.'));
            }
            
            $insertId = $this->attachmentModel->insert([
                'md_appraisal_id' => (int) $appraisalId,
                'file_name' => $file->getClientName(),
                'mime_type' => $file->getMimeType()? : 'application/octet-stream',
                'file_size' => (int) $file->getSize(),
                'file_data' => $binary,
                'isactive'  => 'Y',
                'created_by' => $actor['userId'],
                'updated_by' => $actor['userId'],
            ]);

            if($insertId){
                $meta = $this->attachmentModel->findActiveMeta((int) $insertId);
                if($meta){
                    $saved[] = $this->formatItem($meta);
                }
            }
        }
        return $this->response->setJSON(message('success', true, count($saved) . ' lampiran berhasil diunggah.' . $saved));
    }

    public function preview($attachmentId=null){
        $att = $this->attachmentModel->findActiveWithFile((int) $attachmentId);
        if(!$att){
            return $this->response->setStatusCode(404)
                ->setBody('Lampiran tidak ditemukan.');
        }

        $appraisal = $this->appraisalModel->find((int) $att->md_appraisal_id);
        $actor = $this->getCurrentActor();
        if(!$appraisal || !$this->canView($appraisal, $actor)){
            return $this->response->setStatusCode(403)->setBody('Akses ditolak.');
        }

        $forceDownload = (string) $this->request->getGet('download') === '1';
        $disposition = (!$forceDownload && $att->isPreviewable()) ? 'inline' : 'attachment';
        $safeName = str_replace(['"', '\r', "\n"], '', $att->file_name);

        return $this->response
            ->setHeader('Content-Type', $att->mime_type)
            ->setHeader('Content-Disposition', $disposition . '; filename=' . $safeName . '"')
            ->setHeader('Content-Length', (string) strlen($att->file_date))
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, max-age=200')
            ->setBody($att->file_data); 
    }

    public function destroy($attachmentId = null){
        $att = $this->attachmentModel->findActiveWithFile((int) $attachmentId);
        if(!$att){
            return $this->response->setStatusCode(404)
                ->setJSON(message('error', false, 'Lampiran tidak ditemukan.'));
        }
        $appraisal = $this->appraisalModel->find((int) $att->md_appraisal_id);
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

        $this->attachmentModel->delete((int) $attachmentId);
        return $this->response->setJSON(message('success', true, 'Lampiran berhasil terhapus.'));
    }
}