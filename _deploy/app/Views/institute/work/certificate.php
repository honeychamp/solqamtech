<?= $this->extend('institute/layout') ?>
<?= $this->section('content') ?>
<article class="inst-cert">
    <p class="kicker"><?= esc(t('institute.kicker')) ?></p>
    <h1><?= esc(t('institute.certH')) ?></h1>
    <p class="inst-cert-name"><?= esc($row['student_name']) ?></p>
    <p class="inst-lede"><?= esc(t('institute.certBody', ['course' => $row['course_title']])) ?></p>
    <p class="inst-meta"><?= esc(t('institute.certIssuedOn')) ?> · <?= esc(inst_when($row['certificate_issued_at'])) ?></p>
    <p class="inst-hint"><?= esc(t('institute.certFoot')) ?></p>
    <p class="inst-meta"><?= esc($site->address) ?> · <?= esc($site->phone) ?></p>
    <p class="inst-cert-actions">
        <button class="btn btn-primary" type="button" onclick="window.print()"><?= esc(t('institute.certPrint')) ?></button>
        <a class="btn btn-ghost" href="<?= base_url('institute/dashboard') ?>"><?= esc(t('institute.dashboard')) ?></a>
    </p>
</article>
<?= $this->endSection() ?>
