<?= $this->extend('institute/layout') ?>
<?= $this->section('content') ?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc(t('institute.dashboard')) ?></p>
        <h1><?= esc(t('institute.inbox')) ?></h1>
        <p class="inst-lede"><?= esc(t('institute.inboxLede')) ?></p>
    </div>
    <form method="post" action="<?= base_url('institute/inbox/read-all') ?>">
        <?= csrf_field() ?>
        <button class="btn btn-ghost" type="submit"><?= esc(t('institute.inboxClear')) ?></button>
    </form>
</header>
<?php if (empty($notes)): ?>
    <p class="inst-empty"><?= esc(t('institute.inboxEmpty')) ?></p>
<?php else: ?>
    <ul class="inst-inbox">
        <?php foreach ($notes as $note): ?>
            <li class="<?= empty($note['read_at']) ? 'is-new' : '' ?>">
                <a href="<?= base_url('institute/inbox/' . (int) $note['id']) ?>">
                    <span class="kicker"><?= esc($note['kind']) ?></span>
                    <strong><?= esc($note['title']) ?></strong>
                    <span><?= esc($note['body'] ?? '') ?></span>
                    <time><?= esc(inst_when($note['created_at'] ?? null)) ?></time>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
<?= $this->endSection() ?>
