<?php

namespace App\Models;

use CodeIgniter\Model;

class InstitutePollModel extends Model
{
    protected $table         = 'institute_polls';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['class_id', 'user_id', 'question', 'options', 'status', 'created_at'];

    public function openForClass(int $classId): ?array
    {
        $row = $this->where('class_id', $classId)->where('status', 'open')->orderBy('id', 'DESC')->first();

        return is_array($row) ? $this->decode($row) : null;
    }

    public function latestForClass(int $classId): ?array
    {
        $row = $this->where('class_id', $classId)->orderBy('id', 'DESC')->first();

        return is_array($row) ? $this->decode($row) : null;
    }

    /**
     * @param list<string> $options
     */
    public function openPoll(int $classId, int $userId, string $question, array $options): int
    {
        $this->where('class_id', $classId)->where('status', 'open')->set(['status' => 'closed'])->update();

        return (int) $this->insert([
            'class_id'   => $classId,
            'user_id'    => $userId,
            'question'   => $question,
            'options'    => json_encode(array_values($options), JSON_UNESCAPED_UNICODE),
            'status'     => 'open',
            'created_at' => date('Y-m-d H:i:s'),
        ], true);
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(int $classId, int $userId): array
    {
        $poll = $this->openForClass($classId) ?? $this->latestForClass($classId);
        if (! is_array($poll)) {
            return [];
        }

        $votes = model(InstitutePollVoteModel::class)->counts((int) $poll['id']);
        $mine  = model(InstitutePollVoteModel::class)
            ->where('poll_id', (int) $poll['id'])
            ->where('user_id', $userId)
            ->first();

        $tally = [];
        foreach ($poll['options'] as $i => $_) {
            $tally[] = (int) ($votes[$i] ?? 0);
        }

        return [
            'id'       => (int) $poll['id'],
            'question' => $poll['question'],
            'options'  => $poll['options'],
            'status'   => $poll['status'],
            'votes'    => $tally,
            'mine'     => is_array($mine) ? (int) $mine['choice'] : null,
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    public function decode(array $row): array
    {
        $opts = json_decode((string) ($row['options'] ?? '[]'), true);
        $row['options'] = is_array($opts) ? array_values(array_map('strval', $opts)) : [];

        return $row;
    }
}
