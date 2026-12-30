<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTableSysFile extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'sys_file_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'null' => false,
                'auto_increment' => true,
            ],
            'file_uuid' => [
                'type' => 'CHAR',
                'constraint' => 36,
                'null' => false
            ],
            'entity_type' => [
                'type' => 'VARCHAR',
                'constraint' => 60,
                'null' => false
            ],
            'entity_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'null' => true,
                'default' => null,
            ],
            'category' => [
                'type' => 'VARCHAR',
                'constraint' => 50,
                'null' => false,
                'default' => 'ATTACHMENT'
            ],
            'sort_order' => [
                'type' => 'SMALLINT',
                'constraint' => 6,
                'null' => false,
                'default' => 0,
            ],
            'original_name' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
                'null' => false,
            ],
            'mime_type' => [
                'type' => 'VARCHAR',
                'constraint' => 100,
                'null' => false,
            ],
            'file_ext' => [
                'type' => 'VARCHAR',
                'constraint' => 20,
                'null' => false,
                'default' => '',
            ],
            'file_size' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'null' => false,
                'default' => 0,
            ],
            'checksum' => [
                'type' => 'CHAR',
                'constraint' => 64,
                'null' => true,
                'default' => null,
            ], 
            'visibility' => [
                'type' => 'VARCHAR',
                'constraint' => 20,
                'null' => false,
                'default' => 'INTERNAL',
            ],
            'storage_driver' => [
                'type' => 'VARCHAR',
                'constraint' => 20,
                'null' => false,
                'default' => 'BLOB',
            ],
            'storage_path' => [
                'type' => 'VARCHAR',
                'constraint' => '255',
                'null' => true,
                'default' => null,
            ],
            'storage_bucket' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
                'null' => true,
                'default' => null,
            ],
            'isactive' => [
                'type' => 'CHAR',
                'constraint' => 1,
                'null' => false,
                'default' => 'Y',
            ],
            'created_at' => [
                'type' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP'
            ],
            'created_by' => [
                'type' => 'INT',
                'constraint' => 11,
                'null' => false,
                'default' => 0,
            ],
            'updated_at' => [
                'type' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
            ],
            'updated_by' => [
                'type' => 'INT',
                'constraint' => 11,
                'null' => false,
                'default' => 0,
            ],
        ]);

        $this->forge->addPrimaryKey('sys_file_id');
        $this->forge->addUniqueKey('file_uuid');
        $this->forge->addKey(['entity_type', 'entity_id', 'category', 'isactive']);
        $this->forge->addKey(['entity_id', 'created_at']);

        $this->forge->createTable('sys_file', true);

        $this->forge->addField([
            'sys_file_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'null' => false,
            ],
            'file_data' => [
                'type' => 'LONGBLOB',
                'null' => false,
            ]
        ]);

        $this->forge->addPrimaryKey('sys_file_id');
        $this->forge->addForeignKey('sys_file_id', 'sys_file', 'sys_file_id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('sys_file_blob', true);
    }

    public function down()
    {
        $this->forge->dropTable('sys_file', true);
        $this->forge->dropTable('sys_file_blob', true);
    }
}
