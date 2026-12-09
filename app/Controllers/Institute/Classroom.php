<?php

namespace App\Controllers\Institute;

use App\Models\InstituteAnnouncementModel;
use App\Models\InstituteAttendanceModel;
use App\Models\InstituteClassModel;
use App\Models\InstituteClassNoteModel;
use App\Models\InstituteEnrollmentModel;
use App\Models\InstituteHandModel;
use App\Models\InstituteLiveAskModel;
use App\Models\InstituteMaterialModel;
use App\Models\InstituteMessageModel;
use App\Models\InstitutePollModel;
use App\Models\InstitutePollVoteModel;
use App\Models\InstituteReactionModel;
use App\Models\InstituteRecordingModel;
use App\Models\InstituteSignalModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Institute;

class Classroom extends BaseInstituteController
{
    public function show(int $id): string|RedirectResponse
    {
        $me    = $this->me();
        $class = model(InstituteClassModel::class)->withCourse($id);
        if (! $me || ! is_array($class) || ! $this->canOpen($me, $class)) {
            return redirect()->to(base_url('institute/dashboard'))->with('errors', ['auth' => t('institute.cannotJoin')]);
        }

        $phase = $this->phase($class);
        $isMod = $this->isModerator($me, $class);
        $attend = model(InstituteAttendanceModel::class);
        $admit  = 'admitted';
        if (in_array($phase, ['lobby', 'live'], true)) {
            if ($isMod) {
                $attend->markJoin($id, (int) $me['id'], 'admitted');
            } elseif (($me['role'] ?? '') === 'student') {
                $admit = $attend->requestJoin($id, (int) $me['id']);
                if ($admit === 'new') {
                    $admit = 'pending';
                    (new \App\Libraries\InstituteNotify())->toClassHosts(
                        $class,
                        'join',
                        t('institute.joinAskTitle', ['name' => $me['name'] ?? '']),
                        t('institute.joinAskBody', ['name' => $me['name'] ?? '', 'class' => $class['title']]),
                        'institute/classroom/' . $id
                    );
                }
            }
        }

        $courseId = (int) $class['course_id'];
        $myHand   = false;
        $hands    = model(InstituteHandModel::class)->raised($id);
        foreach ($hands as $hand) {
            if ((int) ($hand['user_id'] ?? 0) === (int) $me['id']) {
                $myHand = true;
                break;
            }
        }

        return $this->instituteView('classroom/show', [
            'class'         => $class,
            'phase'         => $phase,
            'isModerator'   => $isMod,
            'jitsiDomain'   => config(Institute::class)->jitsiDomain,
            'recordings'    => model(InstituteRecordingModel::class)->forClass($id),
            'roster'        => model(InstituteAttendanceModel::class)->roster($id),
            'hands'         => $hands,
            'myHand'        => $myHand,
            'expected'      => model(InstituteEnrollmentModel::class)->studentsForCourse($courseId),
            'materials'     => model(InstituteMaterialModel::class)->forCourse($courseId, $id),
            'announcements' => model(InstituteAnnouncementModel::class)->latest(6, $courseId),
            'messages'      => model(InstituteMessageModel::class)->forClass($id, 0, $isMod, (int) $me['id']),
            'pinned'        => model(InstituteMessageModel::class)->pinned($id),
            'poll'          => model(InstitutePollModel::class)->payload($id, (int) $me['id']),
            'asks'          => model(InstituteLiveAskModel::class)->forClass($id, $isMod, (int) $me['id']),
            'note'          => model(InstituteClassNoteModel::class)->forUser($id, (int) $me['id']),
            'signals'       => model(InstituteSignalModel::class)->snapshot($id, (int) $me['id']),
            'opensAt'       => $this->opensAt($class),
            'admitStatus'   => $admit,
            'awaitAdmit'    => ! $isMod && $admit !== 'admitted',
            // Every live moderator must archive full lecture video+voice for admin
            'autoRecord'    => $isMod && $phase === 'live',
            'title'         => $class['title'] . ' | ' . t('institute.title'),
        ]);
    }

    public function start(int $id): RedirectResponse|ResponseInterface
    {
        $me    = $this->me();
        $class = model(InstituteClassModel::class)->withCourse($id);
        $wantsJson = $this->request->isAJAX()
            || str_contains(strtolower($this->request->getHeaderLine('Accept')), 'application/json');

        if (! $me || ! is_array($class) || ! $this->isModerator($me, $class)) {
            if ($wantsJson) {
                return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'error' => t('institute.forbidden')]);
            }

            return redirect()->to(base_url('institute/dashboard'))->with('errors', ['auth' => t('institute.forbidden')]);
        }
        if (inst_admission_open()) {
            if ($wantsJson) {
                return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'error' => t('institute.admissionBlocksLive')]);
            }

            return redirect()->to(base_url('institute/classroom/' . $id))->with('errors', ['form' => t('institute.admissionBlocksLive')]);
        }

        model(InstituteClassModel::class)->update($id, ['status' => 'live']);
        model(InstituteAttendanceModel::class)->markJoin($id, (int) $me['id'], 'admitted');
        session()->set('auto_record_class', $id);
        $this->systemLine($id, (int) $me['id'], t('institute.sysStarted'));
        $when = inst_when($class['starts_at']);
        $mail = new \App\Libraries\InstituteNotify();
        $mail->toCourseStudents(
            (int) $class['course_id'],
            'live',
            t('institute.classLiveTitle', ['class' => $class['title']]),
            t('institute.classLiveBody', ['when' => $when, 'course' => (string) ($class['course_title'] ?? '')]),
            'institute/classroom/' . $id
        );
        $mail->toClassHosts(
            $class,
            'live',
            t('institute.classLiveTitle', ['class' => $class['title']]),
            t('institute.classLiveHostBody', ['when' => $when]),
            'institute/classroom/' . $id
        );

        if ($wantsJson) {
            return $this->response->setJSON([
                'ok'     => true,
                'status' => 'live',
                'csrf'   => csrf_hash(),
            ]);
        }

        return redirect()->to(base_url('institute/classroom/' . $id));
    }

    public function end(int $id): RedirectResponse
    {
        $me    = $this->me();
        $class = model(InstituteClassModel::class)->withCourse($id);
        if (! $me || ! is_array($class) || ! $this->isModerator($me, $class)) {
            return redirect()->to(base_url('institute/dashboard'))->with('errors', ['auth' => t('institute.forbidden')]);
        }

        model(InstituteClassModel::class)->update($id, [
            'status'  => 'ended',
            'ends_at' => date('Y-m-d H:i:s'),
        ]);
        model(InstituteHandModel::class)->where('class_id', $id)->delete();
        $this->systemLine($id, (int) $me['id'], t('institute.sysEnded'));
        session()->remove('auto_record_class');

        $fresh = model(InstituteClassModel::class)->withCourse($id);
        if (is_array($fresh)) {
            $sheet = new \App\Libraries\ClassLectureSheet();
            $built = $sheet->build($fresh);
            if (is_array($built)) {
                $sheet->notifyEveryone($fresh, $built['url']);
            }
        }

        return redirect()->to(base_url('institute/classroom/' . $id))->with('success', t('institute.classEnded'));
    }

    public function leave(int $id): RedirectResponse
    {
        $me = $this->me();
        if ($me) {
            model(InstituteAttendanceModel::class)->markLeave($id, (int) $me['id']);
            model(InstituteHandModel::class)->where('class_id', $id)->where('user_id', (int) $me['id'])->delete();
        }

        return redirect()->to(base_url('institute/dashboard'));
    }

    public function admit(int $id, int $userId): ResponseInterface
    {
        $gate = $this->gate($id, true);
        if ($gate instanceof ResponseInterface) {
            return $gate;
        }
        [, $class] = $gate;
        if (! model(InstituteAttendanceModel::class)->setAdmit($id, $userId, 'admitted')) {
            return $this->response->setJSON(['ok' => false, 'csrf' => csrf_hash()]);
        }
        $student = model(\App\Models\InstituteUserModel::class)->find($userId);
        if (is_array($student)) {
            (new \App\Libraries\InstituteNotify())->toUser(
                $userId,
                'join',
                t('institute.joinAcceptedTitle'),
                t('institute.joinAcceptedBody', ['class' => $class['title']]),
                'institute/classroom/' . $id,
                (int) $class['course_id']
            );
        }

        return $this->response->setJSON([
            'ok'     => true,
            'roster' => model(InstituteAttendanceModel::class)->roster($id),
            'csrf'   => csrf_hash(),
        ]);
    }

    public function deny(int $id, int $userId): ResponseInterface
    {
        $gate = $this->gate($id, true);
        if ($gate instanceof ResponseInterface) {
            return $gate;
        }
        [, $class] = $gate;
        model(InstituteAttendanceModel::class)->setAdmit($id, $userId, 'denied');
        (new \App\Libraries\InstituteNotify())->toUser(
            $userId,
            'join',
            t('institute.joinDeniedTitle'),
            t('institute.joinDeniedBody', ['class' => $class['title'] ?? '']),
            'institute/dashboard',
            isset($class['course_id']) ? (int) $class['course_id'] : null
        );

        return $this->response->setJSON([
            'ok'     => true,
            'roster' => model(InstituteAttendanceModel::class)->roster($id),
            'csrf'   => csrf_hash(),
        ]);
    }

    public function live(int $id): ResponseInterface
    {
        $gate = $this->gate($id);
        if ($gate instanceof ResponseInterface) {
            return $gate;
        }
        [$me, $class, $isMod] = $gate;
        $phase  = $this->phase($class);
        $attend = model(InstituteAttendanceModel::class);
        $admit  = $isMod ? 'admitted' : $attend->statusFor($id, (int) $me['id']);
        if (in_array($phase, ['lobby', 'live'], true)) {
            if ($isMod || $admit === 'admitted') {
                $attend->markJoin($id, (int) $me['id'], 'admitted');
                $admit = 'admitted';
            }
        }

        $after   = (int) $this->request->getGet('after');
        $reactAfter = (int) $this->request->getGet('reactAfter');
        $roster  = model(InstituteAttendanceModel::class)->roster($id);
        $inRoom  = 0;
        foreach ($roster as $row) {
            if (! empty($row['present'])) {
                $inRoom++;
            }
        }

        $pending = [];
        if ($isMod) {
            foreach ($roster as $row) {
                if (! empty($row['pending'])) {
                    $pending[] = [
                        'user_id' => (int) $row['user_id'],
                        'name'    => $row['name'] ?? '',
                        'joined'  => $row['joined_at'] ?? '',
                    ];
                }
            }
        }

        return $this->response->setJSON([
            'ok'        => true,
            'phase'     => $phase,
            'status'    => $class['status'],
            'admitted'  => $admit === 'admitted',
            'pending'   => $pending,
            'messages'  => model(InstituteMessageModel::class)->forClass($id, $after, $isMod, (int) $me['id']),
            'pinned'    => model(InstituteMessageModel::class)->pinned($id),
            'roster'    => $roster,
            'hands'     => model(InstituteHandModel::class)->raised($id),
            'poll'      => model(InstitutePollModel::class)->payload($id, (int) $me['id']),
            'reactions' => model(InstituteReactionModel::class)->recent($id, $reactAfter),
            'signals'   => model(InstituteSignalModel::class)->snapshot($id, (int) $me['id']),
            'asks'      => model(InstituteLiveAskModel::class)->forClass($id, $isMod, (int) $me['id']),
            'counts'    => [
                'inRoom'   => $inRoom,
                'expected' => count(model(InstituteEnrollmentModel::class)->studentsForCourse((int) $class['course_id'])),
                'hands'    => count(model(InstituteHandModel::class)->raised($id)),
            ],
            'csrf'      => csrf_hash(),
        ]);
    }

    public function message(int $id): ResponseInterface
    {
        $gate = $this->gate($id);
        if ($gate instanceof ResponseInterface) {
            return $gate;
        }
        [$me, $class, $isMod] = $gate;

        $body = trim((string) $this->request->getPost('body'));
        if ($body === '' || mb_strlen($body) > 1000) {
            return $this->response->setJSON(['ok' => false]);
        }

        $kind = (string) $this->request->getPost('kind');
        if ($kind !== 'host') {
            $kind = 'public';
        }

        $mid = model(InstituteMessageModel::class)->insert([
            'class_id'   => $id,
            'user_id'    => (int) $me['id'],
            'body'       => $body,
            'kind'       => $kind,
            'pinned'     => 0,
            'created_at' => date('Y-m-d H:i:s'),
        ], true);

        return $this->response->setJSON([
            'ok'      => true,
            'id'      => $mid,
            'name'    => $me['name'],
            'role'    => $me['role'],
            'body'    => $body,
            'kind'    => $kind,
            'created' => date('H:i'),
            'csrf'    => csrf_hash(),
        ]);
    }

    public function messages(int $id): ResponseInterface
    {
        $gate = $this->gate($id);
        if ($gate instanceof ResponseInterface) {
            return $gate;
        }
        [$me, $class, $isMod] = $gate;
        $after = (int) $this->request->getGet('after');

        return $this->response->setJSON([
            'ok'       => true,
            'messages' => model(InstituteMessageModel::class)->forClass($id, $after, $isMod, (int) $me['id']),
            'csrf'     => csrf_hash(),
        ]);
    }

    public function pin(int $id, int $mid): ResponseInterface
    {
        $gate = $this->gate($id, true);
        if ($gate instanceof ResponseInterface) {
            return $gate;
        }

        $row = model(InstituteMessageModel::class)->find($mid);
        if (! is_array($row) || (int) $row['class_id'] !== $id) {
            return $this->response->setJSON(['ok' => false]);
        }

        model(InstituteMessageModel::class)->pin($id, $mid);

        return $this->response->setJSON([
            'ok'     => true,
            'pinned' => model(InstituteMessageModel::class)->pinned($id),
            'csrf'   => csrf_hash(),
        ]);
    }

    public function unpin(int $id): ResponseInterface
    {
        $gate = $this->gate($id, true);
        if ($gate instanceof ResponseInterface) {
            return $gate;
        }

        model(InstituteMessageModel::class)->where('class_id', $id)->set(['pinned' => 0])->update();

        return $this->response->setJSON(['ok' => true, 'pinned' => null, 'csrf' => csrf_hash()]);
    }

    public function deleteMessage(int $id, int $mid): ResponseInterface
    {
        $gate = $this->gate($id, true);
        if ($gate instanceof ResponseInterface) {
            return $gate;
        }

        $row = model(InstituteMessageModel::class)->find($mid);
        if (is_array($row) && (int) $row['class_id'] === $id) {
            model(InstituteMessageModel::class)->delete($mid);
        }

        return $this->response->setJSON(['ok' => true, 'csrf' => csrf_hash()]);
    }

    public function attendance(int $id): ResponseInterface
    {
        $gate = $this->gate($id);
        if ($gate instanceof ResponseInterface) {
            return $gate;
        }
        [$me, $class] = $gate;

        $action = (string) $this->request->getPost('action');
        $attend = model(InstituteAttendanceModel::class);
        $isMod  = $this->isModerator($me, $class);
        if ($action === 'leave') {
            $attend->markLeave($id, (int) $me['id']);
        } elseif (in_array($this->phase($class), ['lobby', 'live'], true) && ($isMod || $attend->statusFor($id, (int) $me['id']) === 'admitted')) {
            $attend->markJoin($id, (int) $me['id'], 'admitted');
        }

        return $this->response->setJSON([
            'ok'     => true,
            'roster' => model(InstituteAttendanceModel::class)->roster($id),
            'hands'  => model(InstituteHandModel::class)->raised($id),
            'poll'   => model(InstitutePollModel::class)->payload($id, (int) $me['id']),
            'csrf'   => csrf_hash(),
        ]);
    }

    public function poll(int $id): ResponseInterface
    {
        $gate = $this->gate($id, true, true);
        if ($gate instanceof ResponseInterface) {
            return $gate;
        }
        [$me] = $gate;

        $question = trim((string) $this->request->getPost('question'));
        $raw      = $this->request->getPost('options');
        $options  = [];
        if (is_array($raw)) {
            foreach ($raw as $opt) {
                $opt = trim((string) $opt);
                if ($opt !== '') {
                    $options[] = mb_substr($opt, 0, 80);
                }
            }
        }
        $options = array_slice($options, 0, 4);
        if ($question === '' || count($options) < 2) {
            return $this->response->setJSON(['ok' => false]);
        }

        model(InstitutePollModel::class)->openPoll($id, (int) $me['id'], mb_substr($question, 0, 240), $options);

        return $this->response->setJSON([
            'ok'   => true,
            'poll' => model(InstitutePollModel::class)->payload($id, (int) $me['id']),
            'csrf' => csrf_hash(),
        ]);
    }

    public function vote(int $id): ResponseInterface
    {
        $gate = $this->gate($id);
        if ($gate instanceof ResponseInterface) {
            return $gate;
        }
        [$me] = $gate;

        $poll = model(InstitutePollModel::class)->openForClass($id);
        if (! is_array($poll)) {
            return $this->response->setJSON(['ok' => false]);
        }

        $choice = (int) $this->request->getPost('choice');
        if ($choice < 0 || $choice >= count($poll['options'])) {
            return $this->response->setJSON(['ok' => false]);
        }

        $votes = model(InstitutePollVoteModel::class);
        $mine  = $votes->where('poll_id', (int) $poll['id'])->where('user_id', (int) $me['id'])->first();
        if (is_array($mine)) {
            $votes->update((int) $mine['id'], ['choice' => $choice]);
        } else {
            $votes->insert([
                'poll_id' => (int) $poll['id'],
                'user_id' => (int) $me['id'],
                'choice'  => $choice,
            ]);
        }

        return $this->response->setJSON([
            'ok'   => true,
            'poll' => model(InstitutePollModel::class)->payload($id, (int) $me['id']),
            'csrf' => csrf_hash(),
        ]);
    }

    public function closePoll(int $id): ResponseInterface
    {
        $gate = $this->gate($id, true);
        if ($gate instanceof ResponseInterface) {
            return $gate;
        }
        [$me] = $gate;

        $poll = model(InstitutePollModel::class)->openForClass($id);
        if (is_array($poll)) {
            model(InstitutePollModel::class)->update((int) $poll['id'], ['status' => 'closed']);
        }

        return $this->response->setJSON([
            'ok'   => true,
            'poll' => model(InstitutePollModel::class)->payload($id, (int) $me['id']),
            'csrf' => csrf_hash(),
        ]);
    }

    public function hand(int $id): ResponseInterface
    {
        $gate = $this->gate($id, false, true);
        if ($gate instanceof ResponseInterface) {
            return $gate;
        }
        [$me] = $gate;

        $up = model(InstituteHandModel::class)->toggle($id, (int) $me['id']);

        return $this->response->setJSON([
            'ok'     => true,
            'raised' => $up,
            'hands'  => model(InstituteHandModel::class)->raised($id),
            'csrf'   => csrf_hash(),
        ]);
    }

    public function react(int $id): ResponseInterface
    {
        $gate = $this->gate($id, false, true);
        if ($gate instanceof ResponseInterface) {
            return $gate;
        }
        [$me] = $gate;

        $row = model(InstituteReactionModel::class)->push($id, (int) $me['id'], (string) $this->request->getPost('emoji'));
        if (! is_array($row)) {
            return $this->response->setJSON(['ok' => false, 'csrf' => csrf_hash()]);
        }

        return $this->response->setJSON(['ok' => true, 'reaction' => $row, 'csrf' => csrf_hash()]);
    }

    public function signal(int $id): ResponseInterface
    {
        $gate = $this->gate($id, false, true);
        if ($gate instanceof ResponseInterface) {
            return $gate;
        }
        [$me] = $gate;

        $ok = model(InstituteSignalModel::class)->push($id, (int) $me['id'], (string) $this->request->getPost('kind'));

        return $this->response->setJSON([
            'ok'      => $ok,
            'signals' => model(InstituteSignalModel::class)->snapshot($id, (int) $me['id']),
            'csrf'    => csrf_hash(),
        ]);
    }

    public function note(int $id): ResponseInterface
    {
        $gate = $this->gate($id);
        if ($gate instanceof ResponseInterface) {
            return $gate;
        }
        [$me] = $gate;

        model(InstituteClassNoteModel::class)->saveFor($id, (int) $me['id'], (string) $this->request->getPost('body'));

        return $this->response->setJSON(['ok' => true, 'csrf' => csrf_hash()]);
    }

    /**
     * Instructor/admin push spoken lecture captions (Web Speech) so Excel gets taught content.
     */
    public function transcript(int $id): ResponseInterface
    {
        $gate = $this->gate($id, true);
        if ($gate instanceof ResponseInterface) {
            return $gate;
        }
        [, $class] = $gate;
        if (($class['status'] ?? '') !== 'live' && ($class['status'] ?? '') !== 'ended') {
            return $this->response->setJSON(['ok' => false, 'error' => 'not_live']);
        }

        $chunk   = trim((string) $this->request->getPost('chunk'));
        $replace = (string) $this->request->getPost('mode') === 'replace';
        if ($chunk === '' && ! $replace) {
            return $this->response->setJSON(['ok' => false]);
        }
        if (mb_strlen($chunk) > 20000) {
            $chunk = mb_substr($chunk, 0, 20000);
        }

        $classes = model(InstituteClassModel::class);
        $row     = $classes->find($id);
        $prev    = is_array($row) ? trim((string) ($row['lecture_transcript'] ?? '')) : '';
        $next    = $replace ? $chunk : trim($prev . ($prev !== '' && $chunk !== '' ? "\n" : '') . $chunk);

        $digest  = new \App\Libraries\LectureDigest();
        $digested = $digest->digest($next);
        $classes->update($id, [
            'lecture_transcript' => $digested['transcript'],
            'lecture_points'     => $digested['points'] !== [] ? implode("\n", $digested['points']) : null,
        ]);

        return $this->response->setJSON([
            'ok'     => true,
            'chars'  => mb_strlen($digested['transcript']),
            'points' => count($digested['points']),
            'csrf'   => csrf_hash(),
        ]);
    }

    public function ask(int $id): ResponseInterface
    {
        $gate = $this->gate($id);
        if ($gate instanceof ResponseInterface) {
            return $gate;
        }
        [$me, $class, $isMod] = $gate;

        $body = trim((string) $this->request->getPost('body'));
        if (mb_strlen($body) < 4 || mb_strlen($body) > 1000) {
            return $this->response->setJSON(['ok' => false]);
        }

        model(InstituteLiveAskModel::class)->insert([
            'class_id'   => $id,
            'user_id'    => (int) $me['id'],
            'body'       => $body,
            'status'     => 'open',
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->response->setJSON([
            'ok'   => true,
            'asks' => model(InstituteLiveAskModel::class)->forClass($id, $isMod, (int) $me['id']),
            'csrf' => csrf_hash(),
        ]);
    }

    public function answerAsk(int $id, int $askId): ResponseInterface
    {
        $gate = $this->gate($id, true);
        if ($gate instanceof ResponseInterface) {
            return $gate;
        }
        [$me, $class, $isMod] = $gate;

        $row = model(InstituteLiveAskModel::class)->find($askId);
        if (! is_array($row) || (int) $row['class_id'] !== $id) {
            return $this->response->setJSON(['ok' => false]);
        }

        $answer = trim((string) $this->request->getPost('answer'));
        if (mb_strlen($answer) < 2) {
            return $this->response->setJSON(['ok' => false]);
        }

        model(InstituteLiveAskModel::class)->update($askId, [
            'answer'      => mb_substr($answer, 0, 2000),
            'answered_by' => (int) $me['id'],
            'status'      => 'answered',
            'answered_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->response->setJSON([
            'ok'   => true,
            'asks' => model(InstituteLiveAskModel::class)->forClass($id, $isMod, (int) $me['id']),
            'csrf' => csrf_hash(),
        ]);
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<string, mixed>, 2: bool}|ResponseInterface
     */
    private function gate(int $id, bool $moderator = false, bool $liveOnly = false): array|ResponseInterface
    {
        $me    = $this->me();
        $class = model(InstituteClassModel::class)->withCourse($id);
        if (! $me || ! is_array($class) || ! $this->canOpen($me, $class)) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false]);
        }
        $isMod = $this->isModerator($me, $class);
        if ($moderator && ! $isMod) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false]);
        }
        if ($liveOnly && $this->phase($class) !== 'live') {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false]);
        }

        return [$me, $class, $isMod];
    }

    private function systemLine(int $classId, int $userId, string $body): void
    {
        model(InstituteMessageModel::class)->insert([
            'class_id'   => $classId,
            'user_id'    => $userId,
            'body'       => $body,
            'kind'       => 'system',
            'pinned'     => 0,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    private function isModerator(array $me, array $class): bool
    {
        return $me['role'] === 'admin' || (int) $class['instructor_id'] === (int) $me['id'];
    }

    private function canOpen(array $me, array $class): bool
    {
        if (($me['status'] ?? '') !== 'active' && ($me['role'] ?? '') !== 'admin') {
            return false;
        }
        if ($this->isModerator($me, $class)) {
            return true;
        }
        if ($me['role'] !== 'student') {
            return false;
        }

        return model(InstituteEnrollmentModel::class)->isEnrolled((int) $class['course_id'], (int) $me['id']);
    }

    private function phase(array $class): string
    {
        $status = (string) ($class['status'] ?? '');
        if (in_array($status, ['ended', 'cancelled'], true)) {
            return 'recap';
        }
        // Jitsi only after moderator/admin Start (status=live). Early join stays lobby.
        if ($status === 'live') {
            return 'live';
        }

        return 'lobby';
    }

    private function opensAt(array $class): int
    {
        $cfg   = config(Institute::class);
        $start = strtotime((string) $class['starts_at']) ?: time();

        return $start - ($cfg->joinEarlyMinutes * 60);
    }
}
