<?= $this->extend('institute/admin/layout') ?>
<?= $this->section('content') ?>
<?php $task = $task ?? null; ?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc(t('institute.role.admin')) ?></p>
        <h1><?= esc($task ? t('institute.edit') : t('institute.newHomework')) ?></h1>
    </div>
</header>
<section class="inst-card">
    <form method="post" action="<?= $task ? admin_url('assignments/' . $task['id']) : admin_url('assignments') ?>" class="inst-form">
        <?= csrf_field() ?>
        <label><?= esc(t('institute.course')) ?>
            <select name="course_id" required>
                <?php foreach ($courses as $course): ?>
                    <option value="<?= (int) $course['id'] ?>" <?= (int) old('course_id', $task['course_id'] ?? 0) === (int) $course['id'] ? 'selected' : '' ?>><?= esc($course['title']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label><?= esc(t('institute.courseTitle')) ?>
            <input type="text" name="title" required value="<?= esc(old('title', $task['title'] ?? '')) ?>">
        </label>
        <label><?= esc(t('institute.homeworkBody')) ?>
            <textarea name="body" rows="6" required><?= esc(old('body', $task['body'] ?? '')) ?></textarea>
        </label>
        <label><?= esc(t('institute.due')) ?>
            <input type="datetime-local" name="due_at" value="<?= esc(old('due_at', inst_local_input($task['due_at'] ?? null))) ?>">
        </label>
        <button class="btn btn-primary" type="submit"><?= esc(t('institute.save')) ?></button>
    </form>
</section>
<?php if (! empty($submissions)): ?>
<section class="inst-card">
    <h2><?= esc(t('institute.submissions')) ?></h2>
    <ul class="inst-list">
        <?php foreach ($submissions as $row): ?>
            <li>
                <div>
                    <strong><?= esc($row['name']) ?></strong>
                    <span><?= esc($row['email']) ?> · <?= esc(inst_when($row['updated_at'] ?? $row['created_at'] ?? null)) ?></span>
                    <span class="inst-prose"><?= nl2br(esc($row['body'])) ?></span>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>
<?= $this->endSection() ?>
