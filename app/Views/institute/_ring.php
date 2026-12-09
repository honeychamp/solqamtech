<?php
    $pct = max(0, min(100, (int) ($pct ?? 0)));
    $r   = 15.5;
    $c   = 2 * M_PI * $r;
    $off = $c * (1 - $pct / 100);
?>
<span class="inst-ring" style="--pct: <?= $pct ?>">
    <svg viewBox="0 0 36 36" aria-hidden="true">
        <circle cx="18" cy="18" r="<?= $r ?>" fill="none" stroke="rgba(255,255,255,.12)" stroke-width="3"></circle>
        <circle cx="18" cy="18" r="<?= $r ?>" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" transform="rotate(-90 18 18)" stroke-dasharray="<?= round($c, 2) ?>" stroke-dashoffset="<?= round($off, 2) ?>"></circle>
    </svg>
    <strong><?= $pct ?>%</strong>
</span>
