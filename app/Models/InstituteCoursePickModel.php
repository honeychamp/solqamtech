<?php

namespace App\Models;

use CodeIgniter\Model;

class InstituteCoursePickModel extends Model
{
    protected $table         = 'institute_course_picks';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['user_id', 'course_id', 'kind', 'created_at'];

    /**
     * @param list<int> $courseIds
     */
    public function savePicks(int $userId, array $courseIds, string $kind): void
    {
        $kind = $kind === 'teach' ? 'teach' : 'learn';
        $now  = date('Y-m-d H:i:s');
        foreach (array_unique(array_map('intval', $courseIds)) as $courseId) {
            if ($courseId < 1) {
                continue;
            }
            $exists = $this->where('user_id', $userId)
                ->where('course_id', $courseId)
                ->where('kind', $kind)
                ->first();
            if (is_array($exists)) {
                continue;
            }
            $this->insert([
                'user_id'    => $userId,
                'course_id'  => $courseId,
                'kind'       => $kind,
                'created_at' => $now,
            ]);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function forUser(int $userId, string $kind): array
    {
        return $this->select('institute_course_picks.*, institute_courses.title, institute_courses.slug, institute_courses.status, institute_courses.instructor_id, instructors.name AS instructor_name')
            ->join('institute_courses', 'institute_courses.id = institute_course_picks.course_id')
            ->join('institute_users AS instructors', 'instructors.id = institute_courses.instructor_id', 'left')
            ->where('institute_course_picks.user_id', $userId)
            ->where('institute_course_picks.kind', $kind)
            ->orderBy('institute_courses.title', 'ASC')
            ->findAll();
    }

    /**
     * @return list<int>
     */
    public function courseIdsForUser(int $userId, string $kind): array
    {
        $rows = $this->select('course_id')
            ->where('user_id', $userId)
            ->where('kind', $kind)
            ->findAll();

        return array_map(static fn ($r) => (int) $r['course_id'], $rows);
    }

    /**
     * Assign teach picks to courses that are free or already this instructor.
     *
     * @return array{assigned: list<string>, blocked: list<string>}
     */
    public function assignTeachPicks(int $userId): array
    {
        $assigned = [];
        $blocked  = [];
        $courses  = model(InstituteCourseModel::class);
        foreach ($this->forUser($userId, 'teach') as $pick) {
            $courseId = (int) $pick['course_id'];
            $course   = $courses->find($courseId);
            if (! is_array($course)) {
                continue;
            }
            $current = (int) ($course['instructor_id'] ?? 0);
            if ($current === $userId) {
                $assigned[] = (string) $course['title'];
                continue;
            }
            if ($current > 0 && $current !== $userId) {
                $blocked[] = (string) $course['title'];
                continue;
            }
            $courses->update($courseId, ['instructor_id' => $userId]);
            $assigned[] = (string) $course['title'];
        }

        return ['assigned' => $assigned, 'blocked' => $blocked];
    }
}
