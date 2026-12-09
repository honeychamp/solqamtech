<?php

namespace App\Models;

use CodeIgniter\Model;

class InstituteCourseModel extends Model
{
    protected $table         = 'institute_courses';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['instructor_id', 'title', 'slug', 'summary', 'description', 'level', 'hours', 'language', 'prerequisites', 'outcomes', 'track', 'status'];

    public function published(): array
    {
        return $this->select('institute_courses.*, institute_users.name AS instructor_name')
            ->join('institute_users', 'institute_users.id = institute_courses.instructor_id', 'left')
            ->where('institute_courses.status', 'published')
            ->orderBy('institute_courses.title', 'ASC')
            ->findAll();
    }

    /**
     * Published courses with no instructor yet (available to claim / teach).
     *
     * @return list<array<string, mixed>>
     */
    public function publishedUnassigned(): array
    {
        return $this->where('status', 'published')
            ->groupStart()
                ->where('instructor_id', null)
                ->orWhere('instructor_id', 0)
            ->groupEnd()
            ->orderBy('title', 'ASC')
            ->findAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function relatedPublished(int $exceptId, int $limit = 3): array
    {
        return $this->select('institute_courses.*, institute_users.name AS instructor_name')
            ->join('institute_users', 'institute_users.id = institute_courses.instructor_id', 'left')
            ->where('institute_courses.status', 'published')
            ->where('institute_courses.id !=', $exceptId)
            ->orderBy('institute_courses.title', 'ASC')
            ->findAll($limit);
    }

    public function findBySlug(string $slug): ?array
    {
        $row = $this->select('institute_courses.*, institute_users.name AS instructor_name, institute_users.email AS instructor_email, institute_profiles.headline AS instructor_headline, institute_profiles.bio AS instructor_bio, institute_profiles.phone AS instructor_phone')
            ->join('institute_users', 'institute_users.id = institute_courses.instructor_id', 'left')
            ->join('institute_profiles', 'institute_profiles.user_id = institute_users.id', 'left')
            ->where('institute_courses.slug', $slug)
            ->first();

        return is_array($row) ? $row : null;
    }

    public function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        helper('url');
        $base = url_title($title, '-', true) ?: 'course';
        $slug = $base;
        $n    = 2;
        while (true) {
            $builder = db_connect()->table($this->table)->where('slug', $slug);
            if ($ignoreId) {
                $builder->where('id !=', $ignoreId);
            }
            if ($builder->countAllResults() === 0) {
                return $slug;
            }
            $slug = $base . '-' . $n;
            $n++;
        }
    }
}
