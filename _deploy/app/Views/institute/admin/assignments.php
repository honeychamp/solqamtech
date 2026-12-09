<?= $this->extend('institute/admin/layout') ?>
<?= $this->section('content') ?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc(t('institute.role.admin')) ?></p>
        <h1><?= esc(t('institute.homework')) ?></h1>
    </div>
    <a class="btn btn-primary" href="<?= admin_url('assignments/new') ?>"><?= esc(t('institute.newHomework')) ?></a>
</header>
<?php if ($assignments === []): ?>
    <p class="inst-empty"><?= esc(t('institute.noHomework')) ?></p>
<?php else: ?>
<div class="inst-table-wrap">
<table class="inst-table">
    <thead>
        <tr>
            <th><?= esc(t('institute.courseTitle')) ?></th>
            <th><?= esc(t('institute.course')) ?></th>
            <th><?= esc(t('institute.due')) ?></th>
            <th></th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($assignments as $task): ?>
        <tr>
            <td><a href="<?= admin_url('assignments/' . $task['id']) ?>"><?= esc($task['title']) ?></a></td>
            <td><?= esc($task['course_title'] ?? '') ?></td>
            <td><?= esc(inst_when($task['due_at'] ?? null)) ?></td>
            <td>
                <form method="post" action="<?= admin_url('assignments/' . $task['id'] . '/delete') ?>" onsubmit="return confirm('<?= esc(t('institute.confirmDeleteItem'), 'js') ?>');">
                    <?= csrf_field() ?>
                    <button class="btn btn-ghost" type="submit"><?= esc(t('institute.delete')) ?></button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>
<?= $this->endSection() ?>
