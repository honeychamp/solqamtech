<?= $this->extend('institute/admin/layout') ?>
<?= $this->section('content') ?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc(t('institute.role.admin')) ?></p>
        <h1><?= esc(t('institute.enrollments')) ?></h1>
        <p class="inst-lede"><?= esc(t('institute.enrolAdminHint')) ?></p>
    </div>
</header>
<section class="inst-card">
    <form method="post" action="<?= admin_url('enrollments') ?>" class="inst-form inst-search">
        <?= csrf_field() ?>
        <label><?= esc(t('institute.role.student')) ?>
            <select name="student_id" required>
                <option value=""><?= esc(t('institute.pickStudent')) ?></option>
                <?php foreach ($students ?? [] as $student): ?>
                    <option value="<?= (int) $student['id'] ?>"><?= esc($student['name']) ?> · <?= esc($student['email']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label><?= esc(t('institute.course')) ?>
            <select name="course_id" required>
                <option value=""><?= esc(t('institute.pickCourse')) ?></option>
                <?php foreach ($courses ?? [] as $course): ?>
                    <option value="<?= (int) $course['id'] ?>">
                        <?= esc($course['title']) ?>
                        <?php if (! empty($course['instructor_name'])): ?> · <?= esc($course['instructor_name']) ?><?php endif; ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <button class="btn btn-primary" type="submit"><?= esc(t('institute.enroll')) ?></button>
    </form>
</section>
<?php if ($enrollments === []): ?>
    <p class="inst-empty"><?= esc(t('institute.noEnrollmentsAdmin')) ?></p>
<?php else: ?>
<div class="inst-table-wrap">
<table class="inst-table">
    <thead>
        <tr>
            <th><?= esc(t('institute.role.student')) ?></th>
            <th><?= esc(t('institute.course')) ?></th>
            <th><?= esc(t('institute.instructorCard')) ?></th>
            <th><?= esc(t('institute.enrolBox')) ?></th>
            <th><?= esc(t('institute.certCol')) ?></th>
            <th></th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($enrollments as $row): ?>
        <tr>
            <td>
                <strong><?= esc($row['student_name']) ?></strong>
                <div class="inst-meta"><?= esc($row['student_email']) ?></div>
            </td>
            <td><a href="<?= base_url('institute/courses/' . $row['course_slug']) ?>" target="_blank" rel="noopener noreferrer"><?= esc($row['course_title']) ?></a></td>
            <td>
                <?php if (! empty($row['instructor_name'])): ?>
                    <strong><?= esc($row['instructor_name']) ?></strong>
                    <?php if (! empty($row['instructor_email'])): ?><div class="inst-meta"><?= esc($row['instructor_email']) ?></div><?php endif; ?>
                <?php else: ?>
                    <span class="inst-alert-inline"><?= esc(t('institute.noInstructorAssigned')) ?></span>
                <?php endif; ?>
            </td>
            <td><?= esc(inst_when($row['created_at'] ?? null)) ?></td>
            <td>
                <?php $cert = $row['cert'] ?? null; ?>
                <?php if (is_array($cert) && $cert['issued']): ?>
                    <a href="<?= base_url('institute/certificate/' . (int) $row['id']) ?>"><?= esc(t('institute.certIssued')) ?></a>
                <?php elseif (is_array($cert) && $cert['eligible']): ?>
                    <span><?= esc(t('institute.certEligible')) ?></span>
                    <form method="post" action="<?= admin_url('enrollments/' . $row['id'] . '/certificate') ?>">
                        <?= csrf_field() ?>
                        <button class="btn btn-primary" type="submit"><?= esc(t('institute.certIssue')) ?></button>
                    </form>
                <?php elseif (is_array($cert)): ?>
                    <span><?= esc(t('institute.certProgress', ['n' => $cert['submitted'], 't' => $cert['total']])) ?></span>
                <?php endif; ?>
            </td>
            <td>
                <form method="post" action="<?= admin_url('enrollments/' . $row['id'] . '/delete') ?>" onsubmit="return confirm('<?= esc(t('institute.confirmDeleteItem'), 'js') ?>');">
                    <?= csrf_field() ?>
                    <button class="btn btn-ghost" type="submit"><?= esc(t('institute.delete')) ?></button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>
<?= $this->endSection() ?>
