<?php

namespace App\Controllers\Institute;

use App\Libraries\InstituteMail;
use App\Libraries\InstituteNotify;
use App\Libraries\InstituteStore;
use App\Libraries\LeadStore;
use App\Libraries\SiteStore;
use App\Models\InstituteProfileModel;
use App\Models\InstituteAnnouncementModel;
use App\Models\InstituteAssignmentModel;
use App\Models\InstituteAttendanceModel;
use App\Models\InstituteClassModel;
use App\Models\InstituteCourseModel;
use App\Models\InstituteEnrollmentModel;
use App\Models\InstituteMaterialModel;
use App\Models\InstituteModuleModel;
use App\Models\InstituteQuestionModel;
use App\Models\InstituteRecordingModel;
use App\Models\InstituteSubmissionModel;
use App\Models\InstituteUserModel;
use CodeIgniter\HTTP\RedirectResponse;

class Admin extends BaseInstituteController
{
    public function home(): string
    {
        $db = db_connect();

        $count = static function (string $table, array $where = []) use ($db): int {
            $builder = $db->table($table);
            foreach ($where as $col => $val) {
                $builder->where($col, $val);
            }

            return $builder->countAllResults();
        };

        $upcoming = model(InstituteClassModel::class)
            ->select('institute_classes.*, institute_courses.title AS course_title')
            ->join('institute_courses', 'institute_courses.id = institute_classes.course_id')
            ->whereIn('institute_classes.status', ['scheduled', 'live'])
            ->orderBy('starts_at', 'ASC')
            ->findAll(8);

        return $this->instituteView('admin/home', [
            'counts'  => [
                'users'        => $count('institute_users'),
                'students'     => $count('institute_users', ['role' => 'student']),
                'instructors'  => $count('institute_users', ['role' => 'instructor']),
                'pending'      => $count('institute_users', ['status' => 'pending']),
                'courses'      => $count('institute_courses'),
                'published'    => $count('institute_courses', ['status' => 'published']),
                'classes'      => $count('institute_classes'),
                'live'         => $count('institute_classes', ['status' => 'live']),
                'recordings'   => $count('institute_recordings'),
                'enrollments'  => $count('institute_enrollments'),
                'leads'        => (new LeadStore())->count(),
            ],
            'pending'  => model(InstituteUserModel::class)
                ->select('institute_users.*, institute_profiles.headline, institute_profiles.bio, institute_profiles.qualification, institute_profiles.experience, institute_profiles.desks')
                ->join('institute_profiles', 'institute_profiles.user_id = institute_users.id', 'left')
                ->where('institute_users.status', 'pending')
                ->where('institute_users.role !=', 'admin')
                ->orderBy('institute_users.created_at', 'DESC')
                ->findAll(20),
            'upcoming' => $upcoming,
            'leads'    => (new LeadStore())->recent(6),
            'live'          => model(InstituteCourseModel::class)->published(),
            'announcements' => model(InstituteAnnouncementModel::class)->latest(8),
            'settings'      => (new InstituteStore())->read(),
            'title'         => t('institute.adminHome'),
        ]);
    }

    public function users(): string
    {
        $q     = trim((string) $this->request->getGet('q'));
        $users = model(InstituteUserModel::class);
        if ($q !== '') {
            $users->groupStart()->like('name', $q)->orLike('email', $q)->groupEnd();
        }

        return $this->instituteView('admin/users', [
            'users' => $users->orderBy('created_at', 'DESC')->findAll(200),
            'q'     => $q,
            'title' => t('institute.manageUsers'),
        ]);
    }

    public function setUserStatus(int $id): RedirectResponse
    {
        $status = (string) $this->request->getPost('status');
        if (! in_array($status, ['active', 'blocked', 'pending'], true)) {
            return redirect()->to(admin_url('users'))->with('errors', ['form' => t('institute.forbidden')]);
        }

        $users = model(InstituteUserModel::class);
        $user  = $users->withProfile($id) ?? $users->find($id);
        if (! is_array($user) || $user['role'] === 'admin') {
            return redirect()->to(admin_url('users'))->with('errors', ['form' => t('institute.cannotChangeAdmin')]);
        }
        if ($status === 'active' && ($user['role'] ?? '') === 'instructor' && ! inst_instructor_ready($user)) {
            return redirect()->to(admin_url('users/' . $id))->with('errors', ['form' => t('institute.instructorNotReady')]);
        }

        $users->update($id, ['status' => $status]);
        if ($status === 'active' && $user['status'] === 'pending') {
            (new InstituteMail())->accountApproved($user);
        }

        $back = (string) previous_url();
        $to   = str_contains($back, '/admin')
            ? $back
            : admin_url('users');

        return redirect()->to($to)->with('success', t('institute.userUpdated'));
    }

    public function courses(): string
    {
        $courses = model(InstituteCourseModel::class)
            ->select('institute_courses.*, institute_users.name AS instructor_name')
            ->join('institute_users', 'institute_users.id = institute_courses.instructor_id', 'left')
            ->orderBy('institute_courses.created_at', 'DESC')
            ->findAll();

        return $this->instituteView('admin/courses', [
            'courses' => $courses,
            'title'   => t('institute.manageCourses'),
        ]);
    }

    public function setCourseStatus(int $id): RedirectResponse
    {
        $status = (string) $this->request->getPost('status');
        if (! in_array($status, ['draft', 'published', 'archived'], true)) {
            return redirect()->to(admin_url('courses'));
        }

        model(InstituteCourseModel::class)->update($id, ['status' => $status]);

        return redirect()->to(admin_url('courses'))->with('success', t('institute.courseUpdated'));
    }

    public function createCourse(): string
    {
        return $this->instituteView('admin/course_form', [
            'course'      => null,
            'instructors' => $this->instructors(),
            'title'       => t('institute.newCourse'),
        ]);
    }

    public function storeCourse(): RedirectResponse
    {
        if (! $this->validate([
            'title'          => 'required|min_length[3]|max_length[160]',
            'summary'        => 'required|min_length[10]|max_length[280]',
            'description'    => 'permit_empty|max_length[8000]',
            'level'          => 'permit_empty|max_length[40]',
            'hours'          => 'permit_empty|is_natural',
            'language'       => 'permit_empty|max_length[40]',
            'prerequisites'  => 'permit_empty|max_length[2000]',
            'outcomes'       => 'permit_empty|max_length[2000]',
            'track'          => 'permit_empty|max_length[40]',
            'status'         => 'permit_empty|in_list[draft,published,archived]',
            'instructor_id'  => 'required|is_natural_no_zero',
        ])) {
            return redirect()->to(admin_url('courses/new'))->withInput()->with('errors', $this->validator->getErrors());
        }

        $instructorId = $this->validInstructorId((int) $this->request->getPost('instructor_id'));
        if ($instructorId < 1) {
            return redirect()->to(admin_url('courses/new'))->withInput()->with('errors', ['instructor_id' => t('institute.forbidden')]);
        }

        $courses = model(InstituteCourseModel::class);
        $id      = $courses->insert($this->coursePayload($instructorId, $courses->uniqueSlug((string) $this->request->getPost('title'))), true);

        return redirect()->to(admin_url('courses/' . $id . '/edit'))->with('success', t('institute.courseCreated'));
    }

    public function editCourse(int $id): string|RedirectResponse
    {
        $course = model(InstituteCourseModel::class)->find($id);
        if (! is_array($course)) {
            return redirect()->to(admin_url('courses'));
        }

        return $this->instituteView('admin/course_form', [
            'course'      => $course,
            'instructors' => $this->instructors(),
            'materials'   => model(InstituteMaterialModel::class)->forCourse($id),
            'modules'     => model(InstituteModuleModel::class)->forCourse($id),
            'title'       => t('institute.edit') . ' · ' . $course['title'],
        ]);
    }

    public function updateCourse(int $id): RedirectResponse
    {
        $courses = model(InstituteCourseModel::class);
        $course  = $courses->find($id);
        if (! is_array($course)) {
            return redirect()->to(admin_url('courses'));
        }

        if (! $this->validate([
            'title'         => 'required|min_length[3]|max_length[160]',
            'summary'       => 'required|min_length[10]|max_length[280]',
            'description'   => 'permit_empty|max_length[8000]',
            'level'         => 'permit_empty|max_length[40]',
            'hours'         => 'permit_empty|is_natural',
            'language'      => 'permit_empty|max_length[40]',
            'prerequisites' => 'permit_empty|max_length[2000]',
            'outcomes'      => 'permit_empty|max_length[2000]',
            'track'         => 'permit_empty|max_length[40]',
            'status'        => 'required|in_list[draft,published,archived]',
            'instructor_id' => 'required|is_natural_no_zero',
        ])) {
            return redirect()->to(admin_url('courses/' . $id . '/edit'))->withInput()->with('errors', $this->validator->getErrors());
        }

        $instructorId = $this->validInstructorId((int) $this->request->getPost('instructor_id'));
        if ($instructorId < 1) {
            return redirect()->to(admin_url('courses/' . $id . '/edit'))->withInput()->with('errors', ['instructor_id' => t('institute.forbidden')]);
        }

        $title = trim((string) $this->request->getPost('title'));
        $courses->update($id, $this->coursePayload($instructorId, $courses->uniqueSlug($title, $id)));

        return redirect()->to(admin_url('courses/' . $id . '/edit'))->with('success', t('institute.courseUpdated'));
    }

    public function classes(): string
    {
        $classes = model(InstituteClassModel::class)
            ->select('institute_classes.*, institute_courses.title AS course_title')
            ->join('institute_courses', 'institute_courses.id = institute_classes.course_id')
            ->orderBy('starts_at', 'DESC')
            ->findAll(200);

        return $this->instituteView('admin/classes', [
            'classes' => $classes,
            'title'   => t('institute.manageClasses'),
        ]);
    }

    public function createClass(): string
    {
        $courses = model(InstituteCourseModel::class)->orderBy('title', 'ASC')->findAll();

        return $this->instituteView('admin/class_form', [
            'class'   => null,
            'courses' => $courses,
            'title'   => t('institute.scheduleClass'),
        ]);
    }

    public function storeClass(): RedirectResponse
    {
        if (! $this->validate([
            'course_id' => 'required|is_natural_no_zero',
            'title'     => 'required|min_length[3]|max_length[160]',
            'starts_at' => 'required',
            'ends_at'   => 'permit_empty',
            'agenda'      => 'permit_empty|max_length[4000]',
            'recap_notes' => 'permit_empty|max_length[4000]',
        ])) {
            return redirect()->to(admin_url('classes/new'))->withInput()->with('errors', $this->validator->getErrors());
        }

        $courseId = (int) $this->request->getPost('course_id');
        $course   = model(InstituteCourseModel::class)->find($courseId);
        if (! is_array($course)) {
            return redirect()->to(admin_url('classes/new'))->with('errors', ['form' => t('institute.forbidden')]);
        }

        $startsAt = date('Y-m-d H:i:s', strtotime((string) $this->request->getPost('starts_at')) ?: time());
        $endsAt   = $this->request->getPost('ends_at')
            ? date('Y-m-d H:i:s', strtotime((string) $this->request->getPost('ends_at')))
            : date('Y-m-d H:i:s', strtotime($startsAt . ' +90 minutes'));
        $title    = trim((string) $this->request->getPost('title'));
        $classId  = model(InstituteClassModel::class)->insert([
            'course_id' => $courseId,
            'title'       => $title,
            'agenda'      => trim((string) $this->request->getPost('agenda')),
            'recap_notes' => trim((string) $this->request->getPost('recap_notes')),
            'starts_at'   => $startsAt,
            'ends_at'   => $endsAt,
            'room_code' => 'st' . bin2hex(random_bytes(8)),
            'status'    => 'scheduled',
        ], true);

        $mail = new InstituteMail();
        $note = new InstituteNotify();
        $when = inst_when($startsAt);
        foreach (model(InstituteEnrollmentModel::class)->studentsForCourse($courseId) as $student) {
            $mail->classReminder($student, $course['title'], $title, $startsAt, (int) $classId);
            $note->toUser(
                (int) $student['id'],
                'class',
                t('institute.classSoonTitle', ['class' => $title]),
                t('institute.classSoonBody', ['when' => $when, 'course' => $course['title']]),
                'institute/classroom/' . $classId,
                $courseId
            );
        }
        $instructor = model(InstituteUserModel::class)->find((int) $course['instructor_id']);
        if (is_array($instructor)) {
            $mail->classReminder($instructor, $course['title'], $title, $startsAt, (int) $classId);
            $note->toUser(
                (int) $instructor['id'],
                'class',
                t('institute.classSoonTitle', ['class' => $title]),
                t('institute.classSoonHostBody', ['when' => $when, 'course' => $course['title']]),
                'institute/classroom/' . $classId,
                $courseId
            );
        }

        return redirect()->to(admin_url('classes'))->with('success', t('institute.classScheduled'));
    }

    public function setClassStatus(int $id): RedirectResponse
    {
        $status = (string) $this->request->getPost('status');
        if (! in_array($status, ['scheduled', 'live', 'ended', 'cancelled'], true)) {
            return redirect()->to(admin_url('classes'));
        }
        if ($status === 'live' && inst_admission_open()) {
            return redirect()->to(admin_url('classes'))->with('errors', ['form' => t('institute.admissionBlocksLive')]);
        }

        model(InstituteClassModel::class)->update($id, ['status' => $status]);
        $class = model(InstituteClassModel::class)->withCourse($id);
        if ($status === 'live' && is_array($class)) {
            session()->set('auto_record_class', $id);
            $when = inst_when($class['starts_at']);
            $note = new InstituteNotify();
            $note->toCourseStudents(
                (int) $class['course_id'],
                'live',
                t('institute.classLiveTitle', ['class' => $class['title']]),
                t('institute.classLiveBody', ['when' => $when, 'course' => (string) ($class['course_title'] ?? '')]),
                'institute/classroom/' . $id
            );
            $note->toClassHosts(
                $class,
                'live',
                t('institute.classLiveTitle', ['class' => $class['title']]),
                t('institute.classLiveHostBody', ['when' => $when]),
                'institute/classroom/' . $id
            );
        }
        if ($status === 'ended' && is_array($class)) {
            session()->remove('auto_record_class');
            if (empty($class['ends_at'])) {
                model(InstituteClassModel::class)->update($id, ['ends_at' => date('Y-m-d H:i:s')]);
                $class['ends_at'] = date('Y-m-d H:i:s');
            }
            $sheet = new \App\Libraries\ClassLectureSheet();
            $built = $sheet->build($class);
            if (is_array($built)) {
                $sheet->notifyEveryone($class, $built['url']);
            }
        }

        return redirect()->to(admin_url('classes'))->with('success', t('institute.classUpdated'));
    }

    public function enrollments(): string
    {
        $rows = db_connect()->table('institute_enrollments')
            ->select('institute_enrollments.*, institute_users.name AS student_name, institute_users.email AS student_email, institute_courses.title AS course_title, institute_courses.slug AS course_slug')
            ->join('institute_users', 'institute_users.id = institute_enrollments.student_id')
            ->join('institute_courses', 'institute_courses.id = institute_enrollments.course_id')
            ->orderBy('institute_enrollments.created_at', 'DESC')
            ->get(200)
            ->getResultArray();

        foreach ($rows as &$row) {
            $row['cert'] = inst_cert_progress(
                (int) $row['student_id'],
                (int) $row['course_id'],
                $row['certificate_issued_at'] ?? null
            );
        }
        unset($row);

        return $this->instituteView('admin/enrollments', [
            'enrollments' => $rows,
            'students'    => model(InstituteUserModel::class)
                ->where('role', 'student')
                ->where('status', 'active')
                ->orderBy('name', 'ASC')
                ->findAll(),
            'courses'     => model(InstituteCourseModel::class)->published(),
            'title'       => t('institute.enrollments'),
        ]);
    }

    public function storeEnrollment(): RedirectResponse
    {
        if (! $this->validate([
            'student_id' => 'required|is_natural_no_zero',
            'course_id'  => 'required|is_natural_no_zero',
        ])) {
            return redirect()->to(admin_url('enrollments'))->withInput()->with('errors', $this->validator->getErrors());
        }

        $studentId = (int) $this->request->getPost('student_id');
        $courseId  = (int) $this->request->getPost('course_id');
        $student   = model(InstituteUserModel::class)->find($studentId);
        $course    = model(InstituteCourseModel::class)->find($courseId);
        if (! is_array($student) || ($student['role'] ?? '') !== 'student' || ($student['status'] ?? '') !== 'active') {
            return redirect()->to(admin_url('enrollments'))->with('errors', ['form' => t('institute.forbidden')]);
        }
        if (! is_array($course) || ($course['status'] ?? '') !== 'published') {
            return redirect()->to(admin_url('enrollments'))->with('errors', ['form' => t('institute.courseMissing')]);
        }

        $enroll = model(InstituteEnrollmentModel::class);
        if (! $enroll->isEnrolled($courseId, $studentId)) {
            $enroll->insert([
                'course_id'  => $courseId,
                'student_id' => $studentId,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }

        return redirect()->to(admin_url('enrollments'))->with('success', t('institute.enrolled'));
    }

    public function leads(): string
    {
        return $this->instituteView('admin/leads', [
            'leads' => (new LeadStore())->recent(80),
            'title' => t('institute.leads'),
        ]);
    }

    public function studio(): string
    {
        $store = new SiteStore();

        return $this->instituteView('admin/studio', [
            'title'    => t('institute.studioDesk'),
            'live'     => model(InstituteCourseModel::class)->published(),
            'settings' => $store->read(),
            'brands'   => $store->brands($this->site),
            'videos'   => $store->videos($this->site),
        ]);
    }

    public function updateStudio(): RedirectResponse
    {
        if (! $this->validate([
            'email'     => 'required|valid_email',
            'phone'     => 'required|min_length[8]|max_length[40]',
            'whatsapp'  => 'required|min_length[10]|max_length[20]',
            'address'   => 'required|min_length[10]|max_length[240]',
            'hours'     => 'required|min_length[4]|max_length[120]',
            'linkedin'  => 'permit_empty|max_length[240]',
            'instagram' => 'permit_empty|max_length[240]',
            'facebook'  => 'permit_empty|max_length[240]',
            'tiktok'    => 'permit_empty|max_length[240]',
        ])) {
            return redirect()->to(admin_url('studio'))->withInput()->with('errors', $this->validator->getErrors());
        }

        if (! (new SiteStore())->save($this->request->getPost() ?? [])) {
            return redirect()->to(admin_url('studio'))->withInput()->with('errors', ['form' => t('institute.uploadFail')]);
        }

        return redirect()->to(admin_url('studio'))->with('success', t('institute.siteSaved'));
    }

    public function storeBrand(): RedirectResponse
    {
        if (! $this->validate([
            'name' => 'required|min_length[2]|max_length[80]',
            'note' => 'permit_empty|max_length[120]',
        ])) {
            return redirect()->to(admin_url('studio'))->withInput()->with('errors', $this->validator->getErrors());
        }

        $store  = new SiteStore();
        $brands = $store->brands($this->site);
        $name   = trim(strip_tags((string) $this->request->getPost('name')));
        foreach ($brands as $row) {
            if (strcasecmp($row['name'], $name) === 0) {
                return redirect()->to(admin_url('studio'))->withInput()->with('errors', ['name' => t('institute.brandExists')]);
            }
        }
        if (count($brands) >= 24) {
            return redirect()->to(admin_url('studio'))->with('errors', ['form' => t('institute.brandLimit')]);
        }

        $brands[] = [
            'name' => $name,
            'note' => trim(strip_tags((string) $this->request->getPost('note'))),
        ];

        if (! $store->saveBrands($brands)) {
            return redirect()->to(admin_url('studio'))->withInput()->with('errors', ['form' => t('institute.uploadFail')]);
        }

        return redirect()->to(admin_url('studio'))->with('success', t('institute.brandAdded'));
    }

    public function deleteBrand(int $index): RedirectResponse
    {
        $store  = new SiteStore();
        $brands = $store->brands($this->site);
        if (! isset($brands[$index])) {
            return redirect()->to(admin_url('studio'))->with('errors', ['form' => t('institute.brandMissing')]);
        }
        array_splice($brands, $index, 1);

        if (! $store->saveBrands($brands)) {
            return redirect()->to(admin_url('studio'))->with('errors', ['form' => t('institute.uploadFail')]);
        }

        return redirect()->to(admin_url('studio'))->with('success', t('institute.brandRemoved'));
    }

    public function storeReel(): RedirectResponse
    {
        if (! $this->validate([
            'title'   => 'required|min_length[2]|max_length[80]',
            'caption' => 'permit_empty|max_length[240]',
            'tag'     => 'permit_empty|max_length[40]',
            'dur'     => 'permit_empty|numeric',
        ])) {
            return redirect()->to(admin_url('studio'))->withInput()->with('errors', $this->validator->getErrors());
        }

        $store  = new SiteStore();
        $videos = $store->videos($this->site);
        if (count($videos) >= 8) {
            return redirect()->to(admin_url('studio'))->with('errors', ['form' => t('institute.reelLimit')]);
        }

        $saved = $this->storeUploadedReel();
        if ($saved === null) {
            return redirect()->to(admin_url('studio'))->withInput()->with('errors', ['clip' => t('institute.reelUpload')]);
        }

        $dur = (float) $this->request->getPost('dur');
        if ($dur <= 0) {
            $dur = $saved['dur'] > 0 ? $saved['dur'] : 6.5;
        }

        $videos[] = [
            'id'      => $saved['id'],
            'title'   => trim(strip_tags((string) $this->request->getPost('title'))),
            'caption' => trim(strip_tags((string) $this->request->getPost('caption'))),
            'file'    => $saved['file'],
            'tag'     => trim(strip_tags((string) $this->request->getPost('tag'))),
            'in'      => 0.2,
            'dur'     => $dur,
        ];

        if (! $store->saveVideos($videos)) {
            $this->deleteUploadedReelFiles($saved['file']);

            return redirect()->to(admin_url('studio'))->withInput()->with('errors', ['form' => t('institute.uploadFail')]);
        }

        return redirect()->to(admin_url('studio'))->with('success', t('institute.reelAdded'));
    }

    public function updateReel(int $index): RedirectResponse
    {
        $store  = new SiteStore();
        $videos = $store->videos($this->site);
        if (! isset($videos[$index])) {
            return redirect()->to(admin_url('studio'))->with('errors', ['form' => t('institute.reelMissing')]);
        }
        if (! $this->validate([
            'title'   => 'required|min_length[2]|max_length[80]',
            'caption' => 'permit_empty|max_length[240]',
            'tag'     => 'permit_empty|max_length[40]',
            'dur'     => 'permit_empty|numeric',
        ])) {
            return redirect()->to(admin_url('studio'))->withInput()->with('errors', $this->validator->getErrors());
        }

        $clip = $videos[$index];
        $file = $this->request->getFile('clip');
        if ($file !== null && $file->isValid() && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            $saved = $this->storeUploadedReel($clip['id'] ?? null);
            if ($saved === null) {
                return redirect()->to(admin_url('studio'))->withInput()->with('errors', ['clip' => t('institute.reelUpload')]);
            }
            $old = $clip['file'];
            $clip['file'] = $saved['file'];
            $clip['id']   = $saved['id'];
            if ($old !== $saved['file']) {
                $this->deleteUploadedReelFiles($old);
            }
            if ((float) $this->request->getPost('dur') <= 0 && $saved['dur'] > 0) {
                $clip['dur'] = $saved['dur'];
            }
        } else {
            $poster = $this->request->getFile('poster');
            if ($poster !== null && $poster->isValid() && $poster->getError() !== UPLOAD_ERR_NO_FILE) {
                $this->storeReelPoster($poster, pathinfo((string) $clip['file'], PATHINFO_FILENAME));
            }
        }

        $clip['title']   = trim(strip_tags((string) $this->request->getPost('title')));
        $clip['caption'] = trim(strip_tags((string) $this->request->getPost('caption')));
        $clip['tag']     = trim(strip_tags((string) $this->request->getPost('tag')));
        $dur             = (float) $this->request->getPost('dur');
        if ($dur > 0) {
            $clip['dur'] = $dur;
        }
        $videos[$index] = $clip;

        if (! $store->saveVideos($videos)) {
            return redirect()->to(admin_url('studio'))->withInput()->with('errors', ['form' => t('institute.uploadFail')]);
        }

        return redirect()->to(admin_url('studio'))->with('success', t('institute.reelUpdated'));
    }

    public function deleteReel(int $index): RedirectResponse
    {
        $store  = new SiteStore();
        $videos = $store->videos($this->site);
        if (! isset($videos[$index])) {
            return redirect()->to(admin_url('studio'))->with('errors', ['form' => t('institute.reelMissing')]);
        }
        $file = $videos[$index]['file'];
        array_splice($videos, $index, 1);

        if (! $store->saveVideos($videos)) {
            return redirect()->to(admin_url('studio'))->with('errors', ['form' => t('institute.uploadFail')]);
        }
        $this->deleteUploadedReelFiles($file);

        return redirect()->to(admin_url('studio'))->with('success', t('institute.reelRemoved'));
    }

    /**
     * @return array{id: string, file: string, dur: float}|null
     */
    private function storeUploadedReel(?string $keepId = null): ?array
    {
        $file = $this->request->getFile('clip');
        if ($file === null || ! $file->isValid() || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        $max  = 32 * 1024 * 1024;
        $ext  = strtolower($file->getClientExtension() ?: $file->guessExtension() ?: '');
        $mime = strtolower($file->getMimeType() ?: $file->getClientMimeType() ?: '');
        $okMime = in_array($mime, ['video/mp4', 'video/webm', 'video/quicktime', 'application/mp4', 'application/octet-stream'], true);
        if ($file->getSize() > $max || ! in_array($ext, ['mp4', 'webm'], true) || ! $okMime) {
            return null;
        }

        $id   = ($keepId !== null && preg_match('/^[A-Za-z0-9_-]+$/', $keepId)) ? $keepId : 'reel-' . bin2hex(random_bytes(4));
        $name = $id . '.' . $ext;
        $dir  = $this->publicVideoDir();
        if (is_file($dir . DIRECTORY_SEPARATOR . $name)) {
            @unlink($dir . DIRECTORY_SEPARATOR . $name);
        }
        $file->move($dir, $name);

        $poster = $this->request->getFile('poster');
        if ($poster !== null && $poster->isValid() && $poster->getError() !== UPLOAD_ERR_NO_FILE) {
            $this->storeReelPoster($poster, $id);
        } else {
            $this->captureReelPoster($dir . DIRECTORY_SEPARATOR . $name, $id);
        }

        return [
            'id'   => $id,
            'file' => $name,
            'dur'  => $this->probeReelDuration($dir . DIRECTORY_SEPARATOR . $name),
        ];
    }

    private function storeReelPoster(\CodeIgniter\HTTP\Files\UploadedFile $poster, string $id): void
    {
        $ext  = strtolower($poster->getClientExtension() ?: $poster->guessExtension() ?: '');
        $mime = strtolower($poster->getMimeType() ?: $poster->getClientMimeType() ?: '');
        if ($poster->getSize() > 4 * 1024 * 1024) {
            return;
        }
        if (! in_array($ext, ['jpg', 'jpeg'], true) && ! str_contains($mime, 'jpeg')) {
            return;
        }
        $dir = $this->publicPosterDir();
        $name = $id . '.jpg';
        if (is_file($dir . DIRECTORY_SEPARATOR . $name)) {
            @unlink($dir . DIRECTORY_SEPARATOR . $name);
        }
        $poster->move($dir, $name);
    }

    private function captureReelPoster(string $videoPath, string $id): void
    {
        $ffmpeg = $this->ffmpegBin();
        if ($ffmpeg === '' || ! is_file($videoPath)) {
            return;
        }
        $out = $this->publicPosterDir() . DIRECTORY_SEPARATOR . $id . '.jpg';
        $cmd = $ffmpeg . ' -y -ss 1 -i ' . escapeshellarg($videoPath) . ' -frames:v 1 -q:v 3 ' . escapeshellarg($out) . ' 2>&1';
        @exec($cmd);
    }

    private function probeReelDuration(string $videoPath): float
    {
        $ffmpeg = $this->ffmpegBin();
        if ($ffmpeg === '' || ! is_file($videoPath)) {
            return 0;
        }
        $ffprobe = str_replace('ffmpeg', 'ffprobe', $ffmpeg);
        $cmd     = $ffprobe . ' -v error -show_entries format=duration -of csv=p=0 ' . escapeshellarg($videoPath);
        $out     = @shell_exec($cmd);
        $dur     = (float) trim((string) $out);

        return $dur > 0 ? min(90, $dur) : 0;
    }

    private function ffmpegBin(): string
    {
        static $bin;
        if ($bin !== null) {
            return $bin;
        }
        $bin = '';
        $out = [];
        @exec('ffmpeg -version', $out, $code);
        if ($code === 0) {
            $bin = 'ffmpeg';
        }

        return $bin;
    }

    private function deleteUploadedReelFiles(string $file): void
    {
        $file = basename($file);
        if (! str_starts_with($file, 'reel-')) {
            return;
        }
        $video = $this->publicVideoDir() . DIRECTORY_SEPARATOR . $file;
        if (is_file($video)) {
            @unlink($video);
        }
        $poster = $this->publicPosterDir() . DIRECTORY_SEPARATOR . pathinfo($file, PATHINFO_FILENAME) . '.jpg';
        if (is_file($poster)) {
            @unlink($poster);
        }
    }

    private function publicVideoDir(): string
    {
        $dir = FCPATH . 'assets' . DIRECTORY_SEPARATOR . 'video';
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        return $dir;
    }

    private function publicPosterDir(): string
    {
        $dir = FCPATH . 'assets' . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'video';
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        return $dir;
    }

    public function storeMaterial(int $courseId): RedirectResponse
    {
        $course = model(InstituteCourseModel::class)->find($courseId);
        if (! is_array($course)) {
            return redirect()->to(admin_url('courses'));
        }
        if (! $this->validate([
            'title' => 'required|min_length[2]|max_length[160]',
            'kind'  => 'required|in_list[note,link]',
            'body'  => 'required|min_length[3]|max_length[2000]',
        ])) {
            return redirect()->to(admin_url('courses/' . $courseId . '/edit'))->withInput()->with('errors', $this->validator->getErrors());
        }

        model(InstituteMaterialModel::class)->insert([
            'course_id'  => $courseId,
            'title'      => trim((string) $this->request->getPost('title')),
            'kind'       => (string) $this->request->getPost('kind'),
            'body'       => trim((string) $this->request->getPost('body')),
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(admin_url('courses/' . $courseId . '/edit'))->with('success', t('institute.materialAdded'));
    }

    public function deleteMaterial(int $id): RedirectResponse
    {
        $row = model(InstituteMaterialModel::class)->find($id);
        if (is_array($row)) {
            model(InstituteMaterialModel::class)->delete($id);

            return redirect()->to(admin_url('courses/' . $row['course_id'] . '/edit'))->with('success', t('institute.materialDeleted'));
        }

        return redirect()->to(admin_url('courses'));
    }

    public function storeAnnouncement(): RedirectResponse
    {
        if (! $this->validate([
            'title'     => 'required|min_length[3]|max_length[160]',
            'body'      => 'required|min_length[8]|max_length[2000]',
            'course_id' => 'permit_empty|is_natural_no_zero',
        ])) {
            return redirect()->to(admin_url())->withInput()->with('errors', $this->validator->getErrors());
        }

        $courseId = (int) $this->request->getPost('course_id');
        $title = trim((string) $this->request->getPost('title'));
        $body  = trim((string) $this->request->getPost('body'));
        model(InstituteAnnouncementModel::class)->insert([
            'course_id'  => $courseId > 0 ? $courseId : null,
            'title'      => $title,
            'body'       => $body,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        $courseRow = $courseId > 0 ? model(InstituteCourseModel::class)->find($courseId) : null;
        $url = is_array($courseRow)
            ? 'institute/courses/' . (string) ($courseRow['slug'] ?? '')
            : 'institute/dashboard';
        $mail = new \App\Libraries\InstituteNotify();
        if ($courseId > 0) {
            $mail->toCourseStudents($courseId, 'announce', $title, $body, $url);
        } else {
            $mail->toActiveStudents('announce', $title, $body, $url);
        }

        return redirect()->to(admin_url())->with('success', t('institute.announcementSaved'));
    }

    public function updateAdmission(): RedirectResponse
    {
        $open = (string) $this->request->getPost('admission_open') === '1';
        $term = trim((string) $this->request->getPost('term'));
        if (! (new InstituteStore())->saveAdmission($open, $term)) {
            return redirect()->to(admin_url())->with('errors', ['form' => t('institute.uploadFail')]);
        }

        return redirect()->to(admin_url())->with('success', $open ? t('institute.admissionOpened') : t('institute.admissionClosedAdmin'));
    }

    public function showUser(int $id): string|RedirectResponse
    {
        $user = model(InstituteUserModel::class)->withProfile($id);
        if (! is_array($user) || ($user['role'] ?? '') === 'admin') {
            return redirect()->to(admin_url('users'));
        }

        return $this->instituteView('admin/user', [
            'user'  => $user,
            'title' => $user['name'] . ' · ' . t('institute.manageUsers'),
        ]);
    }

    public function updateUser(int $id): RedirectResponse
    {
        $users = model(InstituteUserModel::class);
        $user  = $users->find($id);
        if (! is_array($user) || ($user['role'] ?? '') === 'admin') {
            return redirect()->to(admin_url('users'))->with('errors', ['form' => t('institute.cannotChangeAdmin')]);
        }

        $rules = [
            'name'          => 'required|min_length[2]|max_length[120]',
            'email'         => 'required|valid_email',
            'phone'         => 'permit_empty|max_length[40]',
            'headline'      => 'permit_empty|max_length[180]',
            'bio'           => 'permit_empty|max_length[2000]',
            'qualification' => 'permit_empty|max_length[2000]',
            'experience'    => 'permit_empty|max_length[2000]',
            'desks'         => 'permit_empty|max_length[240]',
            'portfolio_url' => 'permit_empty|max_length[240]',
            'interest'      => 'permit_empty|max_length[240]',
            'status'        => 'required|in_list[active,pending,blocked]',
        ];
        if (($user['role'] ?? '') === 'instructor' && (string) $this->request->getPost('status') === 'active') {
            $rules['headline']      = 'required|min_length[8]|max_length[180]';
            $rules['bio']           = 'required|min_length[40]|max_length[2000]';
            $rules['qualification'] = 'required|min_length[12]|max_length[2000]';
            $rules['experience']    = 'required|min_length[12]|max_length[2000]';
            $rules['desks']         = 'required|min_length[4]|max_length[240]';
        }

        if (! $this->validate($rules)) {
            return redirect()->to(admin_url('users/' . $id))->withInput()->with('errors', $this->validator->getErrors());
        }

        $email = strtolower(trim((string) $this->request->getPost('email')));
        $taken = $users->where('email', $email)->where('id !=', $id)->first();
        if (is_array($taken)) {
            return redirect()->to(admin_url('users/' . $id))->withInput()->with('errors', ['email' => t('institute.emailTaken')]);
        }

        $status = (string) $this->request->getPost('status');
        $users->update($id, [
            'name'   => trim((string) $this->request->getPost('name')),
            'email'  => $email,
            'status' => $status,
        ]);

        $profiles = model(InstituteProfileModel::class);
        $payload  = [
            'user_id'       => $id,
            'phone'         => trim((string) $this->request->getPost('phone')),
            'headline'      => trim((string) $this->request->getPost('headline')),
            'bio'           => trim((string) $this->request->getPost('bio')),
            'qualification' => trim((string) $this->request->getPost('qualification')),
            'experience'    => trim((string) $this->request->getPost('experience')),
            'desks'         => trim((string) $this->request->getPost('desks')),
            'portfolio_url' => trim((string) $this->request->getPost('portfolio_url')),
            'interest'      => trim((string) $this->request->getPost('interest')),
            'updated_at'    => date('Y-m-d H:i:s'),
        ];
        if ($profiles->find($id)) {
            $profiles->update($id, $payload);
        } else {
            $profiles->insert($payload);
        }

        $fresh = $users->withProfile($id) ?? $user;
        if ($status === 'active' && ($user['status'] ?? '') === 'pending' && ($user['role'] ?? '') === 'instructor' && ! inst_instructor_ready($fresh)) {
            $users->update($id, ['status' => 'pending']);

            return redirect()->to(admin_url('users/' . $id))->with('errors', ['form' => t('institute.instructorNotReady')]);
        }

        if ($status === 'active' && $user['status'] === 'pending') {
            (new InstituteMail())->accountApproved($fresh);
        }

        return redirect()->to(admin_url('users/' . $id))->with('success', t('institute.userUpdated'));
    }

    public function deleteUser(int $id): RedirectResponse
    {
        $user = model(InstituteUserModel::class)->find($id);
        if (! is_array($user) || ($user['role'] ?? '') === 'admin') {
            return redirect()->to(admin_url('users'))->with('errors', ['form' => t('institute.cannotChangeAdmin')]);
        }

        model(InstituteUserModel::class)->delete($id);

        return redirect()->to(admin_url('users'))->with('success', t('institute.userDeleted'));
    }

    public function deleteCourse(int $id): RedirectResponse
    {
        if (is_array(model(InstituteCourseModel::class)->find($id))) {
            model(InstituteCourseModel::class)->delete($id);
        }

        return redirect()->to(admin_url('courses'))->with('success', t('institute.courseDeleted'));
    }

    public function editClass(int $id): string|RedirectResponse
    {
        $class = model(InstituteClassModel::class)->find($id);
        if (! is_array($class)) {
            return redirect()->to(admin_url('classes'));
        }

        return $this->instituteView('admin/class_form', [
            'class'   => $class,
            'courses' => model(InstituteCourseModel::class)->orderBy('title', 'ASC')->findAll(),
            'title'   => t('institute.edit') . ' · ' . $class['title'],
        ]);
    }

    public function updateClass(int $id): RedirectResponse
    {
        $class = model(InstituteClassModel::class)->find($id);
        if (! is_array($class)) {
            return redirect()->to(admin_url('classes'));
        }
        if (! $this->validate([
            'course_id' => 'required|is_natural_no_zero',
            'title'     => 'required|min_length[3]|max_length[160]',
            'starts_at' => 'required',
            'ends_at'   => 'permit_empty',
            'agenda'      => 'permit_empty|max_length[4000]',
            'recap_notes' => 'permit_empty|max_length[4000]',
            'status'      => 'required|in_list[scheduled,live,ended,cancelled]',
        ])) {
            return redirect()->to(admin_url('classes/' . $id . '/edit'))->withInput()->with('errors', $this->validator->getErrors());
        }

        $status = (string) $this->request->getPost('status');
        if ($status === 'live' && inst_admission_open()) {
            return redirect()->to(admin_url('classes/' . $id . '/edit'))->withInput()->with('errors', ['form' => t('institute.admissionBlocksLive')]);
        }

        $startsAt = date('Y-m-d H:i:s', strtotime((string) $this->request->getPost('starts_at')) ?: time());
        $endsAt   = $this->request->getPost('ends_at')
            ? date('Y-m-d H:i:s', strtotime((string) $this->request->getPost('ends_at')))
            : date('Y-m-d H:i:s', strtotime($startsAt . ' +90 minutes'));

        model(InstituteClassModel::class)->update($id, [
            'course_id' => (int) $this->request->getPost('course_id'),
            'title'       => trim((string) $this->request->getPost('title')),
            'agenda'      => trim((string) $this->request->getPost('agenda')),
            'recap_notes' => trim((string) $this->request->getPost('recap_notes')),
            'starts_at'   => $startsAt,
            'ends_at'   => $endsAt,
            'status'    => $status,
        ]);

        return redirect()->to(admin_url('classes'))->with('success', t('institute.classUpdated'));
    }

    public function deleteClass(int $id): RedirectResponse
    {
        if (is_array(model(InstituteClassModel::class)->find($id))) {
            model(InstituteClassModel::class)->delete($id);
        }

        return redirect()->to(admin_url('classes'))->with('success', t('institute.classDeleted'));
    }

    public function issueCertificate(int $id): RedirectResponse
    {
        $row = db_connect()->table('institute_enrollments')
            ->select('institute_enrollments.*, institute_users.name AS student_name, institute_users.email AS student_email, institute_courses.title AS course_title')
            ->join('institute_users', 'institute_users.id = institute_enrollments.student_id')
            ->join('institute_courses', 'institute_courses.id = institute_enrollments.course_id')
            ->where('institute_enrollments.id', $id)
            ->get()
            ->getRowArray();
        if (! is_array($row)) {
            return redirect()->to(admin_url('enrollments'))->with('errors', ['form' => t('institute.forbidden')]);
        }

        $cert = inst_cert_progress((int) $row['student_id'], (int) $row['course_id'], $row['certificate_issued_at'] ?? null);
        if (! $cert['eligible']) {
            return redirect()->to(admin_url('enrollments'))->with('errors', ['form' => t('institute.certNotReady')]);
        }
        if ($cert['issued']) {
            return redirect()->to(admin_url('enrollments'))->with('success', t('institute.certAlready'));
        }

        model(InstituteEnrollmentModel::class)->update($id, ['certificate_issued_at' => date('Y-m-d H:i:s')]);
        (new \App\Libraries\InstituteNotify())->toUser(
            (int) $row['student_id'],
            'certificate',
            t('institute.certIssued'),
            $row['course_title'],
            'institute/certificate/' . $id,
            (int) $row['course_id']
        );
        (new InstituteMail())->certificateIssued([
            'name'  => $row['student_name'],
            'email' => $row['student_email'],
        ], $row['course_title'], $id);

        return redirect()->to(admin_url('enrollments'))->with('success', t('institute.certMarked'));
    }

    public function deleteEnrollment(int $id): RedirectResponse
    {
        if (is_array(model(InstituteEnrollmentModel::class)->find($id))) {
            model(InstituteEnrollmentModel::class)->delete($id);
        }

        return redirect()->to(admin_url('enrollments'))->with('success', t('institute.enrolDeleted'));
    }

    public function deleteAnnouncement(int $id): RedirectResponse
    {
        if (is_array(model(InstituteAnnouncementModel::class)->find($id))) {
            model(InstituteAnnouncementModel::class)->delete($id);
        }

        return redirect()->to(admin_url())->with('success', t('institute.announcementDeleted'));
    }

    /**
     * @return array<string, mixed>
     */
    private function coursePayload(int $instructorId, string $slug): array
    {
        $hours = (int) $this->request->getPost('hours');

        return [
            'instructor_id' => $instructorId,
            'title'         => trim((string) $this->request->getPost('title')),
            'slug'          => $slug,
            'summary'       => trim((string) $this->request->getPost('summary')),
            'description'   => trim((string) $this->request->getPost('description')),
            'level'         => trim((string) $this->request->getPost('level')),
            'hours'         => $hours > 0 ? $hours : null,
            'language'      => trim((string) $this->request->getPost('language')) ?: 'English',
            'prerequisites' => trim((string) $this->request->getPost('prerequisites')),
            'outcomes'      => trim((string) $this->request->getPost('outcomes')),
            'track'         => trim((string) $this->request->getPost('track')),
            'status'        => (string) ($this->request->getPost('status') ?: 'published'),
        ];
    }

    public function storeModule(int $courseId): RedirectResponse
    {
        $course = model(InstituteCourseModel::class)->find($courseId);
        if (! is_array($course)) {
            return redirect()->to(admin_url('courses'));
        }
        $title = trim((string) $this->request->getPost('title'));
        if ($title === '' || mb_strlen($title) > 220) {
            return redirect()->to(admin_url('courses/' . $courseId . '/edit'))->with('errors', ['form' => t('institute.forbidden')]);
        }
        $sort = (int) $this->request->getPost('sort');
        model(InstituteModuleModel::class)->insert([
            'course_id'  => $courseId,
            'sort'       => $sort > 0 ? $sort : 1,
            'title'      => $title,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(admin_url('courses/' . $courseId . '/edit'))->with('success', t('institute.moduleAdded'));
    }

    public function deleteModule(int $id): RedirectResponse
    {
        $row = model(InstituteModuleModel::class)->find($id);
        if (is_array($row)) {
            model(InstituteModuleModel::class)->delete($id);

            return redirect()->to(admin_url('courses/' . $row['course_id'] . '/edit'))->with('success', t('institute.moduleDeleted'));
        }

        return redirect()->to(admin_url('courses'));
    }

    public function assignments(): string
    {
        $rows = model(InstituteAssignmentModel::class)
            ->select('institute_assignments.*, institute_courses.title AS course_title')
            ->join('institute_courses', 'institute_courses.id = institute_assignments.course_id')
            ->orderBy('institute_assignments.created_at', 'DESC')
            ->findAll(200);

        return $this->instituteView('admin/assignments', [
            'assignments' => $rows,
            'title'       => t('institute.homework'),
        ]);
    }

    public function createAssignment(): string
    {
        return $this->instituteView('admin/assignment_form', [
            'task'    => null,
            'courses' => model(InstituteCourseModel::class)->orderBy('title', 'ASC')->findAll(),
            'title'   => t('institute.newHomework'),
        ]);
    }

    public function storeAssignment(): RedirectResponse
    {
        if (! $this->validate([
            'course_id' => 'required|is_natural_no_zero',
            'title'     => 'required|min_length[3]|max_length[160]',
            'body'      => 'required|min_length[12]|max_length[4000]',
            'due_at'    => 'permit_empty',
        ])) {
            return redirect()->to(admin_url('assignments/new'))->withInput()->with('errors', $this->validator->getErrors());
        }

        $courseId = (int) $this->request->getPost('course_id');
        $title    = trim((string) $this->request->getPost('title'));
        model(InstituteAssignmentModel::class)->insert([
            'course_id'  => $courseId,
            'title'      => $title,
            'body'       => trim((string) $this->request->getPost('body')),
            'due_at'     => $this->request->getPost('due_at')
                ? date('Y-m-d H:i:s', strtotime((string) $this->request->getPost('due_at')) ?: time())
                : null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        (new \App\Libraries\InstituteNotify())->toCourseStudents(
            $courseId,
            'brief',
            $title,
            t('institute.homework'),
            'institute/work',
        );

        return redirect()->to(admin_url('assignments'))->with('success', t('institute.homeworkCreated'));
    }

    public function showAssignment(int $id): string|RedirectResponse
    {
        $task = model(InstituteAssignmentModel::class)->find($id);
        if (! is_array($task)) {
            return redirect()->to(admin_url('assignments'));
        }

        return $this->instituteView('admin/assignment_form', [
            'task'         => $task,
            'courses'      => model(InstituteCourseModel::class)->orderBy('title', 'ASC')->findAll(),
            'submissions'  => model(InstituteSubmissionModel::class)->forAssignment($id),
            'title'        => t('institute.edit') . ' · ' . $task['title'],
        ]);
    }

    public function updateAssignment(int $id): RedirectResponse
    {
        $task = model(InstituteAssignmentModel::class)->find($id);
        if (! is_array($task)) {
            return redirect()->to(admin_url('assignments'));
        }
        if (! $this->validate([
            'course_id' => 'required|is_natural_no_zero',
            'title'     => 'required|min_length[3]|max_length[160]',
            'body'      => 'required|min_length[12]|max_length[4000]',
            'due_at'    => 'permit_empty',
        ])) {
            return redirect()->to(admin_url('assignments/' . $id))->withInput()->with('errors', $this->validator->getErrors());
        }

        model(InstituteAssignmentModel::class)->update($id, [
            'course_id' => (int) $this->request->getPost('course_id'),
            'title'     => trim((string) $this->request->getPost('title')),
            'body'      => trim((string) $this->request->getPost('body')),
            'due_at'    => $this->request->getPost('due_at')
                ? date('Y-m-d H:i:s', strtotime((string) $this->request->getPost('due_at')) ?: time())
                : null,
        ]);

        return redirect()->to(admin_url('assignments/' . $id))->with('success', t('institute.homeworkUpdated'));
    }

    public function deleteAssignment(int $id): RedirectResponse
    {
        if (is_array(model(InstituteAssignmentModel::class)->find($id))) {
            model(InstituteAssignmentModel::class)->delete($id);
        }

        return redirect()->to(admin_url('assignments'))->with('success', t('institute.homeworkDeleted'));
    }

    public function questions(): string
    {
        return $this->instituteView('admin/questions', [
            'questions' => model(InstituteQuestionModel::class)->latest(80),
            'title'     => t('institute.qa'),
        ]);
    }

    public function answerQuestion(int $id): RedirectResponse
    {
        $row = model(InstituteQuestionModel::class)->find($id);
        if (! is_array($row)) {
            return redirect()->to(admin_url('questions'));
        }
        $answer = trim((string) $this->request->getPost('answer'));
        if ($answer === '' || mb_strlen($answer) > 2000) {
            return redirect()->to(admin_url('questions'))->with('errors', ['form' => t('institute.forbidden')]);
        }
        model(InstituteQuestionModel::class)->update($id, [
            'answer'      => $answer,
            'answered_at' => date('Y-m-d H:i:s'),
        ]);
        $course = model(InstituteCourseModel::class)->find((int) $row['course_id']);
        (new \App\Libraries\InstituteNotify())->toUser(
            (int) $row['user_id'],
            'answer',
            t('institute.answerSaved'),
            mb_strimwidth($answer, 0, 160, '…'),
            'institute/courses/' . (string) ($course['slug'] ?? ''),
            (int) $row['course_id']
        );

        return redirect()->to(admin_url('questions'))->with('success', t('institute.answerSaved'));
    }

    public function deleteQuestion(int $id): RedirectResponse
    {
        if (is_array(model(InstituteQuestionModel::class)->find($id))) {
            model(InstituteQuestionModel::class)->delete($id);
        }

        return redirect()->to(admin_url('questions'))->with('success', t('institute.questionDeleted'));
    }

    public function attendance(): string
    {
        $classes = model(InstituteClassModel::class)
            ->select('institute_classes.*, institute_courses.title AS course_title')
            ->join('institute_courses', 'institute_courses.id = institute_classes.course_id')
            ->whereIn('institute_classes.status', ['ended', 'live', 'scheduled'])
            ->orderBy('starts_at', 'DESC')
            ->findAll(120);

        $present = [];
        $expected = [];
        foreach ($classes as $class) {
            $cid = (int) $class['id'];
            $present[$cid]  = count(model(InstituteAttendanceModel::class)->presentUserIds($cid));
            $expected[$cid] = db_connect()->table('institute_enrollments')->where('course_id', (int) $class['course_id'])->countAllResults();
        }

        return $this->instituteView('admin/attendance', [
            'classes'  => $classes,
            'present'  => $present,
            'expected' => $expected,
            'title'    => t('institute.attendanceDesk'),
        ]);
    }

    public function classAttendance(int $id): string|RedirectResponse
    {
        $class = model(InstituteClassModel::class)->withCourse($id);
        if (! is_array($class)) {
            return redirect()->to(admin_url('attendance'));
        }

        $presentIds = model(InstituteAttendanceModel::class)->presentUserIds($id);
        $roster     = model(InstituteAttendanceModel::class)->roster($id);
        $students   = model(InstituteEnrollmentModel::class)->studentsForCourse((int) $class['course_id']);

        return $this->instituteView('admin/attendance_class', [
            'class'      => $class,
            'roster'     => $roster,
            'students'   => $students,
            'presentIds' => $presentIds,
            'title'      => t('institute.attendance') . ' · ' . $class['title'],
        ]);
    }

    public function deleteLead(string $file): RedirectResponse
    {
        if (! (new LeadStore())->delete($file)) {
            return redirect()->to(admin_url('leads'))->with('errors', ['form' => t('institute.forbidden')]);
        }

        return redirect()->to(admin_url('leads'))->with('success', t('institute.leadDeleted'));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function instructors(): array
    {
        $teachers = model(InstituteUserModel::class)
            ->where('role', 'instructor')
            ->where('status', 'active')
            ->orderBy('name', 'ASC')
            ->findAll();
        $admins = model(InstituteUserModel::class)
            ->where('role', 'admin')
            ->where('status', 'active')
            ->orderBy('name', 'ASC')
            ->findAll();

        return array_merge($teachers, $admins);
    }

    private function validInstructorId(int $id): int
    {
        $user = model(InstituteUserModel::class)->find($id);
        if (! is_array($user) || ($user['status'] ?? '') !== 'active') {
            return 0;
        }
        if (! in_array($user['role'] ?? '', ['instructor', 'admin'], true)) {
            return 0;
        }

        return $id;
    }

    public function recordings(): string
    {
        $rows = model(InstituteRecordingModel::class)
            ->select('institute_recordings.*, institute_users.name AS uploader_name, institute_classes.title AS class_title, institute_courses.title AS course_title')
            ->join('institute_users', 'institute_users.id = institute_recordings.uploader_id')
            ->join('institute_classes', 'institute_classes.id = institute_recordings.class_id')
            ->join('institute_courses', 'institute_courses.id = institute_classes.course_id')
            ->orderBy('institute_recordings.created_at', 'DESC')
            ->findAll(200);

        return $this->instituteView('admin/recordings', [
            'recordings' => $rows,
            'title'      => t('institute.manageRecordings'),
        ]);
    }

    public function editRecording(int $id): string|RedirectResponse
    {
        $row = model(InstituteRecordingModel::class)->find($id);
        if (! is_array($row)) {
            return redirect()->to(admin_url('recordings'));
        }

        $class = model(InstituteClassModel::class)->withCourse((int) $row['class_id']);

        return $this->instituteView('admin/recording_edit', [
            'recording' => $row,
            'class'     => $class,
            'title'     => t('institute.editRecording'),
        ]);
    }

    public function updateRecording(int $id): RedirectResponse
    {
        $row = model(InstituteRecordingModel::class)->find($id);
        if (! is_array($row)) {
            return redirect()->to(admin_url('recordings'));
        }

        if (! $this->validate([
            'title'      => 'permit_empty|max_length[160]',
            'notes'      => 'permit_empty|max_length[4000]',
            'trim_start' => 'permit_empty|integer',
            'trim_end'   => 'permit_empty|integer',
            'visibility' => 'required|in_list[enrolled,admin]',
        ])) {
            return redirect()->to(admin_url('recordings/' . $id))->withInput()->with('errors', $this->validator->getErrors());
        }

        model(InstituteRecordingModel::class)->update($id, [
            'title'      => trim((string) $this->request->getPost('title')) ?: $row['original_name'],
            'notes'      => trim((string) $this->request->getPost('notes')),
            'trim_start' => max(0, (int) $this->request->getPost('trim_start')),
            'trim_end'   => $this->request->getPost('trim_end') === '' || $this->request->getPost('trim_end') === null
                ? null
                : max(0, (int) $this->request->getPost('trim_end')),
            'visibility' => (string) $this->request->getPost('visibility'),
        ]);

        $this->tryFfmpegTrim($id);

        return redirect()->to(admin_url('recordings/' . $id))->with('success', t('institute.recordingUpdated'));
    }

    public function deleteRecording(int $id): RedirectResponse
    {
        $row = model(InstituteRecordingModel::class)->find($id);
        if (is_array($row)) {
            $path = $this->recordingsDir() . DIRECTORY_SEPARATOR . $row['filename'];
            if (is_file($path)) {
                unlink($path);
            }
            model(InstituteRecordingModel::class)->delete($id);
        }

        return redirect()->to(admin_url('recordings'))->with('success', t('institute.recordingDeleted'));
    }

    private function tryFfmpegTrim(int $id): void
    {
        $row = model(InstituteRecordingModel::class)->find($id);
        if (! is_array($row) || ((int) $row['trim_start'] === 0 && $row['trim_end'] === null)) {
            return;
        }

        $ffmpeg = trim((string) shell_exec('where ffmpeg 2>NUL'));
        if ($ffmpeg === '') {
            $ffmpeg = trim((string) shell_exec('command -v ffmpeg 2>/dev/null'));
        }
        if ($ffmpeg === '') {
            return;
        }

        $src = $this->recordingsDir() . DIRECTORY_SEPARATOR . $row['filename'];
        if (! is_file($src)) {
            return;
        }

        $out = $this->recordingsDir() . DIRECTORY_SEPARATOR . 'trim_' . $row['filename'];
        $ss  = (int) $row['trim_start'];
        $cmd = 'ffmpeg -y -ss ' . $ss . ' -i ' . escapeshellarg($src);
        if ($row['trim_end'] !== null) {
            $len = max(1, (int) $row['trim_end'] - $ss);
            $cmd .= ' -t ' . $len;
        }
        $cmd .= ' -c copy ' . escapeshellarg($out) . ' 2>&1';
        exec($cmd, $output, $code);
        if ($code === 0 && is_file($out)) {
            unlink($src);
            rename($out, $src);
        }
    }
}
