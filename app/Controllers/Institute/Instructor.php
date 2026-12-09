<?php

namespace App\Controllers\Institute;

use App\Libraries\InstituteNotify;
use App\Models\InstituteAssignmentModel;
use App\Models\InstituteAttendanceModel;
use App\Models\InstituteCourseModel;
use App\Models\InstituteCoursePickModel;
use App\Models\InstituteEnrollmentModel;
use App\Models\InstituteSubmissionModel;
use CodeIgniter\HTTP\RedirectResponse;

class Instructor extends BaseInstituteController
{
    public function courses(): string
    {
        $me      = $this->me();
        $courses = model(InstituteCourseModel::class)->where('instructor_id', $me['id'])->orderBy('title', 'ASC')->findAll();
        $picks   = model(InstituteCoursePickModel::class)->forUser((int) $me['id'], 'teach');
        $mineIds = [];
        foreach ($courses as $course) {
            $mineIds[(int) $course['id']] = true;
        }
        $pending = [];
        foreach ($picks as $pick) {
            $cid = (int) $pick['course_id'];
            if (! empty($mineIds[$cid])) {
                continue;
            }
            $pending[] = $pick;
        }

        $open = model(InstituteCourseModel::class)->publishedUnassigned();
        $pendingIds = [];
        foreach ($pending as $pick) {
            $pendingIds[(int) $pick['course_id']] = true;
        }
        $open = array_values(array_filter($open, static fn ($c) => empty($pendingIds[(int) $c['id']])));

        return $this->instituteView('instructor/courses', [
            'courses' => $courses,
            'pending' => $pending,
            'open'    => $open,
            'title'   => t('institute.myCourses'),
        ]);
    }

    public function requestTeach(): RedirectResponse
    {
        $me = $this->me();
        if (! $me || ($me['role'] ?? '') !== 'instructor' || ! $this->isApproved($me)) {
            return redirect()->to(base_url('institute/dashboard'))->with('errors', ['auth' => t('institute.forbidden')]);
        }

        $courseId = (int) $this->request->getPost('course_id');
        $course   = model(InstituteCourseModel::class)->find($courseId);
        if (! is_array($course) || ($course['status'] ?? '') !== 'published') {
            return redirect()->to(base_url('institute/instructor/courses'))->with('errors', ['form' => t('institute.courseMissing')]);
        }

        $owner = (int) ($course['instructor_id'] ?? 0);
        if ($owner > 0 && $owner !== (int) $me['id']) {
            return redirect()->to(base_url('institute/instructor/courses'))->with('errors', [
                'form' => t('institute.teachBlocked', ['courses' => (string) $course['title']]),
            ]);
        }

        if ($owner === (int) $me['id']) {
            return redirect()->to(base_url('institute/instructor/courses'))->with('success', t('institute.teachAssigned'));
        }

        model(InstituteCoursePickModel::class)->savePicks((int) $me['id'], [$courseId], 'teach');
        (new InstituteNotify())->toAdmins(
            'teach_request',
            t('institute.teachRequestTitle'),
            t('institute.teachRequestBody', [
                'name'    => (string) $me['name'],
                'courses' => (string) $course['title'],
            ]),
            'admin/users/' . (int) $me['id'],
            $courseId
        );

        return redirect()->to(base_url('institute/instructor/courses'))->with('success', t('institute.teachRequestSaved'));
    }

    public function createCourse(): RedirectResponse
    {
        return redirect()->to(base_url('institute/dashboard'))->with('errors', ['auth' => t('institute.adminPublishes')]);
    }

    public function storeCourse(): RedirectResponse
    {
        return redirect()->to(base_url('institute/dashboard'))->with('errors', ['auth' => t('institute.adminPublishes')]);
    }

    public function editCourse(int $id): RedirectResponse
    {
        return redirect()->to(base_url('institute/dashboard'))->with('errors', ['auth' => t('institute.adminPublishes')]);
    }

    public function updateCourse(int $id): RedirectResponse
    {
        return redirect()->to(base_url('institute/dashboard'))->with('errors', ['auth' => t('institute.adminPublishes')]);
    }

    public function students(int $courseId): string|RedirectResponse
    {
        $me     = $this->me();
        $course = model(InstituteCourseModel::class)->find($courseId);
        if (! is_array($course) || ! $this->canAccessCourse($me, $course) || ($me['role'] === 'student')) {
            return redirect()->to(base_url('institute/dashboard'))->with('errors', ['auth' => t('institute.forbidden')]);
        }

        $held = model(InstituteAttendanceModel::class)->heldForCourse($courseId);
        $students = model(InstituteEnrollmentModel::class)->studentsForCourse($courseId);
        $desks = [];
        foreach ($students as $student) {
            $desks[(int) $student['id']] = inst_desk_progress((int) $student['id'], $courseId);
        }

        return $this->instituteView('instructor/students', [
            'course'   => $course,
            'students' => $students,
            'present'  => model(InstituteAttendanceModel::class)->presentCountsForCourse($courseId),
            'visits'   => model(InstituteAttendanceModel::class)->lastVisitsForCourse($courseId),
            'held'     => $held,
            'desks'    => $desks,
            'title'    => t('institute.courseStudents'),
        ]);
    }

    public function work(): string
    {
        $me      = $this->me();
        $courses = model(InstituteCourseModel::class)->where('instructor_id', $me['id'])->orderBy('title', 'ASC')->findAll();
        $ids     = array_map(static fn ($c) => (int) $c['id'], $courses);
        $work    = model(InstituteAssignmentModel::class)->forCourses($ids);
        $counts  = [];
        $subs    = [];
        foreach ($work as $task) {
            $id = (int) $task['id'];
            $subs[$id] = model(InstituteSubmissionModel::class)->forAssignment($id);
            $counts[$id] = count($subs[$id]);
        }

        return $this->instituteView('instructor/work', [
            'work'   => $work,
            'counts' => $counts,
            'subs'   => $subs,
            'title'  => t('institute.homework'),
        ]);
    }

    public function createClass(): RedirectResponse
    {
        return redirect()->to(base_url('institute/dashboard'))->with('errors', ['auth' => t('institute.adminPublishes')]);
    }

    public function storeClass(): RedirectResponse
    {
        return redirect()->to(base_url('institute/dashboard'))->with('errors', ['auth' => t('institute.adminPublishes')]);
    }
}
