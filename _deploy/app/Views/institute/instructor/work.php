<?= $this->extend('institute/layout') ?>
<?= $this->section('content') ?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc(t('institute.role.instructor')) ?></p>
        <h1><?= esc(t('institute.homework')) ?></h1>
        <p class="inst-lede"><?= esc(t('institute.instructorWorkLede')) ?></p>
    </div>
</header>
<?php if ($work === []): ?>
    <p class="inst-empty"><?= esc(t('institute.noHomework')) ?></p>
<?php else: ?>
    <div class="inst-work-list">
        <?php foreach ($work as $task): ?>
            <?php $id = (int) $task['id']; ?>
            <article class="inst-panel inst-work-card">
                <p class="kicker"><?= esc($task['course_title'] ?? '') ?></p>
                <h2><?= esc($task['title']) ?></h2>
                <p class="inst-meta"><?= (int) ($counts[$id] ?? 0) ?> <?= esc(t('institute.submissions')) ?></p>
                <?php $rows = $subs[$id] ?? []; ?>
                <?php if ($rows === []): ?>
                    <p class="inst-hint"><?= esc(t('institute.noSubmissions')) ?></p>
                <?php else: ?>
                    <ul class="inst-list">
                        <?php foreach ($rows as $row): ?>
                            <li>
                                <strong><?= esc($row['name']) ?></strong>
                                <span><?= esc($row['email']) ?> · <?= esc(inst_when($row['updated_at'] ?? $row['created_at'] ?? null)) ?></span>
                                <span class="inst-prose"><?= nl2br(esc($row['body'])) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
    <p class="inst-hint"><?= esc(t('institute.adminPublishes')) ?></p>
<?php endif; ?>
<?= $this->endSection() ?>
