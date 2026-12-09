<?= $this->extend('institute/admin/gate') ?>
<?= $this->section('content') ?>
<p class="kicker"><?= esc(t('institute.adminSecure')) ?></p>
<h1><?= esc(t('institute.login')) ?></h1>
<p class="inst-lede"><?= esc(t('institute.useStudentLogin')) ?></p>
<form method="post" action="<?= admin_url('login') ?>" class="inst-form">
    <?= csrf_field() ?>
    <label><?= esc(t('form.email')) ?>
        <input type="email" name="email" required autocomplete="username" value="<?= esc(old('email')) ?>">
    </label>
    <?= view('institute/_password', ['autocomplete' => 'current-password']) ?>
    <button class="btn btn-primary" type="submit"><?= esc(t('institute.login')) ?></button>
</form>
<p class="inst-auth-switch"><a href="<?= base_url('institute/login') ?>"><?= esc(t('institute.adminStudentLink')) ?></a></p>
<?= $this->endSection() ?>
