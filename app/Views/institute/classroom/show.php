<?= $this->extend('institute/classroom_layout') ?>
<?= $this->section('content') ?>
<?php
    $phase   = $phase ?? 'live';
    $awaitAdmit = ! empty($awaitAdmit);
    $admitStatus = $admitStatus ?? 'admitted';
    $autoRecord = ! empty($autoRecord);
    $opensAt = (int) ($opensAt ?? 0);
    $showLive = $phase === 'live' && ! $awaitAdmit;
    $endsTs  = ! empty($class['ends_at']) ? (strtotime((string) $class['ends_at']) ?: 0) : 0;
    $statusKey = $class['status'] === 'live' ? 'Live' : ($class['status'] === 'ended' ? 'Ended' : ($class['status'] === 'cancelled' ? 'Cancelled' : 'Scheduled'));
    $inRoom = 0;
    foreach ($roster ?? [] as $row) {
        if (! empty($row['present'])) {
            $inRoom++;
        }
    }
    $ctrl = static function (string $id, string $icon, string $label, string $extra = '') {
        echo '<button type="button" class="lc-ctrl" id="' . esc($id, 'attr') . '" title="' . esc($label, 'attr') . '" aria-label="' . esc($label, 'attr') . '" ' . $extra . '>'
            . st_icon($icon)
            . '<span>' . esc($label) . '</span></button>';
    };
    $here = current_url();
?>
<div class="lc" id="lc" data-phase="<?= esc($phase) ?>">
    <header class="lc-top">
        <a class="lc-brand" href="<?= base_url('institute/dashboard') ?>">
            <img src="<?= logo_url() ?>" alt="SolqamTech">
        </a>
        <div class="lc-head">
            <p class="lc-kicker"><?= esc($class['course_title']) ?></p>
            <h1><?= esc($class['title']) ?></h1>
        </div>
        <div class="lc-meta">
            <?php if (($class['status'] ?? '') === 'live'): ?>
                <span class="lc-pill lc-pill-live is-pulse"><?= esc(t('institute.liveNowBanner')) ?></span>
            <?php endif; ?>
            <span class="lc-pill lc-pill-<?= esc($class['status']) ?>"><?= esc(t('institute.status' . $statusKey)) ?></span>
            <span class="lc-pill" id="lc-count"><?= esc(t('institute.peopleN', ['n' => (string) $inRoom])) ?></span>
            <?php if ($phase === 'live' && $endsTs > 0): ?>
                <span class="lc-pill lc-timer"><?= esc(t('institute.remaining')) ?> <strong data-ends="<?= $endsTs * 1000 ?>">--:--</strong></span>
            <?php endif; ?>
            <?php if ($phase === 'lobby'): ?>
                <span class="lc-pill lc-timer"><?= esc(t('institute.lobbyClock')) ?> <strong class="inst-lobby-clock" data-opens="<?= $opensAt * 1000 ?>">--:--</strong></span>
            <?php endif; ?>
        </div>
        <nav class="lc-lang">
            <?php foreach (['en' => 'EN', 'ar' => 'AR', 'ur' => 'UR'] as $code => $label): ?>
                <a href="<?= base_url('lang/' . $code) ?>?next=<?= urlencode($here) ?>"<?= current_lang() === $code ? ' aria-current="true"' : '' ?>><?= esc($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <form method="post" action="<?= base_url('institute/classroom/' . $class['id'] . '/leave') ?>">
            <?= csrf_field() ?>
            <button class="btn btn-ghost lc-leave" type="submit"><?= esc(t('institute.leaveClass')) ?></button>
        </form>
    </header>

    <div class="lc-main">
        <section class="lc-stage" id="lc-stage">
            <div class="lc-react-layer" id="lc-react-layer" aria-hidden="true"></div>
            <div class="lc-pin" id="lc-pin" <?= empty($pinned) ? 'hidden' : '' ?>>
                <?php if (! empty($pinned)): ?>
                    <strong><?= esc(t('institute.pinned')) ?></strong>
                    <span><?= esc($pinned['name'] ?? '') ?>: <?= esc($pinned['body'] ?? '') ?></span>
                <?php endif; ?>
            </div>
            <div class="lc-poll-banner" id="lc-poll-banner" hidden></div>

            <?php if ($awaitAdmit): ?>
                <div class="lc-wait">
                    <p class="kicker"><?= esc(t('institute.waitingRoom')) ?></p>
                    <h2><?= esc($admitStatus === 'denied' ? t('institute.joinDeniedH') : t('institute.joinPendingH')) ?></h2>
                    <p><?= esc($admitStatus === 'denied' ? t('institute.joinDeniedP') : t('institute.joinPendingP')) ?></p>
                    <p class="lc-wait-note"><?= esc(t('institute.taughtBy', ['name' => $class['instructor_name'] ?? ''])) ?></p>
                </div>
            <?php elseif ($phase === 'lobby'): ?>
                <?php $lobbyOpen = $opensAt > 0 && time() >= $opensAt; ?>
                <div class="lc-wait" id="lc-lobby">
                    <p class="kicker"><?= esc(t('institute.waitingRoom')) ?></p>
                    <h2><?= esc($lobbyOpen ? t('institute.lobbyReadyH') : t('institute.lobbyH')) ?></h2>
                    <p><?= esc($lobbyOpen ? t('institute.lobbyReadyP') : t('institute.lobbyP')) ?></p>
                    <p class="lc-wait-note"><?= esc(t('institute.joinWhenLive')) ?></p>
                    <p class="lc-wait-note"><?= esc(t('institute.taughtBy', ['name' => $class['instructor_name'] ?? ''])) ?></p>
                    <div class="lc-devices">
                        <video id="lc-cam-preview" class="lc-cam-preview" muted playsinline autoplay></video>
                        <div class="lc-device-actions">
                            <button type="button" class="btn btn-ghost" id="lc-test-cam"><?= esc(t('institute.deviceCam')) ?></button>
                            <span id="lc-cam-state" class="lc-device-state"><?= esc(t('institute.deviceFail')) ?></span>
                            <button type="button" class="btn btn-ghost" id="lc-test-mic"><?= esc(t('institute.deviceMic')) ?></button>
                            <span id="lc-mic-state" class="lc-device-state"><?= esc(t('institute.deviceFail')) ?></span>
                        </div>
                    </div>
                    <ul class="inst-check">
                        <li><?= esc(t('institute.check1')) ?></li>
                        <li><?= esc(t('institute.check2')) ?></li>
                        <li><?= esc(t('institute.check3')) ?></li>
                        <li><?= esc(t('institute.check4')) ?></li>
                    </ul>
                    <?php if ($isModerator && $class['status'] === 'scheduled' && empty($admissionOpen)): ?>
                        <form method="post" action="<?= base_url('institute/classroom/' . $class['id'] . '/start') ?>" id="inst-start-form">
                            <?= csrf_field() ?>
                            <button class="btn btn-primary" type="submit" id="inst-start-btn"><?= esc(t('institute.startClass')) ?></button>
                            <p class="inst-hint" id="lc-start-archive-hint"><?= esc(t('institute.archiveOnStartHint')) ?></p>
                        </form>
                    <?php elseif ($isModerator && $class['status'] === 'scheduled'): ?>
                        <p class="inst-hint"><?= esc(t('institute.admissionBlocksLive')) ?></p>
                    <?php endif; ?>
                </div>
                <?php if ($isModerator): ?>
                    <div id="lc-jitsi-reconnect" class="lc-reconnect" hidden>
                        <p id="lc-jitsi-reconnect-msg"><?= esc(t('institute.jitsiReconnectHint')) ?></p>
                        <button type="button" class="btn btn-primary" id="lc-jitsi-reconnect-btn"><?= esc(t('institute.jitsiReconnect')) ?></button>
                    </div>
                    <div id="jitsi-container" class="inst-jitsi lc-jitsi" hidden
                        data-domain="<?= esc($jitsiDomain) ?>"
                        data-room="<?= esc($class['room_code']) ?>"
                        data-name="<?= esc($me['name']) ?>"
                        data-moderator="1"></div>
                    <div id="lc-archive-gate" class="lc-archive-gate" hidden>
                        <div class="lc-archive-gate-card">
                            <h2><?= esc(t('institute.archiveGateH')) ?></h2>
                            <p><?= esc(t('institute.archiveGateP')) ?></p>
                            <button type="button" class="btn btn-primary" id="lc-archive-start"><?= esc(t('institute.archiveGateBtn')) ?></button>
                            <p class="inst-hint" id="lc-archive-gate-status"></p>
                        </div>
                    </div>
                <?php endif; ?>
            <?php elseif ($phase === 'recap'): ?>
                <div class="lc-wait lc-recap">
                    <p class="kicker"><?= esc(t('institute.recapKicker')) ?></p>
                    <h2><?= esc(t('institute.recapH')) ?></h2>
                    <p><?= esc(t('institute.recapP')) ?></p>
                    <?php if (! empty($class['recap_notes'])): ?>
                        <div class="inst-prose"><?= nl2br(esc($class['recap_notes'])) ?></div>
                    <?php endif; ?>
                    <?php if (! empty($recordings)): ?>
                        <h3><?= esc(t('institute.recordings')) ?></h3>
                        <ul class="inst-list">
                            <?php foreach ($recordings as $clip): ?>
                                <li><a href="<?= base_url('institute/recordings/' . $clip['id'] . '/play') ?>"><?= esc($clip['title'] ?: $clip['original_name']) ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                    <p class="inst-hero-actions" style="margin-top:16px">
                        <a class="btn btn-primary" href="<?= base_url('institute/recordings/report/' . $class['id']) ?>"><?= esc(t('institute.downloadLectureSheet')) ?></a>
                    </p>
                </div>
            <?php elseif ($showLive): ?>
                <div id="lc-jitsi-reconnect" class="lc-reconnect" hidden>
                    <p id="lc-jitsi-reconnect-msg"><?= esc(t('institute.jitsiReconnectHint')) ?></p>
                    <button type="button" class="btn btn-primary" id="lc-jitsi-reconnect-btn"><?= esc(t('institute.jitsiReconnect')) ?></button>
                </div>
                <div id="jitsi-container" class="inst-jitsi lc-jitsi"
                    data-domain="<?= esc($jitsiDomain) ?>"
                    data-room="<?= esc($class['room_code']) ?>"
                    data-name="<?= esc($me['name']) ?>"
                    data-moderator="<?= $isModerator ? '1' : '0' ?>"></div>
                <?php if ($isModerator): ?>
                    <div id="lc-archive-gate" class="lc-archive-gate">
                        <div class="lc-archive-gate-card">
                            <h2><?= esc(t('institute.archiveGateH')) ?></h2>
                            <p><?= esc(t('institute.archiveGateP')) ?></p>
                            <button type="button" class="btn btn-primary" id="lc-archive-start"><?= esc(t('institute.archiveGateBtn')) ?></button>
                            <p class="inst-hint" id="lc-archive-gate-status"></p>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </section>

        <aside class="lc-dock" id="lc-dock">
            <div class="lc-tabbar" role="tablist">
                <button type="button" class="is-on" data-tab="chat"><?= esc(t('institute.tabChat')) ?></button>
                <button type="button" data-tab="people"><?= esc(t('institute.tabPeople')) ?></button>
                <button type="button" data-tab="ask"><?= esc(t('institute.tabAsk')) ?></button>
                <button type="button" data-tab="poll"><?= esc(t('institute.tabPoll')) ?></button>
                <button type="button" data-tab="notes"><?= esc(t('institute.tabNotes')) ?></button>
                <button type="button" data-tab="pack"><?= esc(t('institute.tabPack')) ?></button>
            </div>

            <div class="lc-pane is-on" data-pane="chat">
                <div id="inst-chat-log" class="lc-chat-log"></div>
                <?php if ($phase !== 'recap'): ?>
                <form id="inst-chat-form" class="lc-chat-form">
                    <?= csrf_field() ?>
                    <select id="lc-chat-kind" aria-label="<?= esc(t('institute.chatEveryone')) ?>">
                        <option value="public"><?= esc(t('institute.chatEveryone')) ?></option>
                        <option value="host"><?= esc($isModerator ? t('institute.chatHost') : t('institute.chatToHost')) ?></option>
                    </select>
                    <div class="lc-chat-row">
                        <input type="text" id="inst-chat-input" maxlength="1000" placeholder="<?= esc(t('institute.chatPlaceholder')) ?>" required>
                        <button class="btn btn-primary" type="submit"><?= esc(t('institute.send')) ?></button>
                    </div>
                </form>
                <?php endif; ?>
            </div>

            <div class="lc-pane" data-pane="people" hidden>
                <?php if ($isModerator): ?>
                    <h3><?= esc(t('institute.joinQueue')) ?></h3>
                    <ul class="inst-list" id="inst-join-queue"></ul>
                <?php endif; ?>
                <h3><?= esc(t('institute.presentNow')) ?></h3>
                <ul class="inst-list" id="inst-roster"></ul>
                <h3><?= esc(t('institute.attendanceLog')) ?></h3>
                <ul class="inst-list" id="inst-log"></ul>
                <h3><?= esc(t('institute.handsUp')) ?></h3>
                <ul class="inst-list" id="inst-hands"></ul>
                <h3><?= esc(t('institute.expected')) ?></h3>
                <ul class="inst-list">
                    <?php foreach ($expected ?? [] as $row): ?>
                        <li><?= esc($row['name']) ?></li>
                    <?php endforeach; ?>
                </ul>
                <?php if ($isModerator): ?>
                    <div class="lc-pace-board" id="lc-pace-board">
                        <h3><?= esc(t('institute.pace')) ?></h3>
                        <p class="inst-hint"><?= esc(t('institute.paceHint')) ?></p>
                        <ul class="lc-pace-meter">
                            <li data-kind="clear"><span><?= esc(t('institute.paceClear')) ?></span><strong>0</strong></li>
                            <li data-kind="confused"><span><?= esc(t('institute.paceConfused')) ?></span><strong>0</strong></li>
                            <li data-kind="fast"><span><?= esc(t('institute.paceFast')) ?></span><strong>0</strong></li>
                            <li data-kind="slow"><span><?= esc(t('institute.paceSlow')) ?></span><strong>0</strong></li>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>

            <div class="lc-pane" data-pane="ask" hidden>
                <div id="lc-asks" class="lc-asks"></div>
                <?php if ($phase !== 'recap'): ?>
                <form id="lc-ask-form" class="lc-chat-form">
                    <?= csrf_field() ?>
                    <div class="lc-chat-row">
                        <input type="text" name="body" maxlength="1000" placeholder="<?= esc(t('institute.askPlaceholder')) ?>" required minlength="4">
                        <button class="btn btn-primary" type="submit"><?= esc(t('institute.askSend')) ?></button>
                    </div>
                </form>
                <?php endif; ?>
            </div>

            <div class="lc-pane" data-pane="poll" hidden>
                <div id="inst-poll" data-empty="<?= esc(t('institute.noPoll')) ?>"></div>
                <?php if ($isModerator && $phase === 'live'): ?>
                    <form id="inst-poll-form" class="inst-form lc-poll-form">
                        <?= csrf_field() ?>
                        <label><?= esc(t('institute.pollQuestion')) ?>
                            <input type="text" name="question" required maxlength="240">
                        </label>
                        <label><?= esc(t('institute.pollOptions')) ?>
                            <input type="text" name="options[]" required>
                            <input type="text" name="options[]" required>
                            <input type="text" name="options[]">
                            <input type="text" name="options[]">
                        </label>
                        <button class="btn btn-primary" type="submit"><?= esc(t('institute.startPoll')) ?></button>
                    </form>
                <?php endif; ?>
            </div>

            <div class="lc-pane" data-pane="notes" hidden>
                <p class="inst-hint"><?= esc(t('institute.notesHint')) ?></p>
                <textarea id="lc-notes" class="lc-notes" maxlength="8000"><?= esc($note ?? '') ?></textarea>
                <p id="lc-notes-status" class="inst-meta"></p>
            </div>

            <div class="lc-pane" data-pane="pack" hidden>
                <h3><?= esc(t('institute.agenda')) ?></h3>
                <?php if (! empty($class['agenda'])): ?>
                    <div class="inst-prose"><?= nl2br(esc($class['agenda'])) ?></div>
                <?php else: ?>
                    <p class="inst-hint"><?= esc(t('institute.noAgenda')) ?></p>
                <?php endif; ?>
                <h3><?= esc(t('institute.materials')) ?></h3>
                <?php if (empty($materials)): ?>
                    <p class="inst-hint"><?= esc(t('institute.noMaterials')) ?></p>
                <?php else: ?>
                    <ul class="inst-list">
                        <?php foreach ($materials as $item): ?>
                            <li>
                                <strong><?= esc($item['title']) ?></strong>
                                <?php if ($item['kind'] === 'link'): ?>
                                    <a href="<?= esc($item['body']) ?>" target="_blank" rel="noopener noreferrer"><?= esc(t('institute.open')) ?></a>
                                <?php else: ?>
                                    <span><?= esc($item['body']) ?></span>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <?php if (! empty($announcements)): ?>
                    <h3><?= esc(t('institute.announcements')) ?></h3>
                    <ul class="inst-list">
                        <?php foreach ($announcements as $noteRow): ?>
                            <li><strong><?= esc($noteRow['title']) ?></strong><span><?= esc($noteRow['body']) ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </aside>
    </div>

    <footer class="lc-bar">
        <div class="lc-bar-group lc-live-only">
            <?php $ctrl('lc-mic', 'mic', t('institute.micOff')); ?>
            <?php $ctrl('lc-cam', 'camera', t('institute.camOn')); ?>
            <?php $ctrl('lc-share', 'share', t('institute.shareScreen')); ?>
            <?php $ctrl('lc-tile', 'grid', t('institute.tileView')); ?>
            <?php $ctrl('lc-board', 'board', t('institute.whiteboard')); ?>
        </div>
        <div class="lc-bar-group">
            <?php if ($showLive): ?>
                <button type="button" class="lc-ctrl" id="inst-hand-btn" data-raised="<?= ! empty($myHand) ? '1' : '0' ?>" title="<?= esc(! empty($myHand) ? t('institute.lowerHand') : t('institute.raiseHand')) ?>">
                    <?= st_icon('hand') ?>
                    <span><?= esc(! empty($myHand) ? t('institute.lowerHand') : t('institute.raiseHand')) ?></span>
                </button>
                <div class="lc-pop">
                    <button type="button" class="lc-ctrl" id="lc-react-btn" title="<?= esc(t('institute.reactions')) ?>"><?= st_icon('smile') ?><span><?= esc(t('institute.reactions')) ?></span></button>
                    <div class="lc-pop-menu" id="lc-react-menu" hidden>
                        <button type="button" data-emoji="clap">👏 <?= esc(t('institute.reactClap')) ?></button>
                        <button type="button" data-emoji="thumb">👍 <?= esc(t('institute.reactThumb')) ?></button>
                        <button type="button" data-emoji="heart">❤️ <?= esc(t('institute.reactHeart')) ?></button>
                        <button type="button" data-emoji="laugh">😂 <?= esc(t('institute.reactLaugh')) ?></button>
                        <button type="button" data-emoji="wow">😮 <?= esc(t('institute.reactWow')) ?></button>
                    </div>
                </div>
                <div class="lc-pop">
                    <button type="button" class="lc-ctrl" id="lc-pace-btn" title="<?= esc(t('institute.pace')) ?>"><?= st_icon('flag') ?><span><?= esc(t('institute.pace')) ?></span></button>
                    <div class="lc-pop-menu" id="lc-pace-menu" hidden>
                        <button type="button" data-kind="clear"><?= esc(t('institute.paceClear')) ?></button>
                        <button type="button" data-kind="confused"><?= esc(t('institute.paceConfused')) ?></button>
                        <button type="button" data-kind="fast"><?= esc(t('institute.paceFast')) ?></button>
                        <button type="button" data-kind="slow"><?= esc(t('institute.paceSlow')) ?></button>
                    </div>
                </div>
            <?php endif; ?>
            <?php if ($showLive || ($isModerator && $phase === 'lobby')): ?>
                <button type="button" class="lc-ctrl" id="inst-record-btn" <?= $showLive ? '' : 'hidden' ?> title="<?= esc(t('institute.recordLocal')) ?>"><?= st_icon('camera') ?><span><?= esc($isModerator ? t('institute.startRecord') : t('institute.startRecordStudent')) ?></span></button>
                <button type="button" class="lc-ctrl" id="inst-stop-btn" hidden title="<?= esc(t('institute.stopRecord')) ?>"><?= st_icon('camera') ?><span><?= esc(t('institute.stopRecord')) ?></span></button>
                <span id="inst-record-status" class="lc-rec-status" <?= $showLive ? '' : 'hidden' ?>><?= ! empty($autoRecord) ? esc(t('institute.autoRecordHint')) : esc(t('institute.optionalRecordHint')) ?></span>
            <?php endif; ?>
            <?php if ($isModerator && ($showLive || $phase === 'lobby')): ?>
                <span id="lc-archive-status" class="lc-rec-status" <?= $showLive ? '' : 'hidden' ?>></span>
                <span id="lc-lecture-cap" class="lc-rec-status" <?= $showLive ? '' : 'hidden' ?> title="<?= esc(t('institute.lectureCapHint')) ?>"><?= esc(t('institute.lectureCapIdle')) ?></span>
            <?php endif; ?>
        </div>
        <div class="lc-bar-group">
            <?php $ctrl('lc-dock-btn', 'panel', t('institute.dockHide')); ?>
            <?php if ($isModerator && in_array($class['status'], ['live', 'scheduled'], true) && $phase !== 'recap'): ?>
                <form method="post" action="<?= base_url('institute/classroom/' . $class['id'] . '/end') ?>" id="inst-end-form" <?= $class['status'] === 'live' ? '' : 'hidden' ?>>
                    <?= csrf_field() ?>
                    <button class="btn btn-ghost" type="submit" id="inst-end-btn"><?= esc(t('institute.endClass')) ?></button>
                </form>
            <?php endif; ?>
        </div>
    </footer>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?php if ($showLive || ($isModerator && $phase === 'lobby')): ?>
<script src="https://<?= esc($jitsiDomain, 'attr') ?>/external_api.js"></script>
<?php endif; ?>
<script type="application/json" id="lc-boot"><?= json_encode([
    'messages' => $messages ?? [],
    'roster'   => $roster ?? [],
    'hands'    => $hands ?? [],
    'poll'     => $poll ?? [],
    'asks'     => $asks ?? [],
    'signals'  => $signals ?? ['fast' => 0, 'slow' => 0, 'confused' => 0, 'clear' => 0, 'mine' => null],
    'pinned'   => $pinned ?? null,
    'meId'     => (int) ($me['id'] ?? 0),
    'meName'   => $me['name'] ?? '',
    'meRole'   => $me['role'] ?? 'student',
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script src="<?= asset_url('assets/js/institute-class.js') ?>"
    data-class-id="<?= (int) $class['id'] ?>"
    data-phase="<?= esc($showLive ? 'live' : $phase) ?>"
    data-await-admit="<?= $awaitAdmit ? '1' : '0' ?>"
    data-admit-url="<?= esc(base_url('institute/classroom/' . $class['id'] . '/admit')) ?>"
    data-deny-url="<?= esc(base_url('institute/classroom/' . $class['id'] . '/deny')) ?>"
    data-accept-label="<?= esc(t('institute.acceptJoin')) ?>"
    data-deny-label="<?= esc(t('institute.denyJoin')) ?>"
    data-joined-label="<?= esc(t('institute.joinedAt')) ?>"
    data-left-label="<?= esc(t('institute.leftAt')) ?>"
    data-empty-queue="<?= esc(t('institute.emptyJoinQueue')) ?>"
    data-upload="<?= esc(base_url('institute/recordings/upload')) ?>"
    data-start="<?= esc(base_url('institute/classroom/' . $class['id'] . '/start')) ?>"
    data-live="<?= esc(base_url('institute/classroom/' . $class['id'] . '/live')) ?>"
    data-messages="<?= esc(base_url('institute/classroom/' . $class['id'] . '/messages')) ?>"
    data-message="<?= esc(base_url('institute/classroom/' . $class['id'] . '/message')) ?>"
    data-hand="<?= esc(base_url('institute/classroom/' . $class['id'] . '/hand')) ?>"
    data-attendance="<?= esc(base_url('institute/classroom/' . $class['id'] . '/attendance')) ?>"
    data-poll="<?= esc(base_url('institute/classroom/' . $class['id'] . '/poll')) ?>"
    data-vote="<?= esc(base_url('institute/classroom/' . $class['id'] . '/poll/vote')) ?>"
    data-poll-close="<?= esc(base_url('institute/classroom/' . $class['id'] . '/poll/close')) ?>"
    data-react="<?= esc(base_url('institute/classroom/' . $class['id'] . '/react')) ?>"
    data-signal="<?= esc(base_url('institute/classroom/' . $class['id'] . '/signal')) ?>"
    data-note="<?= esc(base_url('institute/classroom/' . $class['id'] . '/note')) ?>"
    data-transcript="<?= esc(base_url('institute/classroom/' . $class['id'] . '/transcript')) ?>"
    data-lecture-cap-on="<?= esc(t('institute.lectureCapOn')) ?>"
    data-lecture-cap-off="<?= esc(t('institute.lectureCapOff')) ?>"
    data-lecture-cap-idle="<?= esc(t('institute.lectureCapIdle')) ?>"
    data-ask="<?= esc(base_url('institute/classroom/' . $class['id'] . '/ask')) ?>"
    data-ask-answer="<?= esc(base_url('institute/classroom/' . $class['id'] . '/ask')) ?>"
    data-pin="<?= esc(base_url('institute/classroom/' . $class['id'] . '/message')) ?>"
    data-unpin="<?= esc(base_url('institute/classroom/' . $class['id'] . '/unpin')) ?>"
    data-moderator="<?= $isModerator ? '1' : '0' ?>"
    data-auto-record="<?= ! empty($autoRecord) || ($isModerator && $phase === 'lobby') ? '1' : '0' ?>"
    data-source="<?= $isModerator ? 'instructor' : 'student' ?>"
    data-raise="<?= esc(t('institute.raiseHand')) ?>"
    data-lower="<?= esc(t('institute.lowerHand')) ?>"
    data-people="<?= esc(t('institute.peopleN')) ?>"
    data-pin-label="<?= esc(t('institute.pinMsg')) ?>"
    data-unpin-label="<?= esc(t('institute.unpinMsg')) ?>"
    data-delete-label="<?= esc(t('institute.deleteMsg')) ?>"
    data-host-label="<?= esc(t('institute.hostOnly')) ?>"
    data-pinned-label="<?= esc(t('institute.pinned')) ?>"
    data-notes-saved="<?= esc(t('institute.notesSaved')) ?>"
    data-no-poll="<?= esc(t('institute.noPoll')) ?>"
    data-no-asks="<?= esc(t('institute.noAsks')) ?>"
    data-answer-label="<?= esc(t('institute.answerAsk')) ?>"
    data-close-poll="<?= esc(t('institute.closePoll')) ?>"
    data-device-ok="<?= esc(t('institute.deviceOk')) ?>"
    data-device-fail="<?= esc(t('institute.deviceFail')) ?>"
    data-dock-hide="<?= esc(t('institute.dockHide')) ?>"
    data-dock-show="<?= esc(t('institute.dockShow')) ?>"
    data-mic-on="<?= esc(t('institute.micOn')) ?>"
    data-mic-off="<?= esc(t('institute.micOff')) ?>"
    data-cam-on="<?= esc(t('institute.camOn')) ?>"
    data-cam-off="<?= esc(t('institute.camOff')) ?>"
    data-rec-flush="<?= esc(t('institute.recordingFlush')) ?>"
    data-rec-flush-fail="<?= esc(t('institute.recordingFlushFail')) ?>"
    data-archive-on="<?= esc(t('institute.archiveRecordingOn')) ?>"
    data-archive-part="<?= esc(t('institute.archivePartSaved')) ?>"
    data-archive-need="<?= esc(t('institute.archiveNeedShare')) ?>"
    data-archive-cam-fallback="<?= esc(t('institute.archiveCamFallback')) ?>"
    data-jitsi-rejoin="<?= esc(t('institute.jitsiReconnect')) ?>"></script>
<?= $this->endSection() ?>
