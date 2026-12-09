<?php

namespace App\Models;

use CodeIgniter\Model;

class InstituteHandModel extends Model
{
    protected $table         = 'institute_hands';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['class_id', 'user_id', 'raised_at'];

    public function raised(int $classId): array
    {
        return $this->select('institute_hands.*, institute_users.name')
            ->join('institute_users', 'institute_users.id = institute_hands.user_id')
            ->where('class_id', $classId)
            ->orderBy('raised_at', 'ASC')
            ->findAll();
    }

    public function toggle(int $classId, int $userId): bool
    {
        $row = $this->where('class_id', $classId)->where('user_id', $userId)->first();
        if (is_array($row)) {
            $this->delete($row['id']);

            return false;
        }

        $this->insert([
            'class_id'  => $classId,
            'user_id'   => $userId,
            'raised_at' => date('Y-m-d H:i:s'),
        ]);

        return true;
    }
}
