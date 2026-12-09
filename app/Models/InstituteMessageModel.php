<?php

namespace App\Models;

use CodeIgniter\Model;

class InstituteMessageModel extends Model
{
    protected $table         = 'institute_messages';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['class_id', 'user_id', 'body', 'kind', 'pinned', 'created_at'];

    public function forClass(int $classId, int $afterId = 0, bool $asModerator = false, int $userId = 0): array
    {
        $builder = $this->select('institute_messages.*, institute_users.name, institute_users.role')
            ->join('institute_users', 'institute_users.id = institute_messages.user_id')
            ->where('class_id', $classId)
            ->orderBy('institute_messages.id', 'ASC');

        if ($afterId > 0) {
            $builder->where('institute_messages.id >', $afterId);
        }

        if (! $asModerator && $userId > 0) {
            $builder->groupStart()
                ->where('institute_messages.kind !=', 'host')
                ->orWhere('institute_messages.user_id', $userId)
                ->groupEnd();
        }

        return $builder->findAll(200);
    }

    public function pinned(int $classId): ?array
    {
        $row = $this->select('institute_messages.*, institute_users.name')
            ->join('institute_users', 'institute_users.id = institute_messages.user_id')
            ->where('class_id', $classId)
            ->where('pinned', 1)
            ->orderBy('institute_messages.id', 'DESC')
            ->first();

        return is_array($row) ? $row : null;
    }

    public function pin(int $classId, int $messageId): void
    {
        $this->where('class_id', $classId)->set(['pinned' => 0])->update();
        $this->update($messageId, ['pinned' => 1]);
    }
}
