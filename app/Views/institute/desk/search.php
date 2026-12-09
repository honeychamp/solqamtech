<?= $this->extend('institute/layout') ?>
<?= $this->section('content') ?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc(t('institute.dashboard')) ?></p>
        <h1><?= esc(t('institute.searchDesk')) ?></h1>
    </div>
</header>
<form class="inst-search" action="<?= base_url('institute/search') ?>" method="get">
    <input type="search" name="q" value="<?= esc($q ?? '') ?>" minlength="2" maxlength="80" required>
    <button class="btn btn-primary" type="submit"><?= esc(t('institute.search')) ?></button>
</form>
<?php if (($q ?? '') === ''): ?>
    <p class="inst-hint"><?= esc(t('institute.searchHint')) ?></p>
<?php else: ?>
    <section class="inst-panel">
        <h2><?= esc(t('institute.catalog')) ?></h2>
        <?php if (empty($courses)): ?>
            <p class="inst-hint"><?= esc(t('institute.emptyHint')) ?></p>
        <?php else: ?>
            <ul class="inst-course-mini">
                <?php foreach ($courses as $course): ?>
                    <li>
                        <a href="<?= base_url('institute/courses/' . $course['slug']) ?>"><?= esc($course['title']) ?></a>
                        <span><?= esc($course['instructor_name'] ?? '') ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
    <section class="inst-panel">
        <h2><?= esc(t('institute.manageClasses')) ?></h2>
        <?php if (empty($classes)): ?>
            <p class="inst-hint"><?= esc(t('institute.noClasses')) ?></p>
        <?php else: ?>
            <ul class="inst-agenda">
                <?php foreach ($classes as $class): ?>
                    <li>
                        <div>
                            <strong><?= esc($class['title']) ?></strong>
                            <span><?= esc($class['course_title'] ?? '') ?> · <?= esc(inst_when($class['starts_at'])) ?></span>
                        </div>
                        <a class="btn btn-ghost" href="<?= base_url('institute/classroom/' . $class['id']) ?>"><?= esc(t('institute.open')) ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
    <section class="inst-panel">
        <h2><?= esc(t('institute.materials')) ?></h2>
        <?php if (empty($materials)): ?>
            <p class="inst-hint"><?= esc(t('institute.noMaterials')) ?></p>
        <?php else: ?>
            <ul class="inst-list">
                <?php foreach ($materials as $item): ?>
                    <li>
                        <strong><?= esc($item['title']) ?></strong>
                        <span><?= esc($item['course_title'] ?? '') ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?= $this->endSection() ?>
