<?php

namespace App\Models;

use CodeIgniter\Model;

class InstituteModuleModel extends Model
{
    protected $table         = 'institute_modules';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['course_id', 'sort', 'title', 'created_at'];

    /**
     * @return list<array<string, mixed>>
     */
    public function forCourse(int $courseId): array
    {
        return $this->where('course_id', $courseId)->orderBy('sort', 'ASC')->orderBy('id', 'ASC')->findAll();
    }
}
