<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddInstituteClassPack extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('agenda', 'institute_classes')) {
            $this->forge->addColumn('institute_classes', [
                'agenda' => ['type' => 'TEXT', 'null' => true, 'after' => 'title'],
            ]);
        }

        if (! $this->db->tableExists('institute_materials')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
                'course_id'  => ['type' => 'INT', 'unsigned' => true],
                'class_id'   => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'title'      => ['type' => 'VARCHAR', 'constraint' => 160],
                'kind'       => ['type' => 'ENUM', 'constraint' => ['note', 'link'], 'default' => 'note'],
                'body'       => ['type' => 'TEXT', 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('course_id');
            $this->forge->addForeignKey('course_id', 'institute_courses', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('class_id', 'institute_classes', 'id', 'CASCADE', 'SET NULL');
            $this->forge->createTable('institute_materials', true);
        }

        if (! $this->db->tableExists('institute_announcements')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
                'course_id'  => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'title'      => ['type' => 'VARCHAR', 'constraint' => 160],
                'body'       => ['type' => 'TEXT'],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('course_id');
            $this->forge->addForeignKey('course_id', 'institute_courses', 'id', 'CASCADE', 'SET NULL');
            $this->forge->createTable('institute_announcements', true);
        }

        if (! $this->db->tableExists('institute_hands')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
                'class_id'   => ['type' => 'INT', 'unsigned' => true],
                'user_id'    => ['type' => 'INT', 'unsigned' => true],
                'raised_at'  => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['class_id', 'user_id']);
            $this->forge->addForeignKey('class_id', 'institute_classes', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('user_id', 'institute_users', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('institute_hands', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('institute_hands', true);
        $this->forge->dropTable('institute_announcements', true);
        $this->forge->dropTable('institute_materials', true);
        if ($this->db->fieldExists('agenda', 'institute_classes')) {
            $this->forge->dropColumn('institute_classes', 'agenda');
        }
    }
}
