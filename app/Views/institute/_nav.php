<?php $me = $me ?? null; ?>
<?php $publicPreview = ! $me || ($me['role'] ?? '') === 'admin'; ?>
<?php $admissionOpen = $admissionOpen ?? inst_admission_open(); ?>
<?php $approved = is_array($me) && ($me['status'] ?? '') === 'active'; ?>
<nav class="inst-subnav" aria-label="<?= esc(t('institute.navLabel')) ?>">
    <div class="inst-subnav-links">
        <a href="<?= base_url('institute') ?>"<?= url_is('institute') || url_is('institute/courses*') ? ' aria-current="page"' : '' ?>><?= esc(t('institute.catalog')) ?></a>
        <?php if (! $publicPreview): ?>
            <a href="<?= base_url('institute/dashboard') ?>"<?= url_is('institute/dashboard') ? ' aria-current="page"' : '' ?>><?= esc(t('institute.dashboard')) ?></a>
            <a href="<?= base_url('institute/profile') ?>"><?= esc(t('institute.profile')) ?></a>
            <?php if ($approved): ?>
                <a href="<?= base_url('institute/timetable') ?>"><?= esc(t('institute.timetable')) ?></a>
                <a href="<?= base_url('institute/work') ?>"><?= esc(t('institute.homework')) ?></a>
                <a href="<?= base_url('institute/library') ?>"><?= esc(t('institute.library')) ?></a>
                <a href="<?= base_url('institute/recordings') ?>"><?= esc(t('institute.recordings')) ?></a>
            <?php endif; ?>
            <?php if ($me['role'] === 'instructor' && $approved): ?>
                <a href="<?= base_url('institute/instructor/courses') ?>"><?= esc(t('institute.myCourses')) ?></a>
                <a href="<?= base_url('institute/instructor/work') ?>"><?= esc(t('institute.submissions')) ?></a>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    <div class="inst-subnav-end">
        <?php if ($approved && ($me['role'] ?? '') !== 'admin'): ?>
            <form class="inst-seek" action="<?= base_url('institute/search') ?>" method="get" role="search">
                <input type="search" name="q" minlength="2" maxlength="80" placeholder="<?= esc(t('institute.searchDesk')) ?>" value="<?= esc($q ?? '') ?>">
            </form>
            <details class="inst-bell">
                <summary>
                    <?= st_icon('megaphone') ?>
                    <?php if ((int) ($inboxUnread ?? 0) > 0): ?>
                        <em><?= (int) $inboxUnread ?></em>
                    <?php endif; ?>
                    <span class="sr-only"><?= esc(t('institute.inbox')) ?></span>
                </summary>
                <div class="inst-bell-menu">
                    <p><a href="<?= base_url('institute/inbox') ?>"><?= esc(t('institute.inbox')) ?></a></p>
                    <?php if (empty($inboxPeek)): ?>
                        <p class="inst-hint"><?= esc(t('institute.inboxEmpty')) ?></p>
                    <?php else: ?>
                        <ul>
                            <?php foreach ($inboxPeek as $note): ?>
                                <li>
                                    <a href="<?= base_url('institute/inbox/' . (int) $note['id']) ?>">
                                        <strong><?= esc($note['title']) ?></strong>
                                        <span><?= esc($note['body'] ?? '') ?></span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </details>
        <?php endif; ?>
        <span class="inst-admit-chip <?= $admissionOpen ? 'is-open' : 'is-shut' ?>"><?= esc($admissionOpen ? t('institute.admitChipOpen') : t('institute.admitChipShut')) ?></span>
        <?php if (! $publicPreview): ?>
            <?php if (! $approved): ?>
                <span class="inst-admit-chip is-shut"><?= esc(t('institute.statusPending')) ?></span>
            <?php endif; ?>
            <span class="inst-userchip">
                <span class="inst-avatar" aria-hidden="true"><?= esc(mb_strtoupper(mb_substr((string) ($me['name'] ?? '?'), 0, 1))) ?></span>
                <span><?= esc($me['name']) ?> · <?= esc(t('institute.role.' . $me['role'])) ?></span>
            </span>
            <a class="inst-logout" href="<?= base_url('institute/logout') ?>"><?= esc(t('institute.logout')) ?></a>
        <?php else: ?>
            <a href="<?= base_url('institute/login') ?>"><?= esc(t('institute.login')) ?></a>
            <?php if ($admissionOpen): ?>
                <a class="inst-nav-cta" href="<?= base_url('institute/register?role=student') ?>"><?= esc(t('institute.register')) ?></a>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</nav>
