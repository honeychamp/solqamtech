<?= $this->extend('institute/layout') ?>
<?= $this->section('content') ?>
<?php $open = $admissionOpen ?? inst_admission_open(); ?>
<div class="inst-auth-wrap">
    <aside class="inst-auth-aside">
        <p class="kicker"><?= esc(t('institute.kicker')) ?></p>
        <h1><?= esc(t('institute.authAsideH')) ?></h1>
        <p><?= esc(t('institute.registerLede')) ?></p>
        <ul class="inst-hero-dots">
            <li><?= esc(t('institute.how1H')) ?></li>
            <li><?= esc(t('institute.how2H')) ?></li>
            <li><?= esc(t('institute.how3H')) ?></li>
        </ul>
    </aside>
    <section class="inst-card inst-auth">
        <p class="kicker"><?= esc(t('institute.kicker')) ?></p>
        <h1><?= esc(t('institute.register')) ?></h1>
        <?php if (! $open): ?>
            <p class="inst-lede"><?= esc(t('institute.admissionClosed')) ?></p>
            <p class="inst-auth-switch"><a href="<?= base_url('institute/login') ?>"><?= esc(t('institute.haveAccount')) ?></a></p>
        <?php else: ?>
        <p class="inst-lede"><?= esc(t('institute.registerLede')) ?></p>
        <form method="post" action="<?= base_url('institute/register') ?>" class="inst-form" id="inst-register">
            <?= csrf_field() ?>
            <label><?= esc(t('form.name')) ?>
                <input type="text" name="name" required minlength="2" value="<?= esc(old('name')) ?>">
            </label>
            <label><?= esc(t('form.email')) ?>
                <input type="email" name="email" required value="<?= esc(old('email')) ?>">
            </label>
            <label><?= esc(t('form.phone')) ?>
                <input type="text" name="phone" value="<?= esc(old('phone')) ?>">
            </label>
            <?= view('institute/_password', ['autocomplete' => 'new-password']) ?>
            <label><?= esc(t('institute.iAm')) ?>
                <select name="role" required id="inst-role">
                    <option value="student" <?= old('role') === 'instructor' ? '' : 'selected' ?>><?= esc(t('institute.role.student')) ?></option>
                    <option value="instructor" <?= old('role') === 'instructor' ? 'selected' : '' ?>><?= esc(t('institute.role.instructor')) ?></option>
                </select>
            </label>
            <div id="inst-student-fields">
                <label><?= esc(t('institute.interest')) ?>
                    <input type="text" name="interest" value="<?= esc(old('interest')) ?>" placeholder="<?= esc(t('institute.interestHint')) ?>">
                </label>
            </div>
            <fieldset id="inst-instructor-fields" class="inst-qualify" <?= old('role') === 'instructor' ? '' : 'hidden' ?>>
                <legend><?= esc(t('institute.instructorPack')) ?></legend>
                <p class="inst-hint"><?= esc(t('institute.instructorHint')) ?></p>
                <label><?= esc(t('institute.headline')) ?>
                    <input type="text" name="headline" value="<?= esc(old('headline')) ?>">
                </label>
                <label><?= esc(t('institute.bio')) ?>
                    <textarea name="bio" rows="4"><?= esc(old('bio')) ?></textarea>
                </label>
                <label><?= esc(t('institute.qualification')) ?>
                    <textarea name="qualification" rows="3" placeholder="<?= esc(t('institute.qualificationHint')) ?>"><?= esc(old('qualification')) ?></textarea>
                </label>
                <label><?= esc(t('institute.experience')) ?>
                    <textarea name="experience" rows="3" placeholder="<?= esc(t('institute.experienceHint')) ?>"><?= esc(old('experience')) ?></textarea>
                </label>
                <label><?= esc(t('institute.desksTeach')) ?>
                    <input type="text" name="desks" value="<?= esc(old('desks')) ?>" placeholder="<?= esc(t('institute.desksHint')) ?>">
                </label>
                <label><?= esc(t('institute.portfolioUrl')) ?>
                    <input type="url" name="portfolio_url" value="<?= esc(old('portfolio_url')) ?>">
                </label>
            </fieldset>
            <button class="btn btn-primary" type="submit"><?= esc(t('institute.createAccount')) ?></button>
        </form>
        <p class="inst-auth-switch"><a href="<?= base_url('institute/login') ?>"><?= esc(t('institute.haveAccount')) ?></a></p>
        <?php endif; ?>
    </section>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  const role = document.getElementById('inst-role');
  const pack = document.getElementById('inst-instructor-fields');
  const student = document.getElementById('inst-student-fields');
  if (!role || !pack) return;
  function sync() {
    const on = role.value === 'instructor';
    pack.hidden = !on;
    if (student) student.hidden = on;
    pack.querySelectorAll('input, textarea').forEach(function (el) {
      if (el.name === 'portfolio_url') return;
      el.required = on;
    });
  }
  role.addEventListener('change', sync);
  sync();
})();
</script>
<?= $this->endSection() ?>
