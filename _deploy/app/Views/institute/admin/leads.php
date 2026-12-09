<?= $this->extend('institute/admin/layout') ?>
<?= $this->section('content') ?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc(t('institute.role.admin')) ?></p>
        <h1><?= esc(t('institute.leads')) ?></h1>
        <p class="inst-lede"><?= esc(t('institute.adminHint')) ?></p>
    </div>
</header>
<?php if ($leads === []): ?>
    <p class="inst-empty"><?= esc(t('institute.noLeads')) ?></p>
<?php else: ?>
<div class="inst-table-wrap">
<table class="inst-table">
    <thead>
        <tr>
            <th><?= esc(t('institute.leadType')) ?></th>
            <th><?= esc(t('institute.leadWhen')) ?></th>
            <th><?= esc(t('form.name')) ?></th>
            <th><?= esc(t('form.email')) ?></th>
            <th><?= esc(t('form.phone')) ?></th>
            <th><?= esc(t('institute.notes')) ?></th>
            <th></th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($leads as $lead): ?>
        <?php
            $p = $lead['payload'] ?? [];
            $note = (string) ($p['details'] ?? $p['service'] ?? $p['support'] ?? $p['company'] ?? '');
        ?>
        <tr>
            <td><?= esc($lead['type'] ?? '') ?></td>
            <td><?= esc($lead['created_at'] ?? '') ?></td>
            <td><?= esc($p['name'] ?? '') ?></td>
            <td><?= esc($p['email'] ?? '') ?></td>
            <td><?= esc($p['phone'] ?? '') ?></td>
            <td><?= esc(mb_strlen($note) > 90 ? mb_substr($note, 0, 90) . '…' : $note) ?></td>
            <td>
                <?php if (! empty($lead['file'])): ?>
                <form method="post" action="<?= admin_url('leads/' . $lead['file'] . '/delete') ?>" onsubmit="return confirm('<?= esc(t('institute.confirmDeleteItem'), 'js') ?>');">
                    <?= csrf_field() ?>
                    <button class="btn btn-ghost" type="submit"><?= esc(t('institute.delete')) ?></button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>
<?= $this->endSection() ?>
