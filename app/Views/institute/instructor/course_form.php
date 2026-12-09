<?= $this->extend('institute/layout') ?>
<?= $this->section('content') ?>
<?php $course = $course ?? null; ?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc(t('institute.role.instructor')) ?></p>
        <h1><?= esc($course ? t('institute.edit') : t('institute.newCourse')) ?></h1>
    </div>
</header>
<section class="inst-card inst-auth">
    <form method="post" action="<?= base_url($course ? 'institute/instructor/courses/' . $course['id'] : 'institute/instructor/courses') ?>" class="inst-form">
        <?= csrf_field() ?>
        <label><?= esc(t('institute.courseTitle')) ?>
            <input type="text" name="title" required value="<?= esc(old('title', $course['title'] ?? '')) ?>">
        </label>
        <label><?= esc(t('institute.courseSummary')) ?>
            <textarea name="summary" required rows="3"><?= esc(old('summary', $course['summary'] ?? '')) ?></textarea>
        </label>
        <label><?= esc(t('institute.courseDescription')) ?>
            <textarea name="description" rows="8"><?= esc(old('description', $course['description'] ?? '')) ?></textarea>
        </label>
        <button class="btn btn-primary" type="submit"><?= esc(t('institute.save')) ?></button>
    </form>
</section>
<?= $this->endSection() ?>
