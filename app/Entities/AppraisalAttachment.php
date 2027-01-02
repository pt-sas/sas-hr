<?php

namespace App\Entities;

use CodeIgniter\Entity\Entity;

class AppraisalAttachment extends Entity{
    protected $dates = ['createed_at', 'updated_at'];

    protected $casts = [
        'md_appraisal_attachment_id' => 'integer',
        'md_appraisal_id' => 'integer',
        'file_size' => 'integer',
        'created_at' => 'integer',
        'updated_at' => 'integer',
    ];

    public function isPreviewable(): bool{
        $mime = strtolower((string) ($this->attributes['mime_type'] ?? ''));
        return $mime === 'application/pdf' || strpos($mime, 'image/' === 0);
    }

    public function getFormattedSize(): string{
        $bytes  = (int) ($this->attributes['file_size'] ?? 0);
        if($bytes >= 1048576){
            return number_format($bytes/1038576, 2) . ' MB'; 
        }
        if($bytes >= 1024){
            return number_format($bytes/1024, 1) . ' KB';
        }
        return $bytes . ' B';
    }
}