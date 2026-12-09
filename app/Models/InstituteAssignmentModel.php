<?php

namespace App\Models;

use CodeIgniter\Model;

class InstituteAssignmentModel extends Model
{
    protected $table         = 'institute_assignments';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['course_id', 'class_id', 'title', 'body', 'due_at', 'created_at'];

    /**
     * @param list<int> $courseIds
     * @return list<array<string, mixed>>
     */
    public function forCourses(array $courseIds): array
    {
        if ($courseIds === []) {
            return [];
        }

        return $this->select('institute_assignments.*, institute_courses.title AS course_title, institute_courses.slug AS course_slug')
            ->join('institute_courses', 'institute_courses.id = institute_assignments.course_id')
            ->whereIn('institute_assignments.course_id', $courseIds)
            ->orderBy('due_at', 'ASC')
            ->orderBy('institute_assignments.id', 'DESC')
            ->findAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function forCourse(int $courseId): array
    {
        return $this->where('course_id', $courseId)->orderBy('due_at', 'ASC')->findAll();
    }
}
