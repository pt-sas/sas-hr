<?php

namespace App\Models;

use CodeIgniter\Model;

class M_SysFileBlob extends Model
{
    public $table = 'sys_file_blob';
    public $primaryKey = 'sys_file_id';
    public $useAutoIncrement = false;
    public $returnType = 'array';

    public $allowedFields = [
        'sys_file_id',
        'file_data',
    ];

    public $useTimestamps = false;
    
    public function getBinary(int $sysFieldId): ?string{
        $row = $this->select('file_data')
            ->where('sys_file_id', $sysFieldId)
            ->first();

        return $row['file_data'] ?? null;
    }

    // NOTE:
    /* PHP treat `string` as an array of byte. This mechanism will work on small files.
    * If sometimes in the future, a bigger file upload is needed, this mechanism
    * need to be migrated, utilizing `stream`
    * Check the limit using command of:
    * php -i | grep memory_limit
    */
    public function putBinary(int $sysFileId, string $binary): bool{
        return (bool) $this->db->table($this->table)->replace([
            'sys_file_id' => $sysFileId,
            'file_data' => $binary,
        ]);
    }
}
