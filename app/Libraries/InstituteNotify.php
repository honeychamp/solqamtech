<?php

namespace App\Libraries;

use App\Models\InstituteNotificationModel;

class InstituteNotify
{
    /**
     * @param list<int> $userIds
     */
    public function toUsers(array $userIds, string $kind, string $title, string $body, string $url = '', ?int $courseId = null): void
    {
        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if ($userIds === []) {
            return;
        }

        $now  = date('Y-m-d H:i:s');
        $rows = [];
        foreach ($userIds as $uid) {
            $rows[] = [
                'user_id'    => $uid,
                'course_id'  => $courseId,
                'kind'       => mb_substr($kind, 0, 32),
                'title'      => mb_substr($title, 0, 180),
                'body'       => mb_substr($body, 0, 400),
                'url'        => mb_substr($url, 0, 255),
                'created_at' => $now,
            ];
        }

        db_connect()->table('institute_notifications')->insertBatch($rows);
    }

    public function toUser(int $userId, string $kind, string $title, string $body, string $url = '', ?int $courseId = null): void
    {
        $this->toUsers([$userId], $kind, $title, $body, $url, $courseId);
    }

    public function toCourseStudents(int $courseId, string $kind, string $title, string $body, string $url = ''): void
    {
        $ids = [];
        foreach (db_connect()->table('institute_enrollments')
            ->select('institute_enrollments.student_id')
            ->join('institute_users', 'institute_users.id = institute_enrollments.student_id')
            ->where('institute_enrollments.course_id', $courseId)
            ->where('institute_users.role', 'student')
            ->where('institute_users.status', 'active')
            ->get()
            ->getResultArray() as $row) {
            $ids[] = (int) $row['student_id'];
        }
        $this->toUsers($ids, $kind, $title, $body, $url, $courseId);
    }

    /**
     * @return list<int>
     */
    public function adminIds(): array
    {
        $ids = [];
        foreach (db_connect()->table('institute_users')
            ->select('id')
            ->where('role', 'admin')
            ->where('status', 'active')
            ->get()
            ->getResultArray() as $row) {
            $ids[] = (int) $row['id'];
        }

        return $ids;
    }

    public function toAdmins(string $kind, string $title, string $body, string $url = '', ?int $courseId = null): void
    {
        $this->toUsers($this->adminIds(), $kind, $title, $body, $url, $courseId);
    }

    /**
     * @param array<string, mixed> $class
     */
    public function toClassHosts(array $class, string $kind, string $title, string $body, string $url = ''): void
    {
        $ids = $this->adminIds();
        $instructor = (int) ($class['instructor_id'] ?? 0);
        if ($instructor > 0) {
            $ids[] = $instructor;
        }
        $this->toUsers($ids, $kind, $title, $body, $url, isset($class['course_id']) ? (int) $class['course_id'] : null);
    }

    public function toActiveStudents(string $kind, string $title, string $body, string $url = '', ?int $courseId = null): void
    {
        $ids = [];
        foreach (db_connect()->table('institute_users')
            ->select('id')
            ->where('role', 'student')
            ->where('status', 'active')
            ->get()
            ->getResultArray() as $row) {
            $ids[] = (int) $row['id'];
        }
        $this->toUsers($ids, $kind, $title, $body, $url, $courseId);
    }
}
