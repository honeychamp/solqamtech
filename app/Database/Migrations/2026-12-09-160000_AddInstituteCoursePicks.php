<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddInstituteCoursePicks extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'user_id'    => ['type' => 'INT', 'unsigned' => true],
            'course_id'  => ['type' => 'INT', 'unsigned' => true],
            'kind'       => ['type' => 'ENUM', 'constraint' => ['teach', 'learn'], 'default' => 'learn'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['user_id', 'course_id', 'kind']);
        $this->forge->addKey('course_id');
        $this->forge->addForeignKey('user_id', 'institute_users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('course_id', 'institute_courses', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('institute_course_picks', true);
    }

    public function down()
    {
        $this->forge->dropTable('institute_course_picks', true);
    }
}
