<?php

namespace App\Models;

use CodeIgniter\Model;

class InstituteAnnouncementModel extends Model
{
    protected $table         = 'institute_announcements';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['course_id', 'title', 'body', 'created_at'];

    public function latest(int $limit = 8, ?int $courseId = null): array
    {
        if ($courseId) {
            $this->groupStart()
                ->where('course_id', $courseId)
                ->orWhere('course_id', null)
                ->groupEnd();
        }

        return $this->orderBy('created_at', 'DESC')->findAll($limit);
    }
}
