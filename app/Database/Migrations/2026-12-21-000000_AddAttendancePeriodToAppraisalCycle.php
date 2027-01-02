<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;


class AddAttendancePeriodToAppraisalCycle extends Migration{
    public function up(){
        $fields = [];

        if(!$this ->db->fieldExists('attendance_start_date', 'md_appraisal_cycle')){
            $fields['attendance_start_date'] = [
                'type' => 'DATE',
                'null' => true,
                'after' => 'deadline_override'
            ];
        }
        if(!$this ->db->fieldExists('attendance_end_date', 'md_appraisal_cycle')){
            $fields['attendance_end_date'] = [
                'type' => 'DATE',
                'null' => true,
                'after' => 'attendance_start_date'
            ];
        }
        if(!empty ($fields)){
            $this->forge->addColumn('md_appraisal_cycle', $fields);
        }
    }
    public function down(){
        if($this->db->fieldExists('attendance_end_date', 'md_appraisal_cycle')){
            $this->forge->dropColumn('md_appraisal_cycle', 'attendance_end_date');
        }
        if($this->db->fieldExists('attendance_start_date', 'md_appraisal_cycle')){
            $this->forge->dropColumn('md_appraisal_cycle', 'attendance_start_date');
        }
    }
}