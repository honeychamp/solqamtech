<?= $this->extend('institute/admin/layout') ?>
<?= $this->section('content') ?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc(t('institute.role.admin')) ?></p>
        <h1><?= esc(t('institute.manageRecordings')) ?></h1>
    </div>
</header>
<?php if ($recordings === []): ?>
    <p class="inst-empty"><?= esc(t('institute.noRecordings')) ?></p>
<?php else: ?>
<div class="inst-table-wrap">
<table class="inst-table">
    <thead>
        <tr>
            <th><?= esc(t('institute.courseTitle')) ?></th>
            <th><?= esc(t('institute.course')) ?></th>
            <th><?= esc(t('form.name')) ?></th>
            <th><?= esc(t('institute.status')) ?></th>
            <th></th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($recordings as $row): ?>
        <tr>
            <td><?= esc($row['title'] ?: $row['original_name']) ?></td>
            <td><?= esc($row['course_title']) ?></td>
            <td><?= esc($row['uploader_name']) ?></td>
            <td><?= esc($row['source']) ?> · <?= esc($row['created_at']) ?></td>
            <td class="inst-table-actions">
                <a class="btn btn-ghost" href="<?= base_url('institute/recordings/report/' . $row['class_id']) ?>"><?= esc(t('institute.downloadLectureSheet')) ?></a>
                <a class="btn btn-ghost" href="<?= admin_url('recordings/' . $row['id']) ?>"><?= esc(t('institute.edit')) ?></a>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>
<?= $this->endSection() ?>
