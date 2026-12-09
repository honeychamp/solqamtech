<?php

namespace App\Models;

use CodeIgniter\Model;

class InstituteProfileModel extends Model
{
    protected $table         = 'institute_profiles';
    protected $primaryKey    = 'user_id';
    protected $useAutoIncrement = false;
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'user_id', 'phone', 'headline', 'bio', 'photo_path',
        'qualification', 'experience', 'desks', 'portfolio_url', 'interest',
    ];
}
