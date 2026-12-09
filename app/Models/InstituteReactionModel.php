<?php

namespace App\Models;

use CodeIgniter\Model;

class InstituteReactionModel extends Model
{
    protected $table         = 'institute_reactions';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['class_id', 'user_id', 'emoji', 'created_at'];

    private const ALLOWED = ['clap', 'thumb', 'heart', 'laugh', 'wow'];

    public function push(int $classId, int $userId, string $emoji): ?array
    {
        if (! in_array($emoji, self::ALLOWED, true)) {
            return null;
        }

        $this->where('class_id', $classId)
            ->where('created_at <', date('Y-m-d H:i:s', time() - 45))
            ->delete();

        $id = (int) $this->insert([
            'class_id'   => $classId,
            'user_id'    => $userId,
            'emoji'      => $emoji,
            'created_at' => date('Y-m-d H:i:s'),
        ], true);

        return $this->select('institute_reactions.*, institute_users.name')
            ->join('institute_users', 'institute_users.id = institute_reactions.user_id')
            ->where('institute_reactions.id', $id)
            ->first();
    }

    public function recent(int $classId, int $afterId = 0): array
    {
        $builder = $this->select('institute_reactions.*, institute_users.name')
            ->join('institute_users', 'institute_users.id = institute_reactions.user_id')
            ->where('class_id', $classId)
            ->where('institute_reactions.created_at >=', date('Y-m-d H:i:s', time() - 20))
            ->orderBy('institute_reactions.id', 'ASC');

        if ($afterId > 0) {
            $builder->where('institute_reactions.id >', $afterId);
        }

        return $builder->findAll(80);
    }
}
