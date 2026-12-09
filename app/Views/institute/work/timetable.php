<?= $this->extend('institute/layout') ?>
<?= $this->section('content') ?>
<?php $progress = $progress ?? ['held' => 0, 'present' => 0]; ?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc(t('institute.dashboard')) ?></p>
        <h1><?= esc(t('institute.timetable')) ?></h1>
        <p class="inst-lede"><?= esc(t('institute.timetableLede')) ?></p>
    </div>
    <a class="btn btn-ghost" href="<?= base_url('institute/calendar.ics') ?>"><?= esc(t('institute.calendarIcs')) ?></a>
</header>
<?php if (($me['role'] ?? '') === 'student'): ?>
    <div class="inst-metrics">
        <article><strong><?= (int) $progress['present'] ?>/<?= (int) $progress['held'] ?></strong><span><?= esc(t('institute.attendance')) ?></span></article>
    </div>
<?php endif; ?>
<?php if ($classes === []): ?>
    <p class="inst-empty"><?= esc(t('institute.noClasses')) ?></p>
<?php else: ?>
    <ul class="inst-agenda inst-agenda-full">
        <?php foreach ($classes as $class): ?>
            <li>
                <div>
                    <strong><?= esc($class['title']) ?></strong>
                    <span><a href="<?= base_url('institute/courses/' . ($class['course_slug'] ?? '')) ?>"><?= esc($class['course_title'] ?? '') ?></a></span>
                    <span><?= esc(inst_when($class['starts_at'])) ?></span>
                </div>
                <span class="inst-status inst-status-<?= esc($class['status']) ?>"><?= esc(t('institute.status' . ucfirst($class['status'] === 'live' ? 'Live' : ($class['status'] === 'ended' ? 'Ended' : ($class['status'] === 'cancelled' ? 'Cancelled' : 'Scheduled'))))) ?></span>
                <?php if (($class['status'] ?? '') !== 'cancelled'): ?>
                    <a class="btn btn-ghost" href="<?= base_url('institute/classroom/' . $class['id']) ?>"><?= esc($class['status'] === 'ended' ? t('institute.recapH') : t('institute.joinClass')) ?></a>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
<?= $this->endSection() ?>
