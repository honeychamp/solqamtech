<?php

namespace App\Models;

use CodeIgniter\Model;

class InstituteClassModel extends Model
{
    protected $table         = 'institute_classes';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'course_id', 'title', 'agenda', 'recap_notes', 'lecture_transcript', 'lecture_points',
        'starts_at', 'ends_at', 'room_code', 'status',
    ];

    public function withCourse(int $id): ?array
    {
        $row = $this->select('institute_classes.*, institute_courses.title AS course_title, institute_courses.instructor_id, institute_courses.slug AS course_slug, institute_users.name AS instructor_name')
            ->join('institute_courses', 'institute_courses.id = institute_classes.course_id')
            ->join('institute_users', 'institute_users.id = institute_courses.instructor_id', 'left')
            ->where('institute_classes.id', $id)
            ->first();

        return is_array($row) ? $row : null;
    }

    public function forCourse(int $courseId): array
    {
        return $this->where('course_id', $courseId)->orderBy('starts_at', 'ASC')->findAll();
    }
}
