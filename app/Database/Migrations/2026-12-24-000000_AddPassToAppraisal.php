<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPassToAppraisal extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('pass_to', 'md_appraisal')) {
            $this->forge->addColumn('md_appraisal', [
                'pass_to' => [
                    'type'  => 'MEDIUMTEXT',
                    'null'  => true,
                    'after' => 'development_plan',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('pass_to', 'md_appraisal')) {
            $this->forge->dropColumn('md_appraisal', 'pass_to');
        }
    }
}
