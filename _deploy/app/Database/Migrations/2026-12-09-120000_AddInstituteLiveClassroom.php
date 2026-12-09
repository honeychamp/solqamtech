<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddInstituteLiveClassroom extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('institute_messages')) {
            if (! $this->db->fieldExists('kind', 'institute_messages')) {
                $this->forge->addColumn('institute_messages', [
                    'kind' => [
                        'type'       => 'ENUM',
                        'constraint' => ['public', 'host', 'system'],
                        'default'    => 'public',
                        'after'      => 'body',
                    ],
                ]);
            }
            if (! $this->db->fieldExists('pinned', 'institute_messages')) {
                $this->forge->addColumn('institute_messages', [
                    'pinned' => [
                        'type'    => 'TINYINT',
                        'unsigned'=> true,
                        'default' => 0,
                        'after'   => 'kind',
                    ],
                ]);
            }
        }

        if ($this->db->tableExists('institute_attendance') && ! $this->db->fieldExists('last_seen', 'institute_attendance')) {
            $this->forge->addColumn('institute_attendance', [
                'last_seen' => [
                    'type'  => 'DATETIME',
                    'null'  => true,
                    'after' => 'left_at',
                ],
            ]);
        }

        if (! $this->db->tableExists('institute_reactions')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
                'class_id'   => ['type' => 'INT', 'unsigned' => true],
                'user_id'    => ['type' => 'INT', 'unsigned' => true],
                'emoji'      => ['type' => 'VARCHAR', 'constraint' => 16],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['class_id', 'created_at']);
            $this->forge->addForeignKey('class_id', 'institute_classes', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('user_id', 'institute_users', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('institute_reactions', true);
        }

        if (! $this->db->tableExists('institute_signals')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
                'class_id'   => ['type' => 'INT', 'unsigned' => true],
                'user_id'    => ['type' => 'INT', 'unsigned' => true],
                'kind'       => ['type' => 'ENUM', 'constraint' => ['fast', 'slow', 'confused', 'clear'], 'default' => 'clear'],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['class_id', 'created_at']);
            $this->forge->addForeignKey('class_id', 'institute_classes', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('user_id', 'institute_users', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('institute_signals', true);
        }

        if (! $this->db->tableExists('institute_class_notes')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
                'class_id'   => ['type' => 'INT', 'unsigned' => true],
                'user_id'    => ['type' => 'INT', 'unsigned' => true],
                'body'       => ['type' => 'TEXT', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['class_id', 'user_id']);
            $this->forge->addForeignKey('class_id', 'institute_classes', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('user_id', 'institute_users', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('institute_class_notes', true);
        }

        if (! $this->db->tableExists('institute_live_asks')) {
            $this->forge->addField([
                'id'          => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
                'class_id'    => ['type' => 'INT', 'unsigned' => true],
                'user_id'     => ['type' => 'INT', 'unsigned' => true],
                'body'        => ['type' => 'VARCHAR', 'constraint' => 1000],
                'answer'      => ['type' => 'TEXT', 'null' => true],
                'answered_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'status'      => ['type' => 'ENUM', 'constraint' => ['open', 'answered'], 'default' => 'open'],
                'created_at'  => ['type' => 'DATETIME', 'null' => true],
                'answered_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('class_id');
            $this->forge->addForeignKey('class_id', 'institute_classes', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('user_id', 'institute_users', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('institute_live_asks', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('institute_live_asks', true);
        $this->forge->dropTable('institute_class_notes', true);
        $this->forge->dropTable('institute_signals', true);
        $this->forge->dropTable('institute_reactions', true);
        if ($this->db->fieldExists('last_seen', 'institute_attendance')) {
            $this->forge->dropColumn('institute_attendance', 'last_seen');
        }
        if ($this->db->fieldExists('pinned', 'institute_messages')) {
            $this->forge->dropColumn('institute_messages', 'pinned');
        }
        if ($this->db->fieldExists('kind', 'institute_messages')) {
            $this->forge->dropColumn('institute_messages', 'kind');
        }
    }
}
