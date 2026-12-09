<?php $here = current_lang(); ?>
<details class="lang-fab">
    <summary aria-label="<?= esc(t('lang.label')) ?>">
        <?= st_icon('globe') ?>
        <span class="lang-fab-code"><?= esc(lang_badge()) ?></span>
    </summary>
    <div class="lang-fab-menu" role="menu">
        <?php foreach (supported_langs() as $code): ?>
            <a href="<?= esc(lang_url($code)) ?>" role="menuitem" class="<?= $here === $code ? 'is-on' : '' ?>" hreflang="<?= esc($code) ?>" lang="<?= esc($code) ?>"><?= esc(t('lang.' . $code)) ?></a>
        <?php endforeach; ?>
    </div>
</details>
