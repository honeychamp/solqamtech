<?= $this->extend('institute/admin/layout') ?>
<?= $this->section('content') ?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc(t('institute.role.admin')) ?></p>
        <h1><?= esc(t('institute.manageRecordings')) ?></h1>
        <p class="inst-lede"><?= esc(t('institute.recordingsAdminHint')) ?></p>
    </div>
</header>

<section class="inst-panel" style="margin-bottom:1.5rem">
    <h2><?= esc(t('institute.lectureSheets')) ?></h2>
    <p class="inst-hint"><?= esc(t('institute.lectureSheetsHint')) ?></p>
    <?php if (empty($lectureSheets)): ?>
        <p class="inst-empty"><?= esc(t('institute.noLectureSheets')) ?></p>
    <?php else: ?>
    <div class="inst-table-wrap">
    <table class="inst-table">
        <thead>
            <tr>
                <th><?= esc(t('institute.courseTitle')) ?></th>
                <th><?= esc(t('institute.course')) ?></th>
                <th><?= esc(t('institute.status')) ?></th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($lectureSheets as $row): ?>
            <tr>
                <td><?= esc($row['title']) ?></td>
                <td><?= esc($row['course_title']) ?></td>
                <td>
                    <?= esc($row['ended_at'] !== '' ? $row['ended_at'] : '—') ?>
                    <?php if (! empty($row['has_video'])): ?>
                        · <?= esc(t('institute.hasVideoClip')) ?>
                    <?php else: ?>
                        · <?= esc(t('institute.sheetOnly')) ?>
                    <?php endif; ?>
                </td>
                <td class="inst-table-actions">
                    <a class="btn btn-primary" href="<?= base_url('institute/recordings/report/' . $row['class_id']) ?>"><?= esc(t('institute.downloadLectureSheet')) ?></a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</section>

<header class="inst-page-head" style="margin-top:1rem">
    <div>
        <h2><?= esc(t('institute.videoClips')) ?></h2>
        <p class="inst-hint"><?= esc(t('institute.videoClipsHint')) ?></p>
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
                <a class="btn btn-ghost" href="<?= admin_url('recordings/' . $row['id'] . '/download') ?>"><?= esc(t('institute.downloadVideoFile')) ?></a>
                <a class="btn btn-ghost" href="<?= admin_url('recordings/' . $row['id']) ?>"><?= esc(t('institute.edit')) ?></a>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>
<?= $this->endSection() ?>
