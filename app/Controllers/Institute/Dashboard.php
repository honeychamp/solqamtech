<?php

namespace App\Controllers\Institute;

use App\Models\InstituteAnnouncementModel;
use App\Models\InstituteAssignmentModel;
use App\Models\InstituteAttendanceModel;
use App\Models\InstituteClassModel;
use App\Models\InstituteCourseModel;
use App\Models\InstituteEnrollmentModel;
use App\Models\InstituteRecordingModel;
use App\Models\InstituteSubmissionModel;
use CodeIgniter\HTTP\RedirectResponse;

class Dashboard extends BaseInstituteController
{
    public function index(): string|RedirectResponse
    {
        $me = $this->me();
        if (! $me) {
            return redirect()->to(base_url('institute/login'));
        }

        if ($me['role'] === 'admin') {
            return redirect()->to(admin_url());
        }

        if (! $this->isApproved($me)) {
            return $this->instituteView('waiting', [
                'title' => t('institute.waitingTitle'),
            ]);
        }

        if ($me['role'] === 'instructor') {
            $courses = model(InstituteCourseModel::class)->where('instructor_id', $me['id'])->orderBy('title', 'ASC')->findAll();
            $ids     = array_map(static fn ($c) => (int) $c['id'], $courses);
            $classes = $ids === [] ? [] : model(InstituteClassModel::class)
                ->whereIn('course_id', $ids)
                ->whereIn('status', ['scheduled', 'live'])
                ->orderBy('starts_at', 'ASC')
                ->findAll(12);
            $recaps = $ids === [] ? [] : model(InstituteClassModel::class)
                ->whereIn('course_id', $ids)
                ->where('status', 'ended')
                ->orderBy('starts_at', 'DESC')
                ->findAll(4);
            $counts  = [];
            if ($ids !== []) {
                foreach (db_connect()->table('institute_enrollments')
                    ->select('course_id, COUNT(*) AS n')
                    ->whereIn('course_id', $ids)
                    ->groupBy('course_id')
                    ->get()
                    ->getResultArray() as $row) {
                    $counts[(int) $row['course_id']] = (int) $row['n'];
                }
            }

            $due = $ids === [] ? [] : model(InstituteAssignmentModel::class)->forCourses($ids);

            return $this->instituteView('instructor/home', [
                'courses' => $courses,
                'classes' => $classes,
                'recaps'  => $recaps,
                'counts'  => $counts,
                'dueN'    => count($due),
                'title'   => t('institute.instructorHome'),
            ]);
        }

        $courses = model(InstituteEnrollmentModel::class)->coursesForStudent((int) $me['id']);
        $ids     = array_map(static fn ($c) => (int) $c['id'], $courses);
        $classes = $ids === [] ? [] : model(InstituteClassModel::class)
            ->select('institute_classes.*, institute_courses.title AS course_title, institute_users.name AS instructor_name')
            ->join('institute_courses', 'institute_courses.id = institute_classes.course_id')
            ->join('institute_users', 'institute_users.id = institute_courses.instructor_id', 'left')
            ->whereIn('institute_classes.course_id', $ids)
            ->groupStart()
                ->where('institute_classes.status', 'live')
                ->orGroupStart()
                    ->where('institute_classes.status', 'scheduled')
                    ->where('institute_classes.starts_at >=', date('Y-m-d H:i:s', strtotime('-2 hours')))
                ->groupEnd()
            ->groupEnd()
            ->orderBy('institute_classes.status', 'ASC')
            ->orderBy('institute_classes.starts_at', 'ASC')
            ->findAll(8);
        $recaps = $ids === [] ? [] : model(InstituteClassModel::class)
            ->whereIn('course_id', $ids)
            ->where('status', 'ended')
            ->orderBy('starts_at', 'DESC')
            ->findAll(4);
        $next    = null;
        foreach ($classes as $class) {
            if (($class['status'] ?? '') === 'live') {
                $next = $class;
                break;
            }
        }
        if ($next === null) {
            foreach ($classes as $class) {
                if (($class['status'] ?? '') !== 'scheduled') {
                    continue;
                }
                $ts = strtotime((string) $class['starts_at']) ?: 0;
                if ($ts >= time() - (15 * 60)) {
                    $next = $class;
                    break;
                }
            }
        }

        $recordings = [];
        if ($ids !== []) {
            $recordings = model(InstituteRecordingModel::class)
                ->select('institute_recordings.*, institute_classes.title AS class_title, institute_courses.title AS course_title')
                ->join('institute_classes', 'institute_classes.id = institute_recordings.class_id')
                ->join('institute_courses', 'institute_courses.id = institute_classes.course_id')
                ->whereIn('institute_courses.id', $ids)
                ->where('visibility', 'enrolled')
                ->orderBy('institute_recordings.created_at', 'DESC')
                ->findAll(4);
        }

        $notes = model(InstituteAnnouncementModel::class);
        if ($ids !== []) {
            $notes->groupStart()->whereIn('course_id', $ids)->orWhere('course_id', null)->groupEnd();
        } else {
            $notes->where('course_id', null);
        }

        $work = $ids === [] ? [] : model(InstituteAssignmentModel::class)->forCourses($ids);
        $mine = model(InstituteSubmissionModel::class)->mapForStudent((int) $me['id']);
        $open = 0;
        foreach ($work as $task) {
            if (! isset($mine[(int) $task['id']])) {
                $open++;
            }
        }

        $desks = [];
        foreach ($courses as $course) {
            $desks[(int) $course['id']] = inst_desk_progress(
                (int) $me['id'],
                (int) $course['id'],
                $course['certificate_issued_at'] ?? null
            );
        }

        $week = [];
        for ($i = 0; $i < 7; $i++) {
            $day = date('Y-m-d', strtotime('+' . $i . ' day'));
            $week[$day] = [];
        }
        foreach ($classes as $class) {
            $day = date('Y-m-d', strtotime((string) $class['starts_at']) ?: time());
            if (isset($week[$day])) {
                $week[$day][] = $class;
            }
        }

        $overall = 0;
        if ($desks !== []) {
            $overall = (int) round(array_sum(array_column($desks, 'pct')) / count($desks));
        }

        return $this->instituteView('student/home', [
            'courses'       => $courses,
            'classes'       => $classes,
            'recaps'        => $recaps,
            'next'          => $next,
            'recordings'    => $recordings,
            'announcements' => $notes->orderBy('created_at', 'DESC')->findAll(6),
            'progress'      => model(InstituteAttendanceModel::class)->studentProgress((int) $me['id'], $ids),
            'openWork'      => $open,
            'desks'         => $desks,
            'week'          => $week,
            'overall'       => $overall,
            'title'         => t('institute.studentHome'),
        ]);
    }
}
