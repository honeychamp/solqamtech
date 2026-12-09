<?php

namespace App\Models;

use CodeIgniter\Model;

class InstituteEnrollmentModel extends Model
{
    protected $table         = 'institute_enrollments';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['course_id', 'student_id', 'created_at', 'certificate_issued_at'];

    public function isEnrolled(int $courseId, int $studentId): bool
    {
        return $this->where('course_id', $courseId)->where('student_id', $studentId)->first() !== null;
    }

    public function studentsForCourse(int $courseId): array
    {
        return $this->select('institute_users.id, institute_users.name, institute_users.email, institute_enrollments.created_at AS enrolled_at, institute_profiles.phone')
            ->join('institute_users', 'institute_users.id = institute_enrollments.student_id')
            ->join('institute_profiles', 'institute_profiles.user_id = institute_users.id', 'left')
            ->where('institute_enrollments.course_id', $courseId)
            ->orderBy('institute_users.name', 'ASC')
            ->findAll();
    }

    public function coursesForStudent(int $studentId): array
    {
        return $this->select('institute_courses.*, institute_users.name AS instructor_name, institute_enrollments.id AS enrollment_id, institute_enrollments.certificate_issued_at')
            ->join('institute_courses', 'institute_courses.id = institute_enrollments.course_id')
            ->join('institute_users', 'institute_users.id = institute_courses.instructor_id', 'left')
            ->where('institute_enrollments.student_id', $studentId)
            ->orderBy('institute_courses.title', 'ASC')
            ->findAll();
    }
}
