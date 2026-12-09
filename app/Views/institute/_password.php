<?php $autocomplete = $autocomplete ?? 'current-password'; ?>
<label><?= esc(t('institute.password')) ?>
    <span class="inst-pass">
        <input type="password" name="password" required minlength="8" autocomplete="<?= esc($autocomplete) ?>">
        <button
            type="button"
            class="inst-pass-toggle"
            data-pass-toggle
            aria-label="<?= esc(t('institute.showPassword')) ?>"
            aria-pressed="false"
            data-show="<?= esc(t('institute.showPassword')) ?>"
            data-hide="<?= esc(t('institute.hidePassword')) ?>"
        >
            <span class="icon-eye-on"><?= st_icon('eye') ?></span>
            <span class="icon-eye-off"><?= st_icon('eyeOff') ?></span>
        </button>
    </span>
</label>
