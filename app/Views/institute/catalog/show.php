<?= $this->extend('institute/layout') ?>
<?= $this->section('content') ?>
<?php
    $next = null;
    $best = null;
    foreach ($classes as $c) {
        if (! in_array($c['status'], ['scheduled', 'live'], true)) {
            continue;
        }
        $ts = strtotime((string) $c['starts_at']) ?: PHP_INT_MAX;
        if ($best === null || $ts < $best) {
            $best = $ts;
            $next = $c;
        }
    }
    $sessionN = count($classes);
    $sessionLabel = $sessionN < 1
        ? t('institute.sessionSoon')
        : ($sessionN === 1 ? t('institute.sessionOne') : t('institute.sessionsN', ['n' => $sessionN]));
    $modules = $modules ?? [];
?>
<div class="inst-course-layout">
    <article class="inst-panel inst-course-main">
        <p class="kicker"><?= esc(t('institute.courseKicker')) ?></p>
        <div class="inst-course-card-top">
            <span class="inst-pill"><?= esc($course['level'] ?? t('institute.pillBeginner')) ?></span>
            <span class="inst-pill inst-pill-ghost"><?= esc(t('institute.weeks4')) ?></span>
            <span class="inst-pill inst-pill-ghost"><?= esc(t('institute.liveQa')) ?></span>
        </div>
        <h1><?= esc($course['title']) ?></h1>
        <p class="inst-lede"><?= esc($course['summary']) ?></p>
        <ul class="inst-chips inst-chips-quiet">
            <li><?= esc(! empty($course['instructor_name']) ? t('institute.taughtBy', ['name' => $course['instructor_name']]) : t('institute.noInstructorYet')) ?></li>
            <li><?= esc($sessionLabel) ?></li>
            <?php if (! empty($course['hours'])): ?>
                <li><?= esc(t('institute.hoursN', ['n' => $course['hours']])) ?></li>
            <?php endif; ?>
            <?php if (! empty($course['language'])): ?>
                <li><?= esc($course['language']) ?></li>
            <?php endif; ?>
            <li><?= esc(t('institute.officeLine')) ?></li>
        </ul>
        <div class="inst-course-body">
            <h2><?= esc(t('institute.syllabus')) ?></h2>
            <div class="inst-prose"><?= nl2br(esc($course['description'] ?? '')) ?></div>
            <?php if ($modules !== []): ?>
                <h2><?= esc(t('institute.modulesH')) ?></h2>
                <?php if (! empty($desk)): ?>
                    <p class="inst-path-meta"><?= esc(t('institute.pathWeeks', ['d' => $desk['modulesDone'], 't' => $desk['modules']])) ?> · <?= (int) $desk['pct'] ?>%</p>
                    <span class="inst-bar inst-bar-wide" aria-hidden="true"><i style="width: <?= (int) $desk['pct'] ?>%"></i></span>
                <?php endif; ?>
                <ol class="inst-modules">
                    <?php foreach ($modules as $module): ?>
                        <?php
                            $mid = (int) (is_array($module) ? ($module['id'] ?? 0) : 0);
                            $title = is_array($module) ? ($module['title'] ?? '') : $module;
                            $done = $mid > 0 && in_array($mid, $doneIds ?? [], true);
                        ?>
                        <li class="<?= $done ? 'is-done' : '' ?>">
                            <span><?= esc($title) ?></span>
                            <?php if ($enrolled && $mid > 0 && ($me['role'] ?? '') === 'student'): ?>
                                <form method="post" action="<?= base_url('institute/modules/' . $mid . '/done') ?>">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-ghost" type="submit"><?= esc($done ? t('institute.weekUndo') : t('institute.weekDone')) ?></button>
                                </form>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
            <?php if (! empty($course['prerequisites'])): ?>
                <h2><?= esc(t('institute.prerequisites')) ?></h2>
                <div class="inst-prose"><?= nl2br(esc($course['prerequisites'])) ?></div>
            <?php endif; ?>
            <?php if (! empty($course['outcomes'])): ?>
                <h2><?= esc(t('institute.outcomes')) ?></h2>
                <div class="inst-prose"><?= nl2br(esc($course['outcomes'])) ?></div>
            <?php endif; ?>
        </div>
        <section class="inst-agenda-wrap">
            <h2><?= esc(t('institute.upcomingClasses')) ?></h2>
            <p class="inst-hint"><?= esc(t('institute.joinWindow')) ?></p>
            <?php if ($classes === []): ?>
                <p class="inst-empty"><?= esc(t('institute.noClasses')) ?></p>
                <p class="inst-hint"><?= esc(t('institute.emptyHint')) ?></p>
            <?php else: ?>
                <ul class="inst-agenda">
                    <?php foreach ($classes as $class): ?>
                        <li>
                            <div>
                                <strong><?= esc($class['title']) ?></strong>
                                <span><?= esc(inst_when($class['starts_at'])) ?></span>
                                <?php if ($enrolled && ! empty($class['agenda'])): ?>
                                    <span class="inst-hint"><?= esc(mb_strimwidth((string) $class['agenda'], 0, 120, '…')) ?></span>
                                <?php endif; ?>
                            </div>
                            <span class="inst-status inst-status-<?= esc($class['status']) ?>"><?= esc(t('institute.status' . ucfirst($class['status'] === 'live' ? 'Live' : ($class['status'] === 'ended' ? 'Ended' : 'Scheduled')))) ?></span>
                            <?php
                                $deskOpen = $me && ($me['status'] ?? '') === 'active';
                                $owns = $enrolled || (int) ($course['instructor_id'] ?? 0) === (int) ($me['id'] ?? 0);
                                $canOpenRoom = $deskOpen && $owns && ($class['status'] ?? '') !== 'cancelled';
                            ?>
                            <?php if ($canOpenRoom): ?>
                                <a class="btn btn-ghost" href="<?= base_url('institute/classroom/' . $class['id']) ?>"><?= esc($class['status'] === 'ended' ? t('institute.recapH') : t('institute.joinClass')) ?></a>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
        <?php if (! empty($assignments) && ($enrolled || $students !== [])): ?>
            <section>
                <h2><?= esc(t('institute.homework')) ?></h2>
                <ul class="inst-list">
                    <?php foreach ($assignments as $task): ?>
                        <li>
                            <strong><?= esc($task['title']) ?></strong>
                            <?php if (! empty($task['due_at'])): ?>
                                <span><?= esc(t('institute.due')) ?> · <?= esc(inst_when($task['due_at'])) ?></span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php if ($enrolled): ?>
                    <p><a class="btn btn-ghost" href="<?= base_url('institute/work') ?>"><?= esc(t('institute.submitWork')) ?></a></p>
                <?php endif; ?>
            </section>
        <?php endif; ?>
        <?php if ($enrolled || $students !== []): ?>
            <section>
                <h2><?= esc(t('institute.qa')) ?></h2>
                <?php if (empty($questions)): ?>
                    <p class="inst-hint"><?= esc(t('institute.noQuestions')) ?></p>
                <?php else: ?>
                    <ul class="inst-list">
                        <?php foreach ($questions as $row): ?>
                            <li>
                                <strong><?= esc($row['name']) ?></strong>
                                <span><?= esc($row['body']) ?></span>
                                <?php if (! empty($row['answer'])): ?>
                                    <span class="inst-hint"><?= esc(t('institute.answer')) ?>: <?= esc($row['answer']) ?></span>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <?php if ($enrolled): ?>
                    <form method="post" action="<?= base_url('institute/question/' . $course['id']) ?>" class="inst-form">
                        <?= csrf_field() ?>
                        <label><?= esc(t('institute.askQuestion')) ?>
                            <textarea name="body" rows="3" required minlength="8"><?= esc(old('body')) ?></textarea>
                        </label>
                        <button class="btn btn-ghost" type="submit"><?= esc(t('institute.send')) ?></button>
                    </form>
                <?php endif; ?>
            </section>
        <?php endif; ?>
        <?php if (! empty($materials)): ?>
            <section>
                <h2><?= esc(t('institute.materials')) ?></h2>
                <ul class="inst-list">
                    <?php foreach ($materials as $item): ?>
                        <li>
                            <strong><?= esc($item['title']) ?></strong>
                            <?php if ($item['kind'] === 'link'): ?>
                                <a href="<?= esc($item['body']) ?>" target="_blank" rel="noopener noreferrer"><?= esc(t('institute.open')) ?></a>
                            <?php else: ?>
                                <span><?= esc($item['body']) ?></span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>
        <section class="inst-need inst-need-inline">
            <article><h3><?= esc(t('institute.need1H')) ?></h3><p><?= esc(t('institute.need1P')) ?></p></article>
            <article><h3><?= esc(t('institute.need2H')) ?></h3><p><?= esc(t('institute.need2P')) ?></p></article>
            <article><h3><?= esc(t('institute.need3H')) ?></h3><p><?= esc(t('institute.need3P')) ?></p></article>
        </section>
        <?php if ($students !== []): ?>
            <section>
                <h2><?= esc(t('institute.courseStudents')) ?></h2>
                <ul class="inst-people">
                    <?php foreach ($students as $student): ?>
                        <li>
                            <strong><?= esc($student['name']) ?></strong>
                            <span><?= esc($student['email']) ?><?= ! empty($student['phone']) ? ' · ' . esc($student['phone']) : '' ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>
    </article>
    <aside class="inst-side-col">
        <div class="inst-side-card inst-side-enrol">
            <h2><?= esc(t('institute.enrolBox')) ?></h2>
            <p class="inst-meta"><?= esc($course['level'] ?? t('institute.pillBeginner')) ?> · <?= esc(t('institute.weeks4')) ?></p>
            <?php if (($me['role'] ?? '') === 'student' && ($me['status'] ?? '') === 'active' && ! $enrolled && ! empty($admissionOpen)): ?>
                <form method="post" action="<?= base_url('institute/enroll/' . $course['id']) ?>">
                    <?= csrf_field() ?>
                    <button class="btn btn-primary" type="submit"><?= esc(t('institute.enroll')) ?></button>
                </form>
            <?php elseif (($me['role'] ?? '') === 'student' && ($me['status'] ?? '') === 'active' && ! $enrolled && empty($admissionOpen)): ?>
                <p class="inst-hint"><?= esc(t('institute.admissionClosedEnrol')) ?></p>
            <?php elseif (($me['role'] ?? '') === 'student' && ($me['status'] ?? '') === 'pending'): ?>
                <p class="inst-pill"><?= esc(t('institute.statusPending')) ?></p>
                <p class="inst-hint"><?= esc(t('institute.enrollPending')) ?></p>
                <a class="btn btn-ghost" href="<?= base_url('institute/dashboard') ?>"><?= esc(t('institute.dashboard')) ?></a>
            <?php elseif (($me['role'] ?? '') === 'instructor' && (int) ($course['instructor_id'] ?? 0) === (int) ($me['id'] ?? 0)): ?>
                <p class="inst-pill inst-pill-ok"><?= esc(t('institute.youTeachThis')) ?></p>
                <a class="btn btn-primary" href="<?= base_url('institute/instructor/courses/' . (int) $course['id'] . '/students') ?>"><?= esc(t('institute.seeStudents')) ?></a>
            <?php elseif ($enrolled): ?>
                <p class="inst-pill inst-pill-ok"><?= esc(t('institute.pillEnrolled')) ?></p>
                <?php if (! empty($desk)): ?>
                    <?= view('institute/_ring', ['pct' => $desk['pct']]) ?>
                    <p class="inst-hint"><?= esc(t('institute.pathWeeks', ['d' => $desk['modulesDone'], 't' => $desk['modules']])) ?></p>
                    <p class="inst-hint"><?= esc(t('institute.certProgress', ['n' => $desk['briefsDone'], 't' => $desk['briefs']])) ?></p>
                <?php else: ?>
                    <p class="inst-hint"><?= esc(t('institute.youEnrolled')) ?></p>
                <?php endif; ?>
                <?php if ($next && ($me['status'] ?? '') === 'active'): ?>
                    <a class="btn btn-primary" href="<?= base_url('institute/classroom/' . (int) $next['id']) ?>"><?= esc(($next['status'] ?? '') === 'live' ? t('institute.joinClass') : t('institute.openClassroom')) ?></a>
                <?php endif; ?>
            <?php elseif (! $me && ! empty($admissionOpen)): ?>
                <a class="btn btn-primary" href="<?= base_url('institute/register?role=student&courses=' . (int) $course['id']) ?>"><?= esc(t('institute.registerToEnroll')) ?></a>
                <p class="inst-hint"><?= esc(t('institute.registerMultiHint')) ?></p>
            <?php elseif (! $me): ?>
                <p class="inst-hint"><?= esc(t('institute.admissionClosed')) ?></p>
            <?php endif; ?>
            <p class="inst-hint"><?= esc(t('institute.joinWindow')) ?></p>
        </div>
        <div class="inst-side-card">
            <h2><?= esc(t('institute.instructorCard')) ?></h2>
            <?php if (! empty($course['instructor_name'])): ?>
                <p><strong><?= esc($course['instructor_name']) ?></strong></p>
                <?php if (! empty($course['instructor_headline'])): ?>
                    <p class="inst-meta"><?= esc($course['instructor_headline']) ?></p>
                <?php endif; ?>
                <?php if (! empty($course['instructor_bio'])): ?>
                    <p class="inst-hint"><?= esc($course['instructor_bio']) ?></p>
                <?php else: ?>
                    <p class="inst-hint"><?= esc(t('institute.officeLine')) ?></p>
                <?php endif; ?>
            <?php else: ?>
                <p class="inst-alert-inline"><?= esc(t('institute.noInstructorAssigned')) ?></p>
                <p class="inst-hint"><?= esc(t('institute.openSeatHint')) ?></p>
                <?php if (! $me && ! empty($admissionOpen)): ?>
                    <a class="btn btn-primary" href="<?= base_url('institute/register?role=instructor&courses=' . (int) $course['id']) ?>"><?= esc(t('institute.registerToTeach')) ?></a>
                <?php elseif (($me['role'] ?? '') === 'instructor' && ($me['status'] ?? '') === 'active'): ?>
                    <form method="post" action="<?= base_url('institute/instructor/teach-request') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="course_id" value="<?= (int) $course['id'] ?>">
                        <button class="btn btn-primary" type="submit"><?= esc(t('institute.requestTeachMore')) ?></button>
                    </form>
                <?php endif; ?>
                <p><a class="btn btn-ghost" href="<?= esc($site->whatsappUrl(t('whatsapp.teachCourse') . ($course['title'] ?? ''))) ?>" target="_blank" rel="noopener"><?= esc(t('institute.messageAdminWhatsApp')) ?></a></p>
            <?php endif; ?>
            <p class="inst-meta"><a href="mailto:<?= esc($site->email) ?>"><?= esc($site->email) ?></a></p>
        </div>
        <?php if ($next): ?>
            <div class="inst-side-card">
                <h2><?= esc(t('institute.nextClass')) ?></h2>
                <p><strong><?= esc($next['title']) ?></strong></p>
                <p class="inst-meta"><?= esc(inst_when($next['starts_at'])) ?></p>
            </div>
        <?php endif; ?>
        <div class="inst-side-card">
            <h2><?= esc(t('institute.studioKicker')) ?></h2>
            <p><?= esc($site->address) ?></p>
            <p class="inst-meta"><?= esc($site->hours) ?></p>
            <p class="inst-meta"><a href="<?= esc($site->telHref()) ?>"><?= esc($site->phone) ?></a></p>
        </div>
        <?php if (! empty($related)): ?>
        <div class="inst-side-card">
            <h2><?= esc(t('institute.relatedCourses')) ?></h2>
            <ul class="inst-course-mini">
                <?php foreach ($related as $other): ?>
                    <li>
                        <a href="<?= base_url('institute/courses/' . $other['slug']) ?>"><?= esc($other['title']) ?></a>
                        <span><?= esc($other['instructor_name'] ?? '') ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
    </aside>
</div>
<?= $this->endSection() ?>
