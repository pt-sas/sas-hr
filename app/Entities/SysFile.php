<?php

namespace App\Entities;

use CodeIgniter\Entity\Entity;

class SysFile extends Entity
{
    public const VISIBILITY_INTERNAL = 'INTERNAL';
    public const VISIBILITY_RESTRICTED = 'RESTRICTED';

    public const DRIVER_BLOB = 'BLOB';
    public const DRIVER_S3 = 'S3';
    public const DRIVER_LOCAL = 'LOCAL';

    public const ENTITY_APPRAISAL = 'md_appraisal';
    public const ENTITY_EMPLOYEE = 'md_employee';
    public const ENTITY_ABSENT = 'trx_absent';
    public const ENTITY_ABSENT_DETAIL = 'trx_absent_detail';
    public const ENTITY_MEDICAL_CERTIFICATE = 'trx_medical_certificate';
    public const ENTITY_SUBMISSION_CANCEL = 'trx_submission_cancel';
    public const ENTITY_BROADCAST = 'trx_broadcast';
    public const ENTITY_ARTICLE = 'md_article';

    protected $datamap = [];
    protected $dates   = ['created_at', 'updated_at', 'deleted_at'];
    protected $casts   = [
        'sys_file_id' => 'integer',
        'entity_id' => '?integer',
        'sort_order' => 'integer',
        'file_size' => 'integer',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];

    public function isPreviewable(): bool{
        $mime = strtolower((string) ($this->attributes['mime_type'] ?? ''));
        return $mime === 'application/pdf' || strpos($mime, 'image/') === 0;
    }

    public function getSafeName(): string{
        return str_replace(['"', "\r", "\n"], '', (string) ($this->attributes['original_name'] ?? 'file'));
    }
    
    public function getUrl(): string{
        return site_url('sas/files/' . ($this->attributes['file_uuid'] ?? ''));
    }   

    public function getDownloadUrl(): string{
        return $this->getUrl() . '?download=1';
    }
}
