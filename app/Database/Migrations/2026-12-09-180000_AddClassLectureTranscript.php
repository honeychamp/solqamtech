<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddClassLectureTranscript extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('institute_classes')) {
            return;
        }
        if (! $this->db->fieldExists('lecture_transcript', 'institute_classes')) {
            $this->forge->addColumn('institute_classes', [
                'lecture_transcript' => [
                    'type' => 'LONGTEXT',
                    'null' => true,
                    'after' => 'recap_notes',
                ],
            ]);
        }
        if (! $this->db->fieldExists('lecture_points', 'institute_classes')) {
            $this->forge->addColumn('institute_classes', [
                'lecture_points' => [
                    'type' => 'LONGTEXT',
                    'null' => true,
                    'after' => 'lecture_transcript',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('institute_classes') && $this->db->fieldExists('lecture_points', 'institute_classes')) {
            $this->forge->dropColumn('institute_classes', 'lecture_points');
        }
        if ($this->db->tableExists('institute_classes') && $this->db->fieldExists('lecture_transcript', 'institute_classes')) {
            $this->forge->dropColumn('institute_classes', 'lecture_transcript');
        }
    }
}
