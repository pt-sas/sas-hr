<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTableAppraisalAttachment extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'md_appraisal_attachment_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'null' => false,
                'auto_increment' => true,
            ],
            'isactive' => [
                'type' => 'CHAR',
                'constraint' => 1,
                'null' => false,
                'default' => 'Y',
            ],
            'created_at' => [
                'type' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
            ],
            'created_by' => [
                'type' => 'INT',
                'constraint' => 11,
                'null' => false,
                'default' => 0,
            ],
            'updated_at' => [
                'type' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
            ],
            'updated_by' => [
                'type' => 'INT',
                'constraint' => 11,
                'null' => false,
                'default' => 0,
            ],
            'md_appraisal_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'null' => false,
            ],
            'file_name' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
                'null' => false, 
            ], 
            'mime_type' => [
                'type' => 'VARCHAR',
                'constraint' => 100,
                'null' => false,
            ],
            'file_size' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'null' => false,
                'default' => 0,
            ],
            'file_data' => [
                'type' => 'MEDIUMBLOB',
                'null' => false,
            ],
            'description' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
                'null' => true,
            ],
        ]);

        $this->forge->addKey('md_appraisal_attach_id', true);
        $this->forge->addKey(['md_appraisal_id', 'isactive']);
        $this->forge->addForeignKey(
            'md_appraisal_id',
            'md_appraisal',
            'md_appraisal_id',
            'CASCADE',
            'CASCADE',
        );
        $this->forge->createTable('md_appraisal_attachment', true);
    }

    public function down()
    {
        $this->forge->dropTable('md_apparisal_attachment', true);
    }
}
