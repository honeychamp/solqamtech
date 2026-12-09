<?php

namespace App\Models;

use CodeIgniter\Model;

class InstituteSignalModel extends Model
{
    protected $table         = 'institute_signals';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['class_id', 'user_id', 'kind', 'created_at'];

    private const ALLOWED = ['fast', 'slow', 'confused', 'clear'];

    public function push(int $classId, int $userId, string $kind): bool
    {
        if (! in_array($kind, self::ALLOWED, true)) {
            return false;
        }

        $this->where('class_id', $classId)
            ->where('created_at <', date('Y-m-d H:i:s', time() - 180))
            ->delete();

        $this->insert([
            'class_id'   => $classId,
            'user_id'    => $userId,
            'kind'       => $kind,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return true;
    }

    /**
     * @return array{fast:int,slow:int,confused:int,clear:int,mine:?string}
     */
    public function snapshot(int $classId, int $userId): array
    {
        $since = date('Y-m-d H:i:s', time() - 90);
        $rows  = $this->where('class_id', $classId)->where('created_at >=', $since)->orderBy('id', 'DESC')->findAll(400);

        $latest = [];
        foreach ($rows as $row) {
            $uid = (int) $row['user_id'];
            if (! isset($latest[$uid])) {
                $latest[$uid] = (string) $row['kind'];
            }
        }

        $out = ['fast' => 0, 'slow' => 0, 'confused' => 0, 'clear' => 0, 'mine' => $latest[$userId] ?? null];
        foreach ($latest as $kind) {
            if (isset($out[$kind])) {
                $out[$kind]++;
            }
        }

        return $out;
    }
}
