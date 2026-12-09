<?php

namespace App\Models;

use CodeIgniter\Model;

class InstituteLiveAskModel extends Model
{
    protected $table         = 'institute_live_asks';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['class_id', 'user_id', 'body', 'answer', 'answered_by', 'status', 'created_at', 'answered_at'];

    public function forClass(int $classId, bool $asModerator, int $userId): array
    {
        $builder = $this->select('institute_live_asks.*, institute_users.name')
            ->join('institute_users', 'institute_users.id = institute_live_asks.user_id')
            ->where('class_id', $classId)
            ->orderBy('institute_live_asks.id', 'ASC');

        if (! $asModerator) {
            $builder->groupStart()
                ->where('institute_live_asks.user_id', $userId)
                ->orWhere('institute_live_asks.status', 'answered')
                ->groupEnd();
        }

        return $builder->findAll(120);
    }
}
