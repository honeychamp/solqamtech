<?= $this->extend('institute/admin/layout') ?>
<?= $this->section('content') ?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc(t('institute.role.admin')) ?></p>
        <h1><?= esc(t('institute.attendanceDesk')) ?></h1>
    </div>
</header>
<div class="inst-table-wrap">
<table class="inst-table">
    <thead>
        <tr>
            <th><?= esc(t('institute.classTitle')) ?></th>
            <th><?= esc(t('institute.course')) ?></th>
            <th><?= esc(t('institute.startsAt')) ?></th>
            <th><?= esc(t('institute.attendance')) ?></th>
            <th><?= esc(t('institute.status')) ?></th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($classes as $class): ?>
        <tr>
            <td><a href="<?= admin_url('attendance/' . $class['id']) ?>"><?= esc($class['title']) ?></a></td>
            <td><?= esc($class['course_title'] ?? '') ?></td>
            <td><?= esc(inst_when($class['starts_at'])) ?></td>
            <td><?= (int) ($present[(int) $class['id']] ?? 0) ?> / <?= (int) ($expected[(int) $class['id']] ?? 0) ?></td>
            <td><?= esc($class['status']) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?= $this->endSection() ?>
