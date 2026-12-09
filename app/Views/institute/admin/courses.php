<?= $this->extend('institute/admin/layout') ?>
<?= $this->section('content') ?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc(t('institute.role.admin')) ?></p>
        <h1><?= esc(t('institute.manageCourses')) ?></h1>
    </div>
    <a class="btn btn-primary" href="<?= admin_url('courses/new') ?>"><?= esc(t('institute.newCourse')) ?></a>
</header>
<div class="inst-table-wrap">
<table class="inst-table">
    <thead><tr><th><?= esc(t('institute.courseTitle')) ?></th><th><?= esc(t('institute.instructorCard')) ?></th><th><?= esc(t('institute.status')) ?></th><th></th></tr></thead>
    <tbody>
    <?php foreach ($courses as $course): ?>
        <tr>
            <td><a href="<?= base_url('institute/courses/' . $course['slug']) ?>" target="_blank" rel="noopener noreferrer"><?= esc($course['title']) ?></a></td>
            <td><?= esc($course['instructor_name'] ?? '') ?></td>
            <td>
                <form method="post" action="<?= admin_url('courses/' . $course['id'] . '/status') ?>" class="inst-inline">
                    <?= csrf_field() ?>
                    <select name="status">
                        <?php foreach (['published', 'draft', 'archived'] as $st): ?>
                            <option value="<?= $st ?>" <?= $course['status'] === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-ghost" type="submit"><?= esc(t('institute.save')) ?></button>
                </form>
            </td>
            <td class="inst-inline">
                <a class="btn btn-ghost" href="<?= admin_url('courses/' . $course['id'] . '/edit') ?>"><?= esc(t('institute.edit')) ?></a>
                <form method="post" action="<?= admin_url('courses/' . $course['id'] . '/delete') ?>" onsubmit="return confirm('<?= esc(t('institute.confirmDeleteCourse'), 'js') ?>');">
                    <?= csrf_field() ?>
                    <button class="btn btn-ghost" type="submit"><?= esc(t('institute.delete')) ?></button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?= $this->endSection() ?>
