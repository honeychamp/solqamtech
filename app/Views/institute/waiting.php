<?= $this->extend('institute/layout') ?>
<?= $this->section('content') ?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc(t('institute.role.' . ($me['role'] ?? 'student'))) ?></p>
        <h1><?= esc(t('institute.waitingTitle')) ?></h1>
        <p class="inst-lede"><?= esc(t('institute.waitingP')) ?></p>
    </div>
</header>
<section class="inst-panel inst-waiting">
    <p class="inst-pill"><?= esc(t('institute.statusPending')) ?></p>
    <h2><?= esc(t('institute.waitingH')) ?></h2>
    <p><?= esc(t('institute.waitingNote')) ?></p>
    <?php if (($me['role'] ?? '') === 'instructor' && ! inst_instructor_ready($me ?? [])): ?>
        <p class="inst-hint"><?= esc(t('institute.instructorFillProfile')) ?></p>
        <p><a class="btn btn-primary" href="<?= base_url('institute/profile') ?>"><?= esc(t('institute.profile')) ?></a></p>
    <?php endif; ?>
</section>
<?= $this->endSection() ?>
