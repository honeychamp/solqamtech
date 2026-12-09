<?= $this->extend('institute/layout') ?>
<?= $this->section('content') ?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc(t('institute.dashboard')) ?></p>
        <h1><?= esc(t('institute.library')) ?></h1>
        <p class="inst-lede"><?= esc(t('institute.libraryLede')) ?></p>
    </div>
</header>
<form class="inst-search" action="<?= base_url('institute/library') ?>" method="get">
    <input type="search" name="q" value="<?= esc($q ?? '') ?>" maxlength="80" placeholder="<?= esc(t('institute.searchDesk')) ?>">
    <button class="btn btn-ghost" type="submit"><?= esc(t('institute.search')) ?></button>
</form>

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
                    <?php if (($item['kind'] ?? '') === 'link'): ?>
                        <a href="<?= esc($item['body']) ?>" target="_blank" rel="noopener noreferrer"><?= esc(t('institute.open')) ?></a>
                    <?php else: ?>
                        <span><?= esc($item['body']) ?></span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<section class="inst-panel">
    <h2><?= esc(t('institute.recordings')) ?></h2>
    <?php if (empty($clips)): ?>
        <p class="inst-hint"><?= esc(t('institute.noRecordings')) ?></p>
    <?php else: ?>
        <ul class="inst-list">
            <?php foreach ($clips as $clip): ?>
                <li>
                    <a href="<?= base_url('institute/recordings/' . $clip['id'] . '/play') ?>"><?= esc($clip['title'] ?: $clip['original_name']) ?></a>
                    <span><?= esc($clip['course_title'] ?? '') ?> · <?= esc($clip['class_title'] ?? '') ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<?php if (($me['role'] ?? '') === 'student'): ?>
<section class="inst-panel">
    <h2><?= esc(t('institute.tabNotes')) ?></h2>
    <?php if (empty($notes)): ?>
        <p class="inst-hint"><?= esc(t('institute.notesHint')) ?></p>
    <?php else: ?>
        <ul class="inst-list">
            <?php foreach ($notes as $row): ?>
                <li>
                    <strong><?= esc($row['class_title'] ?? '') ?></strong>
                    <span><?= esc(mb_strimwidth((string) ($row['body'] ?? ''), 0, 180, '…')) ?></span>
                    <a href="<?= base_url('institute/classroom/' . $row['class_id']) ?>"><?= esc(t('institute.open')) ?></a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
<?php endif; ?>
<?= $this->endSection() ?>
