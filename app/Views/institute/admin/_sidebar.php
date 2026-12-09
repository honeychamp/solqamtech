<?php
    $here = (string) current_url();
    $path = trim((string) uri_string(), '/');
    $on = static function (string $needle) use ($here, $path): string {
        return str_contains($here, $needle) || str_ends_with($path, ltrim($needle, '/')) ? ' is-on' : '';
    };
    $overview = $path === 'admin' || $path === 'institute/admin';
    $link = static function (string $href, string $label, string $icon, string $class = '') {
        echo '<a class="' . $class . '" href="' . $href . '"><span class="admin-ico">' . st_icon($icon) . '</span>' . esc($label) . '</a>';
    };
?>
<aside class="admin-sidebar">
    <a class="admin-brand" href="<?= admin_url() ?>">
        <img src="<?= logo_url() ?>" alt="SolqamTech">
    </a>
    <nav class="admin-side-nav" aria-label="<?= esc(t('institute.adminLoginH')) ?>">
        <p class="admin-nav-label"><?= esc(t('institute.adminNavSchool')) ?></p>
        <?php $link(admin_url(), t('institute.overview'), 'layers', $overview ? 'is-on' : ''); ?>
        <?php $link(admin_url('users'), t('institute.manageUsers'), 'users', $on('/admin/users')); ?>
        <?php $link(admin_url('courses'), t('institute.manageCourses'), 'book', $on('/admin/courses')); ?>
        <?php $link(admin_url('enrollments'), t('institute.enrollments'), 'check', $on('/admin/enrollments')); ?>
        <p class="admin-nav-label"><?= esc(t('institute.adminNavLive')) ?></p>
        <?php $link(admin_url('classes'), t('institute.manageClasses'), 'calendar', $on('/admin/classes')); ?>
        <?php $link(admin_url('assignments'), t('institute.homework'), 'file', $on('/admin/assignments')); ?>
        <?php $link(admin_url('questions'), t('institute.qa'), 'chat', $on('/admin/questions')); ?>
        <?php $link(admin_url('attendance'), t('institute.attendance'), 'clock', $on('/admin/attendance')); ?>
        <?php $link(admin_url('recordings'), t('institute.manageRecordings'), 'camera', $on('/admin/recordings')); ?>
        <p class="admin-nav-label"><?= esc(t('institute.adminNavSite')) ?></p>
        <?php $link(admin_url('leads'), t('institute.leads'), 'mail', $on('/admin/leads')); ?>
        <?php $link(admin_url('studio'), t('institute.studioDesk'), 'map', $on('/admin/studio')); ?>
    </nav>
    <p class="admin-side-meta"><?= esc($site->email) ?><br><?= esc($site->phone) ?></p>
</aside>
