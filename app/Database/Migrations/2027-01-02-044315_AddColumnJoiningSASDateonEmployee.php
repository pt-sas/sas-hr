<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddColumnJoiningSASDateonEmployee extends Migration
{
    public function up()
    {
        $fields = ['sas_registerdate' => ['type' => 'DATE', 'null' => true, 'after' => 'registerdate']];
        $this->forge->addColumn('md_employee', $fields);
    }

    public function down()
    {
        $this->forge->dropColumn('md_employee', 'sas_registerdate');
    }
}
