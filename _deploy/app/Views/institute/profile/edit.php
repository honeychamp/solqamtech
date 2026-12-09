<?= $this->extend('institute/layout') ?>
<?= $this->section('content') ?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc(t('institute.role.' . ($me['role'] ?? 'student'))) ?></p>
        <h1><?= esc(t('institute.profileTitle')) ?></h1>
        <p class="inst-lede"><?= esc($me['email'] ?? '') ?></p>
    </div>
</header>
<section class="inst-card inst-auth inst-profile-card">
    <form method="post" action="<?= base_url('institute/profile') ?>" class="inst-form">
        <?= csrf_field() ?>
        <label><?= esc(t('form.name')) ?>
            <input type="text" name="name" required value="<?= esc(old('name', $me['name'] ?? '')) ?>">
        </label>
        <label><?= esc(t('form.phone')) ?>
            <input type="text" name="phone" value="<?= esc(old('phone', $me['phone'] ?? '')) ?>">
        </label>
        <label><?= esc(t('institute.headline')) ?>
            <input type="text" name="headline" value="<?= esc(old('headline', $me['headline'] ?? '')) ?>">
        </label>
        <label><?= esc(t('institute.bio')) ?>
            <textarea name="bio" rows="5"><?= esc(old('bio', $me['bio'] ?? '')) ?></textarea>
        </label>
        <?php if (($me['role'] ?? '') === 'instructor'): ?>
            <label><?= esc(t('institute.qualification')) ?>
                <textarea name="qualification" rows="3" required><?= esc(old('qualification', $me['qualification'] ?? '')) ?></textarea>
            </label>
            <label><?= esc(t('institute.experience')) ?>
                <textarea name="experience" rows="3" required><?= esc(old('experience', $me['experience'] ?? '')) ?></textarea>
            </label>
            <label><?= esc(t('institute.desksTeach')) ?>
                <input type="text" name="desks" required value="<?= esc(old('desks', $me['desks'] ?? '')) ?>">
            </label>
            <label><?= esc(t('institute.portfolioUrl')) ?>
                <input type="url" name="portfolio_url" value="<?= esc(old('portfolio_url', $me['portfolio_url'] ?? '')) ?>">
            </label>
        <?php else: ?>
            <label><?= esc(t('institute.interest')) ?>
                <input type="text" name="interest" value="<?= esc(old('interest', $me['interest'] ?? '')) ?>">
            </label>
        <?php endif; ?>
        <button class="btn btn-primary" type="submit"><?= esc(t('institute.save')) ?></button>
    </form>
</section>
<?= $this->endSection() ?>
