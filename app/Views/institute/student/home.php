<?= $this->extend('institute/layout') ?>
<?= $this->section('content') ?>
<?php
    $desks = $desks ?? [];
    $week  = $week ?? [];
    $overall = (int) ($overall ?? 0);
    $progress = $progress ?? ['present' => 0, 'held' => 0];
?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc(t('institute.role.student')) ?></p>
        <h1><?= esc(t('institute.welcome', ['name' => $me['name'] ?? ''])) ?></h1>
        <p class="inst-lede"><?= esc(t('institute.pageLedeStudent')) ?></p>
    </div>
    <div class="inst-hero-actions">
        <a class="btn btn-primary" href="<?= base_url('institute') ?>"><?= esc(t('institute.openCatalog')) ?></a>
        <a class="btn btn-ghost" href="<?= base_url('institute/library') ?>"><?= esc(t('institute.library')) ?></a>
        <a class="btn btn-ghost" href="<?= base_url('institute/work') ?>"><?= esc(t('institute.homework')) ?></a>
    </div>
</header>

<div class="inst-desk-hero">
    <article class="inst-desk-score">
        <?= view('institute/_ring', ['pct' => $overall]) ?>
        <div>
            <p class="kicker"><?= esc(t('institute.deskScore')) ?></p>
            <h2><?= esc(t('institute.deskScoreH')) ?></h2>
            <p><?= esc(t('institute.deskScoreP')) ?></p>
        </div>
    </article>
    <?php if (! empty($next)): ?>
        <article class="inst-next-live">
            <div>
                <p class="kicker"><?= esc(($next['status'] ?? '') === 'live' ? t('institute.liveBadge') : t('institute.nextLive')) ?></p>
                <h2><?= esc($next['title']) ?></h2>
                <p><?= esc(inst_when($next['starts_at'])) ?> · <?= esc(t('institute.joinWindow')) ?></p>
                <?php if (! empty($next['instructor_name'])): ?>
                    <p class="inst-hint"><?= esc(t('institute.taughtBy', ['name' => $next['instructor_name']])) ?></p>
                <?php endif; ?>
            </div>
            <a class="btn btn-primary" href="<?= base_url('institute/classroom/' . $next['id']) ?>"><?= esc(($next['status'] ?? '') === 'live' ? t('institute.joinClass') : t('institute.openClassroom')) ?></a>
        </article>
    <?php endif; ?>
</div>

<div class="inst-metrics inst-metrics-4">
    <article><strong><?= count($courses) ?></strong><span><?= esc(t('institute.myCourses')) ?></span></article>
    <article><strong><?= count($classes) ?></strong><span><?= esc(t('institute.upcomingClasses')) ?></span></article>
    <article><strong><?= (int) ($progress['present'] ?? 0) ?>/<?= (int) ($progress['held'] ?? 0) ?></strong><span><?= esc(t('institute.attendance')) ?></span></article>
    <article><strong><?= (int) ($openWork ?? 0) ?></strong><span><?= esc(t('institute.openHomework')) ?></span></article>
</div>

<?php if ($week !== []): ?>
<section class="inst-week" aria-label="<?= esc(t('institute.weekStrip')) ?>">
    <?php foreach ($week as $day => $items): ?>
        <?php $ts = strtotime($day) ?: time(); ?>
        <div class="inst-week-day<?= $items !== [] ? ' has-class' : '' ?><?= $day === date('Y-m-d') ? ' is-today' : '' ?>">
            <p><?= esc(date('D', $ts)) ?></p>
            <strong><?= esc(date('j', $ts)) ?></strong>
            <?php if ($items !== []): ?>
                <span><?= count($items) ?></span>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</section>
<?php endif; ?>

<div class="inst-dash-grid">
    <section class="inst-panel">
        <h2><?= esc(t('institute.myCourses')) ?></h2>
        <?php if ($courses === []): ?>
            <p class="inst-empty"><?= esc(t('institute.enrollFirstHint')) ?> <a href="<?= base_url('institute') ?>"><?= esc(t('institute.catalog')) ?></a></p>
        <?php else: ?>
            <ul class="inst-desk-list">
                <?php foreach ($courses as $course): ?>
                    <?php $desk = $desks[(int) $course['id']] ?? null; ?>
                    <li>
                        <a href="<?= base_url('institute/courses/' . $course['slug']) ?>">
                            <strong><?= esc($course['title']) ?></strong>
                            <span><?= esc($course['instructor_name']) ?></span>
                            <?php if ($desk): ?>
                                <span class="inst-bar" aria-hidden="true"><i style="width: <?= (int) $desk['pct'] ?>%"></i></span>
                                <em><?= (int) $desk['pct'] ?>% · <?= esc(t('institute.pathWeeks', ['d' => $desk['modulesDone'], 't' => $desk['modules']])) ?></em>
                            <?php endif; ?>
                        </a>
                        <?php $cert = $desk['cert'] ?? null; ?>
                        <?php if (is_array($cert)): ?>
                            <?php if ($cert['issued']): ?>
                                <a class="btn btn-ghost" href="<?= base_url('institute/certificate/' . (int) $course['enrollment_id']) ?>"><?= esc(t('institute.certIssued')) ?></a>
                            <?php elseif ($cert['eligible']): ?>
                                <span class="inst-pill inst-pill-ok"><?= esc(t('institute.certEligible')) ?></span>
                            <?php else: ?>
                                <span class="inst-hint"><?= esc(t('institute.certProgress', ['n' => $cert['submitted'], 't' => $cert['total']])) ?></span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
    <section class="inst-panel">
        <h2><?= esc(t('institute.upcomingClasses')) ?></h2>
        <?php if ($classes === []): ?>
            <p class="inst-hint"><?= esc($courses === [] ? t('institute.enrollFirstHint') : t('institute.emptyHint')) ?></p>
        <?php else: ?>
            <ul class="inst-agenda">
                <?php foreach ($classes as $class): ?>
                    <?php if (! in_array($class['status'], ['scheduled', 'live'], true)) continue; ?>
                    <li class="<?= ($class['status'] ?? '') === 'live' ? 'is-live' : '' ?>">
                        <div>
                            <strong><?= esc($class['title']) ?></strong>
                            <span><?= esc(inst_when($class['starts_at'])) ?></span>
                            <?php if (! empty($class['course_title'])): ?>
                                <span><?= esc($class['course_title']) ?></span>
                            <?php endif; ?>
                            <?php if (! empty($class['instructor_name'])): ?>
                                <span class="inst-hint"><?= esc(t('institute.taughtBy', ['name' => $class['instructor_name']])) ?></span>
                            <?php endif; ?>
                        </div>
                        <span class="inst-status inst-status-<?= esc($class['status']) ?>"><?= esc(t('institute.status' . ucfirst($class['status'] === 'live' ? 'Live' : 'Scheduled'))) ?></span>
                        <a class="btn <?= ($class['status'] ?? '') === 'live' ? 'btn-primary' : 'btn-ghost' ?>" href="<?= base_url('institute/classroom/' . $class['id']) ?>"><?= esc(t('institute.joinClass')) ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<?php if (! empty($announcements)): ?>
<section class="inst-panel">
    <h2><?= esc(t('institute.announcements')) ?></h2>
    <ul class="inst-list">
        <?php foreach ($announcements as $note): ?>
            <li>
                <strong><?= esc($note['title']) ?></strong>
                <span><?= esc($note['body']) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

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

<?php if (! empty($moreCourses)): ?>
<section class="inst-panel">
    <h2><?= esc(t('institute.addCoursesLater')) ?></h2>
    <p class="inst-hint"><?= esc(t('institute.addCoursesLaterHint')) ?></p>
    <ul class="inst-desk-list">
        <?php foreach ($moreCourses as $course): ?>
            <li>
                <a href="<?= base_url('institute/courses/' . $course['slug']) ?>">
                    <strong><?= esc($course['title']) ?></strong>
                    <span><?= esc($course['instructor_name'] ?: t('institute.noInstructorYet')) ?></span>
                </a>
                <form method="post" action="<?= base_url('institute/enroll/' . (int) $course['id']) ?>">
                    <?= csrf_field() ?>
                    <button class="btn btn-primary" type="submit"><?= esc(t('institute.enroll')) ?></button>
                </form>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>
<?= $this->endSection() ?>
