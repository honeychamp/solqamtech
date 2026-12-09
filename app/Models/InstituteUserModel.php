<?php

namespace App\Models;

use CodeIgniter\Model;

class InstituteUserModel extends Model
{
    protected $table            = 'institute_users';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'name', 'email', 'password_hash', 'role', 'status', 'login_attempts', 'locked_until',
    ];

    public function findByEmail(string $email): ?array
    {
        $row = $this->where('email', strtolower($email))->first();

        return is_array($row) ? $row : null;
    }

    public function withProfile(int $id): ?array
    {
        $row = $this->select('institute_users.*, institute_profiles.phone, institute_profiles.headline, institute_profiles.bio, institute_profiles.photo_path, institute_profiles.qualification, institute_profiles.experience, institute_profiles.desks, institute_profiles.portfolio_url, institute_profiles.interest')
            ->join('institute_profiles', 'institute_profiles.user_id = institute_users.id', 'left')
            ->where('institute_users.id', $id)
            ->first();

        return is_array($row) ? $row : null;
    }
}
