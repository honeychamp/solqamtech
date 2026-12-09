<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class NullableCourseInstructor extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('institute_courses') || ! $this->db->fieldExists('instructor_id', 'institute_courses')) {
            return;
        }

        try {
            $row = $this->db->query(
                "SELECT CONSTRAINT_NAME AS name FROM information_schema.KEY_COLUMN_USAGE
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'institute_courses'
                   AND COLUMN_NAME = 'instructor_id' AND REFERENCED_TABLE_NAME IS NOT NULL
                 LIMIT 1"
            )->getRowArray();
            if (is_array($row) && ! empty($row['name'])) {
                $this->db->query('ALTER TABLE institute_courses DROP FOREIGN KEY `' . $row['name'] . '`');
            }
        } catch (\Throwable $e) {
            // continue
        }

        $this->forge->modifyColumn('institute_courses', [
            'instructor_id' => [
                'type'     => 'INT',
                'unsigned' => true,
                'null'     => true,
                'default'  => null,
            ],
        ]);

        try {
            $this->db->query(
                'ALTER TABLE institute_courses
                 ADD CONSTRAINT institute_courses_instructor_id_foreign
                 FOREIGN KEY (instructor_id) REFERENCES institute_users(id)
                 ON DELETE SET NULL ON UPDATE CASCADE'
            );
        } catch (\Throwable $e) {
            // already present
        }
    }

    public function down()
    {
        // Keep nullable — reverting to NOT NULL would break courses without instructors.
    }
}
