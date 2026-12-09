<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddInstitutePremiumDesk extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('institute_notifications')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
                'user_id'    => ['type' => 'INT', 'unsigned' => true],
                'course_id'  => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'kind'       => ['type' => 'VARCHAR', 'constraint' => 32],
                'title'      => ['type' => 'VARCHAR', 'constraint' => 180],
                'body'       => ['type' => 'VARCHAR', 'constraint' => 400, 'null' => true],
                'url'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'read_at'    => ['type' => 'DATETIME', 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['user_id', 'read_at']);
            $this->forge->addForeignKey('user_id', 'institute_users', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('course_id', 'institute_courses', 'id', 'CASCADE', 'SET NULL');
            $this->forge->createTable('institute_notifications', true);
        }

        if (! $this->db->tableExists('institute_module_done')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
                'module_id'  => ['type' => 'INT', 'unsigned' => true],
                'user_id'    => ['type' => 'INT', 'unsigned' => true],
                'done_at'    => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['module_id', 'user_id']);
            $this->forge->addForeignKey('module_id', 'institute_modules', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('user_id', 'institute_users', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('institute_module_done', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('institute_module_done', true);
        $this->forge->dropTable('institute_notifications', true);
    }
}
