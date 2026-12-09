<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddInstituteCertificates extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('certificate_issued_at', 'institute_enrollments')) {
            $this->forge->addColumn('institute_enrollments', [
                'certificate_issued_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                    'after' => 'created_at',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('certificate_issued_at', 'institute_enrollments')) {
            $this->forge->dropColumn('institute_enrollments', 'certificate_issued_at');
        }
    }
}
