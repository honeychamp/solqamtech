<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddInstituteDeskRemainder extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('level', 'institute_courses')) {
            $this->forge->addColumn('institute_courses', [
                'level'          => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'after' => 'description'],
                'hours'          => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'after' => 'level'],
                'language'       => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'after' => 'hours'],
                'prerequisites'  => ['type' => 'TEXT', 'null' => true, 'after' => 'language'],
                'outcomes'       => ['type' => 'TEXT', 'null' => true, 'after' => 'prerequisites'],
                'track'          => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'after' => 'outcomes'],
            ]);
        }

        if (! $this->db->fieldExists('recap_notes', 'institute_classes')) {
            $this->forge->addColumn('institute_classes', [
                'recap_notes' => ['type' => 'TEXT', 'null' => true, 'after' => 'agenda'],
            ]);
        }

        if (! $this->db->tableExists('institute_modules')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
                'course_id'  => ['type' => 'INT', 'unsigned' => true],
                'sort'       => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
                'title'      => ['type' => 'VARCHAR', 'constraint' => 220],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('course_id');
            $this->forge->addForeignKey('course_id', 'institute_courses', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('institute_modules', true);
        }

        if (! $this->db->tableExists('institute_assignments')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
                'course_id'  => ['type' => 'INT', 'unsigned' => true],
                'class_id'   => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'title'      => ['type' => 'VARCHAR', 'constraint' => 160],
                'body'       => ['type' => 'TEXT'],
                'due_at'     => ['type' => 'DATETIME', 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('course_id');
            $this->forge->addForeignKey('course_id', 'institute_courses', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('class_id', 'institute_classes', 'id', 'CASCADE', 'SET NULL');
            $this->forge->createTable('institute_assignments', true);
        }

        if (! $this->db->tableExists('institute_submissions')) {
            $this->forge->addField([
                'id'            => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
                'assignment_id' => ['type' => 'INT', 'unsigned' => true],
                'student_id'    => ['type' => 'INT', 'unsigned' => true],
                'body'          => ['type' => 'TEXT'],
                'created_at'    => ['type' => 'DATETIME', 'null' => true],
                'updated_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['assignment_id', 'student_id']);
            $this->forge->addForeignKey('assignment_id', 'institute_assignments', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('student_id', 'institute_users', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('institute_submissions', true);
        }

        if (! $this->db->tableExists('institute_questions')) {
            $this->forge->addField([
                'id'          => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
                'course_id'   => ['type' => 'INT', 'unsigned' => true],
                'user_id'     => ['type' => 'INT', 'unsigned' => true],
                'body'        => ['type' => 'TEXT'],
                'answer'      => ['type' => 'TEXT', 'null' => true],
                'answered_at' => ['type' => 'DATETIME', 'null' => true],
                'created_at'  => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('course_id');
            $this->forge->addForeignKey('course_id', 'institute_courses', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('user_id', 'institute_users', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('institute_questions', true);
        }

        if (! $this->db->tableExists('institute_polls')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
                'class_id'   => ['type' => 'INT', 'unsigned' => true],
                'user_id'    => ['type' => 'INT', 'unsigned' => true],
                'question'   => ['type' => 'VARCHAR', 'constraint' => 240],
                'options'    => ['type' => 'TEXT'],
                'status'     => ['type' => 'ENUM', 'constraint' => ['open', 'closed'], 'default' => 'open'],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('class_id');
            $this->forge->addForeignKey('class_id', 'institute_classes', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('user_id', 'institute_users', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('institute_polls', true);
        }

        if (! $this->db->tableExists('institute_poll_votes')) {
            $this->forge->addField([
                'id'      => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
                'poll_id' => ['type' => 'INT', 'unsigned' => true],
                'user_id' => ['type' => 'INT', 'unsigned' => true],
                'choice'  => ['type' => 'INT', 'unsigned' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['poll_id', 'user_id']);
            $this->forge->addForeignKey('poll_id', 'institute_polls', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('user_id', 'institute_users', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('institute_poll_votes', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('institute_poll_votes', true);
        $this->forge->dropTable('institute_polls', true);
        $this->forge->dropTable('institute_questions', true);
        $this->forge->dropTable('institute_submissions', true);
        $this->forge->dropTable('institute_assignments', true);
        $this->forge->dropTable('institute_modules', true);
        if ($this->db->fieldExists('recap_notes', 'institute_classes')) {
            $this->forge->dropColumn('institute_classes', 'recap_notes');
        }
        foreach (['track', 'outcomes', 'prerequisites', 'language', 'hours', 'level'] as $col) {
            if ($this->db->fieldExists($col, 'institute_courses')) {
                $this->forge->dropColumn('institute_courses', $col);
            }
        }
    }
}
