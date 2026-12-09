<?= $this->extend('institute/layout') ?>
<?= $this->section('content') ?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc(t('institute.role.instructor')) ?></p>
        <h1><?= esc(t('institute.myCourses')) ?></h1>
    </div>
</header>
<?php if ($courses === []): ?>
    <p class="inst-empty"><?= esc(t('institute.emptyCourses')) ?></p>
<?php else: ?>
<div class="inst-table-wrap">
<table class="inst-table">
    <thead>
        <tr>
            <th><?= esc(t('institute.courseTitle')) ?></th>
            <th><?= esc(t('institute.status')) ?></th>
            <th></th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($courses as $course): ?>
        <tr>
            <td><a href="<?= base_url('institute/courses/' . $course['slug']) ?>"><?= esc($course['title']) ?></a></td>
            <td><?= esc($course['status']) ?></td>
            <td>
                <a class="btn btn-ghost" href="<?= base_url('institute/instructor/courses/' . $course['id'] . '/students') ?>"><?= esc(t('institute.seeStudents')) ?></a>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>
<?= $this->endSection() ?>
