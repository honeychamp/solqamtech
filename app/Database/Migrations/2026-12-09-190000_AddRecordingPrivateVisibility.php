<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddRecordingPrivateVisibility extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('institute_recordings')) {
            return;
        }

        // private = only the uploader (personal Record button clips)
        $this->db->query("ALTER TABLE institute_recordings MODIFY visibility ENUM('enrolled','admin','private') NOT NULL DEFAULT 'enrolled'");
    }

    public function down()
    {
        if (! $this->db->tableExists('institute_recordings')) {
            return;
        }

        $this->db->table('institute_recordings')->where('visibility', 'private')->set(['visibility' => 'admin'])->update();
        $this->db->query("ALTER TABLE institute_recordings MODIFY visibility ENUM('enrolled','admin') NOT NULL DEFAULT 'enrolled'");
    }
}
