<?= $this->extend('institute/layout') ?>
<?= $this->section('content') ?>
<?php
    $open = $admissionOpen ?? inst_admission_open();
    $courses = $courses ?? [];
    $teachableCourses = $teachableCourses ?? [];
    $oldCourses = old('course_ids');
    $oldCourses = is_array($oldCourses) ? array_map('strval', $oldCourses) : [];
    if ($oldCourses === [] && ! empty($prefCourses)) {
        $oldCourses = array_map('strval', $prefCourses);
    }
    $roleValue = old('role', $prefRole ?? 'student');
    if ($roleValue !== 'instructor') {
        $roleValue = 'student';
    }
?>
<div class="inst-auth-wrap">
    <aside class="inst-auth-aside">
        <p class="kicker"><?= esc(t('institute.kicker')) ?></p>
        <h1><?= esc(t('institute.authAsideH')) ?></h1>
        <p><?= esc(t('institute.registerLede')) ?></p>
        <ul class="inst-hero-dots">
            <li><?= esc(t('institute.how1H')) ?></li>
            <li><?= esc(t('institute.how2H')) ?></li>
            <li><?= esc(t('institute.how3H')) ?></li>
        </ul>
    </aside>
    <section class="inst-card inst-auth">
        <p class="kicker"><?= esc(t('institute.kicker')) ?></p>
        <h1><?= esc(t('institute.register')) ?></h1>
        <?php if (! $open): ?>
            <p class="inst-lede"><?= esc(t('institute.admissionClosed')) ?></p>
            <p class="inst-auth-switch"><a href="<?= base_url('institute/login') ?>"><?= esc(t('institute.haveAccount')) ?></a></p>
        <?php else: ?>
        <p class="inst-lede"><?= esc(t('institute.registerTabLede')) ?></p>

        <div class="inst-auth-tabs" role="tablist" aria-label="<?= esc(t('institute.register')) ?>">
            <button type="button" class="inst-auth-tab<?= $roleValue === 'student' ? ' is-active' : '' ?>" role="tab" aria-selected="<?= $roleValue === 'student' ? 'true' : 'false' ?>" data-role="student" id="tab-student"><?= esc(t('institute.role.student')) ?></button>
            <button type="button" class="inst-auth-tab<?= $roleValue === 'instructor' ? ' is-active' : '' ?>" role="tab" aria-selected="<?= $roleValue === 'instructor' ? 'true' : 'false' ?>" data-role="instructor" id="tab-instructor"><?= esc(t('institute.role.instructor')) ?></button>
        </div>

        <form method="post" action="<?= base_url('institute/register') ?>" class="inst-form" id="inst-register">
            <?= csrf_field() ?>
            <input type="hidden" name="role" id="inst-role" value="<?= esc($roleValue) ?>">

            <label><?= esc(t('form.name')) ?>
                <input type="text" name="name" required minlength="2" value="<?= esc(old('name')) ?>">
            </label>
            <label><?= esc(t('form.email')) ?>
                <input type="email" name="email" required value="<?= esc(old('email')) ?>">
            </label>
            <label><?= esc(t('form.phone')) ?>
                <input type="text" name="phone" value="<?= esc(old('phone')) ?>">
            </label>
            <?= view('institute/_password', ['autocomplete' => 'new-password']) ?>

            <div id="inst-student-panel" class="inst-auth-panel" <?= $roleValue === 'instructor' ? 'hidden' : '' ?>>
                <p class="inst-hint"><?= esc(t('institute.pickCoursesLearnHint')) ?></p>
                <fieldset class="inst-course-picks">
                    <legend><?= esc(t('institute.pickCoursesLearn')) ?></legend>
                    <?php if ($courses === []): ?>
                        <p class="inst-empty"><?= esc(t('institute.noCoursesYet')) ?></p>
                    <?php else: ?>
                        <div class="inst-check-grid">
                            <?php foreach ($courses as $course): ?>
                                <?php $cid = (string) (int) $course['id']; ?>
                                <label class="inst-check">
                                    <input type="checkbox" name="course_ids[]" value="<?= (int) $course['id'] ?>" data-for="student" <?= in_array($cid, $oldCourses, true) && $roleValue === 'student' ? 'checked' : '' ?>>
                                    <span>
                                        <strong><?= esc($course['title']) ?></strong>
                                        <?php if (! empty($course['instructor_name'])): ?>
                                            <em><?= esc(t('institute.taughtBy', ['name' => $course['instructor_name']])) ?></em>
                                        <?php endif; ?>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </fieldset>
                <label><?= esc(t('institute.interest')) ?>
                    <input type="text" name="interest" value="<?= esc(old('interest')) ?>" placeholder="<?= esc(t('institute.interestHint')) ?>">
                </label>
            </div>

            <div id="inst-instructor-panel" class="inst-auth-panel" <?= $roleValue === 'instructor' ? '' : 'hidden' ?>>
                <p class="inst-hint"><?= esc(t('institute.instructorHint')) ?></p>
                <label><?= esc(t('institute.headline')) ?>
                    <input type="text" name="headline" value="<?= esc(old('headline')) ?>">
                </label>
                <label><?= esc(t('institute.bio')) ?>
                    <textarea name="bio" rows="4"><?= esc(old('bio')) ?></textarea>
                </label>
                <label><?= esc(t('institute.qualification')) ?>
                    <textarea name="qualification" rows="3" placeholder="<?= esc(t('institute.qualificationHint')) ?>"><?= esc(old('qualification')) ?></textarea>
                </label>
                <label><?= esc(t('institute.experience')) ?>
                    <textarea name="experience" rows="3" placeholder="<?= esc(t('institute.experienceHint')) ?>"><?= esc(old('experience')) ?></textarea>
                </label>
                <label><?= esc(t('institute.desksTeach')) ?>
                    <input type="text" name="desks" value="<?= esc(old('desks')) ?>" placeholder="<?= esc(t('institute.desksHint')) ?>">
                </label>
                <label><?= esc(t('institute.portfolioUrl')) ?>
                    <input type="url" name="portfolio_url" value="<?= esc(old('portfolio_url')) ?>">
                </label>
                <fieldset class="inst-course-picks">
                    <legend><?= esc(t('institute.pickCoursesTeach')) ?></legend>
                    <p class="inst-hint"><?= esc(t('institute.pickCoursesTeachHint')) ?></p>
                    <?php if ($teachableCourses === []): ?>
                        <p class="inst-empty"><?= esc(t('institute.noTeachableCourses')) ?></p>
                    <?php else: ?>
                        <div class="inst-check-grid">
                            <?php foreach ($teachableCourses as $course): ?>
                                <?php $cid = (string) (int) $course['id']; ?>
                                <label class="inst-check">
                                    <input type="checkbox" name="course_ids[]" value="<?= (int) $course['id'] ?>" data-for="instructor" <?= in_array($cid, $oldCourses, true) && $roleValue === 'instructor' ? 'checked' : '' ?>>
                                    <span><strong><?= esc($course['title']) ?></strong></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <p class="inst-hint">
                        <?= esc(t('institute.needNewCourseHint')) ?>
                        <a class="btn btn-ghost" href="<?= esc($site->whatsappUrl(t('whatsapp.teachCourse'))) ?>" target="_blank" rel="noopener"><?= esc(t('institute.messageAdminWhatsApp')) ?></a>
                    </p>
                </fieldset>
            </div>

            <button class="btn btn-primary" type="submit" id="inst-register-submit"><?= esc(t('institute.createAccount')) ?></button>
        </form>
        <p class="inst-auth-switch"><a href="<?= base_url('institute/login') ?>"><?= esc(t('institute.haveAccount')) ?></a></p>
        <?php endif; ?>
    </section>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  const roleInput = document.getElementById('inst-role');
  const studentPanel = document.getElementById('inst-student-panel');
  const instructorPanel = document.getElementById('inst-instructor-panel');
  const tabs = document.querySelectorAll('.inst-auth-tab');
  if (!roleInput || !studentPanel || !instructorPanel) return;

  function setRole(role) {
    const instructor = role === 'instructor';
    roleInput.value = instructor ? 'instructor' : 'student';
    studentPanel.hidden = instructor;
    instructorPanel.hidden = !instructor;
    tabs.forEach(function (tab) {
      const on = tab.getAttribute('data-role') === roleInput.value;
      tab.classList.toggle('is-active', on);
      tab.setAttribute('aria-selected', on ? 'true' : 'false');
    });
    studentPanel.querySelectorAll('input[type="checkbox"][data-for="student"]').forEach(function (el) {
      el.disabled = instructor;
      if (instructor) el.checked = false;
    });
    instructorPanel.querySelectorAll('input[type="checkbox"][data-for="instructor"]').forEach(function (el) {
      el.disabled = !instructor;
      if (!instructor) el.checked = false;
    });
    instructorPanel.querySelectorAll('input, textarea').forEach(function (el) {
      if (el.name === 'portfolio_url' || el.name === 'course_ids[]' || el.type === 'checkbox') return;
      el.required = instructor;
    });
    if (window.history && window.history.replaceState) {
      var url = new URL(window.location.href);
      url.searchParams.set('role', roleInput.value);
      window.history.replaceState({}, '', url.toString());
    }
  }

  tabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
      setRole(tab.getAttribute('data-role') || 'student');
    });
  });
  setRole(roleInput.value);
})();
</script>
<?= $this->endSection() ?>
