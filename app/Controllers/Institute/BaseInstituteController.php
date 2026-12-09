<?php

namespace App\Controllers\Institute;

use App\Controllers\BaseController;
use App\Models\InstituteUserModel;

abstract class BaseInstituteController extends BaseController
{
    protected function me(): ?array
    {
        $id = (int) session('institute_user_id');
        if ($id < 1) {
            return null;
        }

        return model(InstituteUserModel::class)->withProfile($id);
    }

    protected function instituteView(string $view, array $data = []): string
    {
        $this->response->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $this->response->setHeader('Pragma', 'no-cache');

        $store = new \App\Libraries\InstituteStore();
        $term  = $store->read();

        $data['site']           = $this->site;
        $data['me']             = $data['me'] ?? $this->me();
        $data['admissionOpen']  = $data['admissionOpen'] ?? $term['admission_open'];
        $data['admissionTerm']  = $data['admissionTerm'] ?? $term['term'];
        $data['title']          ??= t('institute.title');
        $data['description']    ??= t('institute.metaDesc');
        $data['canonical']      ??= current_url();
        $data['inboxUnread']    = 0;
        $data['inboxPeek']      = [];
        $me = $data['me'];
        if (is_array($me) && ($me['status'] ?? '') === 'active') {
            $inbox = model(\App\Models\InstituteNotificationModel::class);
            $data['inboxUnread'] = $inbox->unreadCount((int) $me['id']);
            $data['inboxPeek']   = $inbox->forUser((int) $me['id'], 5);
        }

        return view('institute/' . $view, $data);
    }

    protected function recordingsDir(): string
    {
        $dir = WRITEPATH . 'institute' . DIRECTORY_SEPARATOR . 'recordings';
        if (! is_dir($dir)) {
            mkdir($dir, 0750, true);
        }

        return $dir;
    }

    protected function isApproved(?array $me = null): bool
    {
        $me ??= $this->me();

        return is_array($me) && ($me['status'] ?? '') === 'active';
    }

    protected function canAccessCourse(array $me, array $course): bool
    {
        if (($me['role'] ?? '') === 'admin') {
            return true;
        }
        if (($me['status'] ?? '') !== 'active') {
            return false;
        }
        if ((int) ($course['instructor_id'] ?? 0) === (int) $me['id']) {
            return true;
        }

        $courseId = isset($course['course_id']) ? (int) $course['course_id'] : (int) ($course['id'] ?? 0);

        return $courseId > 0 && model('App\Models\InstituteEnrollmentModel')->isEnrolled($courseId, (int) $me['id']);
    }
}
