<?= $this->extend('institute/admin/layout') ?>
<?= $this->section('content') ?>
<?php
    $class = $class ?? null;
    $action = $class
        ? admin_url('classes/' . $class['id'])
        : admin_url('classes');
?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc(t('institute.role.admin')) ?></p>
        <h1><?= esc($class ? t('institute.edit') : t('institute.scheduleClass')) ?></h1>
    </div>
</header>
<section class="inst-card">
    <?php if ($courses === []): ?>
        <p><?= esc(t('institute.createCourseFirst')) ?></p>
    <?php else: ?>
    <form method="post" action="<?= $action ?>" class="inst-form">
        <?= csrf_field() ?>
        <label><?= esc(t('institute.course')) ?>
            <select name="course_id" required>
                <?php foreach ($courses as $course): ?>
                    <?php
                        $hasTeacher = (int) ($course['instructor_id'] ?? 0) > 0;
                        $label = $course['title'];
                        if ($hasTeacher && ! empty($course['instructor_name'])) {
                            $label .= ' · ' . $course['instructor_name'];
                        } elseif (! $hasTeacher) {
                            $label .= ' · ' . t('institute.noInstructorAssigned');
                        }
                    ?>
                    <option value="<?= (int) $course['id'] ?>" <?= (int) old('course_id', $class['course_id'] ?? 0) === (int) $course['id'] ? 'selected' : '' ?> <?= $hasTeacher ? '' : 'disabled' ?>><?= esc($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <p class="inst-hint"><?= esc(t('institute.classNeedsInstructorHint')) ?></p>
        <label><?= esc(t('institute.classTitle')) ?>
            <input type="text" name="title" required value="<?= esc(old('title', $class['title'] ?? '')) ?>">
        </label>
        <label><?= esc(t('institute.agenda')) ?>
            <textarea name="agenda" rows="5" placeholder="<?= esc(t('institute.agendaHint')) ?>"><?= esc(old('agenda', $class['agenda'] ?? '')) ?></textarea>
        </label>
        <label><?= esc(t('institute.recapNotes')) ?>
            <textarea name="recap_notes" rows="4" placeholder="<?= esc(t('institute.recapNotesHint')) ?>"><?= esc(old('recap_notes', $class['recap_notes'] ?? '')) ?></textarea>
        </label>
        <label><?= esc(t('institute.startsAt')) ?>
            <input type="datetime-local" name="starts_at" required value="<?= esc(old('starts_at', inst_local_input($class['starts_at'] ?? null))) ?>">
        </label>
        <label><?= esc(t('institute.endsAt')) ?>
            <input type="datetime-local" name="ends_at" value="<?= esc(old('ends_at', inst_local_input($class['ends_at'] ?? null))) ?>">
        </label>
        <?php if ($class): ?>
            <label><?= esc(t('institute.status')) ?>
                <select name="status">
                    <?php foreach (['scheduled', 'live', 'ended', 'cancelled'] as $st): ?>
                        <option value="<?= $st ?>" <?= old('status', $class['status'] ?? '') === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        <?php endif; ?>
        <button class="btn btn-primary" type="submit"><?= esc(t('institute.save')) ?></button>
    </form>
    <?php endif; ?>
</section>
<?= $this->endSection() ?>
