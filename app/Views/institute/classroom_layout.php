<!DOCTYPE html>
<html lang="<?= esc(current_lang()) ?>" dir="<?= is_rtl() ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= esc($title ?? t('institute.liveRoom')) ?></title>
    <meta name="robots" content="noindex,nofollow">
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
<body class="institute-body inst-live-body inst-live-<?= esc($phase ?? 'live') ?>">
<?= $this->include('partials/pointer_glow') ?>
<a class="skip" href="#lc-stage"><?= esc(t('skip')) ?></a>
<?= $this->include('institute/_alerts') ?>
<?= $this->renderSection('content') ?>
<script src="<?= asset_url('assets/js/app.js') ?>" defer></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
