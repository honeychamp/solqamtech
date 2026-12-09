<?php

namespace App\Models;

use CodeIgniter\Model;

class InstituteSubmissionModel extends Model
{
    protected $table         = 'institute_submissions';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['assignment_id', 'student_id', 'body', 'created_at', 'updated_at'];

    public function forStudent(int $assignmentId, int $studentId): ?array
    {
        $row = $this->where('assignment_id', $assignmentId)->where('student_id', $studentId)->first();

        return is_array($row) ? $row : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function mapForStudent(int $studentId): array
    {
        $out = [];
        foreach ($this->where('student_id', $studentId)->findAll() as $row) {
            $out[(int) $row['assignment_id']] = $row;
        }

        return $out;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function forAssignment(int $assignmentId): array
    {
        return $this->select('institute_submissions.*, institute_users.name, institute_users.email')
            ->join('institute_users', 'institute_users.id = institute_submissions.student_id')
            ->where('assignment_id', $assignmentId)
            ->orderBy('institute_submissions.updated_at', 'DESC')
            ->findAll();
    }
}
