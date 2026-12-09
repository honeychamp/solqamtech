<?= $this->extend('institute/admin/layout') ?>
<?= $this->section('content') ?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc(t('institute.role.admin')) ?></p>
        <h1><?= esc(t('institute.manageUsers')) ?></h1>
    </div>
</header>
<form method="get" class="inst-form inst-search">
    <input type="search" name="q" value="<?= esc($q ?? '') ?>" placeholder="<?= esc(t('institute.searchUsers')) ?>">
    <button class="btn btn-ghost" type="submit"><?= esc(t('institute.search')) ?></button>
</form>
<div class="inst-table-wrap">
<table class="inst-table">
    <thead><tr><th><?= esc(t('form.name')) ?></th><th><?= esc(t('form.email')) ?></th><th><?= esc(t('institute.roleLabel')) ?></th><th><?= esc(t('institute.status')) ?></th><th></th></tr></thead>
    <tbody>
    <?php foreach ($users as $user): ?>
        <tr>
            <td><?php if ($user['role'] !== 'admin'): ?><a href="<?= admin_url('users/' . $user['id']) ?>"><?= esc($user['name']) ?></a><?php else: ?><?= esc($user['name']) ?><?php endif; ?></td>
            <td><?= esc($user['email']) ?></td>
            <td><?= esc(t('institute.role.' . $user['role'])) ?></td>
            <td><?= esc($user['status']) ?></td>
            <td>
                <?php if ($user['role'] !== 'admin'): ?>
                <form method="post" action="<?= admin_url('users/' . $user['id'] . '/status') ?>" class="inst-inline">
                    <?= csrf_field() ?>
                    <select name="status">
                        <?php foreach (['active', 'pending', 'blocked'] as $st): ?>
                            <option value="<?= $st ?>" <?= $user['status'] === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-ghost" type="submit"><?= esc(t('institute.save')) ?></button>
                </form>
                <a class="btn btn-ghost" href="<?= admin_url('users/' . $user['id']) ?>"><?= esc(t('institute.edit')) ?></a>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?= $this->endSection() ?>
