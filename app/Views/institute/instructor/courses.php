<?= $this->extend('institute/layout') ?>
<?= $this->section('content') ?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc(t('institute.role.instructor')) ?></p>
        <h1><?= esc(t('institute.myCourses')) ?></h1>
        <p class="inst-lede"><?= esc(t('institute.requestTeachMoreHint')) ?></p>
    </div>
    <a class="btn btn-ghost" href="<?= esc($site->whatsappUrl(t('whatsapp.teachCourse'))) ?>" target="_blank" rel="noopener"><?= esc(t('institute.messageAdminWhatsApp')) ?></a>
</header>

<section class="inst-panel">
    <h2><?= esc(t('institute.teachPicksAssigned')) ?></h2>
    <?php if ($courses === []): ?>
        <p class="inst-empty"><?= esc(t('institute.emptyCourses')) ?></p>
    <?php else: ?>
    <div class="inst-table-wrap">
    <table class="inst-table">
        <thead>
            <tr>
                <th><?= esc(t('institute.courseTitle')) ?></th>
                <th><?= esc(t('institute.status')) ?></th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($courses as $course): ?>
            <tr>
                <td><a href="<?= base_url('institute/courses/' . $course['slug']) ?>"><?= esc($course['title']) ?></a></td>
                <td><?= esc($course['status']) ?></td>
                <td>
                    <a class="btn btn-ghost" href="<?= base_url('institute/instructor/courses/' . $course['id'] . '/students') ?>"><?= esc(t('institute.seeStudents')) ?></a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</section>

<?php if (! empty($pending)): ?>
<section class="inst-panel">
    <h2><?= esc(t('institute.teachPicksPending')) ?></h2>
    <ul class="inst-course-mini">
        <?php foreach ($pending as $pick): ?>
            <li>
                <span><?= esc($pick['title'] ?? '') ?></span>
                <span class="inst-hint"><?= esc(t('institute.statusPending')) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<section class="inst-panel">
    <h2><?= esc(t('institute.requestTeachMore')) ?></h2>
    <p class="inst-hint"><?= esc(t('institute.requestTeachMoreHint')) ?></p>
    <?php if (empty($open)): ?>
        <p class="inst-empty"><?= esc(t('institute.noTeachableCourses')) ?></p>
        <p><a class="btn btn-primary" href="<?= esc($site->whatsappUrl(t('whatsapp.teachCourse'))) ?>" target="_blank" rel="noopener"><?= esc(t('institute.messageAdminWhatsApp')) ?></a></p>
    <?php else: ?>
        <form method="post" action="<?= base_url('institute/instructor/teach-request') ?>" class="inst-form inst-search">
            <?= csrf_field() ?>
            <label><?= esc(t('institute.course')) ?>
                <select name="course_id" required>
                    <option value=""><?= esc(t('institute.pickCourse')) ?></option>
                    <?php foreach ($open as $course): ?>
                        <option value="<?= (int) $course['id'] ?>"><?= esc($course['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button class="btn btn-primary" type="submit"><?= esc(t('institute.requestTeachMore')) ?></button>
        </form>
    <?php endif; ?>
</section>
<?= $this->endSection() ?>
