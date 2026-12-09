<?php

namespace App\Models;

use CodeIgniter\Model;

class InstituteClassNoteModel extends Model
{
    protected $table         = 'institute_class_notes';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['class_id', 'user_id', 'body', 'updated_at'];

    public function forUser(int $classId, int $userId): string
    {
        $row = $this->where('class_id', $classId)->where('user_id', $userId)->first();

        return is_array($row) ? (string) ($row['body'] ?? '') : '';
    }

    public function saveFor(int $classId, int $userId, string $body): void
    {
        $body = mb_substr($body, 0, 8000);
        $row  = $this->where('class_id', $classId)->where('user_id', $userId)->first();
        $now  = date('Y-m-d H:i:s');

        if (is_array($row)) {
            $this->update((int) $row['id'], ['body' => $body, 'updated_at' => $now]);

            return;
        }

        $this->insert([
            'class_id'   => $classId,
            'user_id'    => $userId,
            'body'       => $body,
            'updated_at' => $now,
        ]);
    }
}
