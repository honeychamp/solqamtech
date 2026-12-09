<?= $this->extend('institute/admin/layout') ?>
<?= $this->section('content') ?>
<?php
    $user = $user ?? [];
    $ready = inst_instructor_ready($user);
?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc(t('institute.role.' . ($user['role'] ?? 'student'))) ?></p>
        <h1><?= esc($user['name'] ?? '') ?></h1>
        <p class="inst-lede"><?= esc($user['email'] ?? '') ?> · <?= esc($user['status'] ?? '') ?></p>
    </div>
    <a class="btn btn-ghost" href="<?= admin_url('users') ?>"><?= esc(t('institute.manageUsers')) ?></a>
</header>

<?php if (($user['role'] ?? '') === 'instructor' && ! $ready): ?>
    <p class="inst-alert"><?= esc(t('institute.instructorNotReady')) ?></p>
<?php endif; ?>

<section class="inst-card">
    <form method="post" action="<?= admin_url('users/' . $user['id']) ?>" class="inst-form">
        <?= csrf_field() ?>
        <label><?= esc(t('form.name')) ?>
            <input type="text" name="name" required value="<?= esc(old('name', $user['name'] ?? '')) ?>">
        </label>
        <label><?= esc(t('form.email')) ?>
            <input type="email" name="email" required value="<?= esc(old('email', $user['email'] ?? '')) ?>">
        </label>
        <label><?= esc(t('form.phone')) ?>
            <input type="text" name="phone" value="<?= esc(old('phone', $user['phone'] ?? '')) ?>">
        </label>
        <label><?= esc(t('institute.status')) ?>
            <select name="status">
                <?php foreach (['pending', 'active', 'blocked'] as $st): ?>
                    <option value="<?= $st ?>" <?= old('status', $user['status'] ?? '') === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label><?= esc(t('institute.headline')) ?>
            <input type="text" name="headline" value="<?= esc(old('headline', $user['headline'] ?? '')) ?>">
        </label>
        <label><?= esc(t('institute.bio')) ?>
            <textarea name="bio" rows="4"><?= esc(old('bio', $user['bio'] ?? '')) ?></textarea>
        </label>
        <?php if (($user['role'] ?? '') === 'instructor'): ?>
            <label><?= esc(t('institute.qualification')) ?>
                <textarea name="qualification" rows="3" required><?= esc(old('qualification', $user['qualification'] ?? '')) ?></textarea>
            </label>
            <label><?= esc(t('institute.experience')) ?>
                <textarea name="experience" rows="3" required><?= esc(old('experience', $user['experience'] ?? '')) ?></textarea>
            </label>
            <label><?= esc(t('institute.desksTeach')) ?>
                <input type="text" name="desks" required value="<?= esc(old('desks', $user['desks'] ?? '')) ?>">
            </label>
            <label><?= esc(t('institute.portfolioUrl')) ?>
                <input type="url" name="portfolio_url" value="<?= esc(old('portfolio_url', $user['portfolio_url'] ?? '')) ?>">
            </label>
        <?php else: ?>
            <label><?= esc(t('institute.interest')) ?>
                <input type="text" name="interest" value="<?= esc(old('interest', $user['interest'] ?? '')) ?>">
            </label>
        <?php endif; ?>
        <button class="btn btn-primary" type="submit"><?= esc(t('institute.save')) ?></button>
    </form>
    <form method="post" action="<?= admin_url('users/' . $user['id'] . '/delete') ?>" class="inst-inline" onsubmit="return confirm('<?= esc(t('institute.confirmDeleteUser'), 'js') ?>');">
        <?= csrf_field() ?>
        <button class="btn btn-ghost" type="submit"><?= esc(t('institute.delete')) ?></button>
    </form>
</section>
<?= $this->endSection() ?>
