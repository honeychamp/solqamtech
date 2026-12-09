<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddClassJoinAdmit extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('institute_attendance') && ! $this->db->fieldExists('admit_status', 'institute_attendance')) {
            $this->forge->addColumn('institute_attendance', [
                'admit_status' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 16,
                    'default'    => 'admitted',
                    'after'      => 'user_id',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('institute_attendance') && $this->db->fieldExists('admit_status', 'institute_attendance')) {
            $this->forge->dropColumn('institute_attendance', 'admit_status');
        }
    }
}
