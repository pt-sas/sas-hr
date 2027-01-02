<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddColumnNikPrefixOnTrxAttendance extends Migration
{
    public function up()
    {
        $fields = ['nik_employee' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true]];
        $this->forge->addColumn('trx_attendance', $fields);
    }

    public function down()
    {
        $this->forge->dropColumn('trx_attendance', 'nik_employee');
    }
}
