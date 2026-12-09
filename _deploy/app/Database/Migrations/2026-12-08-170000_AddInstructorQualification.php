<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddInstructorQualification extends Migration
{
    public function up()
    {
        $fields = [
            'qualification' => ['type' => 'TEXT', 'null' => true],
            'experience'    => ['type' => 'TEXT', 'null' => true],
            'desks'         => ['type' => 'VARCHAR', 'constraint' => 240, 'null' => true],
            'portfolio_url' => ['type' => 'VARCHAR', 'constraint' => 240, 'null' => true],
            'interest'      => ['type' => 'VARCHAR', 'constraint' => 240, 'null' => true],
        ];

        foreach ($fields as $name => $def) {
            if (! $this->db->fieldExists($name, 'institute_profiles')) {
                $this->forge->addColumn('institute_profiles', [$name => $def]);
            }
        }
    }

    public function down()
    {
        foreach (['qualification', 'experience', 'desks', 'portfolio_url', 'interest'] as $name) {
            if ($this->db->fieldExists($name, 'institute_profiles')) {
                $this->forge->dropColumn('institute_profiles', $name);
            }
        }
    }
}
