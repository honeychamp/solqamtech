<?php

namespace App\Controllers;

use App\Models\InstituteClassModel;
use App\Models\InstituteCourseModel;

class Home extends BaseController
{
    public function index(): string
    {
        $instCourses  = [];
        $instUpcoming = [];

        try {
            $instCourses  = model(InstituteCourseModel::class)->published();
            $instUpcoming = model(InstituteClassModel::class)
                ->select('institute_classes.*, institute_courses.title AS course_title, institute_courses.slug AS course_slug')
                ->join('institute_courses', 'institute_courses.id = institute_classes.course_id')
                ->where('institute_courses.status', 'published')
                ->whereIn('institute_classes.status', ['scheduled', 'live'])
                ->where('starts_at >=', date('Y-m-d H:i:s', strtotime('-2 hours')))
                ->orderBy('starts_at', 'ASC')
                ->findAll(3);
        } catch (\Throwable $e) {
            log_message('error', 'Homepage Institute data: ' . $e->getMessage());
        }

        return $this->render('home/index', [
            'title'         => t('meta.homeTitle'),
            'description'   => t('meta.homeDesc'),
            'instCourses'   => $instCourses,
            'instUpcoming'  => $instUpcoming,
        ]);
    }
}
