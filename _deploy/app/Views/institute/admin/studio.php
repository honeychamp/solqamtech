<?= $this->extend('institute/admin/layout') ?>
<?= $this->section('content') ?>
<?php
    $settings = $settings ?? [];
    $social   = $settings['social'] ?? ($site->social ?? []);
    $brands   = $brands ?? ($site->brands ?? []);
    $videos   = $videos ?? ($site->videos ?? []);
    $svgs     = require APPPATH . 'Views/partials/brand_svgs.php';
?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc(t('institute.role.admin')) ?></p>
        <h1><?= esc(t('institute.studioDesk')) ?></h1>
        <p class="inst-lede"><?= esc(t('institute.studioHint')) ?></p>
    </div>
</header>

<section class="inst-card">
    <h2><?= esc(t('institute.siteIdentity')) ?></h2>
    <form method="post" action="<?= admin_url('studio') ?>" class="inst-form">
        <?= csrf_field() ?>
        <label><?= esc(t('institute.studioEmail')) ?>
            <input type="email" name="email" required value="<?= esc(old('email', $settings['email'] ?? $site->email)) ?>">
        </label>
        <label><?= esc(t('institute.studioPhone')) ?>
            <input type="text" name="phone" required value="<?= esc(old('phone', $settings['phone'] ?? $site->phone)) ?>">
        </label>
        <label><?= esc(t('institute.studioWhatsapp')) ?>
            <input type="text" name="whatsapp" required value="<?= esc(old('whatsapp', $settings['whatsapp'] ?? $site->whatsapp)) ?>">
        </label>
        <label><?= esc(t('institute.studioAddress')) ?>
            <input type="text" name="address" required value="<?= esc(old('address', $settings['address'] ?? $site->address)) ?>">
        </label>
        <label><?= esc(t('institute.studioHours')) ?>
            <input type="text" name="hours" required value="<?= esc(old('hours', $settings['hours'] ?? $site->hours)) ?>">
        </label>
        <label>LinkedIn
            <input type="text" name="linkedin" value="<?= esc(old('linkedin', $social['linkedin'] ?? '')) ?>" placeholder="https://">
        </label>
        <label>Instagram
            <input type="text" name="instagram" value="<?= esc(old('instagram', $social['instagram'] ?? '')) ?>" placeholder="https://">
        </label>
        <label>Facebook
            <input type="text" name="facebook" value="<?= esc(old('facebook', $social['facebook'] ?? '')) ?>" placeholder="https://">
        </label>
        <label>TikTok
            <input type="text" name="tiktok" value="<?= esc(old('tiktok', $social['tiktok'] ?? '')) ?>" placeholder="https://">
        </label>
        <button class="btn btn-primary" type="submit"><?= esc(t('institute.save')) ?></button>
    </form>
</section>

<section class="inst-card">
    <h2><?= esc(t('institute.studioBrands')) ?></h2>
    <p class="inst-hint"><?= esc(t('institute.studioBrandsHint')) ?></p>
    <?php if ($brands === []): ?>
        <p class="inst-empty"><?= esc(t('institute.noBrands')) ?></p>
    <?php else: ?>
        <ul class="studio-brands">
            <?php foreach ($brands as $i => $brand): ?>
                <li class="studio-brand-row">
                    <span class="studio-brand-mark"><?= brand_mark($brand['name'], $svgs) ?></span>
                    <div>
                        <strong><?= esc($brand['name']) ?></strong>
                        <?php if (($brand['note'] ?? '') !== ''): ?>
                            <span><?= esc($brand['note']) ?></span>
                        <?php endif; ?>
                    </div>
                    <form method="post" action="<?= admin_url('studio/brands/' . $i . '/delete') ?>" onsubmit="return confirm('<?= esc(t('institute.removeBrand'), 'js') ?>');">
                        <?= csrf_field() ?>
                        <button class="btn btn-ghost" type="submit"><?= esc(t('institute.removeBrand')) ?></button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <form method="post" action="<?= admin_url('studio/brands') ?>" class="inst-form">
        <?= csrf_field() ?>
        <label><?= esc(t('institute.brandName')) ?>
            <input type="text" name="name" required minlength="2" maxlength="80" value="<?= esc(old('name')) ?>">
        </label>
        <label><?= esc(t('institute.brandNote')) ?>
            <input type="text" name="note" maxlength="120" value="<?= esc(old('note')) ?>">
        </label>
        <button class="btn btn-primary" type="submit"><?= esc(t('institute.addBrand')) ?></button>
    </form>
</section>

<section class="inst-card">
    <h2><?= esc(t('institute.studioReels')) ?></h2>
    <p class="inst-hint"><?= esc(t('institute.studioReelsHint')) ?></p>
    <?php if ($videos === []): ?>
        <p class="inst-empty"><?= esc(t('institute.noReels')) ?></p>
    <?php else: ?>
        <ul class="studio-reels">
            <?php foreach ($videos as $i => $clip):
                $poster = video_poster($clip['file']);
            ?>
                <li class="studio-reel-row">
                    <span class="studio-reel-thumb">
                        <?php if ($poster !== ''): ?>
                            <img src="<?= esc($poster) ?>" alt="">
                        <?php else: ?>
                            <video src="<?= esc(video_url($clip['file'])) ?>" muted playsinline preload="metadata"></video>
                        <?php endif; ?>
                    </span>
                    <form method="post" action="<?= admin_url('studio/reels/' . $i) ?>" enctype="multipart/form-data" class="inst-form studio-reel-form">
                        <?= csrf_field() ?>
                        <label><?= esc(t('institute.reelTitle')) ?>
                            <input type="text" name="title" required minlength="2" maxlength="80" value="<?= esc($clip['title']) ?>">
                        </label>
                        <label><?= esc(t('institute.reelTag')) ?>
                            <input type="text" name="tag" maxlength="40" value="<?= esc($clip['tag'] ?? '') ?>">
                        </label>
                        <label><?= esc(t('institute.reelCaption')) ?>
                            <input type="text" name="caption" maxlength="240" value="<?= esc($clip['caption'] ?? '') ?>">
                        </label>
                        <label><?= esc(t('institute.reelDur')) ?>
                            <input type="number" name="dur" min="1" max="90" step="0.1" value="<?= esc((string) ($clip['dur'] ?? 6.5)) ?>">
                        </label>
                        <label><?= esc(t('institute.reelReplace')) ?>
                            <input type="file" name="clip" accept="video/mp4,video/webm">
                        </label>
                        <label><?= esc(t('institute.reelPoster')) ?>
                            <input type="file" name="poster" accept="image/jpeg">
                        </label>
                        <div class="studio-reel-actions">
                            <button class="btn btn-primary" type="submit"><?= esc(t('institute.save')) ?></button>
                        </div>
                    </form>
                    <form method="post" action="<?= admin_url('studio/reels/' . $i . '/delete') ?>" onsubmit="return confirm('<?= esc(t('institute.removeReel'), 'js') ?>');">
                        <?= csrf_field() ?>
                        <button class="btn btn-ghost" type="submit"><?= esc(t('institute.removeReel')) ?></button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <form method="post" action="<?= admin_url('studio/reels') ?>" enctype="multipart/form-data" class="inst-form">
        <?= csrf_field() ?>
        <label><?= esc(t('institute.reelTitle')) ?>
            <input type="text" name="title" required minlength="2" maxlength="80" value="<?= esc(old('title')) ?>">
        </label>
        <label><?= esc(t('institute.reelTag')) ?>
            <input type="text" name="tag" maxlength="40" value="<?= esc(old('tag')) ?>">
        </label>
        <label><?= esc(t('institute.reelCaption')) ?>
            <input type="text" name="caption" maxlength="240" value="<?= esc(old('caption')) ?>">
        </label>
        <label><?= esc(t('institute.reelDur')) ?>
            <input type="number" name="dur" min="1" max="90" step="0.1" value="<?= esc(old('dur', '6.5')) ?>">
        </label>
        <label><?= esc(t('institute.reelFile')) ?>
            <input type="file" name="clip" accept="video/mp4,video/webm" required>
        </label>
        <label><?= esc(t('institute.reelPoster')) ?>
            <input type="file" name="poster" accept="image/jpeg">
        </label>
        <button class="btn btn-primary" type="submit"><?= esc(t('institute.addReel')) ?></button>
    </form>
</section>

<section class="inst-panel">
    <h2><?= esc(t('institute.liveOnSite')) ?></h2>
    <p class="inst-hint"><?= esc(t('institute.liveOnSiteHint')) ?></p>
    <?php if (empty($live)): ?>
        <p class="inst-empty"><?= esc(t('institute.noCourses')) ?> <a href="<?= admin_url('courses/new') ?>"><?= esc(t('institute.newCourse')) ?></a></p>
    <?php else: ?>
        <ul class="inst-course-mini">
            <?php foreach ($live as $course): ?>
                <li>
                    <a href="<?= base_url('institute/courses/' . $course['slug']) ?>" target="_blank" rel="noopener noreferrer"><?= esc($course['title']) ?></a>
                    <span><?= esc($course['instructor_name'] ?? '') ?> · <?= esc($course['status']) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<section class="inst-studio">
    <div class="inst-studio-copy">
        <p class="kicker"><?= esc(t('institute.studioKicker')) ?></p>
        <h2><?= esc($site->name) ?></h2>
        <p><?= esc($site->address) ?></p>
        <p><?= esc($site->phone) ?> · <?= esc($site->email) ?></p>
        <div class="inst-hero-actions">
            <a class="btn btn-primary" href="<?= base_url('/') ?>" target="_blank" rel="noopener noreferrer"><?= esc(t('nav.home')) ?></a>
            <a class="btn btn-ghost" href="<?= base_url('contact') ?>" target="_blank" rel="noopener noreferrer"><?= esc(t('nav.contact')) ?></a>
            <a class="btn btn-ghost" href="<?= base_url('institute') ?>" target="_blank" rel="noopener noreferrer"><?= esc(t('institute.openCatalog')) ?></a>
        </div>
    </div>
</section>
<ul class="inst-list">
    <?php foreach (['/' => 'nav.home', 'about' => 'nav.about', 'services' => 'nav.services', 'amazon-services' => 'nav.amazon', 'contact' => 'nav.contact', 'institute' => 'nav.institute'] as $path => $key): ?>
        <li>
            <span><?= esc(t($key)) ?></span>
            <a class="btn btn-ghost" href="<?= base_url($path) ?>" target="_blank" rel="noopener noreferrer"><?= esc(t('institute.viewSite')) ?></a>
        </li>
    <?php endforeach; ?>
</ul>
<?= $this->endSection() ?>
