<!DOCTYPE html>
<html lang="<?= esc(current_lang()) ?>" dir="<?= is_rtl() ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? t('institute.adminGate')) ?></title>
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
<body class="admin-gate-body">
<?= $this->include('partials/pointer_glow') ?>
<main class="admin-gate">
    <div class="admin-gate-frame">
        <aside class="admin-gate-brand">
            <div>
                <div class="admin-gate-brand-top">
                    <img src="<?= logo_url() ?>" alt="SolqamTech">
                </div>
                <h2><?= esc(t('institute.adminHome')) ?></h2>
                <p><?= esc(t('institute.adminLoginLede')) ?></p>
            </div>
            <dl class="admin-gate-facts">
                <div>
                    <dt><?= esc(t('institute.studioAddress')) ?></dt>
                    <dd><?= esc($site->address) ?></dd>
                </div>
                <div>
                    <dt><?= esc(t('institute.studioPhone')) ?></dt>
                    <dd><?= esc($site->phone) ?></dd>
                </div>
                <div>
                    <dt><?= esc(t('institute.studioEmail')) ?></dt>
                    <dd><?= esc($site->email) ?></dd>
                </div>
            </dl>
        </aside>
        <div class="admin-gate-card">
            <?= $this->include('institute/_alerts') ?>
            <?= $this->renderSection('content') ?>
        </div>
    </div>
</main>
<script src="<?= asset_url('assets/js/app.js') ?>" defer></script>
</body>
</html>
