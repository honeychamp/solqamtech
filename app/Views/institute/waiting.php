<?= $this->extend('institute/layout') ?>
<?= $this->section('content') ?>
<?php
    $role = $me['role'] ?? 'student';
    $picks = $picks ?? [];
    $kind  = $kind ?? ($role === 'instructor' ? 'teach' : 'learn');
?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc(t('institute.role.' . $role)) ?></p>
        <h1><?= esc(t('institute.waitingTitle')) ?></h1>
        <p class="inst-lede"><?= esc(t('institute.waitingP')) ?></p>
    </div>
</header>

<section class="inst-panel inst-waiting">
    <p class="inst-pill"><?= esc(t('institute.statusPending')) ?></p>
    <h2><?= esc(t('institute.waitingH')) ?></h2>
    <p><?= esc(t('institute.waitingNote')) ?></p>

    <ol class="inst-flow-steps">
        <li class="is-done"><strong>01</strong><span><?= esc(t('institute.flowStepRegister')) ?></span></li>
        <li class="is-current"><strong>02</strong><span><?= esc(t('institute.flowStepApprove')) ?></span></li>
        <li><strong>03</strong><span><?= esc($role === 'instructor' ? t('institute.flowStepTeach') : t('institute.flowStepLearn')) ?></span></li>
        <li><strong>04</strong><span><?= esc(t('institute.flowStepLive')) ?></span></li>
    </ol>

    <div class="inst-account-card">
        <h3><?= esc(t('institute.yourAccount')) ?></h3>
        <dl class="inst-account-dl">
            <div>
                <dt><?= esc(t('form.name')) ?></dt>
                <dd><?= esc($me['name'] ?? '') ?></dd>
            </div>
            <div>
                <dt><?= esc(t('form.email')) ?></dt>
                <dd><?= esc($me['email'] ?? '') ?></dd>
            </div>
            <?php if (! empty($me['phone'])): ?>
            <div>
                <dt><?= esc(t('form.phone')) ?></dt>
                <dd><?= esc($me['phone']) ?></dd>
            </div>
            <?php endif; ?>
            <div>
                <dt><?= esc(t('institute.roleLabel')) ?></dt>
                <dd><?= esc(t('institute.role.' . $role)) ?></dd>
            </div>
            <div>
                <dt><?= esc(t('institute.status')) ?></dt>
                <dd><?= esc(t('institute.statusPending')) ?></dd>
            </div>
            <?php if ($role === 'instructor' && ! empty($me['headline'])): ?>
            <div>
                <dt><?= esc(t('institute.headline')) ?></dt>
                <dd><?= esc($me['headline']) ?></dd>
            </div>
            <?php endif; ?>
            <?php if ($role === 'student' && ! empty($me['interest'])): ?>
            <div>
                <dt><?= esc(t('institute.interest')) ?></dt>
                <dd><?= esc($me['interest']) ?></dd>
            </div>
            <?php endif; ?>
        </dl>
    </div>

    <h3><?= esc($kind === 'teach' ? t('institute.teachPicksPending') : t('institute.coursesEnrolled')) ?></h3>
    <?php if ($picks === []): ?>
        <p class="inst-hint"><?= esc($kind === 'teach' ? t('institute.noCoursesTeaching') : t('institute.noCoursesEnrolled')) ?></p>
        <p><a class="btn btn-ghost" href="<?= base_url('institute') ?>"><?= esc(t('institute.catalog')) ?></a></p>
    <?php else: ?>
        <ul class="inst-course-mini">
            <?php foreach ($picks as $row): ?>
                <li>
                    <?php if (! empty($row['slug'])): ?>
                        <a href="<?= base_url('institute/courses/' . $row['slug']) ?>"><?= esc($row['title'] ?? '') ?></a>
                    <?php else: ?>
                        <span><?= esc($row['title'] ?? '') ?></span>
                    <?php endif; ?>
                    <?php if ($kind === 'learn' && ! empty($row['instructor_name'])): ?>
                        <span><?= esc(t('institute.taughtBy', ['name' => $row['instructor_name']])) ?></span>
                    <?php elseif ($kind === 'learn'): ?>
                        <span><?= esc(t('institute.noInstructorYet')) ?></span>
                    <?php else: ?>
                        <span class="inst-hint"><?= esc(t('institute.statusPending')) ?></span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if ($role === 'instructor' && ! inst_instructor_ready($me ?? [])): ?>
        <p class="inst-hint"><?= esc(t('institute.instructorFillProfile')) ?></p>
        <p><a class="btn btn-primary" href="<?= base_url('institute/profile') ?>"><?= esc(t('institute.profile')) ?></a></p>
    <?php else: ?>
        <p class="inst-hint"><?= esc(t('institute.waitingRefreshHint')) ?></p>
        <p class="inst-hero-actions">
            <a class="btn btn-ghost" href="<?= base_url('institute/dashboard') ?>"><?= esc(t('institute.refreshDesk')) ?></a>
            <a class="btn btn-ghost" href="<?= base_url('institute/profile') ?>"><?= esc(t('institute.profile')) ?></a>
            <?php if ($role === 'instructor'): ?>
                <a class="btn btn-ghost" href="<?= esc($site->whatsappUrl(t('whatsapp.teachCourse'))) ?>" target="_blank" rel="noopener"><?= esc(t('institute.messageAdminWhatsApp')) ?></a>
            <?php endif; ?>
        </p>
    <?php endif; ?>
</section>
<?= $this->endSection() ?>
