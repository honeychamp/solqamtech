<!DOCTYPE html>
<html lang="<?= esc(current_lang()) ?>" dir="<?= is_rtl() ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= esc($title ?? t('institute.adminHome')) ?></title>
    <meta name="theme-color" content="#040608">
    <meta name="robots" content="noindex,nofollow">
    <link rel="apple-touch-icon" href="<?= logo_url() ?>">
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <meta name="csrf-name" content="<?= csrf_token() ?>">
    <link rel="icon" href="<?= base_url('assets/img/logo.svg') ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <?php if (is_rtl()): ?>
        <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;700&family=Outfit:wght@600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <?php else: ?>
        <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@600;700&family=Poppins:wght@400;500&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= asset_url('assets/css/app.css') ?>">
</head>
<body class="admin-body">
<?= $this->include('partials/pointer_glow') ?>
<?php
    $karachi = new DateTimeImmutable('now', new DateTimeZone('Asia/Karachi'));
    $admissionOpen = $admissionOpen ?? inst_admission_open();
?>
<div class="admin-shell">
    <?= $this->include('institute/admin/_sidebar') ?>
    <div class="admin-main">
        <header class="admin-top">
            <div class="admin-top-id">
                <p class="kicker"><?= esc(t('institute.adminSecure')) ?></p>
                <strong><?= esc($me['name'] ?? t('institute.role.admin')) ?></strong>
                <span class="admin-top-clock"><?= esc($karachi->format('D, j M Y · H:i')) ?> · <?= esc(t('institute.adminKarachi')) ?></span>
            </div>
            <div class="admin-top-actions">
                <span class="inst-admit-chip <?= $admissionOpen ? 'is-open' : 'is-shut' ?>"><?= esc($admissionOpen ? t('institute.admitChipOpen') : t('institute.admitChipShut')) ?></span>
                <a class="btn btn-ghost" href="<?= base_url('institute') ?>" target="_blank" rel="noopener noreferrer"><?= esc(t('institute.openCatalog')) ?></a>
                <a class="btn btn-ghost" href="<?= base_url('/') ?>" target="_blank" rel="noopener noreferrer"><?= esc(t('institute.openPublic')) ?></a>
                <a class="btn btn-primary" href="<?= admin_url('logout') ?>"><?= esc(t('institute.logout')) ?></a>
            </div>
        </header>
        <?= $this->include('institute/_alerts') ?>
        <?= $this->renderSection('content') ?>
    </div>
</div>
<script src="<?= asset_url('assets/js/app.js') ?>" defer></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
