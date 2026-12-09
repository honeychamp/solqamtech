<?= $this->extend('institute/admin/layout') ?>
<?= $this->section('content') ?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc(t('institute.role.admin')) ?></p>
        <h1><?= esc(t('institute.manageClasses')) ?></h1>
    </div>
    <a class="btn btn-primary" href="<?= admin_url('classes/new') ?>"><?= esc(t('institute.scheduleClass')) ?></a>
</header>
<div class="inst-table-wrap">
<table class="inst-table">
    <thead>
        <tr>
            <th><?= esc(t('institute.classTitle')) ?></th>
            <th><?= esc(t('institute.course')) ?></th>
            <th><?= esc(t('institute.startsAt')) ?></th>
            <th><?= esc(t('institute.status')) ?></th>
            <th></th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($classes as $class): ?>
        <tr>
            <td><?= esc($class['title']) ?></td>
            <td><?= esc($class['course_title'] ?? '') ?></td>
            <td><?= esc(inst_when($class['starts_at'])) ?></td>
            <td>
                <form method="post" action="<?= admin_url('classes/' . $class['id'] . '/status') ?>" class="inst-inline">
                    <?= csrf_field() ?>
                    <select name="status">
                        <?php foreach (['scheduled', 'live', 'ended', 'cancelled'] as $st): ?>
                            <option value="<?= $st ?>" <?= $class['status'] === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-ghost" type="submit"><?= esc(t('institute.save')) ?></button>
                </form>
            </td>
            <td class="inst-inline">
                <a class="btn btn-ghost" href="<?= admin_url('classes/' . $class['id'] . '/edit') ?>"><?= esc(t('institute.edit')) ?></a>
                <a class="btn btn-ghost" href="<?= base_url('institute/classroom/' . $class['id']) ?>" target="_blank" rel="noopener noreferrer"><?= esc(t('institute.openClassroom')) ?></a>
                <?php if (($class['status'] ?? '') === 'ended'): ?>
                    <a class="btn btn-ghost" href="<?= base_url('institute/recordings/report/' . $class['id']) ?>"><?= esc(t('institute.downloadLectureSheet')) ?></a>
                <?php endif; ?>
                <form method="post" action="<?= admin_url('classes/' . $class['id'] . '/delete') ?>" onsubmit="return confirm('<?= esc(t('institute.confirmDeleteItem'), 'js') ?>');">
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
