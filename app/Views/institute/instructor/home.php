<?= $this->extend('institute/layout') ?>
<?= $this->section('content') ?>
<?php $counts = $counts ?? []; ?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc(t('institute.role.instructor')) ?></p>
        <h1><?= esc(t('institute.welcome', ['name' => $me['name'] ?? ''])) ?></h1>
        <p class="inst-lede"><?= esc(t('institute.pageLedeInstructor')) ?></p>
    </div>
    <div class="inst-hero-actions">
        <a class="btn btn-primary" href="<?= base_url('institute/instructor/courses') ?>"><?= esc(t('institute.myCourses')) ?></a>
        <a class="btn btn-ghost" href="<?= base_url('institute/instructor/work') ?>"><?= esc(t('institute.submissions')) ?></a>
        <a class="btn btn-ghost" href="<?= base_url('institute/library') ?>"><?= esc(t('institute.library')) ?></a>
        <a class="btn btn-ghost" href="<?= esc($site->whatsappUrl(t('whatsapp.teachCourse'))) ?>" target="_blank" rel="noopener"><?= esc(t('institute.messageAdminWhatsApp')) ?></a>
    </div>
</header>
<?php if (! empty($pendingPicks)): ?>
<section class="inst-panel">
    <h2><?= esc(t('institute.teachPicksPending')) ?></h2>
    <ul class="inst-course-mini">
        <?php foreach ($pendingPicks as $pick): ?>
            <li>
                <span><?= esc($pick['title'] ?? '') ?></span>
                <span class="inst-hint"><?= esc(t('institute.statusPending')) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>
<div class="inst-metrics">
    <article><strong><?= count($courses) ?></strong><span><?= esc(t('institute.myCourses')) ?></span></article>
    <article><strong><?= count($classes) ?></strong><span><?= esc(t('institute.upcomingClasses')) ?></span></article>
    <article><strong><?= array_sum($counts) ?></strong><span><?= esc(t('institute.metricEnroll')) ?></span></article>
    <article><strong><?= (int) ($dueN ?? 0) ?></strong><span><?= esc(t('institute.homework')) ?></span></article>
</div>
<div class="inst-dash-grid">
    <section class="inst-panel">
        <h2><?= esc(t('institute.myCourses')) ?></h2>
        <?php if ($courses === []): ?>
            <p class="inst-empty"><?= esc(t('institute.emptyCourses')) ?> <a href="<?= base_url('institute/instructor/courses') ?>"><?= esc(t('institute.requestTeachMore')) ?></a></p>
        <?php else: ?>
            <ul class="inst-course-mini">
                <?php foreach ($courses as $course): ?>
                    <li>
                        <a href="<?= base_url('institute/courses/' . $course['slug']) ?>"><?= esc($course['title']) ?></a>
                        <span><?= (int) ($counts[(int) $course['id']] ?? 0) ?> · <?= esc(t('institute.courseStudents')) ?></span>
                        <a href="<?= base_url('institute/instructor/courses/' . $course['id'] . '/students') ?>"><?= esc(t('institute.seeStudents')) ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
    <section class="inst-panel">
        <h2><?= esc(t('institute.upcomingClasses')) ?></h2>
        <?php if ($classes === []): ?>
            <p class="inst-empty"><?= esc(t('institute.noClasses')) ?></p>
            <p class="inst-hint"><?= esc(t('institute.instructorAskSchedule')) ?></p>
            <p><a class="btn btn-ghost" href="<?= esc($site->whatsappUrl(t('whatsapp.teachCourse'))) ?>" target="_blank" rel="noopener"><?= esc(t('institute.messageAdminWhatsApp')) ?></a></p>
        <?php else: ?>
            <ul class="inst-agenda">
                <?php foreach ($classes as $class): ?>
                    <li class="<?= ($class['status'] ?? '') === 'live' ? 'is-live' : '' ?>">
                        <div>
                            <strong><?= esc($class['title']) ?></strong>
                            <span><?= esc(inst_when($class['starts_at'])) ?></span>
                            <?php if (! empty($class['agenda'])): ?>
                                <span class="inst-hint"><?= esc(mb_strimwidth((string) $class['agenda'], 0, 90, '…')) ?></span>
                            <?php endif; ?>
                        </div>
                        <span class="inst-status inst-status-<?= esc($class['status']) ?>"><?= esc(t('institute.status' . ucfirst($class['status'] === 'live' ? 'Live' : ($class['status'] === 'ended' ? 'Ended' : 'Scheduled')))) ?></span>
                        <?php if ($class['status'] === 'scheduled' && empty($admissionOpen)): ?>
                            <form method="post" action="<?= base_url('institute/classroom/' . $class['id'] . '/start') ?>" class="inst-inline">
                                <?= csrf_field() ?>
                                <button class="btn btn-primary" type="submit"><?= esc(t('institute.startClass')) ?></button>
                            </form>
                        <?php elseif ($class['status'] === 'scheduled'): ?>
                            <span class="inst-hint"><?= esc(t('institute.admissionBlocksLive')) ?></span>
                        <?php endif; ?>
                        <?php if ($class['status'] === 'live'): ?>
                            <a class="btn btn-primary" href="<?= base_url('institute/classroom/' . $class['id']) ?>"><?= esc(t('institute.liveBadge')) ?></a>
                        <?php elseif ($class['status'] === 'scheduled'): ?>
                            <a class="btn btn-ghost" href="<?= base_url('institute/classroom/' . $class['id']) ?>"><?= esc(t('institute.openClassroom')) ?></a>
                        <?php elseif ($class['status'] === 'ended'): ?>
                            <a class="btn btn-ghost" href="<?= base_url('institute/classroom/' . $class['id']) ?>"><?= esc(t('institute.recapH')) ?></a>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
<?php if (! empty($recaps)): ?>
<section class="inst-panel">
    <h2><?= esc(t('institute.recentRecap')) ?></h2>
    <ul class="inst-agenda">
        <?php foreach ($recaps as $class): ?>
            <li>
                <div>
                    <strong><?= esc($class['title']) ?></strong>
                    <span><?= esc(inst_when($class['starts_at'])) ?></span>
                </div>
                <a class="btn btn-ghost" href="<?= base_url('institute/classroom/' . $class['id']) ?>"><?= esc(t('institute.recapH')) ?></a>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>
<?= $this->endSection() ?>
