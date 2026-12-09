<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class InstitutePeopleSeeder extends Seeder
{
    public function run()
    {
        $this->db->table('institute_users')->where('role !=', 'admin')->delete();

        foreach ([
            'institute_poll_votes',
            'institute_polls',
            'institute_hands',
            'institute_messages',
            'institute_attendance',
            'institute_recordings',
            'institute_submissions',
            'institute_questions',
            'institute_enrollments',
            'institute_classes',
            'institute_announcements',
            'institute_materials',
        ] as $table) {
            if ($this->db->tableExists($table)) {
                $this->db->table($table)->emptyTable();
            }
        }
    }
}
