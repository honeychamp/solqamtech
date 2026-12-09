<?php

namespace App\Models;

use CodeIgniter\Model;

class InstituteModuleDoneModel extends Model
{
    protected $table         = 'institute_module_done';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['module_id', 'user_id', 'done_at'];

    /**
     * @return list<int>
     */
    public function idsFor(int $userId, int $courseId): array
    {
        $rows = $this->select('institute_module_done.module_id')
            ->join('institute_modules', 'institute_modules.id = institute_module_done.module_id')
            ->where('institute_module_done.user_id', $userId)
            ->where('institute_modules.course_id', $courseId)
            ->findAll();

        return array_map(static fn ($row) => (int) $row['module_id'], $rows);
    }

    public function toggle(int $moduleId, int $userId): bool
    {
        $row = $this->where('module_id', $moduleId)->where('user_id', $userId)->first();
        if (is_array($row)) {
            $this->delete((int) $row['id']);

            return false;
        }

        $this->insert([
            'module_id' => $moduleId,
            'user_id'   => $userId,
            'done_at'   => date('Y-m-d H:i:s'),
        ]);

        return true;
    }

    /**
     * @return array<int, int>
     */
    public function countsForCourse(int $courseId): array
    {
        $out  = [];
        $rows = db_connect()->table('institute_module_done')
            ->select('institute_module_done.user_id, COUNT(*) AS n')
            ->join('institute_modules', 'institute_modules.id = institute_module_done.module_id')
            ->where('institute_modules.course_id', $courseId)
            ->groupBy('institute_module_done.user_id')
            ->get()
            ->getResultArray();
        foreach ($rows as $row) {
            $out[(int) $row['user_id']] = (int) $row['n'];
        }

        return $out;
    }
}
