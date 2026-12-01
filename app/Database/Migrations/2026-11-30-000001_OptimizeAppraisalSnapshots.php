<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class OptimizeAppraisalSnapshots extends Migration
{
    public function up()
    {
        // 1. Add snapshot_levelling_id to md_appraisal if not already present
        if (! $this->db->fieldExists('snapshot_levelling_id', 'md_appraisal')) {
            $this->forge->addColumn('md_appraisal', [
                'snapshot_levelling_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'null'       => true,
                    'after'      => 'snapshot_position_id',
                ],
            ]);
        }

        // 2. Backfill snapshot_levelling_id from md_employee for existing records
        $this->db->query("
            UPDATE md_appraisal a
            INNER JOIN md_employee e ON e.md_employee_id = a.md_employee_id
            SET a.snapshot_levelling_id = e.md_levelling_id
            WHERE a.snapshot_levelling_id IS NULL
        ");

        // 3. Drop redundant per-employee template_snapshot JSON column
        if ($this->db->fieldExists('template_snapshot', 'md_appraisal')) {
            $this->forge->dropColumn('md_appraisal', 'template_snapshot');
        }
    }

    public function down()
    {
        // Restore the old JSON if rollback
        if (! $this->db->fieldExists('template_snapshot', 'md_appraisal')) {
            $this->forge->addColumn('md_appraisal', [
                'template_snapshot' => [
                    'type'  => 'JSON',
                    'null'  => true,
                    'after' => 'snapshot_reviewer_id',
                ],
            ]);

            $this->db->query("
                UPDATE md_appraisal a
                INNER JOIN md_appraisal_template t
                    ON t.md_appraisal_template_id = a.md_appraisal_template_id
                SET a.template_snapshot = JSON_OBJECT(
                    'template', JSON_OBJECT(
                        'md_appraisal_template_id', t.md_appraisal_template_id,
                        'template_code', t.template_code,
                        'title', t.title,
                        'version', t.version,
                        'status', t.status,
                        'target_group', COALESCE(t.target_group, 'PERMANENT')
                    ),
                    'sections', JSON_EXTRACT(t.schema_json, '$.sections')
                )
                WHERE a.template_snapshot IS NULL
            ");
        }

        if ($this->db->fieldExists('snapshot_levelling_id', 'md_appraisal')) {
            $this->forge->dropColumn('md_appraisal', 'snapshot_levelling_id');
        }
    }
}
