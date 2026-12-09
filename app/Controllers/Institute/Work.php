<?php

namespace App\Controllers\Institute;

use App\Models\InstituteAssignmentModel;
use App\Models\InstituteAttendanceModel;
use App\Models\InstituteClassModel;
use App\Models\InstituteCourseModel;
use App\Models\InstituteEnrollmentModel;
use App\Models\InstituteSubmissionModel;
use CodeIgniter\HTTP\RedirectResponse;

class Work extends BaseInstituteController
{
    public function homework(): string|RedirectResponse
    {
        $me = $this->me();
        if (! $me || ! $this->isApproved($me)) {
            return redirect()->to(base_url('institute/dashboard'));
        }

        $ids = $this->courseIds($me);
        $work = model(InstituteAssignmentModel::class)->forCourses($ids);
        $mine = ($me['role'] ?? '') === 'student'
            ? model(InstituteSubmissionModel::class)->mapForStudent((int) $me['id'])
            : [];

        return $this->instituteView('work/homework', [
            'work'  => $work,
            'mine'  => $mine,
            'title' => t('institute.homework'),
        ]);
    }

    public function submit(int $id): RedirectResponse
    {
        $me = $this->me();
        if (! $me || ($me['role'] ?? '') !== 'student' || ! $this->isApproved($me)) {
            return redirect()->to(base_url('institute/dashboard'))->with('errors', ['auth' => t('institute.studentsOnly')]);
        }

        $task = model(InstituteAssignmentModel::class)->find($id);
        if (! is_array($task) || ! model(InstituteEnrollmentModel::class)->isEnrolled((int) $task['course_id'], (int) $me['id'])) {
            return redirect()->to(base_url('institute/work'))->with('errors', ['form' => t('institute.forbidden')]);
        }

        $body = trim((string) $this->request->getPost('body'));
        if ($body === '' || mb_strlen($body) < 12 || mb_strlen($body) > 4000) {
            return redirect()->to(base_url('institute/work'))->withInput()->with('errors', ['form' => t('institute.homeworkNeed')]);
        }

        $subs = model(InstituteSubmissionModel::class);
        $row  = $subs->forStudent($id, (int) $me['id']);
        $now  = date('Y-m-d H:i:s');
        if (is_array($row)) {
            $subs->update((int) $row['id'], ['body' => $body, 'updated_at' => $now]);
        } else {
            $subs->insert([
                'assignment_id' => $id,
                'student_id'    => (int) $me['id'],
                'body'          => $body,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }

        return redirect()->to(base_url('institute/work'))->with('success', t('institute.homeworkSaved'));
    }

    public function timetable(): string|RedirectResponse
    {
        $me = $this->me();
        if (! $me || ! $this->isApproved($me)) {
            return redirect()->to(base_url('institute/dashboard'));
        }

        $ids = $this->courseIds($me);
        $classes = $ids === [] ? [] : model(InstituteClassModel::class)
            ->select('institute_classes.*, institute_courses.title AS course_title, institute_courses.slug AS course_slug')
            ->join('institute_courses', 'institute_courses.id = institute_classes.course_id')
            ->whereIn('institute_classes.course_id', $ids)
            ->orderBy('starts_at', 'ASC')
            ->findAll(80);

        $progress = ['held' => 0, 'present' => 0];
        if (($me['role'] ?? '') === 'student') {
            $progress = model(InstituteAttendanceModel::class)->studentProgress((int) $me['id'], $ids);
        }

        return $this->instituteView('work/timetable', [
            'classes'  => $classes,
            'progress' => $progress,
            'title'    => t('institute.timetable'),
        ]);
    }

    public function certificate(int $enrollmentId): string|RedirectResponse
    {
        $me = $this->me();
        if (! $me || ! $this->isApproved($me)) {
            return redirect()->to(base_url('institute/dashboard'));
        }

        $row = db_connect()->table('institute_enrollments')
            ->select('institute_enrollments.*, institute_users.name AS student_name, institute_courses.title AS course_title')
            ->join('institute_users', 'institute_users.id = institute_enrollments.student_id')
            ->join('institute_courses', 'institute_courses.id = institute_enrollments.course_id')
            ->where('institute_enrollments.id', $enrollmentId)
            ->get()
            ->getRowArray();
        if (! is_array($row)) {
            return redirect()->to(base_url('institute/dashboard'))->with('errors', ['auth' => t('institute.forbidden')]);
        }

        $admin = ($me['role'] ?? '') === 'admin';
        $owner = (int) $row['student_id'] === (int) $me['id'];
        if (! $admin && ! $owner) {
            return redirect()->to(base_url('institute/dashboard'))->with('errors', ['auth' => t('institute.forbidden')]);
        }
        if (empty($row['certificate_issued_at'])) {
            return redirect()->to(base_url('institute/dashboard'))->with('errors', ['form' => t('institute.certNotIssued')]);
        }

        return $this->instituteView('work/certificate', [
            'row'   => $row,
            'title' => t('institute.certTitle', ['course' => $row['course_title']]),
        ]);
    }

    /**
     * @param array<string, mixed> $me
     * @return list<int>
     */
    private function courseIds(array $me): array
    {
        if (($me['role'] ?? '') === 'instructor') {
            $rows = model(InstituteCourseModel::class)->where('instructor_id', (int) $me['id'])->findAll();

            return array_map(static fn ($c) => (int) $c['id'], $rows);
        }

        $rows = model(InstituteEnrollmentModel::class)->coursesForStudent((int) $me['id']);

        return array_map(static fn ($c) => (int) $c['id'], $rows);
    }
}
