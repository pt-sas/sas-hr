<?php

namespace App\Services;

use App\Entities\SysFile;
use App\Models\M_SysFile;
use App\Models\M_SysFileBlob;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\ResponseInterface;
use Exception;

class FileStorageServices{
    protected M_SysFile $fileModel;
    protected M_SysFileBlob $blobModel;
    protected $db;

    protected string $defaultDriver = SysFile::DRIVER_BLOB;

    public function __construct()
    {
        $this->fileModel = new M_SysFile();
        $this->blobModel = new M_SysFileBlob();
        $this->db = \Config\Database::connect();
    }

    public function upload(UploadedFile $file, string $entityType, ?int $entityId, array $options = []): SysFile
    {
        if(!$file->isValid()){
            throw new \RuntimeException('Upload gagal: ' . $file->getErrorString());
        }
        
        $ext = strtolower((string) $file->getClientExtension());
        if(!empty($options['allowed_ext']) && !in_array($ext, $options['allowed_ext'], true)){
            throw new \RuntimeException("Tipe file '{$file->getClientName()}' tidak didukung.");
        }
        
        $maxSize = (int) ($options['max_size'] ?? (2*1024*1024));
        if($file->getSize() > $maxSize){
            $maxMb = round($maxSize / 1048576, 1);
            throw new \RuntimeException("Ukuran file '{$file->getClientName()}' melebihi batas {$maxMb} MB.");
        } 

        $binary = file_get_contents($file->getTempName());
        if($binary === false){
            throw new \RuntimeException('Gagal membaca konten file.');
        }

        $mimeType = $file->getMimeType() ?: 'application/octet-stream';
        
        return $this->putBinary($binary, $file->getClientName(), $mimeType, $entityType, $entityId, $options);
    }

    public function putBinary(string $binary, string $originalName, string $mimeType, string $entityType, ?int $entityId, array $options = []): SysFile{
        $driverName = $options['driver'] ?? $this->defaultDriver;
        $uuid = $this->generateUuidV4();
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $userId = (int) ($options['user_id'] ?? 0);
        $category = $options['category'] ?? 'ATTACHMENT';
        $visibility = $options['visibility'] ?? SysFile::VISIBILITY_INTERNAL;
        $sortOrder = (int) ($options['sort_order'] ?? 0);

        $this->db->transStart();

        $insertId = $this->fileModel->insert([
            'file_uuid' => $uuid,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'category' => $category,
            'sort_order' => $sortOrder,
            'original_name' => $originalName,
            'mime_type' => $mimeType,
            'file_ext' => $ext,
            'file_size' => strlen($binary),
            'checksum' => hash('sha256', $binary),
            'visibility' => $visibility,
            'storage_driver' => $driverName,
            'storage_path' => null,
            'storage_bucket' => null,
            'isactive' => 'Y',
            'created_by' => $userId,
            'updated_by' => $userId,
        ]);

        $saved = $this->fileModel->find((int) $insertId);
        if(!$saved){
            $this->db->transRollback();
            throw new \RuntimeException('Gagal menyimpan metadata file.');
        }

        $location = $this->driverPut($saved, $binary);

        if($location['storage_path'] !== null || $location['storage_bucket'] !== null){
            $this->fileModel->update((int) $insertId, [
                'storage_path' => $location['storage_path'],
                'storage_bucket' => $location['storage_bucket'],
            ]);
            $saved->storage_path = $location['storage_path'];
            $saved->storage_bucket = $location['storage_bucket'];
        }

        $this->db->transComplete();

        if($this->db->transStatus() === false){
            throw new \RuntimeException('Transaksi penimpanan gagal.');
        }

        return $saved;
    }

    
    // TODO:
    /*
    * Need to add legacy support for file system read
    */
    protected function driverPut(SysFile $file, string $binary): array{
        switch($file->storage_driver){
            case SysFile::DRIVER_BLOB:
                if(!$this->blobModel->putBinary((int) $file->sys_file_id, $binary)){
                    throw new \RuntimeException('Gagal menimpan binary file ke sys_file_blob.');
                }
                return [
                    'storage_path' => null,
                    'storage_bucket' => null,
                ];
            // case SysFile::DRIVER_S3:
            // case SysFile::LOCAL:
            default:
                throw new \RuntimeException("Unsupported storage driver: {$file->storage_driver}");
        }
    }
    protected function driverGet(SysFile $file): ?string{
        switch($file->storage_driver){
            case SysFile::DRIVER_BLOB:
                return $this->blobModel->getBinary((int) $file->sys_file_id);
            // case SysFile::DRIVER_S3:
            // case SysFile::LOCAL:
            default:
                throw new \RuntimeException("Unsupported storage driver: {$file->storage_driver}");
        }
    }
    protected function driverDelete(SysFile $file): bool{
        switch($file->storage_driver){
            case SysFile::DRIVER_BLOB:
                return (bool) $this->blobModel->delete((int) $file->sys_file_id);
            // case SysFile::DRIVER_S3;
            // case SysFile::LOCAL:
            default:
                throw new \RuntimeException("Unsupported storage driver: {$file->storage_driver}");
        }
    }
    public function findForEntity(string $uuid, string $expectedEntityType): ?SysFile{
        $file = $this->fileModel->findActiveByUuid($uuid);
        if(!$file || $file->entity_type !== $expectedEntityType){
            return null;
        }
        return $file;
    }
    public function streamResponse(SysFile $file, IncomingRequest $request, ResponseInterface $response): ResponseInterface{
        if(!empty($file->checksum)){
            $etag = '"' . $file->checksum . '"';
            if(trim($request->getHeaderLine('If-None-Match')) === $etag){
                return $response->setStatusCode(304)->setHeader('Etag', $etag);
            }
            $response->setHeader('Etag', $etag);
        }

        $binary = $this->getBinary($file);
        if($binary === null){
            return $response->setStatusCode(404)->setBody('Konten lampiran tidak ditemukan.');
        }

        $forceDownload = (string) $request->getGet('download') === '1';
        $disposition = (!$forceDownload && $file->isPreviewable()) ? 'inline' : 'attachment';
        $cacheControl = $file->visibility === SysFile::VISIBILITY_INTERNAL
            ? 'private, max-age=86400'
            : 'private, max-age=300';

        return $response
            ->setHeader('Content-Type', $file->mime_type)
            ->setHeader('Content-Disposition', $disposition . '; filename="' . $file->getSafeName() . '"')
            ->setHeader('Content-Length', (string) strlen($binary))
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', $cacheControl)
            ->setBody($binary);
    }

    public function list(string $entityType, int $entityId, ?string $category=null): array{
        return $this->fileModel->getByEntity($entityType, $entityId, $category);
    }

    public function count(string $entityType, int $entityId, ?string $category=null): int{
        return $this->fileModel->countByEntity($entityType, $entityId, $category);
    }
    public function findMetaByUuid(string $uuid): ?SysFile{
        return $this->fileModel->findActiveByUuid($uuid);
    }
    public function getBinary(SysFile $file): ?string
    {
        return $this->driverGet($file);
    }
    public function delete(SysFile $file, int $userId): bool{
        $this->db->transStart();
        $this->fileModel->update((int) $file->sys_file_id, [
            'isactive' => 'N',
            'updated_by' => $userId,
        ]);
        $this->driverDelete($file);
        $this->db->transComplete();
        return $this->db->transStatus();
    }

    protected function generateUuidV4(): string{
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}