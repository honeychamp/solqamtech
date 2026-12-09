<?php

namespace App\Models;

use CodeIgniter\Model;

class InstituteQuestionModel extends Model
{
    protected $table         = 'institute_questions';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['course_id', 'user_id', 'body', 'answer', 'answered_at', 'created_at'];

    /**
     * @return list<array<string, mixed>>
     */
    public function forCourse(int $courseId): array
    {
        return $this->select('institute_questions.*, institute_users.name')
            ->join('institute_users', 'institute_users.id = institute_questions.user_id')
            ->where('course_id', $courseId)
            ->orderBy('institute_questions.created_at', 'DESC')
            ->findAll(40);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function latest(int $limit = 40): array
    {
        return $this->select('institute_questions.*, institute_users.name, institute_courses.title AS course_title, institute_courses.slug AS course_slug')
            ->join('institute_users', 'institute_users.id = institute_questions.user_id')
            ->join('institute_courses', 'institute_courses.id = institute_questions.course_id')
            ->orderBy('institute_questions.created_at', 'DESC')
            ->findAll($limit);
    }
}
