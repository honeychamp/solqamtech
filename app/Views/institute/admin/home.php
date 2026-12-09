<?= $this->extend('institute/admin/layout') ?>
<?= $this->section('content') ?>
<?php
    $c = $counts ?? [];
    $open = ! empty($settings['admission_open'] ?? $admissionOpen);
    $term = (string) ($settings['term'] ?? ($admissionTerm ?? ''));
?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc(t('institute.role.admin')) ?></p>
        <h1><?= esc(t('institute.adminHome')) ?></h1>
        <p class="inst-lede"><?= esc(t('institute.adminHint')) ?></p>
    </div>
    <div class="inst-hero-actions">
        <a class="btn btn-primary" href="<?= admin_url('courses/new') ?>"><?= esc(t('institute.newCourse')) ?></a>
        <a class="btn btn-ghost" href="<?= admin_url('classes/new') ?>"><?= esc(t('institute.scheduleClass')) ?></a>
    </div>
</header>

<div class="inst-metrics inst-metrics-4 admin-metrics">
    <a class="admin-metric" href="<?= admin_url('users') ?>">
        <span class="admin-metric-icon"><?= st_icon('users') ?></span>
        <strong><?= (int) ($c['users'] ?? 0) ?></strong>
        <span><?= esc(t('institute.metricUsers')) ?></span>
    </a>
    <a class="admin-metric <?= (int) ($c['pending'] ?? 0) > 0 ? 'is-alert' : '' ?>" href="<?= admin_url('users') ?>">
        <span class="admin-metric-icon"><?= st_icon('warning') ?></span>
        <strong><?= (int) ($c['pending'] ?? 0) ?></strong>
        <span><?= esc(t('institute.metricPending')) ?></span>
    </a>
    <a class="admin-metric" href="<?= admin_url('courses') ?>">
        <span class="admin-metric-icon"><?= st_icon('book') ?></span>
        <strong><?= (int) ($c['published'] ?? 0) ?></strong>
        <span><?= esc(t('institute.metricPublished')) ?></span>
    </a>
    <a class="admin-metric <?= (int) ($c['live'] ?? 0) > 0 ? 'is-live' : '' ?>" href="<?= admin_url('classes') ?>">
        <span class="admin-metric-icon"><?= st_icon('camera') ?></span>
        <strong><?= (int) ($c['live'] ?? 0) ?></strong>
        <span><?= esc(t('institute.metricLive')) ?></span>
    </a>
    <a class="admin-metric" href="<?= admin_url('enrollments') ?>">
        <span class="admin-metric-icon"><?= st_icon('check') ?></span>
        <strong><?= (int) ($c['enrollments'] ?? 0) ?></strong>
        <span><?= esc(t('institute.metricEnroll')) ?></span>
    </a>
    <a class="admin-metric" href="<?= admin_url('recordings') ?>">
        <span class="admin-metric-icon"><?= st_icon('monitor') ?></span>
        <strong><?= (int) ($c['recordings'] ?? 0) ?></strong>
        <span><?= esc(t('institute.metricClips')) ?></span>
    </a>
    <a class="admin-metric" href="<?= admin_url('leads') ?>">
        <span class="admin-metric-icon"><?= st_icon('mail') ?></span>
        <strong><?= (int) ($c['leads'] ?? 0) ?></strong>
        <span><?= esc(t('institute.metricLeads')) ?></span>
    </a>
    <a class="admin-metric" href="<?= admin_url('users') ?>">
        <span class="admin-metric-icon"><?= st_icon('headset') ?></span>
        <strong><?= (int) ($c['students'] ?? 0) ?></strong>
        <span><?= esc(t('institute.metricStudents')) ?></span>
    </a>
</div>

<section class="inst-panel inst-admit-admin">
    <h2><?= esc(t('institute.admission')) ?></h2>
    <div class="admin-admit">
        <div class="admin-admit-flag <?= $open ? 'is-open' : 'is-shut' ?>">
            <span class="kicker"><?= esc(t('institute.admissionState')) ?></span>
            <strong><?= esc($open ? t('institute.admissionOpen') : t('institute.admissionShut')) ?></strong>
            <span><?= $term !== '' ? esc($term) : esc(t('institute.admissionTermHint')) ?></span>
        </div>
        <form method="post" action="<?= admin_url('admission') ?>" class="inst-form">
            <?= csrf_field() ?>
            <label><?= esc(t('institute.admissionTerm')) ?>
                <input type="text" name="term" value="<?= esc($term) ?>" placeholder="<?= esc(t('institute.admissionTermHint')) ?>">
            </label>
            <label><?= esc(t('institute.admissionState')) ?>
                <select name="admission_open">
                    <option value="1" <?= $open ? 'selected' : '' ?>><?= esc(t('institute.admissionOpen')) ?></option>
                    <option value="0" <?= $open ? '' : 'selected' ?>><?= esc(t('institute.admissionShut')) ?></option>
                </select>
            </label>
            <button class="btn btn-primary" type="submit"><?= esc(t('institute.save')) ?></button>
        </form>
    </div>
</section>

<div class="admin-workbench">
    <section class="inst-panel inst-pending">
        <h2><?= esc(t('institute.pendingQueue')) ?></h2>
        <?php if (empty($pending)): ?>
            <p class="inst-hint"><?= esc(t('institute.adminNoPending')) ?></p>
        <?php else: ?>
            <ul class="inst-people">
                <?php foreach ($pending as $user): ?>
                    <li>
                        <div>
                            <strong><?= esc($user['name']) ?></strong>
                            <span><?= esc($user['email']) ?> · <?= esc(t('institute.role.' . ($user['role'] ?? 'student'))) ?></span>
                        </div>
                        <a class="btn btn-ghost" href="<?= admin_url('users/' . $user['id']) ?>"><?= esc(t('institute.review')) ?></a>
                        <?php if (($user['role'] ?? '') !== 'instructor' || inst_instructor_ready($user)): ?>
                        <form method="post" action="<?= admin_url('users/' . $user['id'] . '/status') ?>" class="inst-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="status" value="active">
                            <button class="btn btn-primary" type="submit"><?= esc(t('institute.approve')) ?></button>
                        </form>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
    <section class="inst-panel">
        <h2><?= esc(t('institute.teachQueueTitle')) ?></h2>
        <p class="inst-hint"><?= esc(t('institute.teachQueueHint')) ?></p>
        <?php if (empty($teachQueue)): ?>
            <p class="inst-hint"><?= esc(t('institute.teachQueueEmpty')) ?></p>
        <?php else: ?>
            <ul class="inst-people">
                <?php foreach ($teachQueue as $row): ?>
                    <li>
                        <div>
                            <strong><?= esc($row['instructor_name'] ?? '') ?></strong>
                            <span><?= esc($row['instructor_email'] ?? '') ?> · <?= esc($row['course_title'] ?? '') ?></span>
                            <span class="inst-meta"><?= esc($row['instructor_status'] ?? '') ?></span>
                        </div>
                        <a class="btn btn-ghost" href="<?= admin_url('users/' . (int) $row['user_id']) ?>"><?= esc(t('institute.review')) ?></a>
                        <?php if (($row['instructor_status'] ?? '') === 'active'): ?>
                        <form method="post" action="<?= admin_url('users/' . (int) $row['user_id'] . '/teach/' . (int) $row['course_id']) ?>" class="inst-inline">
                            <?= csrf_field() ?>
                            <button class="btn btn-primary" type="submit"><?= esc(t('institute.assignTeachPick')) ?></button>
                        </form>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<div class="admin-workbench">
    <section class="inst-panel">
        <h2><?= esc(t('institute.nextUp')) ?></h2>
        <?php if (empty($upcoming)): ?>
            <p class="inst-hint"><?= esc(t('institute.noUpcoming')) ?></p>
            <p><a class="btn btn-ghost" href="<?= admin_url('classes/new') ?>"><?= esc(t('institute.scheduleClass')) ?></a></p>
        <?php else: ?>
            <ul class="inst-agenda">
                <?php foreach ($upcoming as $class): ?>
                    <li>
                        <div>
                            <strong><?= esc($class['title']) ?></strong>
                            <span><?= esc($class['course_title'] ?? '') ?> · <?= esc(inst_when($class['starts_at'])) ?></span>
                        </div>
                        <a class="btn btn-ghost" href="<?= base_url('institute/classroom/' . $class['id']) ?>" target="_blank" rel="noopener noreferrer"><?= esc(t('institute.openClassroom')) ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<div class="inst-dash-grid">
    <section class="inst-panel">
        <h2><?= esc(t('institute.announcements')) ?></h2>
        <form method="post" action="<?= admin_url('announcements') ?>" class="inst-form">
            <?= csrf_field() ?>
            <label><?= esc(t('institute.courseTitle')) ?>
                <input type="text" name="title" required value="<?= esc(old('title')) ?>">
            </label>
            <label><?= esc(t('institute.course')) ?>
                <select name="course_id">
                    <option value=""><?= esc(t('institute.allCourses')) ?></option>
                    <?php foreach ($live ?? [] as $course): ?>
                        <option value="<?= (int) $course['id'] ?>"><?= esc($course['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label><?= esc(t('institute.notes')) ?>
                <textarea name="body" rows="3" required><?= esc(old('body')) ?></textarea>
            </label>
            <button class="btn btn-primary" type="submit"><?= esc(t('institute.save')) ?></button>
        </form>
        <?php if (! empty($announcements)): ?>
            <ul class="inst-list">
                <?php foreach ($announcements as $note): ?>
                    <li>
                        <div>
                            <strong><?= esc($note['title']) ?></strong>
                            <span><?= esc($note['body']) ?></span>
                        </div>
                        <form method="post" action="<?= admin_url('announcements/' . $note['id'] . '/delete') ?>" onsubmit="return confirm('<?= esc(t('institute.confirmDeleteItem'), 'js') ?>');">
                            <?= csrf_field() ?>
                            <button class="btn btn-ghost" type="submit"><?= esc(t('institute.delete')) ?></button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="inst-hint"><?= esc(t('institute.adminEmptyAnnounce')) ?></p>
        <?php endif; ?>
    </section>
    <section class="inst-panel">
        <h2><?= esc(t('institute.leads')) ?></h2>
        <?php if (empty($leads)): ?>
            <p class="inst-hint"><?= esc(t('institute.noLeads')) ?></p>
        <?php else: ?>
            <ul class="inst-list">
                <?php foreach ($leads as $lead): ?>
                    <li>
                        <div>
                            <strong><?= esc($lead['type'] ?? '') ?></strong>
                            <span><?= esc($lead['payload']['email'] ?? $lead['payload']['name'] ?? '') ?></span>
                        </div>
                        <span class="inst-meta"><?= esc($lead['created_at'] ?? '') ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p><a class="btn btn-ghost" href="<?= admin_url('leads') ?>"><?= esc(t('institute.leads')) ?></a></p>
        <?php endif; ?>
    </section>
</div>

<section class="inst-panel">
    <h2><?= esc(t('institute.rosterTitle')) ?></h2>
    <p class="inst-hint"><?= esc(t('institute.rosterHint')) ?></p>
    <?php if (empty($roster)): ?>
        <p class="inst-empty"><?= esc(t('institute.noCoursesYet')) ?></p>
    <?php else: ?>
        <div class="inst-table-wrap">
            <table class="inst-table">
                <thead>
                    <tr>
                        <th><?= esc(t('institute.courseTitle')) ?></th>
                        <th><?= esc(t('institute.instructorCard')) ?></th>
                        <th><?= esc(t('institute.studentsCol')) ?></th>
                        <th><?= esc(t('institute.status')) ?></th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($roster as $course): ?>
                    <tr>
                        <td><a href="<?= base_url('institute/courses/' . $course['slug']) ?>" target="_blank" rel="noopener noreferrer"><?= esc($course['title']) ?></a></td>
                        <td>
                            <?php if (! empty($course['instructor_name'])): ?>
                                <strong><?= esc($course['instructor_name']) ?></strong>
                                <?php if (! empty($course['instructor_email'])): ?><div class="inst-meta"><?= esc($course['instructor_email']) ?></div><?php endif; ?>
                            <?php else: ?>
                                <span class="inst-alert-inline"><?= esc(t('institute.noInstructorAssigned')) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><strong><?= (int) ($course['student_count'] ?? 0) ?></strong></td>
                        <td><?= esc($course['status'] ?? '') ?></td>
                        <td class="inst-inline">
                            <a class="btn btn-ghost" href="<?= admin_url('courses/' . $course['id'] . '/edit') ?>"><?= esc(t('institute.edit')) ?></a>
                            <a class="btn btn-ghost" href="<?= admin_url('enrollments') ?>"><?= esc(t('institute.enroll')) ?></a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?= $this->endSection() ?>
