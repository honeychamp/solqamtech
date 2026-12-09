<?php

namespace App\Controllers\Institute;

use App\Libraries\InstituteMail;
use App\Libraries\RecordingMedia;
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
        $mimeIn  = $file->getMimeType() ?: ($file->getClientMimeType() ?: '');
        // Some browsers send empty/octet-stream for webm chunks
        if ($mimeIn === '' || $mimeIn === 'application/octet-stream') {
            $mimeIn = 'video/webm';
        }
        if ($file->getSize() > $max || ! in_array($mimeIn, $allowed, true)) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'error' => t('institute.uploadType')]);
        }

        $part     = max(0, (int) $this->request->getPost('part'));
        $final    = (string) $this->request->getPost('final') === '1';
        $original = $file->getClientName() ?: 'clip.webm';
        $mime     = $mimeIn;
        $ext      = str_contains($mimeIn, 'mp4') ? 'mp4' : 'webm';
        $name     = $classId . '_' . $me['id'] . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $dir      = $this->recordingsDir();
        $file->move($dir, $name);

        $media = new RecordingMedia();
        $path  = $dir . DIRECTORY_SEPARATOR . $name;
        if (! $media->isPlayable($path)) {
            @unlink($path);

            return $this->response->setStatusCode(422)->setJSON([
                'ok'    => false,
                'error' => t('institute.uploadCorrupt'),
                'csrf'  => csrf_hash(),
            ]);
        }

        $converted = $media->preferMp4($dir, $name, $mime);
        if (is_array($converted)) {
            $name = $converted['filename'];
            $mime = $converted['mime'];
            $path = $dir . DIRECTORY_SEPARATOR . $name;
        }

        if ($source === 'auto') {
            // One full-lecture file (preferred). Legacy mid-class parts still titled if posted.
            $clipTitle = $part > 1
                ? t('institute.lectureArchivePart', ['class' => (string) $class['title'], 'n' => (string) $part])
                : t('institute.lectureArchiveTitle', ['class' => (string) $class['title']]);
        } else {
            $clipTitle = $class['title'] . ' — ' . $source;
        }

        $id = model(InstituteRecordingModel::class)->insert([
            'class_id'      => $classId,
            'uploader_id'   => (int) $me['id'],
            'source'        => $source,
            'filename'      => $name,
            'original_name' => $original,
            'mime'          => $mime,
            'size_bytes'    => (int) filesize($path),
            'title'         => $clipTitle,
            // auto lecture → admin only until admin shares; personal Record → uploader dashboard only
            'visibility'    => $source === 'auto' ? 'admin' : 'private',
        ], true);

        $note  = new \App\Libraries\InstituteNotify();
        $title = t('institute.recordingReadyTitle');
        $body  = t('institute.recordingReadyBody', ['class' => (string) $class['title']]);
        if ($source === 'auto') {
            $note->toAdmins('recording', $title, $body, 'admin/recordings');
            $admin = model(InstituteUserModel::class)->where('role', 'admin')->first();
            if (is_array($admin)) {
                (new InstituteMail())->recordingReady($admin, (string) $class['title']);
            }
        } else {
            // Personal clip → only the person who recorded
            $note->toUser((int) $me['id'], 'recording', $title, $body, 'institute/recordings', (int) $class['course_id']);
        }

        return $this->response->setJSON([
            'ok'    => true,
            'id'    => $id,
            'part'  => $part,
            'final' => $final,
            'csrf'  => csrf_hash(),
        ]);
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

        $media = new RecordingMedia();
        $name  = $media->downloadName($row);

        return $this->response->setHeader('Content-Type', $media->contentType($row))
            ->setHeader('Content-Disposition', 'inline; filename="' . $name . '"')
            ->setHeader('Accept-Ranges', 'bytes')
            ->setHeader('Cache-Control', 'private, max-age=0, no-store')
            ->setBody(file_get_contents($path));
    }

    public function mine(): string
    {
        $me  = $this->me();
        $uid = (int) $me['id'];
        $q   = model(InstituteRecordingModel::class)
            ->select('institute_recordings.*, institute_classes.title AS class_title, institute_courses.title AS course_title')
            ->join('institute_classes', 'institute_classes.id = institute_recordings.class_id')
            ->join('institute_courses', 'institute_courses.id = institute_classes.course_id');

        if ($me['role'] === 'student') {
            $ids = array_map(
                static fn ($c) => (int) $c['id'],
                model(InstituteEnrollmentModel::class)->coursesForStudent($uid)
            );
            if ($ids === []) {
                // Still show personal private clips
                $rows = model(InstituteRecordingModel::class)
                    ->select('institute_recordings.*, institute_classes.title AS class_title, institute_courses.title AS course_title')
                    ->join('institute_classes', 'institute_classes.id = institute_recordings.class_id')
                    ->join('institute_courses', 'institute_courses.id = institute_classes.course_id')
                    ->where('institute_recordings.uploader_id', $uid)
                    ->orderBy('institute_recordings.created_at', 'DESC')
                    ->findAll();
            } else {
                $rows = $q->whereIn('institute_courses.id', $ids)
                    ->groupStart()
                        ->where('institute_recordings.visibility', 'enrolled')
                        ->orWhere('institute_recordings.uploader_id', $uid)
                    ->groupEnd()
                    ->orderBy('institute_recordings.created_at', 'DESC')
                    ->findAll();
            }
        } elseif ($me['role'] === 'instructor') {
            $rows = $q->groupStart()
                    ->groupStart()
                        ->where('institute_courses.instructor_id', $uid)
                        ->where('institute_recordings.visibility', 'enrolled')
                    ->groupEnd()
                    ->orWhere('institute_recordings.uploader_id', $uid)
                ->groupEnd()
                ->orderBy('institute_recordings.created_at', 'DESC')
                ->findAll();
        } else {
            $rows = $q->orderBy('institute_recordings.created_at', 'DESC')->findAll();
        }

        return $this->instituteView('recordings/index', [
            'recordings' => $rows,
            'title'      => t('institute.myRecordings'),
        ]);
    }

    public function download(int $id)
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

        $media = new RecordingMedia();
        $name  = $media->downloadName($row);

        return $this->response->download($path, null)
            ->setFileName($name)
            ->setContentType($media->contentType($row));
    }

    private function canWatch(array $me, array $class, array $row): bool
    {
        if ($me['role'] === 'admin') {
            return true;
        }
        // Personal Record clip — only the uploader
        if (($row['visibility'] ?? '') === 'private') {
            return (int) ($row['uploader_id'] ?? 0) === (int) $me['id'];
        }
        if (($row['visibility'] ?? '') === 'admin') {
            return false;
        }

        return $this->canAccessCourse($me, $class);
    }
}
