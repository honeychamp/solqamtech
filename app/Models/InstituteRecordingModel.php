<?php

namespace App\Models;

use CodeIgniter\Model;

class InstituteRecordingModel extends Model
{
    protected $table         = 'institute_recordings';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'class_id', 'uploader_id', 'source', 'filename', 'original_name', 'mime',
        'size_bytes', 'duration_sec', 'trim_start', 'trim_end', 'title', 'notes', 'visibility',
    ];

    public function forClass(int $classId): array
    {
        return $this->select('institute_recordings.*, institute_users.name AS uploader_name')
            ->join('institute_users', 'institute_users.id = institute_recordings.uploader_id')
            ->where('class_id', $classId)
            ->orderBy('institute_recordings.created_at', 'DESC')
            ->findAll();
    }
}
