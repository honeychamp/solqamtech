<?= $this->extend('institute/admin/layout') ?>
<?= $this->section('content') ?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc(t('institute.role.admin')) ?></p>
        <h1><?= esc(t('institute.qa')) ?></h1>
        <p class="inst-lede"><?= esc(t('institute.qaAdminLede')) ?></p>
    </div>
</header>
<?php if ($questions === []): ?>
    <p class="inst-empty"><?= esc(t('institute.noQuestions')) ?></p>
<?php else: ?>
    <div class="inst-work-list">
        <?php foreach ($questions as $row): ?>
            <article class="inst-panel">
                <p class="kicker"><?= esc($row['course_title'] ?? '') ?> · <?= esc($row['name'] ?? '') ?></p>
                <p><?= esc($row['body']) ?></p>
                <?php if (! empty($row['answer'])): ?>
                    <p class="inst-hint"><?= esc($row['answer']) ?></p>
                <?php endif; ?>
                <form method="post" action="<?= admin_url('questions/' . $row['id'] . '/answer') ?>" class="inst-form">
                    <?= csrf_field() ?>
                    <label><?= esc(t('institute.answer')) ?>
                        <textarea name="answer" rows="3" required><?= esc($row['answer'] ?? '') ?></textarea>
                    </label>
                    <div class="inst-inline">
                        <button class="btn btn-primary" type="submit"><?= esc(t('institute.save')) ?></button>
                    </div>
                </form>
                <form method="post" action="<?= admin_url('questions/' . $row['id'] . '/delete') ?>" onsubmit="return confirm('<?= esc(t('institute.confirmDeleteItem'), 'js') ?>');">
                    <?= csrf_field() ?>
                    <button class="btn btn-ghost" type="submit"><?= esc(t('institute.delete')) ?></button>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
