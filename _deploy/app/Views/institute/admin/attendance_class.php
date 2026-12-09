<?= $this->extend('institute/admin/layout') ?>
<?= $this->section('content') ?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc($class['course_title'] ?? '') ?></p>
        <h1><?= esc($class['title']) ?></h1>
        <p class="inst-lede"><?= esc(inst_when($class['starts_at'])) ?></p>
    </div>
    <a class="btn btn-ghost" href="<?= admin_url('attendance') ?>"><?= esc(t('institute.attendanceDesk')) ?></a>
</header>
<section class="inst-panel">
    <h2><?= esc(t('institute.inRoom')) ?></h2>
    <ul class="inst-list">
        <?php foreach ($roster as $row): ?>
            <li><?= esc($row['name']) ?> · <?= esc(inst_when($row['joined_at'] ?? null)) ?><?= ! empty($row['left_at']) ? ' → ' . esc(inst_when($row['left_at'])) : '' ?></li>
        <?php endforeach; ?>
    </ul>
</section>
<section class="inst-panel">
    <h2><?= esc(t('institute.expected')) ?></h2>
    <ul class="inst-list">
        <?php foreach ($students as $row): ?>
            <?php $here = in_array((int) $row['id'], $presentIds, true); ?>
            <li>
                <strong><?= esc($row['name']) ?></strong>
                <span><?= esc($here ? t('institute.present') : t('institute.absent')) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?= $this->endSection() ?>
