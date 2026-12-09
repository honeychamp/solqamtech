<?php if (session('success')): ?>
    <div class="alert alert-ok inst-alert"><?= esc(session('success')) ?></div>
<?php endif; ?>
<?php if (session('errors')): ?>
    <div class="alert alert-err inst-alert"><?= esc(implode(' ', array_map('strval', (array) session('errors')))) ?></div>
<?php endif; ?>
