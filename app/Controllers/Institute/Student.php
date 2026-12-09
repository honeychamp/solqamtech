<?php

namespace App\Controllers\Institute;

use App\Models\InstituteCourseModel;
use App\Models\InstituteCoursePickModel;
use App\Models\InstituteEnrollmentModel;
use App\Models\InstituteQuestionModel;
use CodeIgniter\HTTP\RedirectResponse;

class Student extends BaseInstituteController
{
    public function enroll(int $courseId): RedirectResponse
    {
        $me = $this->me();
        if (! $me || $me['role'] !== 'student') {
            return redirect()->to(base_url('institute/dashboard'))->with('errors', ['auth' => t('institute.studentsOnly')]);
        }
        if (! $this->isApproved($me)) {
            return redirect()->to(base_url('institute/dashboard'));
        }
        if (! inst_admission_open()) {
            return redirect()->to(base_url('institute'))->with('errors', ['form' => t('institute.admissionClosedEnrol')]);
        }

        $course = model(InstituteCourseModel::class)->find($courseId);
        if (! is_array($course) || $course['status'] !== 'published') {
            return redirect()->to(base_url('institute'))->with('errors', ['form' => t('institute.courseMissing')]);
        }

        $enroll = model(InstituteEnrollmentModel::class);
        if (! $enroll->isEnrolled($courseId, (int) $me['id'])) {
            $enroll->insert([
                'course_id'  => $courseId,
                'student_id' => (int) $me['id'],
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }
        model(InstituteCoursePickModel::class)->savePicks((int) $me['id'], [$courseId], 'learn');

        (new \App\Libraries\InstituteNotify())->toUser(
            (int) $me['id'],
            'enrol',
            $course['title'],
            t('institute.enrolled'),
            'institute/courses/' . $course['slug'],
            $courseId
        );

        return redirect()->to(base_url('institute/courses/' . $course['slug']))->with('success', t('institute.enrolled'));
    }

    public function ask(int $courseId): RedirectResponse
    {
        $me = $this->me();
        $course = model(InstituteCourseModel::class)->find($courseId);
        if (! $me || ! is_array($course) || ! $this->isApproved($me) || ! $this->canAccessCourse($me, $course)) {
            return redirect()->to(base_url('institute/dashboard'))->with('errors', ['auth' => t('institute.forbidden')]);
        }

        $body = trim((string) $this->request->getPost('body'));
        if ($body === '' || mb_strlen($body) < 8 || mb_strlen($body) > 1000) {
            return redirect()->to(base_url('institute/courses/' . $course['slug']))->withInput()->with('errors', ['form' => t('institute.questionNeed')]);
        }

        model(InstituteQuestionModel::class)->insert([
            'course_id'  => $courseId,
            'user_id'    => (int) $me['id'],
            'body'       => $body,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(base_url('institute/courses/' . $course['slug']))->with('success', t('institute.questionSaved'));
    }
}
