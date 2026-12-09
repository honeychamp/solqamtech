<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateInstituteTables extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'name'           => ['type' => 'VARCHAR', 'constraint' => 120],
            'email'          => ['type' => 'VARCHAR', 'constraint' => 190],
            'password_hash'  => ['type' => 'VARCHAR', 'constraint' => 255],
            'role'           => ['type' => 'ENUM', 'constraint' => ['admin', 'instructor', 'student'], 'default' => 'student'],
            'status'         => ['type' => 'ENUM', 'constraint' => ['pending', 'active', 'blocked'], 'default' => 'active'],
            'login_attempts' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'locked_until'   => ['type' => 'DATETIME', 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('email');
        $this->forge->createTable('institute_users', true);

        $this->forge->addField([
            'user_id'    => ['type' => 'INT', 'unsigned' => true],
            'phone'      => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'headline'   => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
            'bio'        => ['type' => 'TEXT', 'null' => true],
            'photo_path' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('user_id', true);
        $this->forge->addForeignKey('user_id', 'institute_users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('institute_profiles', true);

        $this->forge->addField([
            'id'            => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'instructor_id' => ['type' => 'INT', 'unsigned' => true],
            'title'         => ['type' => 'VARCHAR', 'constraint' => 160],
            'slug'          => ['type' => 'VARCHAR', 'constraint' => 180],
            'summary'       => ['type' => 'VARCHAR', 'constraint' => 280],
            'description'   => ['type' => 'TEXT', 'null' => true],
            'status'        => ['type' => 'ENUM', 'constraint' => ['draft', 'published', 'archived'], 'default' => 'published'],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->addKey('instructor_id');
        $this->forge->addForeignKey('instructor_id', 'institute_users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('institute_courses', true);

        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'course_id'  => ['type' => 'INT', 'unsigned' => true],
            'student_id' => ['type' => 'INT', 'unsigned' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['course_id', 'student_id']);
        $this->forge->addForeignKey('course_id', 'institute_courses', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('student_id', 'institute_users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('institute_enrollments', true);

        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'course_id'  => ['type' => 'INT', 'unsigned' => true],
            'title'      => ['type' => 'VARCHAR', 'constraint' => 160],
            'starts_at'  => ['type' => 'DATETIME'],
            'ends_at'    => ['type' => 'DATETIME', 'null' => true],
            'room_code'  => ['type' => 'VARCHAR', 'constraint' => 80],
            'status'     => ['type' => 'ENUM', 'constraint' => ['scheduled', 'live', 'ended', 'cancelled'], 'default' => 'scheduled'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('room_code');
        $this->forge->addKey('course_id');
        $this->forge->addForeignKey('course_id', 'institute_courses', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('institute_classes', true);

        $this->forge->addField([
            'id'            => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'class_id'      => ['type' => 'INT', 'unsigned' => true],
            'uploader_id'   => ['type' => 'INT', 'unsigned' => true],
            'source'        => ['type' => 'ENUM', 'constraint' => ['auto', 'instructor', 'student'], 'default' => 'instructor'],
            'filename'      => ['type' => 'VARCHAR', 'constraint' => 220],
            'original_name' => ['type' => 'VARCHAR', 'constraint' => 220],
            'mime'          => ['type' => 'VARCHAR', 'constraint' => 80],
            'size_bytes'    => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'duration_sec'  => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'trim_start'    => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'trim_end'      => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'title'         => ['type' => 'VARCHAR', 'constraint' => 160, 'null' => true],
            'notes'         => ['type' => 'TEXT', 'null' => true],
            'visibility'    => ['type' => 'ENUM', 'constraint' => ['enrolled', 'admin'], 'default' => 'enrolled'],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('class_id');
        $this->forge->addForeignKey('class_id', 'institute_classes', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('uploader_id', 'institute_users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('institute_recordings', true);

        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'class_id'   => ['type' => 'INT', 'unsigned' => true],
            'user_id'    => ['type' => 'INT', 'unsigned' => true],
            'body'       => ['type' => 'VARCHAR', 'constraint' => 1000],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('class_id');
        $this->forge->addForeignKey('class_id', 'institute_classes', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('user_id', 'institute_users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('institute_messages', true);

        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'class_id'   => ['type' => 'INT', 'unsigned' => true],
            'user_id'    => ['type' => 'INT', 'unsigned' => true],
            'joined_at'  => ['type' => 'DATETIME'],
            'left_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['class_id', 'user_id']);
        $this->forge->addForeignKey('class_id', 'institute_classes', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('user_id', 'institute_users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('institute_attendance', true);
    }

    public function down()
    {
        $this->forge->dropTable('institute_attendance', true);
        $this->forge->dropTable('institute_messages', true);
        $this->forge->dropTable('institute_recordings', true);
        $this->forge->dropTable('institute_classes', true);
        $this->forge->dropTable('institute_enrollments', true);
        $this->forge->dropTable('institute_courses', true);
        $this->forge->dropTable('institute_profiles', true);
        $this->forge->dropTable('institute_users', true);
    }
}
