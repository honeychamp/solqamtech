<?php
    $me = $me ?? null;
    $admissionOpen = $admissionOpen ?? inst_admission_open();
?>
<section class="inst-admit-banner <?= $admissionOpen ? 'is-open' : 'is-shut' ?>" aria-label="<?= esc(t('institute.livePhotoAlt')) ?>">
    <div class="inst-call" aria-hidden="true">
        <article class="inst-call-host">
            <video class="inst-call-video" muted loop playsinline preload="none"
                poster="<?= asset_url('assets/img/instructor-live.jpg') ?>"
                data-src="<?= video_url('instructor-live.mp4') ?>"></video>
            <span class="inst-call-live"><i></i><?= esc(t('institute.callLive')) ?></span>
            <span class="inst-call-name"><?= esc(t('institute.callHost')) ?></span>
            <span class="inst-call-speak"><i></i><i></i><i></i></span>
        </article>
        <div class="inst-call-grid">
            <?php for ($i = 1; $i <= 8; $i++): ?>
                <article class="inst-call-tile">
                    <img src="<?= asset_url('assets/img/class-s' . $i . '.jpg') ?>" alt="" width="310" height="350" loading="lazy" decoding="async">
                    <span class="inst-call-mic" title="<?= esc(t('institute.callMuted')) ?>">
                        <svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path fill="currentColor" d="M19 11c0 3.3-2.4 6-5.5 6.6V20h3v2h-9v-2h3v-2.4C7.4 17 5 14.3 5 11h2a5 5 0 0 0 10 0h2ZM12 2a4 4 0 0 1 4 4v5a4 4 0 1 1-8 0V6a4 4 0 0 1 4-4Z"/></svg>
                    </span>
                </article>
            <?php endfor; ?>
        </div>
    </div>
    <div class="inst-admit-scrim"></div>
    <p class="inst-admit-stamp"><?= esc($admissionOpen ? t('institute.admitStampOpen') : t('institute.admitStampShut')) ?></p>
    <div class="inst-admit-copy">
        <p class="inst-admit-kicker">
            <span class="inst-admit-dot"></span>
            <?= esc($admissionOpen ? t('institute.admitOpenKicker') : t('institute.admitShutKicker')) ?>
            <?php if (! empty($admissionTerm)): ?> · <?= esc($admissionTerm) ?><?php endif; ?>
        </p>
        <h1><?= esc(t('institute.heroH')) ?></h1>
        <p class="inst-lede"><?= esc($admissionOpen ? t('institute.admitOpenLead') : t('institute.admitShutLead')) ?></p>
        <div class="inst-hero-actions">
            <?php if ($admissionOpen && ! $me): ?>
                <a class="btn btn-primary" href="<?= base_url('institute/register') ?>"><?= esc(t('institute.heroCta2')) ?></a>
                <a class="btn btn-ghost" href="#inst-catalog"><?= esc(t('institute.heroCta')) ?></a>
            <?php elseif ($admissionOpen && ($me['role'] ?? '') === 'student'): ?>
                <a class="btn btn-primary" href="#inst-catalog"><?= esc(t('institute.heroCta')) ?></a>
                <a class="btn btn-ghost" href="<?= base_url('institute/dashboard') ?>"><?= esc(t('institute.dashboard')) ?></a>
            <?php else: ?>
                <a class="btn btn-primary" href="#inst-catalog"><?= esc(t('institute.heroCta')) ?></a>
                <?php if (! $me): ?>
                    <a class="btn btn-ghost" href="<?= base_url('institute/login') ?>"><?= esc(t('institute.login')) ?></a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <ul class="inst-chips">
            <li><?= esc(t('institute.batchSize')) ?></li>
            <li><?= esc(t('institute.weeks4')) ?></li>
            <li><?= esc(t('institute.liveQa')) ?></li>
            <li><a href="<?= esc($site->telHref()) ?>"><?= esc($site->phone) ?></a></li>
        </ul>
    </div>
</section>
