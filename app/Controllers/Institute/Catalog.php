<?php

namespace App\Controllers\Institute;

use App\Models\InstituteAssignmentModel;
use App\Models\InstituteClassModel;
use App\Models\InstituteCourseModel;
use App\Models\InstituteEnrollmentModel;
use App\Models\InstituteMaterialModel;
use App\Models\InstituteModuleModel;
use App\Models\InstituteQuestionModel;

class Catalog extends BaseInstituteController
{
    public function index(): string
    {
        $courses  = model(InstituteCourseModel::class)->published();
        $upcoming = model(InstituteClassModel::class)
            ->select('institute_classes.*, institute_courses.title AS course_title, institute_courses.slug AS course_slug, institute_users.name AS instructor_name')
            ->join('institute_courses', 'institute_courses.id = institute_classes.course_id')
            ->join('institute_users', 'institute_users.id = institute_courses.instructor_id', 'left')
            ->whereIn('institute_classes.status', ['scheduled', 'live'])
            ->orderBy('starts_at', 'ASC');

        $classCounts = [];
        foreach (db_connect()->table('institute_classes')
            ->select('course_id, COUNT(*) AS class_count')
            ->groupBy('course_id')
            ->get()
            ->getResultArray() as $row) {
            $classCounts[(int) $row['course_id']] = (int) $row['class_count'];
        }

        $mine = [];
        $me   = $this->me();
        if ($me && ($me['role'] ?? '') === 'student' && ($me['status'] ?? '') === 'active') {
            foreach (model(InstituteEnrollmentModel::class)->coursesForStudent((int) $me['id']) as $row) {
                $mine[(int) $row['id']] = inst_desk_progress((int) $me['id'], (int) $row['id'], $row['certificate_issued_at'] ?? null);
            }
            $enrolledIds = array_keys($mine);
            if ($enrolledIds === []) {
                $upcoming = [];
            } else {
                $upcoming = $upcoming->whereIn('institute_classes.course_id', $enrolledIds)->findAll(12);
            }
        } else {
            $upcoming = $upcoming->findAll(12);
        }

        return $this->instituteView('catalog/index', [
            'courses'      => $courses,
            'upcoming'     => $upcoming,
            'classCounts'  => $classCounts,
            'mine'         => $mine,
            'admitHero'    => true,
            'title'        => t('institute.catalogTitle'),
        ]);
    }

    public function show(string $slug): string
    {
        $course = model(InstituteCourseModel::class)->findBySlug($slug);
        if (! is_array($course) || $course['status'] !== 'published') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $me       = $this->me();
        $enrolled = $me && model(InstituteEnrollmentModel::class)->isEnrolled((int) $course['id'], (int) $me['id']);
        $classes  = model(InstituteClassModel::class)->forCourse((int) $course['id']);
        $students  = [];
        $materials = [];
        $owns      = $me && $this->canAccessCourse($me, $course) && ($me['role'] ?? '') !== 'admin';
        if ($me && ($me['role'] ?? '') === 'instructor' && $this->canAccessCourse($me, $course)) {
            $students = model(InstituteEnrollmentModel::class)->studentsForCourse((int) $course['id']);
        }
        if ($enrolled || $students !== []) {
            $materials = model(InstituteMaterialModel::class)->forCourse((int) $course['id']);
        }

        $modules = model(InstituteModuleModel::class)->forCourse((int) $course['id']);
        if ($modules === []) {
            $cfg = (config(\Config\Institute::class)->catalog ?? [])[$course['slug']]['modules'] ?? [];
            foreach ($cfg as $i => $title) {
                $modules[] = ['sort' => $i + 1, 'title' => $title];
            }
        }

        $doneIds = [];
        $desk    = null;
        if ($enrolled && $me) {
            $doneIds = model(\App\Models\InstituteModuleDoneModel::class)->idsFor((int) $me['id'], (int) $course['id']);
            $desk    = inst_desk_progress((int) $me['id'], (int) $course['id'], null);
            $enrow   = model(InstituteEnrollmentModel::class)
                ->where('course_id', (int) $course['id'])
                ->where('student_id', (int) $me['id'])
                ->first();
            if (is_array($enrow)) {
                $desk = inst_desk_progress((int) $me['id'], (int) $course['id'], $enrow['certificate_issued_at'] ?? null);
            }
        }

        return $this->instituteView('catalog/show', [
            'course'      => $course,
            'enrolled'    => $enrolled,
            'classes'     => $classes,
            'students'    => $students,
            'materials'   => $materials,
            'modules'     => $modules,
            'doneIds'     => $doneIds,
            'desk'        => $desk,
            'questions'   => ($enrolled || $owns) ? model(InstituteQuestionModel::class)->forCourse((int) $course['id']) : [],
            'assignments' => ($enrolled || $owns) ? model(InstituteAssignmentModel::class)->forCourse((int) $course['id']) : [],
            'related'     => model(InstituteCourseModel::class)->relatedPublished((int) $course['id'], 3),
            'title'       => $course['title'] . ' | ' . t('institute.title'),
        ]);
    }
}
