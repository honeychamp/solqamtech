<?php

namespace App\Controllers\Institute;

use App\Models\InstituteAssignmentModel;
use App\Models\InstituteAttendanceModel;
use App\Models\InstituteCourseModel;
use App\Models\InstituteEnrollmentModel;
use App\Models\InstituteSubmissionModel;
use CodeIgniter\HTTP\RedirectResponse;

class Instructor extends BaseInstituteController
{
    public function courses(): string
    {
        $me      = $this->me();
        $courses = model(InstituteCourseModel::class)->where('instructor_id', $me['id'])->orderBy('title', 'ASC')->findAll();

        return $this->instituteView('instructor/courses', [
            'courses' => $courses,
            'title'   => t('institute.myCourses'),
        ]);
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
