<?php

namespace App\Models;

use CodeIgniter\Model;

class InstituteNotificationModel extends Model
{
    protected $table         = 'institute_notifications';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['user_id', 'course_id', 'kind', 'title', 'body', 'url', 'read_at', 'created_at'];

    public function forUser(int $userId, int $limit = 40): array
    {
        return $this->where('user_id', $userId)->orderBy('id', 'DESC')->findAll($limit);
    }

    public function unreadCount(int $userId): int
    {
        return $this->where('user_id', $userId)->where('read_at', null)->countAllResults();
    }

    public function markRead(int $userId, int $id): void
    {
        $this->where('id', $id)->where('user_id', $userId)->set(['read_at' => date('Y-m-d H:i:s')])->update();
    }

    public function markAll(int $userId): void
    {
        $this->where('user_id', $userId)->where('read_at', null)->set(['read_at' => date('Y-m-d H:i:s')])->update();
    }
}
