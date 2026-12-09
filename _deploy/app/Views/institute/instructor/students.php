<?= $this->extend('institute/layout') ?>
<?= $this->section('content') ?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc(t('institute.role.instructor')) ?></p>
        <h1><?= esc($course['title']) ?></h1>
        <p class="inst-lede"><?= esc(t('institute.courseStudents')) ?></p>
    </div>
    <a class="btn btn-ghost" href="<?= base_url('institute/instructor/courses') ?>"><?= esc(t('institute.myCourses')) ?></a>
</header>
<?php if ($students === []): ?>
    <p class="inst-empty"><?= esc(t('institute.noStudents')) ?></p>
<?php else: ?>
<div class="inst-table-wrap">
<table class="inst-table">
    <thead>
        <tr>
            <th><?= esc(t('form.name')) ?></th>
            <th><?= esc(t('form.email')) ?></th>
            <th><?= esc(t('form.phone')) ?></th>
            <th><?= esc(t('institute.enrolBox')) ?></th>
            <th><?= esc(t('institute.attendance')) ?></th>
            <th><?= esc(t('institute.lastJoined')) ?></th>
            <th><?= esc(t('institute.lastLeft')) ?></th>
            <th><?= esc(t('institute.homework')) ?></th>
            <th><?= esc(t('institute.deskScore')) ?></th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($students as $student): ?>
        <?php
            $visit = ($visits ?? [])[(int) $student['id']] ?? null;
        ?>
        <tr>
            <td><?= esc($student['name']) ?></td>
            <td><?= esc($student['email']) ?></td>
            <td><?= esc($student['phone'] ?? '') ?></td>
            <td><?= esc(inst_when($student['enrolled_at'] ?? null)) ?></td>
            <td><?= (int) ($present[(int) $student['id']] ?? 0) ?> / <?= (int) ($held ?? 0) ?></td>
            <td>
                <?php if ($visit): ?>
                    <?= esc(inst_when($visit['joined_at'] ?? null)) ?>
                    <?php if (! empty($visit['class_title'])): ?>
                        <span class="inst-hint"><?= esc($visit['class_title']) ?></span>
                    <?php endif; ?>
                <?php else: ?>
                    —
                <?php endif; ?>
            </td>
            <td><?= ! empty($visit['left_at']) ? esc(inst_when($visit['left_at'])) : '—' ?></td>
            <?php $desk = ($desks ?? [])[(int) $student['id']] ?? null; ?>
            <td><?= $desk ? (int) $desk['briefsDone'] . '/' . (int) $desk['briefs'] : '—' ?></td>
            <td><?= $desk ? (int) $desk['pct'] . '%' : '—' ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>
<?= $this->endSection() ?>
