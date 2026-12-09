<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class InstituteClassPackSeeder extends Seeder
{
    public function run()
    {
        if ($this->db->tableExists('institute_materials')) {
            $this->db->table('institute_materials')->emptyTable();
        }
        if ($this->db->tableExists('institute_announcements')) {
            $this->db->table('institute_announcements')->emptyTable();
        }
    }
}
