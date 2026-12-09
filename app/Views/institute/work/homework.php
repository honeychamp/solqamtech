<?= $this->extend('institute/layout') ?>
<?= $this->section('content') ?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc(t('institute.dashboard')) ?></p>
        <h1><?= esc(t('institute.homework')) ?></h1>
        <p class="inst-lede"><?= esc(t('institute.homeworkLede')) ?></p>
    </div>
</header>
<?php if ($work === []): ?>
    <p class="inst-empty"><?= esc(t('institute.noHomework')) ?></p>
<?php else: ?>
    <div class="inst-work-list">
        <?php foreach ($work as $task): ?>
            <?php $sub = $mine[(int) $task['id']] ?? null; ?>
            <article class="inst-panel inst-work-card">
                <p class="kicker"><?= esc($task['course_title'] ?? '') ?></p>
                <?php if (($me['role'] ?? '') === 'student'): ?>
                    <?php if ($sub): ?>
                        <span class="inst-pill inst-pill-ok"><?= esc(t('institute.briefIn')) ?></span>
                    <?php elseif (! empty($task['due_at']) && strtotime((string) $task['due_at']) < time()): ?>
                        <span class="inst-pill"><?= esc(t('institute.briefLate')) ?></span>
                    <?php else: ?>
                        <span class="inst-pill inst-pill-ghost"><?= esc(t('institute.briefOpen')) ?></span>
                    <?php endif; ?>
                <?php endif; ?>
                <h2><?= esc($task['title']) ?></h2>
                <p class="inst-prose"><?= nl2br(esc($task['body'])) ?></p>
                <?php if (! empty($task['due_at'])): ?>
                    <p class="inst-meta"><?= esc(t('institute.due')) ?> · <?= esc(inst_when($task['due_at'])) ?></p>
                <?php endif; ?>
                <?php if (($me['role'] ?? '') === 'student'): ?>
                    <form method="post" action="<?= base_url('institute/work/' . $task['id']) ?>" class="inst-form">
                        <?= csrf_field() ?>
                        <label><?= esc(t('institute.yourSubmit')) ?>
                            <textarea name="body" rows="5" required minlength="12"><?= esc(old('body', $sub['body'] ?? '')) ?></textarea>
                        </label>
                        <button class="btn btn-primary" type="submit"><?= esc($sub ? t('institute.updateSubmit') : t('institute.submitWork')) ?></button>
                    </form>
                    <?php if ($sub): ?>
                        <p class="inst-hint"><?= esc(t('institute.submittedAt')) ?> <?= esc(inst_when($sub['updated_at'] ?? $sub['created_at'] ?? null)) ?></p>
                    <?php endif; ?>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
