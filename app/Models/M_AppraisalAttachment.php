<?php

namespace App\Models;

use CodeIgniter\Database\ConnectionInterface;
use CodeIgniter\Model;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\Validation\ValidationInterface;
use Override;

class M_AppraisalAttachment extends Model{
    public $table = 'md_appraisal_attachment';
    public $primaryKey = 'md_appraisal_attachment_id';
    public $useAutoIncrement = true;
    public $returnType = \App\Entities\M_AppraisalAttachment::class;
    public $allowedFields = [
        'md_appraisal_attachment_id',
        'file_name',
        'mime_type',
        'file_size',
        'file_data',
        'description',
        'isactive',
        'created_by',
        'updated_at',
    ];

    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    private const META_COLUMNS = 'md_apptaisal_attachment_id, md_appraisal_id, file_name, mime_type, file_size, file_data, description, isactive, created_at, created_by, updated_at, updated_by';

    protected $request;
    protected $db;
    protected $builder;

    public function __construct(?RequestInterface $request = null)
    {
        parent::__construct();
        $this->db = db_connect();
        $this->request = $request ?? \Config\Services::request();
        $this->builder = $this->db->table($this->table);
    }

    public function getMetadataByAppraisal(int $appraisalId): array{
        return $this->select(self::META_COLUMNS)
            -> where('md_appraisal_id', $appraisalId)
            -> where('isactive', 'Y')
            -> orderBy('created_at', 'ASC')
            -> findAll();
    }

    public function countByAppraisal(int $appraisalId): int{
        return (int) $this->where('md_appraisal_id', $appraisalId)
            ->where('isactive', 'Y')
            ->countAllResults();
    }

    public function findActiveMeta(int $attachmentId){
        return $this->select(self::META_COLUMNS)
            ->where('md_appraisal_attachment_id', $attachmentId)
            ->where('isactive', 'Y')
            ->first();
    }

    public function findActiveWithFile(int $attachmentId){
        return $this->where('md_appraisal_attachment_id', $attachmentId)
            ->where('isactive', 'Y')
            ->first();
    }
}