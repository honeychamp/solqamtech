<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use Config\Institute;

class InstituteAdminSeeder extends Seeder
{
    public function run()
    {
        $cfg   = config(Institute::class);
        $email = strtolower(trim($cfg->adminEmail));
        $now   = date('Y-m-d H:i:s');
        $users = $this->db->table('institute_users');
        $row   = $users->where('email', $email)->get()->getRowArray();

        $payload = [
            'name'          => 'SolqamTech Admin',
            'email'         => $email,
            'password_hash' => password_hash($cfg->adminPassword, PASSWORD_DEFAULT),
            'role'          => 'admin',
            'status'        => 'active',
            'login_attempts'=> 0,
            'locked_until'  => null,
            'updated_at'    => $now,
        ];

        if (is_array($row)) {
            $users->where('id', (int) $row['id'])->update($payload);
            $id = (int) $row['id'];
        } else {
            $payload['created_at'] = $now;
            $users->insert($payload);
            $id = (int) $this->db->insertID();
        }

        $profiles = $this->db->table('institute_profiles');
        $profile  = $profiles->where('user_id', $id)->get()->getRowArray();
        $bio = [
            'headline'   => 'Institute administrator · G-13/4 Islamabad',
            'bio'        => 'Full control of SolqamTech Institute: users, courses, classes, recordings, enrolments, and website inquiries. Office#4, First Floor, Qasim Arcade, Khyber Market, G-13/4, Islamabad. +92 309 7896666.',
            'phone'      => '+92 309 7896666',
            'updated_at' => $now,
        ];
        if (is_array($profile)) {
            $profiles->where('user_id', $id)->update($bio);
        } else {
            $bio['user_id'] = $id;
            $profiles->insert($bio);
        }
    }
}
