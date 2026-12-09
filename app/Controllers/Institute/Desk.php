<?php

namespace App\Controllers\Institute;

use App\Models\InstituteClassModel;
use App\Models\InstituteClassNoteModel;
use App\Models\InstituteCourseModel;
use App\Models\InstituteEnrollmentModel;
use App\Models\InstituteMaterialModel;
use App\Models\InstituteModuleDoneModel;
use App\Models\InstituteModuleModel;
use App\Models\InstituteNotificationModel;
use App\Models\InstituteRecordingModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class Desk extends BaseInstituteController
{
    public function inbox(): string|RedirectResponse
    {
        $me = $this->gate();
        if ($me instanceof RedirectResponse) {
            return $me;
        }

        return $this->instituteView('desk/inbox', [
            'notes' => model(InstituteNotificationModel::class)->forUser((int) $me['id'], 80),
            'title' => t('institute.inbox'),
        ]);
    }

    public function read(int $id): RedirectResponse
    {
        $me = $this->gate();
        if ($me instanceof RedirectResponse) {
            return $me;
        }

        $row = model(InstituteNotificationModel::class)->find($id);
        if (is_array($row) && (int) $row['user_id'] === (int) $me['id']) {
            model(InstituteNotificationModel::class)->markRead((int) $me['id'], $id);
            $url = trim((string) ($row['url'] ?? ''));
            if ($url !== '') {
                if (! preg_match('#^https?://#i', $url)) {
                    $url = base_url(ltrim($url, '/'));
                }
                $root = rtrim(base_url('/'), '/');
                if (str_starts_with($url, $root)) {
                    return redirect()->to($url);
                }
            }
        }

        return redirect()->to(base_url('institute/inbox'));
    }

    public function readAll(): RedirectResponse
    {
        $me = $this->gate();
        if ($me instanceof RedirectResponse) {
            return $me;
        }

        model(InstituteNotificationModel::class)->markAll((int) $me['id']);

        return redirect()->to(base_url('institute/inbox'))->with('success', t('institute.inboxCleared'));
    }

    public function library(): string|RedirectResponse
    {
        $me = $this->gate();
        if ($me instanceof RedirectResponse) {
            return $me;
        }

        $ids = $this->courseIds($me);
        $q   = trim((string) $this->request->getGet('q'));

        $materials = [];
        $clips     = [];
        $notes     = [];
        if ($ids !== []) {
            $mat = model(InstituteMaterialModel::class)
                ->select('institute_materials.*, institute_courses.title AS course_title, institute_courses.slug AS course_slug')
                ->join('institute_courses', 'institute_courses.id = institute_materials.course_id')
                ->whereIn('institute_materials.course_id', $ids)
                ->orderBy('institute_materials.id', 'DESC');
            if ($q !== '') {
                $mat->groupStart()->like('institute_materials.title', $q)->orLike('institute_materials.body', $q)->groupEnd();
            }
            $materials = $mat->findAll(60);

            $uid = (int) $me['id'];
            $rec = model(InstituteRecordingModel::class)
                ->select('institute_recordings.*, institute_classes.title AS class_title, institute_courses.title AS course_title')
                ->join('institute_classes', 'institute_classes.id = institute_recordings.class_id')
                ->join('institute_courses', 'institute_courses.id = institute_classes.course_id')
                ->groupStart()
                    ->where('institute_recordings.uploader_id', $uid)
                    ->orGroupStart()
                        ->whereIn('institute_courses.id', $ids)
                        ->where('institute_recordings.visibility', 'enrolled')
                    ->groupEnd()
                ->groupEnd()
                ->orderBy('institute_recordings.created_at', 'DESC');
            if ($q !== '') {
                $rec->groupStart()
                    ->like('institute_recordings.title', $q)
                    ->orLike('institute_recordings.original_name', $q)
                    ->orLike('institute_recordings.notes', $q)
                    ->groupEnd();
            }
            $clips = $rec->findAll(40);

            if (($me['role'] ?? '') === 'student') {
                $notes = model(InstituteClassNoteModel::class)
                    ->select('institute_class_notes.*, institute_classes.title AS class_title, institute_courses.title AS course_title, institute_courses.slug AS course_slug')
                    ->join('institute_classes', 'institute_classes.id = institute_class_notes.class_id')
                    ->join('institute_courses', 'institute_courses.id = institute_classes.course_id')
                    ->where('institute_class_notes.user_id', (int) $me['id'])
                    ->whereIn('institute_classes.course_id', $ids)
                    ->where('institute_class_notes.body !=', '')
                    ->orderBy('institute_class_notes.updated_at', 'DESC')
                    ->findAll(30);
                if ($q !== '') {
                    $notes = array_values(array_filter($notes, static function ($row) use ($q) {
                        return stripos((string) ($row['body'] ?? ''), $q) !== false
                            || stripos((string) ($row['class_title'] ?? ''), $q) !== false;
                    }));
                }
            }
        }

        return $this->instituteView('desk/library', [
            'q'         => $q,
            'materials' => $materials,
            'clips'     => $clips,
            'notes'     => $notes,
            'title'     => t('institute.library'),
        ]);
    }

    public function search(): string|RedirectResponse
    {
        $me = $this->gate();
        if ($me instanceof RedirectResponse) {
            return $me;
        }

        $q = trim((string) $this->request->getGet('q'));
        $ids = $this->courseIds($me);
        $courses = [];
        $classes = [];
        $materials = [];
        if ($q !== '' && mb_strlen($q) >= 2) {
            $courses = model(InstituteCourseModel::class)
                ->select('institute_courses.*, institute_users.name AS instructor_name')
                ->join('institute_users', 'institute_users.id = institute_courses.instructor_id', 'left')
                ->where('institute_courses.status', 'published')
                ->groupStart()
                    ->like('institute_courses.title', $q)
                    ->orLike('institute_courses.summary', $q)
                ->groupEnd()
                ->findAll(12);

            if ($ids !== []) {
                $classes = model(InstituteClassModel::class)
                    ->select('institute_classes.*, institute_courses.title AS course_title, institute_courses.slug AS course_slug')
                    ->join('institute_courses', 'institute_courses.id = institute_classes.course_id')
                    ->whereIn('institute_classes.course_id', $ids)
                    ->groupStart()
                        ->like('institute_classes.title', $q)
                        ->orLike('institute_classes.agenda', $q)
                    ->groupEnd()
                    ->orderBy('starts_at', 'DESC')
                    ->findAll(16);

                $materials = model(InstituteMaterialModel::class)
                    ->select('institute_materials.*, institute_courses.title AS course_title, institute_courses.slug AS course_slug')
                    ->join('institute_courses', 'institute_courses.id = institute_materials.course_id')
                    ->whereIn('institute_materials.course_id', $ids)
                    ->groupStart()
                        ->like('institute_materials.title', $q)
                        ->orLike('institute_materials.body', $q)
                    ->groupEnd()
                    ->findAll(16);
            }
        }

        return $this->instituteView('desk/search', [
            'q'         => $q,
            'courses'   => $courses,
            'classes'   => $classes,
            'materials' => $materials,
            'title'     => t('institute.searchDesk'),
        ]);
    }

    public function calendar(): ResponseInterface|RedirectResponse
    {
        $me = $this->gate();
        if ($me instanceof RedirectResponse) {
            return $me;
        }

        $ids = $this->courseIds($me);
        $rows = $ids === [] ? [] : model(InstituteClassModel::class)
            ->select('institute_classes.*, institute_courses.title AS course_title')
            ->join('institute_courses', 'institute_courses.id = institute_classes.course_id')
            ->whereIn('institute_classes.course_id', $ids)
            ->where('institute_classes.status !=', 'cancelled')
            ->orderBy('starts_at', 'ASC')
            ->findAll(120);

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//SolqamTech Institute//EN',
            'CALSCALE:GREGORIAN',
            'X-WR-CALNAME:SolqamTech Institute',
        ];
        foreach ($rows as $row) {
            $start = strtotime((string) $row['starts_at']) ?: time();
            $end   = ! empty($row['ends_at']) ? (strtotime((string) $row['ends_at']) ?: $start + 5400) : $start + 5400;
            $uid   = 'class-' . (int) $row['id'] . '@solqamtech.com';
            $sum   = $this->icsText(($row['course_title'] ?? '') . ' · ' . ($row['title'] ?? ''));
            $lines[] = 'BEGIN:VEVENT';
            $lines[] = 'UID:' . $uid;
            $lines[] = 'DTSTAMP:' . gmdate('Ymd\THis\Z');
            $lines[] = 'DTSTART:' . gmdate('Ymd\THis\Z', $start);
            $lines[] = 'DTEND:' . gmdate('Ymd\THis\Z', $end);
            $lines[] = 'SUMMARY:' . $sum;
            $lines[] = 'DESCRIPTION:' . $this->icsText((string) ($row['agenda'] ?? ''));
            $lines[] = 'URL:' . base_url('institute/classroom/' . (int) $row['id']);
            $lines[] = 'END:VEVENT';
        }
        $lines[] = 'END:VCALENDAR';

        return $this->response
            ->setHeader('Content-Type', 'text/calendar; charset=utf-8')
            ->setHeader('Content-Disposition', 'attachment; filename="solqamtech-institute.ics"')
            ->setBody(implode("\r\n", $lines) . "\r\n");
    }

    public function module(int $id): RedirectResponse
    {
        $me = $this->gate();
        if ($me instanceof RedirectResponse) {
            return $me;
        }
        if (($me['role'] ?? '') !== 'student') {
            return redirect()->to(base_url('institute/dashboard'))->with('errors', ['auth' => t('institute.studentsOnly')]);
        }

        $mod = model(InstituteModuleModel::class)->find($id);
        if (! is_array($mod) || ! model(InstituteEnrollmentModel::class)->isEnrolled((int) $mod['course_id'], (int) $me['id'])) {
            return redirect()->to(base_url('institute/dashboard'))->with('errors', ['auth' => t('institute.forbidden')]);
        }

        model(InstituteModuleDoneModel::class)->toggle($id, (int) $me['id']);
        $course = model(InstituteCourseModel::class)->find((int) $mod['course_id']);
        $slug   = is_array($course) ? (string) $course['slug'] : '';

        return redirect()->to(base_url('institute/courses/' . $slug))->with('success', t('institute.weekSaved'));
    }

    /**
     * @return array<string, mixed>|RedirectResponse
     */
    private function gate(): array|RedirectResponse
    {
        $me = $this->me();
        if (! $me) {
            return redirect()->to(base_url('institute/login'));
        }
        if (! $this->isApproved($me)) {
            return redirect()->to(base_url('institute/dashboard'));
        }

        return $me;
    }

    /**
     * @param array<string, mixed> $me
     * @return list<int>
     */
    private function courseIds(array $me): array
    {
        if (($me['role'] ?? '') === 'instructor') {
            $rows = model(InstituteCourseModel::class)->select('id')->where('instructor_id', (int) $me['id'])->findAll();

            return array_map(static fn ($r) => (int) $r['id'], $rows);
        }
        if (($me['role'] ?? '') === 'admin') {
            $rows = model(InstituteCourseModel::class)->select('id')->findAll();

            return array_map(static fn ($r) => (int) $r['id'], $rows);
        }

        $rows = model(InstituteEnrollmentModel::class)->coursesForStudent((int) $me['id']);

        return array_map(static fn ($r) => (int) $r['id'], $rows);
    }

    private function icsText(string $value): string
    {
        $value = str_replace(["\r", "\n"], ['', '\\n'], $value);

        return addcslashes($value, ',;');
    }
}
