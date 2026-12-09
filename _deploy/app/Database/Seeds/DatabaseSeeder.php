<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $this->call(InstituteAdminSeeder::class);
        $this->call(InstitutePeopleSeeder::class);
        $this->call(InstituteCatalogSeeder::class);
        $this->call(InstituteClassPackSeeder::class);
        $this->call(InstituteDeskRemainderSeeder::class);
        (new \App\Libraries\InstituteStore())->saveAdmission(true, '');
    }
}
