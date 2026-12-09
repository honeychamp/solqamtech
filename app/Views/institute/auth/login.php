<?= $this->extend('institute/layout') ?>
<?= $this->section('content') ?>
<div class="inst-auth-wrap">
    <aside class="inst-auth-aside">
        <p class="kicker"><?= esc(t('institute.kicker')) ?></p>
        <h1><?= esc(t('institute.authAsideH')) ?></h1>
        <p><?= esc(t('institute.authAsideP')) ?></p>
        <ul class="inst-hero-dots">
            <li><?= esc(t('institute.who1H')) ?> — <?= esc(t('institute.statEnrollV')) ?></li>
            <li><?= esc(t('institute.who2H')) ?> — <?= esc(t('institute.pendingInstructors')) ?></li>
            <li><?= esc(t('institute.officeLine')) ?></li>
        </ul>
    </aside>
    <section class="inst-card inst-auth">
        <p class="kicker"><?= esc(t('institute.kicker')) ?></p>
        <h1><?= esc(t('institute.login')) ?></h1>
        <p class="inst-lede"><?= esc(t('institute.loginLede')) ?></p>
        <form method="post" action="<?= base_url('institute/login') ?>" class="inst-form">
            <?= csrf_field() ?>
            <label><?= esc(t('form.email')) ?>
                <input type="email" name="email" required autocomplete="username" value="<?= esc(old('email', $loginEmail ?? '')) ?>">
            </label>
            <?= view('institute/_password', ['autocomplete' => 'current-password']) ?>
            <button class="btn btn-primary" type="submit"><?= esc(t('institute.login')) ?></button>
        </form>
        <p class="inst-auth-switch"><a href="<?= base_url('institute/register?role=student') ?>"><?= esc(t('institute.needAccount')) ?></a></p>
        <p class="inst-hint"><?= esc(t('institute.loginPendingHint')) ?></p>
    </section>
</div>
<?= $this->endSection() ?>
