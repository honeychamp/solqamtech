<?= $this->extend('institute/layout') ?>
<?= $this->section('content') ?>
<header class="inst-page-head">
    <div>
        <p class="kicker"><?= esc(t('institute.recordings')) ?></p>
        <h1><?= esc(t('institute.myRecordings')) ?></h1>
        <p class="inst-lede"><?= esc(t('institute.recordingsHint')) ?></p>
    </div>
</header>
<?php if ($recordings === []): ?>
    <p class="inst-empty"><?= esc(t('institute.noRecordings')) ?></p>
<?php else: ?>
    <ul class="inst-clip-list">
        <?php foreach ($recordings as $row): ?>
            <li>
                <div>
                    <strong><?= esc($row['title'] ?: $row['original_name']) ?></strong>
                    <span><?= esc($row['course_title'] ?? '') ?> · <?= esc(inst_when($row['created_at'])) ?>
                        <?php if (($row['visibility'] ?? '') === 'private'): ?>
                            · <?= esc(t('institute.myPersonalClip')) ?>
                        <?php elseif (($row['source'] ?? '') === 'auto'): ?>
                            · <?= esc(t('institute.sharedLectureClip')) ?>
                        <?php endif; ?>
                    </span>
                    <p class="inst-hero-actions" style="display:flex;flex-wrap:wrap;gap:8px;margin-top:8px">
                        <a class="btn btn-ghost" href="<?= base_url('institute/recordings/report/' . $row['class_id']) ?>"><?= esc(t('institute.downloadLectureSheet')) ?></a>
                        <a class="btn btn-ghost" href="<?= base_url('institute/recordings/' . $row['id'] . '/download') ?>"><?= esc(t('institute.downloadVideoFile')) ?></a>
                    </p>
                </div>
                <video class="inst-player inst-player-list" controls preload="metadata" playsinline
                    src="<?= base_url('institute/recordings/' . $row['id'] . '/play') ?>#t=<?= (int) ($row['trim_start'] ?? 0) ?><?= ($row['trim_end'] ?? null) !== null ? ',' . (int) $row['trim_end'] : '' ?>">
                </video>
                <p class="inst-hint"><?= esc(t('institute.recordingPlayHint')) ?></p>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
<?= $this->endSection() ?>
