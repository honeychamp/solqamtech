<?= $this->extend('institute/admin/layout') ?>
<?= $this->section('content') ?>
<?php $course = $course ?? null; ?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc(t('institute.role.admin')) ?></p>
        <h1><?= esc($course ? t('institute.edit') : t('institute.newCourse')) ?></h1>
    </div>
</header>
<section class="inst-card">
    <form method="post" action="<?= $course ? admin_url('courses/' . $course['id']) : admin_url('courses') ?>" class="inst-form">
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
        <label><?= esc(t('institute.level')) ?>
            <input type="text" name="level" value="<?= esc(old('level', $course['level'] ?? 'Working desk')) ?>">
        </label>
        <label><?= esc(t('institute.hours')) ?>
            <input type="number" name="hours" min="1" max="80" value="<?= esc(old('hours', $course['hours'] ?? '8')) ?>">
        </label>
        <label><?= esc(t('institute.language')) ?>
            <input type="text" name="language" value="<?= esc(old('language', $course['language'] ?? 'English')) ?>">
        </label>
        <label><?= esc(t('institute.prerequisites')) ?>
            <textarea name="prerequisites" rows="3"><?= esc(old('prerequisites', $course['prerequisites'] ?? '')) ?></textarea>
        </label>
        <label><?= esc(t('institute.outcomes')) ?>
            <textarea name="outcomes" rows="3"><?= esc(old('outcomes', $course['outcomes'] ?? '')) ?></textarea>
        </label>
        <label><?= esc(t('institute.track')) ?>
            <select name="track">
                <?php foreach (['track1H', 'track2H', 'track3H', 'track4H', 'track5H', 'track6H'] as $tr): ?>
                    <option value="<?= $tr ?>" <?= old('track', $course['track'] ?? '') === $tr ? 'selected' : '' ?>><?= esc(t('institute.' . $tr)) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label><?= esc(t('institute.instructorCard')) ?>
            <select name="instructor_id" required>
                <option value=""><?= esc(t('institute.pickInstructor')) ?></option>
                <?php foreach ($instructors ?? [] as $instructor): ?>
                    <option value="<?= (int) $instructor['id'] ?>" <?= (string) old('instructor_id', $course['instructor_id'] ?? '') === (string) $instructor['id'] ? 'selected' : '' ?>>
                        <?= esc($instructor['name']) ?> · <?= esc($instructor['email']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <p class="inst-hint"><?= esc(t('institute.courseGoesLive')) ?></p>
        <label><?= esc(t('institute.status')) ?>
            <select name="status">
                <?php foreach (['published', 'draft', 'archived'] as $st): ?>
                    <option value="<?= $st ?>" <?= old('status', $course['status'] ?? 'published') === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button class="btn btn-primary" type="submit"><?= esc(t('institute.save')) ?></button>
    </form>
</section>
<?php if ($course): ?>
<section class="inst-card">
    <h2><?= esc(t('institute.modulesH')) ?></h2>
    <form method="post" action="<?= admin_url('courses/' . $course['id'] . '/modules') ?>" class="inst-form">
        <?= csrf_field() ?>
        <label><?= esc(t('institute.weekTitle')) ?>
            <input type="text" name="title" required>
        </label>
        <label><?= esc(t('institute.sort')) ?>
            <input type="number" name="sort" min="1" value="<?= count($modules ?? []) + 1 ?>">
        </label>
        <button class="btn btn-ghost" type="submit"><?= esc(t('institute.save')) ?></button>
    </form>
    <?php if (! empty($modules)): ?>
        <ol class="inst-modules">
            <?php foreach ($modules as $mod): ?>
                <li>
                    <?= esc($mod['title']) ?>
                    <form method="post" action="<?= admin_url('modules/' . $mod['id'] . '/delete') ?>" class="inst-inline">
                        <?= csrf_field() ?>
                        <button class="btn btn-ghost" type="submit"><?= esc(t('institute.delete')) ?></button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
</section>
<section class="inst-card">
    <h2><?= esc(t('institute.materials')) ?></h2>
    <p class="inst-hint"><?= esc(t('institute.materialsHint')) ?></p>
    <form method="post" action="<?= admin_url('courses/' . $course['id'] . '/materials') ?>" class="inst-form">
        <?= csrf_field() ?>
        <label><?= esc(t('institute.courseTitle')) ?>
            <input type="text" name="title" required>
        </label>
        <label><?= esc(t('institute.kind')) ?>
            <select name="kind">
                <option value="note"><?= esc(t('institute.kindNote')) ?></option>
                <option value="link"><?= esc(t('institute.kindLink')) ?></option>
            </select>
        </label>
        <label><?= esc(t('institute.materialBody')) ?>
            <textarea name="body" rows="3" required></textarea>
        </label>
        <button class="btn btn-ghost" type="submit"><?= esc(t('institute.save')) ?></button>
    </form>
    <?php if (! empty($materials)): ?>
        <ul class="inst-list">
            <?php foreach ($materials as $item): ?>
                <li>
                    <div>
                        <strong><?= esc($item['title']) ?></strong>
                        <span><?= esc($item['kind']) ?> · <?= esc($item['body']) ?></span>
                    </div>
                    <form method="post" action="<?= admin_url('materials/' . $item['id'] . '/delete') ?>">
                        <?= csrf_field() ?>
                        <button class="btn btn-ghost" type="submit"><?= esc(t('institute.delete')) ?></button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
<?php endif; ?>
<?= $this->endSection() ?>
