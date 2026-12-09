<?php

namespace App\Models;

use CodeIgniter\Model;

class InstituteAttendanceModel extends Model
{
    protected $table         = 'institute_attendance';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['class_id', 'user_id', 'admit_status', 'joined_at', 'left_at', 'last_seen'];

    public function markJoin(int $classId, int $userId, string $admit = 'admitted'): void
    {
        $now  = date('Y-m-d H:i:s');
        $open = $this->where('class_id', $classId)
            ->where('user_id', $userId)
            ->where('left_at', null)
            ->orderBy('id', 'DESC')
            ->first();

        if (is_array($open)) {
            $patch = ['last_seen' => $now];
            if ($admit === 'admitted' && ($open['admit_status'] ?? '') !== 'admitted') {
                $patch['admit_status'] = 'admitted';
                $patch['joined_at']    = $now;
            }
            $this->update((int) $open['id'], $patch);

            return;
        }

        $this->insert([
            'class_id'     => $classId,
            'user_id'      => $userId,
            'admit_status' => $admit,
            'joined_at'    => $now,
            'last_seen'    => $now,
        ]);
    }

    public function markLeave(int $classId, int $userId): void
    {
        $this->where('class_id', $classId)
            ->where('user_id', $userId)
            ->where('left_at', null)
            ->set(['left_at' => date('Y-m-d H:i:s')])
            ->update();
    }

    public function roster(int $classId): array
    {
        $rows = $this->select('institute_attendance.*, institute_users.name, institute_users.role')
            ->join('institute_users', 'institute_users.id = institute_attendance.user_id')
            ->where('class_id', $classId)
            ->orderBy('joined_at', 'ASC')
            ->findAll();

        $cut = time() - 90;
        foreach ($rows as &$row) {
            $seen = ! empty($row['last_seen']) ? (strtotime((string) $row['last_seen']) ?: 0) : 0;
            $open = empty($row['left_at']);
            $admitted = ($row['admit_status'] ?? 'admitted') === 'admitted';
            $row['pending'] = ($row['admit_status'] ?? '') === 'pending' && $open;
            $row['present'] = $admitted && $open && ($seen === 0 || $seen >= $cut);
        }
        unset($row);

        return $rows;
    }

    /**
     * @return list<int>
     */
    public function presentUserIds(int $classId): array
    {
        $ids = [];
        foreach ($this->select('user_id')->where('class_id', $classId)->findAll() as $row) {
            $ids[] = (int) $row['user_id'];
        }

        return array_values(array_unique($ids));
    }

    /**
     * @param list<int> $courseIds
     * @return array{held: int, present: int}
     */
    public function studentProgress(int $studentId, array $courseIds): array
    {
        if ($courseIds === []) {
            return ['held' => 0, 'present' => 0];
        }

        $held = db_connect()->table('institute_classes')
            ->whereIn('course_id', $courseIds)
            ->whereIn('status', ['ended', 'live'])
            ->countAllResults();

        $present = db_connect()->table('institute_attendance')
            ->select('institute_attendance.class_id')
            ->join('institute_classes', 'institute_classes.id = institute_attendance.class_id')
            ->where('institute_attendance.user_id', $studentId)
            ->whereIn('institute_classes.course_id', $courseIds)
            ->whereIn('institute_classes.status', ['ended', 'live'])
            ->groupBy('institute_attendance.class_id')
            ->get()
            ->getResultArray();

        return ['held' => $held, 'present' => count($present)];
    }

    /**
     * @return array<int, int>
     */
    public function presentCountsForCourse(int $courseId): array
    {
        $out = [];
        $rows = db_connect()->table('institute_attendance')
            ->select('institute_attendance.user_id, COUNT(DISTINCT institute_attendance.class_id) AS n')
            ->join('institute_classes', 'institute_classes.id = institute_attendance.class_id')
            ->where('institute_classes.course_id', $courseId)
            ->whereIn('institute_classes.status', ['ended', 'live'])
            ->groupBy('institute_attendance.user_id')
            ->get()
            ->getResultArray();
        foreach ($rows as $row) {
            $out[(int) $row['user_id']] = (int) $row['n'];
        }

        return $out;
    }

    /**
     * @return 'pending'|'admitted'|'denied'
     */
    public function requestJoin(int $classId, int $userId): string
    {
        $row = $this->where('class_id', $classId)
            ->where('user_id', $userId)
            ->orderBy('id', 'DESC')
            ->first();
        if (is_array($row) && empty($row['left_at'])) {
            $status = (string) ($row['admit_status'] ?? 'admitted');
            $this->update((int) $row['id'], ['last_seen' => date('Y-m-d H:i:s')]);

            return in_array($status, ['pending', 'admitted', 'denied'], true) ? $status : 'admitted';
        }

        $this->insert([
            'class_id'     => $classId,
            'user_id'      => $userId,
            'admit_status' => 'pending',
            'joined_at'    => date('Y-m-d H:i:s'),
            'last_seen'    => date('Y-m-d H:i:s'),
        ]);

        return 'new';
    }

    public function setAdmit(int $classId, int $userId, string $status): bool
    {
        if (! in_array($status, ['admitted', 'denied'], true)) {
            return false;
        }
        $row = $this->where('class_id', $classId)
            ->where('user_id', $userId)
            ->where('left_at', null)
            ->orderBy('id', 'DESC')
            ->first();
        if (! is_array($row)) {
            return false;
        }
        $patch = ['admit_status' => $status, 'last_seen' => date('Y-m-d H:i:s')];
        if ($status === 'admitted') {
            $patch['joined_at'] = date('Y-m-d H:i:s');
        }
        $this->update((int) $row['id'], $patch);

        return true;
    }

    public function statusFor(int $classId, int $userId): string
    {
        $row = $this->where('class_id', $classId)
            ->where('user_id', $userId)
            ->orderBy('id', 'DESC')
            ->first();
        if (! is_array($row) || ! empty($row['left_at'])) {
            return 'none';
        }

        return (string) ($row['admit_status'] ?? 'admitted');
    }

    /**
     * @return array<int, array{joined_at:?string, left_at:?string, class_title:string}>
     */
    public function lastVisitsForCourse(int $courseId): array
    {
        $out  = [];
        $rows = db_connect()->table('institute_attendance')
            ->select('institute_attendance.user_id, institute_attendance.joined_at, institute_attendance.left_at, institute_classes.title AS class_title')
            ->join('institute_classes', 'institute_classes.id = institute_attendance.class_id')
            ->where('institute_classes.course_id', $courseId)
            ->orderBy('institute_attendance.id', 'DESC')
            ->get()
            ->getResultArray();
        foreach ($rows as $row) {
            $uid = (int) $row['user_id'];
            if (isset($out[$uid])) {
                continue;
            }
            $out[$uid] = [
                'joined_at'   => $row['joined_at'] ?? null,
                'left_at'     => $row['left_at'] ?? null,
                'class_title' => (string) ($row['class_title'] ?? ''),
            ];
        }

        return $out;
    }

    public function heldForCourse(int $courseId): int
    {
        return db_connect()->table('institute_classes')
            ->where('course_id', $courseId)
            ->whereIn('status', ['ended', 'live'])
            ->countAllResults();
    }
}
