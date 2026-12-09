<?= $this->extend('institute/layout') ?>
<?= $this->section('content') ?>
<?php
    $classCounts = $classCounts ?? [];
    $catalogMeta = config(\Config\Institute::class)->catalog ?? [];
?>

<p class="inst-honest inst-honest-top"><?= esc(t('institute.honestNote')) ?></p>

<section class="inst-block" id="inst-catalog">
    <header class="inst-block-head">
        <p class="kicker"><?= esc(t('institute.catalogKicker')) ?></p>
        <h2><?= esc(t('institute.catalogH')) ?></h2>
        <p class="inst-lede"><?= esc(t('institute.catalogLede')) ?></p>
    </header>
    <?php if ($courses === []): ?>
        <p class="inst-empty"><?= esc(t('institute.noCourses')) ?></p>
    <?php else: ?>
        <div class="inst-course-grid">
            <?php foreach ($courses as $i => $course): ?>
                <?php
                    $n = $classCounts[(int) $course['id']] ?? 0;
                    $sessions = $n < 1
                        ? t('institute.sessionSoon')
                        : ($n === 1 ? t('institute.sessionOne') : t('institute.sessionsN', ['n' => $n]));
                    $trackKey = $course['track'] ?? ($catalogMeta[$course['slug']]['track'] ?? 'deskLabel');
                    $desk = t('institute.' . $trackKey);
                    $perWeek = (int) ($catalogMeta[$course['slug']]['perWeek'] ?? 3);
                ?>
                <article class="inst-course-card js-tilt">
                    <div class="inst-course-card-top">
                        <span class="inst-course-index"><?= esc(str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT)) ?></span>
                        <span class="inst-pill"><?= esc($course['level'] ?? t('institute.pillBeginner')) ?></span>
                        <span class="inst-pill inst-pill-ghost"><?= esc(t('institute.weeks4')) ?></span>
                    </div>
                    <p class="inst-desk"><?= esc($desk) ?></p>
                    <h3><a href="<?= base_url('institute/courses/' . $course['slug']) ?>"><?= esc($course['title']) ?></a></h3>
                    <p><?= esc($course['summary']) ?></p>
                    <p class="inst-meta">
                        <?= esc(! empty($course['instructor_name']) ? t('institute.taughtBy', ['name' => $course['instructor_name']]) : t('institute.noInstructorYet')) ?>
                        · <?= esc(t('institute.perWeekN', ['n' => $perWeek])) ?>
                    </p>
                    <footer class="inst-course-card-foot">
                        <span><?= esc($sessions) ?></span>
                        <?php $mineDesk = ($mine ?? [])[(int) $course['id']] ?? null; ?>
                        <?php if ($mineDesk): ?>
                            <span class="inst-bar" aria-hidden="true"><i style="width: <?= (int) $mineDesk['pct'] ?>%"></i></span>
                            <span><?= (int) $mineDesk['pct'] ?>%</span>
                        <?php endif; ?>
                        <a class="btn btn-ghost" href="<?= base_url('institute/courses/' . $course['slug']) ?>"><?= esc($mineDesk ? t('institute.openDesk') : t('institute.viewCourse')) ?></a>
                        <?php if (! $mineDesk && ! empty($admissionOpen) && empty($me)): ?>
                            <a class="btn btn-primary" href="<?= base_url('institute/register?role=student&courses=' . (int) $course['id']) ?>"><?= esc(t('institute.enroll')) ?></a>
                        <?php elseif (! $mineDesk && ! empty($admissionOpen) && ($me['role'] ?? '') === 'student' && ($me['status'] ?? '') === 'active'): ?>
                            <form method="post" action="<?= base_url('institute/enroll/' . (int) $course['id']) ?>" class="inst-inline">
                                <?= csrf_field() ?>
                                <button class="btn btn-primary" type="submit"><?= esc(t('institute.enroll')) ?></button>
                            </form>
                        <?php endif; ?>
                    </footer>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="inst-block">
    <header class="inst-block-head">
        <p class="kicker"><?= esc(t('institute.howKicker')) ?></p>
        <h2><?= esc(t('institute.howH')) ?></h2>
    </header>
    <div class="inst-steps">
        <article><span>01</span><h3><?= esc(t('institute.how1H')) ?></h3><p><?= esc(t('institute.how1P')) ?></p></article>
        <article><span>02</span><h3><?= esc(t('institute.how2H')) ?></h3><p><?= esc(t('institute.how2P')) ?></p></article>
        <article><span>03</span><h3><?= esc(t('institute.how3H')) ?></h3><p><?= esc(t('institute.how3P')) ?></p></article>
        <article><span>04</span><h3><?= esc(t('institute.how4H')) ?></h3><p><?= esc(t('institute.how4P')) ?></p></article>
    </div>
</section>

<section class="inst-block">
    <header class="inst-block-head">
        <p class="kicker"><?= esc(t('institute.policyKicker')) ?></p>
        <h2><?= esc(t('institute.policyH')) ?></h2>
    </header>
    <div class="inst-need">
        <article><?= st_icon('camera') ?><h3><?= esc(t('institute.policy1H')) ?></h3><p><?= esc(t('institute.policy1P')) ?></p></article>
        <article><?= st_icon('file') ?><h3><?= esc(t('institute.policy2H')) ?></h3><p><?= esc(t('institute.policy2P')) ?></p></article>
        <article><?= st_icon('heart') ?><h3><?= esc(t('institute.policy3H')) ?></h3><p><?= esc(t('institute.policy3P')) ?></p></article>
    </div>
</section>

<?php if (! empty($upcoming)): ?>
<section class="inst-block">
    <header class="inst-block-head">
        <p class="kicker"><?= esc(t('institute.liveBadge')) ?></p>
        <h2><?= esc(t('institute.nextUp')) ?></h2>
    </header>
    <ul class="inst-agenda">
        <?php foreach ($upcoming as $class): ?>
            <li>
                <div>
                    <strong><?= esc($class['title']) ?></strong>
                    <?php if (! empty($class['course_slug'])): ?>
                        <span><a href="<?= base_url('institute/courses/' . $class['course_slug']) ?>"><?= esc($class['course_title'] ?? '') ?></a></span>
                    <?php else: ?>
                        <span><?= esc($class['course_title'] ?? '') ?></span>
                    <?php endif; ?>
                    <?php if (! empty($class['instructor_name'])): ?>
                        <span class="inst-hint"><?= esc(t('institute.taughtBy', ['name' => $class['instructor_name']])) ?></span>
                    <?php endif; ?>
                </div>
                <em><?= esc(inst_when($class['starts_at'])) ?></em>
                <span class="inst-status inst-status-<?= esc($class['status']) ?>"><?= esc(t('institute.status' . ucfirst($class['status'] === 'live' ? 'Live' : ($class['status'] === 'ended' ? 'Ended' : 'Scheduled')))) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<section class="inst-studio">
    <div class="inst-studio-copy">
        <p class="kicker"><?= esc(t('institute.studioKicker')) ?></p>
        <h2><?= esc(t('institute.studioH')) ?></h2>
        <p><?= esc(t('institute.studioP')) ?></p>
        <div class="inst-hero-actions">
            <a class="btn btn-primary" href="<?= esc($site->whatsappUrl(t('whatsapp.teachCourse'))) ?>" target="_blank" rel="noopener"><?= esc(t('institute.messageAdminWhatsApp')) ?></a>
            <a class="btn btn-ghost" href="<?= esc($site->whatsappUrl(t('whatsapp.project'))) ?>" target="_blank" rel="noopener"><?= esc(t('institute.studioWhatsApp')) ?></a>
            <a class="btn btn-ghost" href="<?= esc($site->telHref()) ?>"><?= esc($site->phone) ?></a>
        </div>
    </div>
    <dl class="inst-studio-facts">
        <div>
            <dt><?= esc(t('institute.studioAddress')) ?></dt>
            <dd><a href="<?= esc($site->mapsLink()) ?>" target="_blank" rel="noopener"><?= esc($site->address) ?></a></dd>
        </div>
        <div>
            <dt><?= esc(t('institute.studioHours')) ?></dt>
            <dd><?= esc($site->hours) ?></dd>
        </div>
        <div>
            <dt><?= esc(t('institute.studioPhone')) ?></dt>
            <dd><a href="<?= esc($site->telHref()) ?>"><?= esc($site->phone) ?></a></dd>
        </div>
        <div>
            <dt><?= esc(t('institute.studioEmail')) ?></dt>
            <dd><a href="mailto:<?= esc($site->email) ?>"><?= esc($site->email) ?></a></dd>
        </div>
    </dl>
</section>

<section class="inst-block inst-faq-block">
    <header class="inst-block-head">
        <p class="kicker"><?= esc(t('institute.faqKicker')) ?></p>
        <h2><?= esc(t('institute.faqH')) ?></h2>
    </header>
    <div class="inst-faq">
        <?php foreach ([1, 4, 5, 8] as $i): ?>
            <details<?= $i === 1 ? ' open' : '' ?>>
                <summary><?= esc(t('institute.faq' . $i . 'Q')) ?></summary>
                <p><?= esc(t('institute.faq' . $i . 'A')) ?></p>
            </details>
        <?php endforeach; ?>
    </div>
</section>

<section class="inst-cta">
    <div>
        <h2><?= esc(t('institute.ctaH')) ?></h2>
        <p><?= esc(t('institute.ctaP')) ?></p>
    </div>
    <div class="inst-hero-actions">
        <?php if (! $me): ?>
            <a class="btn btn-primary" href="<?= base_url('institute/register') ?>"><?= esc(t('institute.register')) ?></a>
            <a class="btn btn-ghost" href="<?= base_url('institute/login') ?>"><?= esc(t('institute.login')) ?></a>
        <?php else: ?>
            <a class="btn btn-primary" href="<?= ($me['role'] ?? '') === 'admin' ? admin_url() : base_url('institute/dashboard') ?>"><?= esc(t('institute.dashboard')) ?></a>
        <?php endif; ?>
    </div>
</section>
<?= $this->endSection() ?>
