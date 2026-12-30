<?php

namespace App\Models;

use App\Entities\SysFile;
use CodeIgniter\Database\ConnectionInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\Model;
use CodeIgniter\Validation\ValidationInterface;
use Override;

class M_SysFile extends Model
{
    public $table = 'sys_file';
    public $primaryKey = 'sys_file_id';
    public $useAutoIncrement = true;
    public $returnType = SysFile::class;
    public $allowedFields = [
        'file_uuid',
        'entity_type',
        'entity_id',
        'category',
        'sort_order',
        'original_name',
        'mime_type',
        'file_ext',
        'file_size',
        'checksum',
        'visibility',
        'storage_driver',
        'storage_path',
        'storage_bucket',
        'isactive',
        'created_by',
        'updated_by',
    ];

    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    protected $request;
    protected $db;
    protected $builder;

    public function __construct(?RequestInterface $request=null)
    {
        parent::__construct();
        $this->db = db_connect();
        $this->request = $request ?? \Config\Services::request();
        $this->builder = $this->db->table($this->table);
    }

    public function findActiveByUuid(string $uuid): ?SysFile{
        return $this->where('file_uuid', $uuid)
            ->where('isactive', 'Y')
            ->first();
    }

    public function getByEntity(string $entityType, int $entityId, ?string $category = null): array
    {
        $builder = $this->where('entity_type', $entityType)
            ->where('entity_id', $entityId)
            ->where('isactive', 'Y');

        if($category !== null){
            $builder->where('category', $category);
        }

        return $builder->orderBy('sort_order', 'ASC')
            ->orderBy('sys_file_id', 'ASC')
            ->findAll();
    }
    
    public function countByEntity(string $entityType, int $entityId, ?string $category = null): int{
        $builder = $this->where('entity_type', $entityType)
            ->where('entity_id', $entityId)
            ->where('isactive', 'Y');

        if($category !== null){
            $builder->where('category', $category);
        }

        return (int) $builder->countAllResults();
    }

    public function findSlot(string $entityType, int $entityId, string $category): ?SysFile{
        return $this->where('entity_type', $entityType)
            ->where('entity_id', $entityId)
            ->where('category', $category)
            ->where('isactive', 'Y')
            ->first();
    }
}
