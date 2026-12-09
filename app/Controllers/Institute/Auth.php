<?php

namespace App\Controllers\Institute;

use App\Libraries\InstituteMail;
use App\Libraries\InstituteNotify;
use App\Models\InstituteCourseModel;
use App\Models\InstituteCoursePickModel;
use App\Models\InstituteEnrollmentModel;
use App\Models\InstituteProfileModel;
use App\Models\InstituteUserModel;
use CodeIgniter\HTTP\RedirectResponse;
use Config\Institute;

class Auth extends BaseInstituteController
{
    public function login(): string|\CodeIgniter\HTTP\RedirectResponse
    {
        if (session('institute_user_id')) {
            if (session('institute_role') === 'admin') {
                return redirect()->to(admin_url());
            }

            return redirect()->to(base_url('institute/dashboard'));
        }

        return $this->instituteView('auth/login', [
            'loginEmail' => (string) (session()->getFlashdata('login_email') ?? ''),
            'title'      => t('institute.login'),
        ]);
    }

    public function attempt(): RedirectResponse
    {
        if (! $this->validate([
            'email'    => 'required|valid_email',
            'password' => 'required|min_length[8]',
        ])) {
            return redirect()->to(base_url('institute/login'))->withInput()->with('errors', $this->validator->getErrors());
        }

        $email = strtolower((string) $this->request->getPost('email'));
        $ip    = $this->request->getIPAddress();
        $key   = 'inst_login_' . md5($ip . '|' . $email);
        $hits  = (int) cache()->get($key);
        $cfg   = config(Institute::class);

        if ($hits >= $cfg->loginMaxAttempts) {
            return redirect()->to(base_url('institute/login'))->with('errors', ['auth' => t('institute.locked')]);
        }

        $users = model(InstituteUserModel::class);
        $user  = $users->findByEmail($email);
        $ok    = is_array($user) && password_verify((string) $this->request->getPost('password'), $user['password_hash']);

        if (! $ok) {
            cache()->save($key, $hits + 1, $cfg->loginWindowSeconds);

            return redirect()->to(base_url('institute/login'))->withInput()->with('errors', ['auth' => t('institute.badLogin')]);
        }

        if (($user['role'] ?? '') === 'admin') {
            return redirect()->to(admin_url());
        }

        if (($user['status'] ?? '') === 'blocked' || ! in_array($user['status'] ?? '', ['active', 'pending'], true)) {
            return redirect()->to(base_url('institute/login'))->with('errors', ['auth' => t('institute.accountInactive')]);
        }

        cache()->delete($key);
        session()->regenerate(true);
        session()->set([
            'institute_user_id' => (int) $user['id'],
            'institute_role'    => $user['role'],
        ]);

        $users->update($user['id'], ['login_attempts' => 0, 'locked_until' => null]);

        return redirect()->to(base_url('institute/dashboard'));
    }

    public function register(): string|\CodeIgniter\HTTP\RedirectResponse
    {
        if (session('institute_user_id')) {
            return redirect()->to(base_url('institute/dashboard'));
        }

        $courses = model(InstituteCourseModel::class)->published();
        $prefRole = strtolower(trim((string) $this->request->getGet('role')));
        if (! in_array($prefRole, ['student', 'instructor'], true)) {
            $prefRole = (string) old('role', 'student');
        }
        $prefCourses = $this->request->getGet('courses');
        if (is_string($prefCourses) && $prefCourses !== '') {
            $prefCourses = array_filter(array_map('intval', explode(',', $prefCourses)));
        } elseif (! is_array($prefCourses)) {
            $prefCourses = [];
        }

        return $this->instituteView('auth/register', [
            'courses'           => $courses,
            'teachableCourses'  => model(InstituteCourseModel::class)->publishedUnassigned(),
            'prefRole'          => $prefRole,
            'prefCourses'       => array_map('strval', $prefCourses),
            'title'             => t('institute.register'),
        ]);
    }

    public function store(): RedirectResponse
    {
        if (! inst_admission_open()) {
            return redirect()->to(base_url('institute/register'))->with('errors', ['form' => t('institute.admissionClosed')]);
        }

        $role = (string) $this->request->getPost('role');
        $rules = [
            'name'     => 'required|min_length[2]|max_length[120]',
            'email'    => 'required|valid_email|is_unique[institute_users.email]',
            'password' => 'required|min_length[8]|max_length[72]',
            'role'     => 'required|in_list[student,instructor]',
            'phone'    => 'permit_empty|max_length[40]',
            'interest' => 'permit_empty|max_length[240]',
        ];
        if ($role === 'instructor') {
            $rules['headline']       = 'required|min_length[8]|max_length[180]';
            $rules['bio']            = 'required|min_length[40]|max_length[2000]';
            $rules['qualification']  = 'required|min_length[12]|max_length[2000]';
            $rules['experience']     = 'required|min_length[12]|max_length[2000]';
            $rules['desks']          = 'required|min_length[4]|max_length[240]';
            $rules['portfolio_url']  = 'permit_empty|max_length[240]';
        }

        $registerUrl = base_url('institute/register?role=' . ($role === 'instructor' ? 'instructor' : 'student'));

        if (! $this->validate($rules)) {
            return redirect()->to($registerUrl)->withInput()->with('errors', $this->validator->getErrors());
        }

        $rawIds = $this->request->getPost('course_ids');
        $rawIds = is_array($rawIds) ? $rawIds : [];
        $courseIds = array_values(array_unique(array_filter(array_map('intval', $rawIds))));
        if ($courseIds === []) {
            return redirect()->to($registerUrl)->withInput()->with('errors', [
                'course_ids' => t('institute.pickCoursesRequired'),
            ]);
        }

        $coursesModel = model(InstituteCourseModel::class);
        $validIds     = [];
        if ($role === 'student') {
            foreach ($coursesModel->published() as $course) {
                $validIds[(int) $course['id']] = $course;
            }
        } else {
            foreach ($coursesModel->publishedUnassigned() as $course) {
                $validIds[(int) $course['id']] = $course;
            }
        }

        $chosen = [];
        foreach ($courseIds as $cid) {
            if (! isset($validIds[$cid])) {
                return redirect()->to($registerUrl)->withInput()->with('errors', [
                    'course_ids' => t('institute.pickCoursesInvalid'),
                ]);
            }
            $chosen[] = $cid;
        }

        $users = model(InstituteUserModel::class);
        $email = strtolower(trim((string) $this->request->getPost('email')));

        $id = $users->insert([
            'name'          => trim((string) $this->request->getPost('name')),
            'email'         => $email,
            'password_hash' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'role'          => $role,
            'status'        => 'pending',
        ], true);

        model(InstituteProfileModel::class)->insert([
            'user_id'        => $id,
            'phone'          => trim((string) $this->request->getPost('phone')),
            'headline'       => trim((string) $this->request->getPost('headline')),
            'bio'            => trim((string) $this->request->getPost('bio')),
            'qualification'  => trim((string) $this->request->getPost('qualification')),
            'experience'     => trim((string) $this->request->getPost('experience')),
            'desks'          => trim((string) $this->request->getPost('desks')),
            'portfolio_url'  => trim((string) $this->request->getPost('portfolio_url')),
            'interest'       => trim((string) $this->request->getPost('interest')),
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);

        $picks = model(InstituteCoursePickModel::class);
        if ($role === 'student') {
            $picks->savePicks((int) $id, $chosen, 'learn');
            $enroll = model(InstituteEnrollmentModel::class);
            $now    = date('Y-m-d H:i:s');
            foreach ($chosen as $courseId) {
                if (! $enroll->isEnrolled($courseId, (int) $id)) {
                    $enroll->insert([
                        'course_id'  => $courseId,
                        'student_id' => (int) $id,
                        'created_at' => $now,
                    ]);
                }
            }
        } else {
            $picks->savePicks((int) $id, $chosen, 'teach');
            $titles = [];
            foreach ($chosen as $courseId) {
                $titles[] = (string) ($validIds[$courseId]['title'] ?? ('#' . $courseId));
            }
            (new InstituteNotify())->toAdmins(
                'teach_request',
                t('institute.teachRequestTitle'),
                t('institute.teachRequestBody', [
                    'name'    => trim((string) $this->request->getPost('name')),
                    'courses' => implode(', ', $titles),
                ]),
                'admin/users/' . $id
            );
        }

        $user = $users->find($id);
        if (is_array($user)) {
            (new InstituteMail())->accountPending($user);
        }

        return redirect()
            ->to(base_url('institute/login'))
            ->with('success', t('institute.registeredPleaseLogin'))
            ->with('login_email', $email);
    }

    public function logout(): RedirectResponse
    {
        session()->remove(['institute_user_id', 'institute_role']);
        session()->regenerate(true);

        return redirect()->to(base_url('institute/login'))->with('success', t('institute.loggedOut'));
    }
}
