<?= $this->extend('institute/admin/layout') ?>
<?= $this->section('content') ?>
<?php
    $user = $user ?? [];
    $ready = inst_instructor_ready($user);
?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc(t('institute.role.' . ($user['role'] ?? 'student'))) ?></p>
        <h1><?= esc($user['name'] ?? '') ?></h1>
        <p class="inst-lede"><?= esc($user['email'] ?? '') ?> · <?= esc($user['status'] ?? '') ?></p>
    </div>
    <a class="btn btn-ghost" href="<?= admin_url('users') ?>"><?= esc(t('institute.manageUsers')) ?></a>
</header>

<?php if (($user['role'] ?? '') === 'instructor' && ! $ready): ?>
    <p class="inst-alert"><?= esc(t('institute.instructorNotReady')) ?></p>
<?php endif; ?>

<section class="inst-card">
    <form method="post" action="<?= admin_url('users/' . $user['id']) ?>" class="inst-form">
        <?= csrf_field() ?>
        <label><?= esc(t('form.name')) ?>
            <input type="text" name="name" required value="<?= esc(old('name', $user['name'] ?? '')) ?>">
        </label>
        <label><?= esc(t('form.email')) ?>
            <input type="email" name="email" required value="<?= esc(old('email', $user['email'] ?? '')) ?>">
        </label>
        <label><?= esc(t('form.phone')) ?>
            <input type="text" name="phone" value="<?= esc(old('phone', $user['phone'] ?? '')) ?>">
        </label>
        <label><?= esc(t('institute.status')) ?>
            <select name="status">
                <?php foreach (['pending', 'active', 'blocked'] as $st): ?>
                    <option value="<?= $st ?>" <?= old('status', $user['status'] ?? '') === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label><?= esc(t('institute.headline')) ?>
            <input type="text" name="headline" value="<?= esc(old('headline', $user['headline'] ?? '')) ?>">
        </label>
        <label><?= esc(t('institute.bio')) ?>
            <textarea name="bio" rows="4"><?= esc(old('bio', $user['bio'] ?? '')) ?></textarea>
        </label>
        <?php if (($user['role'] ?? '') === 'instructor'): ?>
            <label><?= esc(t('institute.qualification')) ?>
                <textarea name="qualification" rows="3" required><?= esc(old('qualification', $user['qualification'] ?? '')) ?></textarea>
            </label>
            <label><?= esc(t('institute.experience')) ?>
                <textarea name="experience" rows="3" required><?= esc(old('experience', $user['experience'] ?? '')) ?></textarea>
            </label>
            <label><?= esc(t('institute.desksTeach')) ?>
                <input type="text" name="desks" required value="<?= esc(old('desks', $user['desks'] ?? '')) ?>">
            </label>
            <label><?= esc(t('institute.portfolioUrl')) ?>
                <input type="url" name="portfolio_url" value="<?= esc(old('portfolio_url', $user['portfolio_url'] ?? '')) ?>">
            </label>
        <?php else: ?>
            <label><?= esc(t('institute.interest')) ?>
                <input type="text" name="interest" value="<?= esc(old('interest', $user['interest'] ?? '')) ?>">
            </label>
        <?php endif; ?>
        <button class="btn btn-primary" type="submit"><?= esc(t('institute.save')) ?></button>
    </form>
    <form method="post" action="<?= admin_url('users/' . $user['id'] . '/delete') ?>" class="inst-inline" onsubmit="return confirm('<?= esc(t('institute.confirmDeleteUser'), 'js') ?>');">
        <?= csrf_field() ?>
        <button class="btn btn-ghost" type="submit"><?= esc(t('institute.delete')) ?></button>
    </form>
</section>

<section class="inst-card">
    <h2><?= esc(($user['role'] ?? '') === 'instructor' ? t('institute.coursesTeaching') : t('institute.coursesEnrolled')) ?></h2>
    <?php if (empty($linked)): ?>
        <p class="inst-hint"><?= esc(($user['role'] ?? '') === 'instructor' ? t('institute.noCoursesTeaching') : t('institute.noCoursesEnrolled')) ?></p>
        <?php if (($user['role'] ?? '') === 'instructor'): ?>
            <p><a class="btn btn-primary" href="<?= admin_url('courses/new') ?>"><?= esc(t('institute.newCourse')) ?></a></p>
        <?php else: ?>
            <p><a class="btn btn-primary" href="<?= admin_url('enrollments') ?>"><?= esc(t('institute.enrollments')) ?></a></p>
        <?php endif; ?>
    <?php else: ?>
        <div class="inst-table-wrap">
            <table class="inst-table">
                <thead>
                    <tr>
                        <th><?= esc(t('institute.courseTitle')) ?></th>
                        <?php if (($user['role'] ?? '') === 'instructor'): ?>
                            <th><?= esc(t('institute.studentsCol')) ?></th>
                            <th><?= esc(t('institute.status')) ?></th>
                        <?php else: ?>
                            <th><?= esc(t('institute.instructorCard')) ?></th>
                            <th><?= esc(t('institute.enrolBox')) ?></th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($linked as $row): ?>
                    <tr>
                        <td>
                            <?php if (! empty($row['slug'])): ?>
                                <a href="<?= base_url('institute/courses/' . $row['slug']) ?>" target="_blank" rel="noopener noreferrer"><?= esc($row['title'] ?? '') ?></a>
                            <?php else: ?>
                                <?= esc($row['title'] ?? '') ?>
                            <?php endif; ?>
                        </td>
                        <?php if (($user['role'] ?? '') === 'instructor'): ?>
                            <td><?= (int) ($row['student_count'] ?? 0) ?></td>
                            <td><?= esc($row['status'] ?? '') ?></td>
                        <?php else: ?>
                            <td><?= esc($row['instructor_name'] ?? t('institute.noInstructorAssigned')) ?></td>
                            <td><?= esc(inst_when($row['enrolled_at'] ?? null)) ?></td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php if (($user['role'] ?? '') === 'instructor'): ?>
<?php
    $teachPicks = $teachPicks ?? [];
    $assignedIds = [];
    foreach ($linked as $row) {
        $assignedIds[(int) ($row['id'] ?? 0)] = true;
    }
    $pendingPicks = array_values(array_filter($teachPicks, static function ($pick) use ($assignedIds, $user) {
        $courseId = (int) ($pick['course_id'] ?? 0);
        $owner    = (int) ($pick['instructor_id'] ?? 0);

        return $courseId > 0 && empty($assignedIds[$courseId]) && ($owner === 0 || $owner === (int) $user['id']);
    }));
?>
<section class="inst-card">
    <h2><?= esc(t('institute.teachPicksPending')) ?></h2>
    <?php if ($pendingPicks === []): ?>
        <p class="inst-hint"><?= esc(t('institute.noCoursesTeaching')) ?></p>
    <?php else: ?>
        <ul class="inst-list">
            <?php foreach ($pendingPicks as $pick): ?>
                <li>
                    <div>
                        <strong><?= esc($pick['title'] ?? '') ?></strong>
                        <?php if (! empty($pick['instructor_name']) && (int) ($pick['instructor_id'] ?? 0) !== (int) $user['id']): ?>
                            <span class="inst-alert-inline"><?= esc(t('institute.teachBlocked', ['courses' => $pick['title']])) ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if ((int) ($pick['instructor_id'] ?? 0) === 0 || (int) ($pick['instructor_id'] ?? 0) === (int) $user['id']): ?>
                        <form method="post" action="<?= admin_url('users/' . $user['id'] . '/teach/' . (int) $pick['course_id']) ?>">
                            <?= csrf_field() ?>
                            <button class="btn btn-primary" type="submit" <?= ($user['status'] ?? '') === 'active' ? '' : 'disabled' ?>><?= esc(t('institute.assignTeachPick')) ?></button>
                        </form>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
<?php endif; ?>
<?= $this->endSection() ?>
