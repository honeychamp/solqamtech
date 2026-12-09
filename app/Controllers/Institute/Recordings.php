<?php

namespace App\Controllers\Institute;

use App\Libraries\InstituteMail;
use App\Models\InstituteClassModel;
use App\Models\InstituteEnrollmentModel;
use App\Models\InstituteRecordingModel;
use App\Models\InstituteUserModel;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Institute;

class Recordings extends BaseInstituteController
{
    public function upload(): ResponseInterface
    {
        $me = $this->me();
        if (! $me) {
            return $this->response->setStatusCode(401)->setJSON(['ok' => false]);
        }

        $classId = (int) $this->request->getPost('class_id');
        $source  = (string) $this->request->getPost('source');
        if (! in_array($source, ['auto', 'instructor', 'student'], true)) {
            $source = $me['role'] === 'student' ? 'student' : 'instructor';
        }

        $class = model(InstituteClassModel::class)->withCourse($classId);
        if (! is_array($class) || ! $this->canAccessCourse($me, $class)) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'error' => t('institute.forbidden')]);
        }

        $file = $this->request->getFile('clip');
        if ($file === null || ! $file->isValid()) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'error' => t('institute.uploadFail')]);
        }

        $cfg     = config(Institute::class);
        $max     = $cfg->maxRecordingMb * 1024 * 1024;
        $allowed = ['video/webm', 'video/mp4', 'audio/webm', 'audio/mp4'];
        if ($file->getSize() > $max || ! in_array($file->getMimeType(), $allowed, true)) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'error' => t('institute.uploadType')]);
        }

        $original = $file->getClientName() ?: 'clip.webm';
        $mime     = $file->getMimeType() ?: ($file->getClientMimeType() ?: 'video/webm');
        $name     = $classId . '_' . $me['id'] . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.webm';
        $file->move($this->recordingsDir(), $name);

        $id = model(InstituteRecordingModel::class)->insert([
            'class_id'      => $classId,
            'uploader_id'   => (int) $me['id'],
            'source'        => $source,
            'filename'      => $name,
            'original_name' => $original,
            'mime'          => $mime,
            'size_bytes'    => (int) filesize($this->recordingsDir() . DIRECTORY_SEPARATOR . $name),
            'title'         => $class['title'] . ' — ' . $source,
            'visibility'    => 'enrolled',
        ], true);

        $note  = new \App\Libraries\InstituteNotify();
        $title = t('institute.recordingReadyTitle');
        $body  = t('institute.recordingReadyBody', ['class' => (string) $class['title']]);
        $note->toAdmins('recording', $title, $body, 'admin/recordings');
        $note->toCourseStudents((int) $class['course_id'], 'recording', $title, $body, 'institute/recordings');
        $instructorId = (int) ($class['instructor_id'] ?? 0);
        if ($instructorId > 0) {
            $note->toUser($instructorId, 'recording', $title, $body, 'institute/recordings', (int) $class['course_id']);
        }
        $admin = model(InstituteUserModel::class)->where('role', 'admin')->first();
        if (is_array($admin)) {
            (new InstituteMail())->recordingReady($admin, (string) $class['title']);
        }

        return $this->response->setJSON(['ok' => true, 'id' => $id, 'csrf' => csrf_hash()]);
    }

    public function report(int $classId)
    {
        $me    = $this->me();
        $class = model(InstituteClassModel::class)->withCourse($classId);
        if (! $me || ! is_array($class) || ! $this->canAccessCourse($me, $class)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $sheet = new \App\Libraries\ClassLectureSheet();
        $path  = $sheet->latestForClass($classId);
        if ($path === null || ! is_file($path)) {
            $built = $sheet->build($class);
            $path  = $built['path'] ?? null;
        }
        if ($path === null || ! is_file($path)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return $this->response->download($path, null)->setFileName(basename($path));
    }

    public function play(int $id)
    {
        $me  = $this->me();
        $row = model(InstituteRecordingModel::class)->find($id);
        if (! $me || ! is_array($row)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $class = model(InstituteClassModel::class)->withCourse((int) $row['class_id']);
        if (! is_array($class) || ! $this->canWatch($me, $class, $row)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $path = $this->recordingsDir() . DIRECTORY_SEPARATOR . $row['filename'];
        if (! is_file($path)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return $this->response->setHeader('Content-Type', $row['mime'] ?: 'video/webm')
            ->setHeader('Content-Disposition', 'inline; filename="' . basename($row['filename']) . '"')
            ->setHeader('Cache-Control', 'private, max-age=0, no-store')
            ->setBody(file_get_contents($path));
    }

    public function mine(): string
    {
        $me = $this->me();
        $q  = model(InstituteRecordingModel::class)
            ->select('institute_recordings.*, institute_classes.title AS class_title, institute_courses.title AS course_title')
            ->join('institute_classes', 'institute_classes.id = institute_recordings.class_id')
            ->join('institute_courses', 'institute_courses.id = institute_classes.course_id');

        if ($me['role'] === 'student') {
            $ids = array_map(
                static fn ($c) => (int) $c['id'],
                model(InstituteEnrollmentModel::class)->coursesForStudent((int) $me['id'])
            );
            if ($ids === []) {
                $rows = [];
            } else {
                $rows = $q->whereIn('institute_courses.id', $ids)->where('visibility', 'enrolled')->orderBy('institute_recordings.created_at', 'DESC')->findAll();
            }
        } elseif ($me['role'] === 'instructor') {
            $rows = $q->where('institute_courses.instructor_id', $me['id'])->orderBy('institute_recordings.created_at', 'DESC')->findAll();
        } else {
            $rows = $q->orderBy('institute_recordings.created_at', 'DESC')->findAll();
        }

        return $this->instituteView('recordings/index', [
            'recordings' => $rows,
            'title'      => t('institute.myRecordings'),
        ]);
    }

    private function canWatch(array $me, array $class, array $row): bool
    {
        if ($me['role'] === 'admin') {
            return true;
        }
        if ($row['visibility'] === 'admin') {
            return false;
        }

        return $this->canAccessCourse($me, $class);
    }
}
