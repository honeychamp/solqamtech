<?php

namespace App\Models;

use CodeIgniter\Model;

class InstituteMaterialModel extends Model
{
    protected $table         = 'institute_materials';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['course_id', 'class_id', 'title', 'kind', 'body', 'created_at'];

    public function forCourse(int $courseId, ?int $classId = null): array
    {
        $builder = $this->where('course_id', $courseId);
        if ($classId) {
            $builder->groupStart()
                ->where('class_id', $classId)
                ->orWhere('class_id', null)
                ->groupEnd();
        }

        return $builder->orderBy('created_at', 'DESC')->findAll(40);
    }
}
