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
    <video class="inst-player" controls preload="metadata" playsinline
        src="<?= admin_url('recordings/' . $recording['id'] . '/play') ?>#t=<?= (int) $recording['trim_start'] ?><?= $recording['trim_end'] !== null ? ',' . (int) $recording['trim_end'] : '' ?>">
    </video>
    <p class="inst-hint"><?= esc(t('institute.recordingPlayHint')) ?></p>
    <p class="inst-hero-actions" style="margin:12px 0 20px;display:flex;flex-wrap:wrap;gap:10px">
        <a class="btn btn-primary" href="<?= admin_url('recordings/' . $recording['id'] . '/download') ?>"><?= esc(t('institute.downloadVideoFile')) ?></a>
        <?php if (($recording['visibility'] ?? '') !== 'enrolled'): ?>
            <form method="post" action="<?= admin_url('recordings/' . $recording['id'] . '/share') ?>" style="display:inline">
                <?= csrf_field() ?>
                <button class="btn btn-ghost" type="submit"><?= esc(t('institute.shareRecordingClass')) ?></button>
            </form>
        <?php else: ?>
            <span class="inst-hint"><?= esc(t('institute.recordingAlreadyShared')) ?></span>
        <?php endif; ?>
    </p>
    <p class="inst-hint"><?= esc(t('institute.recordingShareHint')) ?></p>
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
                <option value="admin" <?= old('visibility', $recording['visibility']) === 'admin' ? 'selected' : '' ?>><?= esc(t('institute.visAdmin')) ?></option>
                <option value="enrolled" <?= old('visibility', $recording['visibility']) === 'enrolled' ? 'selected' : '' ?>><?= esc(t('institute.visEnrolled')) ?></option>
                <option value="private" <?= old('visibility', $recording['visibility']) === 'private' ? 'selected' : '' ?>><?= esc(t('institute.visPrivate')) ?></option>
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
