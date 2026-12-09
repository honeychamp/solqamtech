<?= $this->extend('institute/admin/layout') ?>
<?= $this->section('content') ?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc(t('institute.role.admin')) ?></p>
        <h1><?= esc(t('institute.editRecording')) ?></h1>
        <p class="inst-lede"><?= esc($class['course_title'] ?? '') ?> · <?= esc($class['title'] ?? '') ?></p>
    </div>
</header>
<section class="inst-card">
    <video class="inst-player" controls preload="metadata"
        src="<?= base_url('institute/recordings/' . $recording['id'] . '/play') ?>#t=<?= (int) $recording['trim_start'] ?><?= $recording['trim_end'] !== null ? ',' . (int) $recording['trim_end'] : '' ?>">
    </video>
    <form method="post" action="<?= admin_url('recordings/' . $recording['id']) ?>" class="inst-form">
        <?= csrf_field() ?>
        <label><?= esc(t('institute.courseTitle')) ?>
            <input type="text" name="title" value="<?= esc(old('title', $recording['title'])) ?>">
        </label>
        <label><?= esc(t('institute.notes')) ?>
            <textarea name="notes" rows="4"><?= esc(old('notes', $recording['notes'])) ?></textarea>
        </label>
        <label><?= esc(t('institute.trimStart')) ?>
            <input type="number" min="0" name="trim_start" value="<?= esc(old('trim_start', $recording['trim_start'])) ?>">
        </label>
        <label><?= esc(t('institute.trimEnd')) ?>
            <input type="number" min="0" name="trim_end" value="<?= esc(old('trim_end', $recording['trim_end'])) ?>">
        </label>
        <label><?= esc(t('institute.visibility')) ?>
            <select name="visibility">
                <option value="enrolled" <?= $recording['visibility'] === 'enrolled' ? 'selected' : '' ?>><?= esc(t('institute.visEnrolled')) ?></option>
                <option value="admin" <?= $recording['visibility'] === 'admin' ? 'selected' : '' ?>><?= esc(t('institute.visAdmin')) ?></option>
            </select>
        </label>
        <button class="btn btn-primary" type="submit"><?= esc(t('institute.save')) ?></button>
    </form>
    <form method="post" action="<?= admin_url('recordings/' . $recording['id'] . '/delete') ?>" onsubmit="return confirm(<?= json_encode(t('institute.confirmDelete')) ?>);">
        <?= csrf_field() ?>
        <button class="btn btn-ghost" type="submit"><?= esc(t('institute.delete')) ?></button>
    </form>
</section>
<?= $this->endSection() ?>
