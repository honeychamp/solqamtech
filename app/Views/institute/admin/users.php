<?= $this->extend('institute/admin/layout') ?>
<?= $this->section('content') ?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc(t('institute.role.admin')) ?></p>
        <h1><?= esc(t('institute.manageUsers')) ?></h1>
        <p class="inst-lede"><?= esc(t('institute.usersCoursesHint')) ?></p>
    </div>
</header>
<form method="get" class="inst-form inst-search">
    <input type="search" name="q" value="<?= esc($q ?? '') ?>" placeholder="<?= esc(t('institute.searchUsers')) ?>">
    <button class="btn btn-ghost" type="submit"><?= esc(t('institute.search')) ?></button>
</form>
<div class="inst-table-wrap">
<table class="inst-table">
    <thead>
        <tr>
            <th><?= esc(t('form.name')) ?></th>
            <th><?= esc(t('form.email')) ?></th>
            <th><?= esc(t('institute.roleLabel')) ?></th>
            <th><?= esc(t('institute.linkedCourses')) ?></th>
            <th><?= esc(t('institute.status')) ?></th>
            <th></th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($users as $user): ?>
        <?php $linked = $user['linked_courses'] ?? []; ?>
        <tr>
            <td><?php if ($user['role'] !== 'admin'): ?><a href="<?= admin_url('users/' . $user['id']) ?>"><?= esc($user['name']) ?></a><?php else: ?><?= esc($user['name']) ?><?php endif; ?></td>
            <td><?= esc($user['email']) ?></td>
            <td><?= esc(t('institute.role.' . $user['role'])) ?></td>
            <td>
                <?php if ($user['role'] === 'admin'): ?>
                    <span class="inst-meta">—</span>
                <?php elseif ($linked === []): ?>
                    <span class="inst-alert-inline"><?= esc(($user['role'] ?? '') === 'instructor' ? t('institute.noCoursesTeaching') : t('institute.noCoursesEnrolled')) ?></span>
                <?php else: ?>
                    <ul class="inst-course-mini">
                        <?php foreach (array_slice($linked, 0, 4) as $title): ?>
                            <li><span><?= esc($title) ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                    <?php if (count($linked) > 4): ?>
                        <div class="inst-meta">+<?= count($linked) - 4 ?></div>
                    <?php endif; ?>
                <?php endif; ?>
            </td>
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
