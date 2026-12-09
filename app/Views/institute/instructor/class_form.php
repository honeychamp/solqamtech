<?= $this->extend('institute/layout') ?>
<?= $this->section('content') ?>
<section class="inst-card inst-auth">
    <h1><?= esc(t('institute.scheduleClass')) ?></h1>
    <?php if ($courses === []): ?>
        <p><?= esc(t('institute.createCourseFirst')) ?></p>
    <?php else: ?>
    <form method="post" action="<?= base_url('institute/instructor/classes') ?>" class="inst-form">
        <?= csrf_field() ?>
        <label><?= esc(t('institute.course')) ?>
            <select name="course_id" required>
                <?php foreach ($courses as $course): ?>
                    <option value="<?= (int) $course['id'] ?>"><?= esc($course['title']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label><?= esc(t('institute.classTitle')) ?>
            <input type="text" name="title" required value="<?= esc(old('title')) ?>">
        </label>
        <label><?= esc(t('institute.startsAt')) ?>
            <input type="datetime-local" name="starts_at" required>
        </label>
        <label><?= esc(t('institute.endsAt')) ?>
            <input type="datetime-local" name="ends_at">
        </label>
        <button class="btn btn-primary" type="submit"><?= esc(t('institute.save')) ?></button>
    </form>
    <?php endif; ?>
</section>
<?= $this->endSection() ?>
