<?php

namespace App\Models;

use CodeIgniter\Model;

class InstitutePollVoteModel extends Model
{
    protected $table         = 'institute_poll_votes';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['poll_id', 'user_id', 'choice'];

    /**
     * @return array<int, int>
     */
    public function counts(int $pollId): array
    {
        $out = [];
        foreach ($this->select('choice, COUNT(*) AS n')->where('poll_id', $pollId)->groupBy('choice')->findAll() as $row) {
            $out[(int) $row['choice']] = (int) $row['n'];
        }

        return $out;
    }
}
