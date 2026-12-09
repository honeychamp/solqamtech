(function () {
  const script = document.currentScript;
  if (!script) return;

  const classId = script.getAttribute('data-class-id');
  let phase = script.getAttribute('data-phase') || 'live';
  const uploadUrl = script.getAttribute('data-upload');
  const startUrl = script.getAttribute('data-start') || '';
  const liveUrl = script.getAttribute('data-live');
  const messageUrl = script.getAttribute('data-message');
  const handUrl = script.getAttribute('data-hand');
  const pollUrl = script.getAttribute('data-poll');
  const voteUrl = script.getAttribute('data-vote');
  const pollCloseUrl = script.getAttribute('data-poll-close');
  const reactUrl = script.getAttribute('data-react');
  const signalUrl = script.getAttribute('data-signal');
  const noteUrl = script.getAttribute('data-note');
  const askUrl = script.getAttribute('data-ask');
  const pinBase = script.getAttribute('data-pin');
  const unpinUrl = script.getAttribute('data-unpin');
  const isModerator = script.getAttribute('data-moderator') === '1';
  const autoRecord = script.getAttribute('data-auto-record') === '1';
  const awaitAdmit = script.getAttribute('data-await-admit') === '1';
  const admitUrl = script.getAttribute('data-admit-url') || '';
  const denyUrl = script.getAttribute('data-deny-url') || '';
  const acceptLabel = script.getAttribute('data-accept-label') || 'Accept';
  const denyLabel = script.getAttribute('data-deny-label') || 'Deny';
  const joinedLabel = script.getAttribute('data-joined-label') || 'Joined';
  const leftLabel = script.getAttribute('data-left-label') || 'Left';
  const source = script.getAttribute('data-source') || 'student';
  const raiseLabel = script.getAttribute('data-raise') || 'Raise hand';
  const lowerLabel = script.getAttribute('data-lower') || 'Lower hand';
  const peopleTpl = script.getAttribute('data-people') || '{n} in room';
  const pinLabel = script.getAttribute('data-pin-label') || 'Pin';
  const deleteLabel = script.getAttribute('data-delete-label') || 'Remove';
  const hostLabel = script.getAttribute('data-host-label') || 'Host';
  const pinnedLabel = script.getAttribute('data-pinned-label') || 'Pinned';
  const notesSaved = script.getAttribute('data-notes-saved') || 'Saved';
  const noPoll = script.getAttribute('data-no-poll') || '';
  const noAsks = script.getAttribute('data-no-asks') || '';
  const answerLabel = script.getAttribute('data-answer-label') || 'Answer';
  const closePollLabel = script.getAttribute('data-close-poll') || 'Close poll';
  const deviceOk = script.getAttribute('data-device-ok') || 'Ready';
  const deviceFail = script.getAttribute('data-device-fail') || 'Permission needed';
  const dockHide = script.getAttribute('data-dock-hide') || 'Hide panel';
  const dockShow = script.getAttribute('data-dock-show') || 'Show panel';
  const micOn = script.getAttribute('data-mic-on') || 'Mic on';
  const micOff = script.getAttribute('data-mic-off') || 'Mic off';
  const camOn = script.getAttribute('data-cam-on') || 'Camera on';
  const camOff = script.getAttribute('data-cam-off') || 'Camera off';
  const emptyQueue = script.getAttribute('data-empty-queue') || 'No students waiting.';
  let lastPendingCount = 0;
  const csrfMeta = document.querySelector('meta[name="csrf-token"]');
  const csrfName = document.querySelector('meta[name="csrf-name"]')?.content;

  function csrfHash() {
    return csrfMeta?.content || '';
  }
  function rememberCsrf(json) {
    if (json && json.csrf && csrfMeta) csrfMeta.content = json.csrf;
  }
  function withCsrf(data) {
    if (csrfName && csrfHash()) data.append(csrfName, csrfHash());
    return data;
  }
  function escapeHtml(s) {
    return String(s || '').replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  }
  function postForm(url, extra) {
    const data = withCsrf(new FormData());
    Object.keys(extra || {}).forEach(function (k) {
      const v = extra[k];
      if (Array.isArray(v)) v.forEach(function (item) { data.append(k, item); });
      else data.append(k, v);
    });
    return fetch(url, { method: 'POST', body: data, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (json) {
        rememberCsrf(json);
        return json;
      });
  }

  let boot = {};
  try {
    boot = JSON.parse(document.getElementById('lc-boot')?.textContent || '{}');
  } catch (e) {
    boot = {};
  }

  let lastId = 0;
  let lastReact = 0;
  const seenReact = {};
  const emojiMap = { clap: '👏', thumb: '👍', heart: '❤️', laugh: '😂', wow: '😮' };

  let jitsiEl = document.getElementById('jitsi-container');
  const jitsiReconnect = document.getElementById('lc-jitsi-reconnect');
  const recFlushLabel = script.getAttribute('data-rec-flush') || 'Saving recording…';
  const recFlushFail = script.getAttribute('data-rec-flush-fail') || 'Recording upload failed';
  const archiveOnLabel = script.getAttribute('data-archive-on') || 'Lecture archive ON — saving for admin';
  const archivePartLabel = script.getAttribute('data-archive-part') || 'Archive part {n} saved';
  const archiveNeedLabel = script.getAttribute('data-archive-need') || 'Allow screen + voice so the full lecture reaches admin.';
  const archiveCamFallback = script.getAttribute('data-archive-cam-fallback') || 'Screen share blocked — using camera + mic for admin archive.';
  let api = null;
  let audioMuted = true;
  let videoMuted = false;
  let jitsiAlive = false;
  let jitsiRejoining = false;
  let captionsStarted = false;
  let startCaptionsFn = null;

  function setCtrlLabel(id, text, on) {
    const btn = document.getElementById(id);
    if (!btn) return;
    const span = btn.querySelector('span');
    if (span) span.textContent = text;
    btn.setAttribute('aria-label', text);
    btn.title = text;
    btn.classList.toggle('is-on', !!on);
    btn.classList.toggle('is-off', on === false);
  }

  function showJitsiReconnect(show) {
    if (!jitsiReconnect) return;
    jitsiReconnect.hidden = !show;
  }

  function disposeJitsi() {
    try { api?.dispose(); } catch (e) {}
    api = null;
    jitsiAlive = false;
    if (jitsiEl) jitsiEl.innerHTML = '';
  }

  function mountJitsi() {
    jitsiEl = document.getElementById('jitsi-container');
    if (!(phase === 'live' && jitsiEl && window.JitsiMeetExternalAPI)) return;
    jitsiEl.hidden = false;
    disposeJitsi();
    showJitsiReconnect(false);
    jitsiRejoining = false;
    api = new window.JitsiMeetExternalAPI(jitsiEl.getAttribute('data-domain'), {
      roomName: jitsiEl.getAttribute('data-room'),
      parentNode: jitsiEl,
      width: '100%',
      height: '100%',
      userInfo: { displayName: jitsiEl.getAttribute('data-name') || 'Guest' },
      configOverwrite: {
        prejoinPageEnabled: false,
        prejoinConfig: { enabled: false },
        startWithAudioMuted: true,
        startWithVideoMuted: false,
        disableDeepLinking: true,
        disableInviteFunctions: true,
        hideConferenceSubject: true,
        toolbarButtons: [],
        analytics: { disabled: true },
        disableThirdPartyRequests: true,
        giphy: { enabled: false },
        whiteboard: { enabled: true },
        notifications: [],
        disabledNotifications: [
          'notify.chatMessages',
          'notify.grantedTo',
          'dialog.recording',
        ],
      },
      interfaceConfigOverwrite: {
        SHOW_JITSI_WATERMARK: false,
        SHOW_BRAND_WATERMARK: false,
        SHOW_WATERMARK_FOR_GUESTS: false,
        SHOW_POWERED_BY: false,
        TOOLBAR_BUTTONS: [],
        DISABLE_JOIN_LEAVE_NOTIFICATIONS: true,
        FILM_STRIP_MAX_HEIGHT: 96,
        MOBILE_APP_PROMO: false,
        DISABLE_FOCUS_INDICATOR: true,
      },
    });
    if (jitsiEl.getAttribute('data-moderator') === '1') {
      api.executeCommand('subject', document.querySelector('.lc-head h1')?.textContent || 'Class');
    }
    api.addListener('videoConferenceJoined', function () {
      jitsiAlive = true;
      showJitsiReconnect(false);
    });
    api.addListener('videoConferenceLeft', function () {
      jitsiAlive = false;
      if (!jitsiRejoining) showJitsiReconnect(true);
    });
    api.addListener('readyToClose', function () {
      jitsiAlive = false;
      showJitsiReconnect(true);
    });
    api.addListener('connectionFailed', function () {
      jitsiAlive = false;
      showJitsiReconnect(true);
    });
    api.addListener('audioMuteStatusChanged', function (ev) {
      audioMuted = !!ev.muted;
      setCtrlLabel('lc-mic', audioMuted ? micOff : micOn, !audioMuted);
    });
    api.addListener('videoMuteStatusChanged', function (ev) {
      videoMuted = !!ev.muted;
      setCtrlLabel('lc-cam', videoMuted ? camOff : camOn, !videoMuted);
    });
  }

  mountJitsi();
  document.getElementById('lc-jitsi-reconnect-btn')?.addEventListener('click', function () {
    jitsiRejoining = true;
    showJitsiReconnect(false);
    mountJitsi();
  });

  document.getElementById('lc-mic')?.addEventListener('click', function () { api?.executeCommand('toggleAudio'); });
  document.getElementById('lc-cam')?.addEventListener('click', function () { api?.executeCommand('toggleVideo'); });
  document.getElementById('lc-share')?.addEventListener('click', function () { api?.executeCommand('toggleShareScreen'); });
  document.getElementById('lc-tile')?.addEventListener('click', function () { api?.executeCommand('toggleTileView'); });
  document.getElementById('lc-board')?.addEventListener('click', function () { api?.executeCommand('toggleWhiteboard'); });

  document.querySelectorAll('.lc-tabbar button').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const tab = btn.getAttribute('data-tab');
      document.querySelectorAll('.lc-tabbar button').forEach(function (b) { b.classList.toggle('is-on', b === btn); });
      document.querySelectorAll('.lc-pane').forEach(function (pane) {
        const on = pane.getAttribute('data-pane') === tab;
        pane.classList.toggle('is-on', on);
        pane.hidden = !on;
      });
    });
  });

  const shell = document.getElementById('lc');
  const dockBtn = document.getElementById('lc-dock-btn');
  dockBtn?.addEventListener('click', function () {
    const hide = !shell.classList.contains('is-focus');
    shell.classList.toggle('is-focus', hide);
    setCtrlLabel('lc-dock-btn', hide ? dockShow : dockHide, !hide);
  });

  const remain = document.querySelector('[data-ends]');
  if (remain) {
    const ends = parseInt(remain.getAttribute('data-ends'), 10) || 0;
    function tickRemain() {
      const left = ends - Date.now();
      if (left <= 0) {
        remain.textContent = '00:00';
        return;
      }
      const m = Math.floor(left / 60000);
      const s = Math.floor((left % 60000) / 1000);
      remain.textContent = String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
    }
    tickRemain();
    window.setInterval(tickRemain, 1000);
  }

  const clock = document.querySelector('.inst-lobby-clock');
  if (clock && clock.getAttribute('data-opens')) {
    const opens = parseInt(clock.getAttribute('data-opens'), 10) || 0;
    function tick() {
      const left = opens - Date.now();
      if (left <= 0) {
        window.location.reload();
        return;
      }
      const m = Math.floor(left / 60000);
      const s = Math.floor((left % 60000) / 1000);
      clock.textContent = String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
    }
    tick();
    window.setInterval(tick, 1000);
  }

  let previewStream = null;
  function stopPreview() {
    previewStream?.getTracks().forEach(function (t) { t.stop(); });
    previewStream = null;
  }
  document.getElementById('lc-test-cam')?.addEventListener('click', function () {
    const video = document.getElementById('lc-cam-preview');
    const state = document.getElementById('lc-cam-state');
    navigator.mediaDevices.getUserMedia({ video: true, audio: false }).then(function (stream) {
      stopPreview();
      previewStream = stream;
      if (video) video.srcObject = stream;
      if (state) state.textContent = deviceOk;
    }).catch(function () {
      if (state) state.textContent = deviceFail;
    });
  });
  document.getElementById('lc-test-mic')?.addEventListener('click', function () {
    const state = document.getElementById('lc-mic-state');
    navigator.mediaDevices.getUserMedia({ audio: true, video: false }).then(function (stream) {
      stream.getTracks().forEach(function (t) { t.stop(); });
      if (state) state.textContent = deviceOk;
    }).catch(function () {
      if (state) state.textContent = deviceFail;
    });
  });
  window.addEventListener('pagehide', stopPreview);

  // —— Admin lecture archive (auto, chunked) + optional personal Record ——
  let recorder = null;
  let chunks = [];
  let recordStream = null;
  let uploadPromise = null;
  let recordSource = source === 'auto' ? (isModerator ? 'instructor' : 'student') : source;

  let archiveRecorder = null;
  let archiveStream = null;
  let archiveChunks = [];
  let archiveUploadPromise = null;
  let archiveActive = false;
  let archiveStartedAt = 0;

  const recBtn = document.getElementById('inst-record-btn');
  const stopBtn = document.getElementById('inst-stop-btn');
  const statusEl = document.getElementById('inst-record-status');
  const archiveStatusEl = document.getElementById('lc-archive-status');
  const archiveGate = document.getElementById('lc-archive-gate');
  const archiveGateBtn = document.getElementById('lc-archive-start');
  const archiveGateStatus = document.getElementById('lc-archive-gate-status');

  function setStatus(text) {
    if (statusEl) statusEl.textContent = text;
  }
  function setArchiveStatus(text) {
    if (archiveStatusEl) {
      archiveStatusEl.hidden = false;
      archiveStatusEl.textContent = text;
    }
    if (archiveGateStatus) archiveGateStatus.textContent = text;
  }
  function pickMime() {
    if (window.MediaRecorder && MediaRecorder.isTypeSupported('video/webm;codecs=vp9,opus')) {
      return 'video/webm;codecs=vp9,opus';
    }
    if (window.MediaRecorder && MediaRecorder.isTypeSupported('video/webm;codecs=vp8,opus')) {
      return 'video/webm;codecs=vp8,opus';
    }
    return 'video/webm';
  }
  async function acquireLectureStream() {
    const tries = [
      { video: { frameRate: 12 }, audio: true, preferCurrentTab: true, selfBrowserSurface: 'include' },
      { video: { frameRate: 12 }, audio: true, preferCurrentTab: true },
      { video: true, audio: true },
    ];
    let lastErr = null;
    for (let i = 0; i < tries.length; i++) {
      try {
        return await navigator.mediaDevices.getDisplayMedia(tries[i]);
      } catch (err) {
        lastErr = err;
        if (err && err.name === 'NotAllowedError') break;
      }
    }
    setArchiveStatus(archiveCamFallback);
    try {
      return await navigator.mediaDevices.getUserMedia({
        video: { width: 1280, height: 720, frameRate: 15 },
        audio: { echoCancellation: true, noiseSuppression: true },
      });
    } catch (e2) {
      throw lastErr || e2;
    }
  }
  function formatArchiveClock() {
    if (!archiveStartedAt) return '';
    const sec = Math.max(0, Math.floor((Date.now() - archiveStartedAt) / 1000));
    const m = String(Math.floor(sec / 60)).padStart(2, '0');
    const s = String(sec % 60).padStart(2, '0');
    return m + ':' + s;
  }
  function uploadFullLecture(blob) {
    if (!blob || blob.size < 32) {
      return Promise.resolve({ ok: false, error: 'empty' });
    }
    const mb = (blob.size / (1024 * 1024)).toFixed(1);
    const data = withCsrf(new FormData());
    data.append('class_id', classId);
    data.append('source', 'auto');
    data.append('part', '1');
    data.append('final', '1');
    data.append('clip', blob, 'lecture-' + classId + '-full.webm');
    setArchiveStatus(recFlushLabel + ' (' + mb + ' MB)');
    archiveUploadPromise = fetch(uploadUrl, { method: 'POST', body: data, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (json) {
        rememberCsrf(json);
        if (json && json.ok) {
          setArchiveStatus('Full lecture saved for admin (' + mb + ' MB)');
        } else {
          setArchiveStatus(json.error || 'Archive upload failed');
        }
        return json;
      })
      .catch(function () {
        setArchiveStatus('Archive upload failed');
        return { ok: false };
      });
    return archiveUploadPromise;
  }
  function startArchiveRecording(stream) {
    if (!stream || !window.MediaRecorder) {
      setArchiveStatus(archiveNeedLabel);
      return false;
    }
    try { archiveRecorder?.stop(); } catch (e) {}
    archiveStream = stream;
    archiveChunks = [];
    archiveUploadPromise = null;
    archiveActive = true;
    archiveStartedAt = Date.now();
    const mime = pickMime();
    // Bitrate tuned so a ~50 min class stays one uploadable file
    try {
      archiveRecorder = new MediaRecorder(stream, {
        mimeType: mime,
        videoBitsPerSecond: 650000,
        audioBitsPerSecond: 96000,
      });
    } catch (e) {
      archiveRecorder = new MediaRecorder(stream);
    }
    archiveRecorder.ondataavailable = function (ev) {
      if (ev.data && ev.data.size > 0) archiveChunks.push(ev.data);
    };
    stream.getVideoTracks().forEach(function (track) {
      track.addEventListener('ended', function () {
        if (archiveActive && archiveRecorder && archiveRecorder.state !== 'inactive') {
          setArchiveStatus(recFlushLabel);
          stopArchiveRecording(true);
        }
      });
    });
    // Timeslice only buffers in memory — ONE full file uploads at End Class
    archiveRecorder.start(5000);
    if (archiveGate) archiveGate.hidden = true;
    setArchiveStatus(archiveOnLabel);
    window.clearInterval(window.__lcArchiveTick);
    window.__lcArchiveTick = window.setInterval(function () {
      if (!archiveActive) {
        window.clearInterval(window.__lcArchiveTick);
        return;
      }
      setArchiveStatus(archiveOnLabel + ' · ' + formatArchiveClock());
    }, 1000);
    return true;
  }
  function stopArchiveRecording(waitUpload) {
    return new Promise(function (resolve) {
      window.clearInterval(window.__lcArchiveTick);
      if (!archiveRecorder || archiveRecorder.state === 'inactive') {
        resolve(archiveUploadPromise || Promise.resolve({ ok: true }));
        return;
      }
      archiveRecorder.onstop = function () {
        try { archiveStream?.getTracks().forEach(function (t) { t.stop(); }); } catch (e) {}
        archiveStream = null;
        archiveActive = false;
        const blob = new Blob(archiveChunks, { type: 'video/webm' });
        archiveChunks = [];
        const p = uploadFullLecture(blob);
        resolve(waitUpload ? p : Promise.resolve({ ok: true }));
      };
      try { archiveRecorder.requestData(); } catch (e) {}
      try { archiveRecorder.stop(); } catch (e) {
        archiveActive = false;
        resolve(Promise.resolve({ ok: false }));
      }
    }).then(function (p) { return p; });
  }

  async function startRecording() {
    const stream = await navigator.mediaDevices.getDisplayMedia({
      video: { frameRate: 15 },
      audio: true,
      preferCurrentTab: true,
    });
    recordStream = stream;
    chunks = [];
    recorder = new MediaRecorder(stream, { mimeType: pickMime() });
    recorder.ondataavailable = function (ev) {
      if (ev.data && ev.data.size > 0) chunks.push(ev.data);
    };
    stream.getVideoTracks().forEach(function (track) {
      track.addEventListener('ended', function () {
        if (recorder && recorder.state !== 'inactive') stopRecording(false);
      });
    });
    recorder.start(4000);
    if (recBtn) recBtn.hidden = true;
    if (stopBtn) stopBtn.hidden = false;
    setStatus('Recording…');
  }
  function uploadBlob(blob) {
    if (!blob || blob.size < 32) {
      return Promise.resolve({ ok: false, error: 'empty' });
    }
    const data = withCsrf(new FormData());
    data.append('class_id', classId);
    data.append('source', recordSource);
    data.append('clip', blob, 'class-' + classId + '-' + recordSource + '.webm');
    setStatus('Uploading…');
    uploadPromise = fetch(uploadUrl, { method: 'POST', body: data, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (json) {
        rememberCsrf(json);
        setStatus(json && json.ok ? 'Saved — available in Recordings' : (json.error || 'Upload failed'));
        return json;
      })
      .catch(function () {
        setStatus('Upload failed');
        return { ok: false };
      });
    return uploadPromise;
  }
  function stopRecording(waitUpload) {
    return new Promise(function (resolve) {
      if (!recorder || recorder.state === 'inactive') {
        resolve(uploadPromise || Promise.resolve({ ok: true }));
        return;
      }
      recorder.onstop = function () {
        try { recordStream?.getTracks().forEach(function (t) { t.stop(); }); } catch (e) {}
        recordStream = null;
        const blob = new Blob(chunks, { type: 'video/webm' });
        chunks = [];
        const p = uploadBlob(blob);
        resolve(waitUpload ? p : Promise.resolve({ ok: true }));
      };
      try { recorder.stop(); } catch (e) { resolve(Promise.resolve({ ok: false })); }
      if (recBtn) recBtn.hidden = false;
      if (stopBtn) stopBtn.hidden = true;
    }).then(function (p) { return p; });
  }
  function flushAllRecordings() {
    const jobs = [];
    if (archiveActive || (archiveRecorder && archiveRecorder.state !== 'inactive') || archiveUploadPromise) {
      jobs.push(stopArchiveRecording(true));
    }
    if ((recorder && recorder.state !== 'inactive') || uploadPromise) {
      jobs.push(stopRecording(true));
    }
    if (!jobs.length) return Promise.resolve({ ok: true });
    return Promise.all(jobs).then(function () { return { ok: true }; });
  }

  function revealLiveChrome() {
    phase = 'live';
    document.getElementById('lc')?.setAttribute('data-phase', 'live');
    document.getElementById('lc-lobby')?.setAttribute('hidden', 'hidden');
    document.querySelector('.lc-wait')?.setAttribute('hidden', 'hidden');
    if (jitsiEl) jitsiEl.hidden = false;
    if (recBtn) recBtn.hidden = false;
    if (statusEl) statusEl.hidden = false;
    if (archiveStatusEl) archiveStatusEl.hidden = false;
    const capEl = document.getElementById('lc-lecture-cap');
    if (capEl) capEl.hidden = false;
    const endForm = document.getElementById('inst-end-form');
    if (endForm) endForm.hidden = false;
    document.body.classList.add('is-class-live');
    const pill = document.querySelector('.lc-pill-scheduled');
    if (pill) {
      pill.classList.add('lc-pill-live', 'is-pulse');
      pill.classList.remove('lc-pill-scheduled');
      pill.textContent = pill.textContent || 'Live';
    }
  }

  recBtn?.addEventListener('click', function () {
    recordSource = isModerator ? 'instructor' : 'student';
    startRecording().catch(function () { setStatus('Allow screen share to record this class.'); });
  });
  stopBtn?.addEventListener('click', function () {
    stopRecording(true);
  });

  archiveGateBtn?.addEventListener('click', function () {
    setArchiveStatus(archiveNeedLabel);
    acquireLectureStream().then(function (stream) {
      startArchiveRecording(stream);
    }).catch(function () {
      setArchiveStatus(archiveNeedLabel);
    });
  });

  // Soft Start Class: lock screen/mic in same click, go live without reload, archive for admin
  document.getElementById('inst-start-form')?.addEventListener('submit', function (e) {
    e.preventDefault();
    const form = this;
    const btn = document.getElementById('inst-start-btn');
    if (btn) btn.disabled = true;
    setArchiveStatus(archiveNeedLabel);
    acquireLectureStream().then(function (stream) {
      const data = withCsrf(new FormData());
      return fetch(startUrl || form.action, {
        method: 'POST',
        body: data,
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      }).then(function (r) { return r.json().then(function (json) { return { ok: r.ok, json: json, stream: stream }; }); });
    }).then(function (res) {
      rememberCsrf(res.json);
      if (!res.ok || !res.json || !res.json.ok) {
        try { res.stream?.getTracks().forEach(function (t) { t.stop(); }); } catch (err) {}
        if (btn) btn.disabled = false;
        setArchiveStatus((res.json && res.json.error) || 'Could not start class');
        return;
      }
      revealLiveChrome();
      mountJitsi();
      startArchiveRecording(res.stream);
      if (typeof startCaptionsFn === 'function') startCaptionsFn();
    }).catch(function () {
      if (btn) btn.disabled = false;
      setArchiveStatus(archiveNeedLabel);
    });
  });

  // Already live: require one click to start admin archive (browser gesture)
  if (autoRecord && phase === 'live' && isModerator && archiveGate) {
    archiveGate.hidden = false;
    setArchiveStatus(archiveNeedLabel);
  }

  // End class: flush archive + optional personal clip first
  document.getElementById('inst-end-form')?.addEventListener('submit', function (e) {
    if (this.dataset.flushing === '1') return;
    const needsFlush = archiveActive
      || (archiveRecorder && archiveRecorder.state !== 'inactive')
      || (recorder && recorder.state !== 'inactive')
      || uploadPromise
      || archiveUploadPromise;
    if (!needsFlush) return;
    e.preventDefault();
    const form = this;
    form.dataset.flushing = '1';
    const btn = document.getElementById('inst-end-btn');
    if (btn) btn.disabled = true;
    setStatus(recFlushLabel);
    setArchiveStatus(recFlushLabel);
    flushAllRecordings().then(function () {
      // Upload refreshes CSRF in meta — sync into the End form or POST fails and class stays live
      const token = csrfHash();
      if (csrfName && token) {
        let input = form.querySelector('input[name="' + csrfName + '"]');
        if (! input) {
          input = document.createElement('input');
          input.type = 'hidden';
          input.name = csrfName;
          form.appendChild(input);
        }
        input.value = token;
      }
      form.submit();
    }).catch(function () {
      form.submit();
    });
  });

  const log = document.getElementById('inst-chat-log');
  const form = document.getElementById('inst-chat-form');
  const input = document.getElementById('inst-chat-input');
  const kindSel = document.getElementById('lc-chat-kind');

  function stamp(row) {
    const raw = row.created_at || row.created || '';
    if (!raw) return '';
    const d = new Date(String(raw).replace(' ', 'T'));
    if (Number.isNaN(d.getTime())) return String(raw).slice(11, 16);
    return String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
  }

  function appendChat(row) {
    if (!log || !row || !row.id) return;
    if (log.querySelector('[data-id="' + row.id + '"]')) {
      lastId = Math.max(lastId, parseInt(row.id, 10) || lastId);
      return;
    }
    const p = document.createElement('div');
    p.className = 'lc-msg' + (row.kind === 'system' ? ' is-sys' : '') + (row.kind === 'host' ? ' is-host' : '');
    p.setAttribute('data-id', row.id);
    let actions = '';
    if (isModerator && row.kind !== 'system') {
      actions = '<span class="lc-msg-act">'
        + '<button type="button" data-act="pin">' + escapeHtml(pinLabel) + '</button>'
        + '<button type="button" data-act="del">' + escapeHtml(deleteLabel) + '</button>'
        + '</span>';
    }
    const badge = row.kind === 'host' ? '<em>' + escapeHtml(hostLabel) + '</em>' : '';
    p.innerHTML = '<header><strong>' + escapeHtml(row.name || '') + '</strong>' + badge + '<time>' + escapeHtml(stamp(row)) + '</time></header>'
      + '<p>' + escapeHtml(row.body || '') + '</p>' + actions;
    log.appendChild(p);
    log.scrollTop = log.scrollHeight;
    lastId = Math.max(lastId, parseInt(row.id, 10) || lastId);
  }

  log?.addEventListener('click', function (e) {
    const btn = e.target.closest('button[data-act]');
    const msg = e.target.closest('.lc-msg');
    if (!btn || !msg) return;
    const id = msg.getAttribute('data-id');
    if (btn.getAttribute('data-act') === 'pin' && pinBase) {
      postForm(pinBase + '/' + id + '/pin', {}).then(function (json) {
        if (json && json.pinned) renderPin(json.pinned);
      });
    }
    if (btn.getAttribute('data-act') === 'del' && pinBase) {
      postForm(pinBase + '/' + id + '/delete', {}).then(function () { msg.remove(); });
    }
  });

  form?.addEventListener('submit', function (e) {
    e.preventDefault();
    const body = (input.value || '').trim();
    if (!body) return;
    postForm(messageUrl, { body: body, kind: kindSel?.value || 'public' }).then(function (json) {
      if (json && json.ok) {
        appendChat({
          id: json.id,
          name: json.name,
          body: json.body,
          kind: json.kind,
          created: json.created,
          created_at: new Date().toISOString(),
        });
        input.value = '';
      }
    });
  });

  function renderPin(row) {
    const box = document.getElementById('lc-pin');
    if (!box) return;
    if (!row) {
      box.hidden = true;
      box.innerHTML = '';
      return;
    }
    box.hidden = false;
    box.innerHTML = '<strong>' + escapeHtml(pinnedLabel) + '</strong><span>' + escapeHtml(row.name || '') + ': ' + escapeHtml(row.body || '') + '</span>';
  }

  function renderList(el, rows, map) {
    if (!el) return;
    el.innerHTML = '';
    (rows || []).forEach(function (row) {
      const li = document.createElement('li');
      li.innerHTML = map(row);
      el.appendChild(li);
    });
  }

  function timePart(raw) {
    if (!raw) return '—';
    const d = new Date(String(raw).replace(' ', 'T'));
    if (Number.isNaN(d.getTime())) return String(raw).slice(11, 16) || String(raw);
    return String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
  }

  function renderRoster(rows) {
    renderList(document.getElementById('inst-roster'), (rows || []).filter(function (r) {
      return r.present && !r.left_at && (r.admit_status || 'admitted') === 'admitted';
    }), function (row) {
      return '<strong>' + escapeHtml(row.name || '') + '</strong> · ' + escapeHtml(row.role || '')
        + '<span class="inst-hint"> · ' + escapeHtml(joinedLabel) + ' ' + escapeHtml(timePart(row.joined_at)) + '</span>';
    });
    const n = (rows || []).filter(function (r) { return r.present; }).length;
    const el = document.getElementById('lc-count');
    if (el) el.textContent = peopleTpl.replace('{n}', String(n));
    renderLog(rows || []);
  }

  function renderLog(rows) {
    const el = document.getElementById('inst-log');
    if (!el) return;
    const list = (rows || []).filter(function (r) {
      return (r.role || '') === 'student' || (r.admit_status && r.admit_status !== 'admitted');
    }).slice().reverse();
    if (!list.length) {
      el.innerHTML = '';
      return;
    }
    renderList(el, list, function (row) {
      const status = row.left_at
        ? escapeHtml(leftLabel) + ' ' + escapeHtml(timePart(row.left_at))
        : (row.pending
          ? escapeHtml(acceptLabel)
          : escapeHtml(joinedLabel) + ' ' + escapeHtml(timePart(row.joined_at)));
      return '<strong>' + escapeHtml(row.name || '') + '</strong><span class="inst-hint"> · ' + status + '</span>';
    });
  }

  function renderPending(rows) {
    const el = document.getElementById('inst-join-queue');
    if (!el || !isModerator) return;
    const list = rows || [];
    if (!list.length) {
      el.innerHTML = '<li class="inst-hint">' + escapeHtml(emptyQueue) + '</li>';
      lastPendingCount = 0;
      return;
    }
    if (list.length > lastPendingCount) {
      try {
        if (document.hidden && 'Notification' in window && Notification.permission === 'granted') {
          new Notification(list[list.length - 1].name || 'Student', { body: acceptLabel });
        }
      } catch (e) {}
      document.title = '(' + list.length + ') ' + (document.title.replace(/^\(\d+\)\s*/, ''));
    }
    lastPendingCount = list.length;
    renderList(el, list, function (row) {
      const uid = parseInt(row.user_id, 10) || 0;
      return '<div class="lc-join-row"><div><strong>' + escapeHtml(row.name || '') + '</strong>'
        + '<span class="inst-hint"> · ' + escapeHtml(joinedLabel) + ' ' + escapeHtml(timePart(row.joined || row.joined_at)) + '</span></div>'
        + '<span class="inst-inline">'
        + '<button type="button" class="btn btn-primary" data-admit="' + uid + '">' + escapeHtml(acceptLabel) + '</button>'
        + '<button type="button" class="btn btn-ghost" data-deny="' + uid + '">' + escapeHtml(denyLabel) + '</button>'
        + '</span></div>';
    });
  }

  document.getElementById('inst-join-queue')?.addEventListener('click', function (e) {
    const admitBtn = e.target.closest('[data-admit]');
    const denyBtn = e.target.closest('[data-deny]');
    const uid = admitBtn ? admitBtn.getAttribute('data-admit') : (denyBtn ? denyBtn.getAttribute('data-deny') : '');
    if (!uid) return;
    const url = admitBtn ? (admitUrl + '/' + uid) : (denyUrl + '/' + uid);
    if (!url || url.endsWith('/')) return;
    postForm(url, {}).then(function (json) {
      if (!json || !json.ok) return;
      if (json.roster) renderRoster(json.roster);
      const pending = (json.roster || []).filter(function (r) { return r.pending; }).map(function (r) {
        return { user_id: r.user_id, name: r.name, joined: r.joined_at };
      });
      renderPending(pending);
    });
  });

  function renderPoll(poll) {
    const box = document.getElementById('inst-poll');
    const banner = document.getElementById('lc-poll-banner');
    if (!box) return;
    if (!poll || !poll.question) {
      box.innerHTML = '<p class="inst-hint">' + escapeHtml(noPoll) + '</p>';
      if (banner) { banner.hidden = true; banner.innerHTML = ''; }
      return;
    }
    const open = poll.status === 'open' && phase === 'live';
    const total = (poll.votes || []).reduce(function (a, b) { return a + (parseInt(b, 10) || 0); }, 0) || 0;
    let html = '<p><strong>' + escapeHtml(poll.question) + '</strong></p><ul class="inst-poll-opts">';
    (poll.options || []).forEach(function (opt, i) {
      const n = (poll.votes && poll.votes[i]) ? parseInt(poll.votes[i], 10) : 0;
      const pct = total ? Math.round((n / total) * 100) : 0;
      const mine = poll.mine === i ? ' is-mine' : '';
      if (open) {
        html += '<li><button type="button" class="lc-poll-opt inst-vote' + mine + '" data-choice="' + i + '"><span class="lc-poll-fill" style="width:' + pct + '%"></span><span>' + escapeHtml(opt) + '</span><em>' + pct + '%</em></button></li>';
      } else {
        html += '<li><div class="lc-poll-opt"><span class="lc-poll-fill" style="width:' + pct + '%"></span><span>' + escapeHtml(opt) + '</span><em>' + pct + '%</em></div></li>';
      }
    });
    html += '</ul>';
    if (isModerator && poll.status === 'open') {
      html += '<button type="button" class="btn btn-ghost" id="inst-poll-close">' + escapeHtml(closePollLabel) + '</button>';
    }
    box.innerHTML = html;
    if (banner) {
      banner.hidden = poll.status !== 'open';
      banner.innerHTML = poll.status === 'open' ? '<strong>' + escapeHtml(poll.question) + '</strong>' : '';
    }
    document.querySelectorAll('.inst-vote').forEach(function (btn) {
      btn.onclick = function () {
        postForm(voteUrl, { choice: btn.getAttribute('data-choice') }).then(function (json) {
          if (json && json.poll) renderPoll(json.poll);
        });
      };
    });
    document.getElementById('inst-poll-close')?.addEventListener('click', function () {
      postForm(pollCloseUrl, {}).then(function (json) {
        if (json && json.poll) renderPoll(json.poll);
      });
    });
  }

  document.getElementById('inst-poll-form')?.addEventListener('submit', function (e) {
    e.preventDefault();
    const q = this.querySelector('[name="question"]')?.value || '';
    const opts = [];
    this.querySelectorAll('[name="options[]"]').forEach(function (inp) {
      if (inp.value.trim()) opts.push(inp.value.trim());
    });
    postForm(pollUrl, { question: q, 'options[]': opts }).then(function (json) {
      if (json && json.poll) renderPoll(json.poll);
    });
  });

  function renderAsks(rows) {
    const box = document.getElementById('lc-asks');
    if (!box) return;
    if (!rows || !rows.length) {
      box.innerHTML = '<p class="inst-hint">' + escapeHtml(noAsks) + '</p>';
      return;
    }
    box.innerHTML = rows.map(function (row) {
      let html = '<article class="lc-ask' + (row.status === 'answered' ? ' is-done' : '') + '" data-id="' + row.id + '"><p><strong>' + escapeHtml(row.name || '') + '</strong> ' + escapeHtml(row.body || '') + '</p>';
      if (row.answer) html += '<p class="lc-ask-ans">' + escapeHtml(row.answer) + '</p>';
      if (isModerator && row.status !== 'answered') {
        html += '<form class="lc-ask-reply"><input type="text" name="answer" required minlength="2" maxlength="2000"><button class="btn btn-ghost" type="submit">' + escapeHtml(answerLabel) + '</button></form>';
      }
      return html + '</article>';
    }).join('');
    box.querySelectorAll('.lc-ask-reply').forEach(function (formEl) {
      formEl.addEventListener('submit', function (e) {
        e.preventDefault();
        const art = formEl.closest('.lc-ask');
        const id = art?.getAttribute('data-id');
        const answer = formEl.querySelector('[name="answer"]')?.value || '';
        if (!id) return;
        postForm(askUrl + '/' + id + '/answer', { answer: answer }).then(function (json) {
          if (json && json.asks) renderAsks(json.asks);
        });
      });
    });
  }

  document.getElementById('lc-ask-form')?.addEventListener('submit', function (e) {
    e.preventDefault();
    const body = this.querySelector('[name="body"]')?.value || '';
    postForm(askUrl, { body: body }).then(function (json) {
      if (json && json.asks) {
        renderAsks(json.asks);
        this.querySelector('[name="body"]').value = '';
      }
    }.bind(this));
  });

  function renderSignals(sig) {
    if (!sig) return;
    document.querySelectorAll('.lc-pace-meter li').forEach(function (li) {
      const kind = li.getAttribute('data-kind');
      const strong = li.querySelector('strong');
      if (strong) strong.textContent = String(sig[kind] || 0);
      li.classList.toggle('is-on', sig.mine === kind);
    });
  }

  function floatReact(row) {
    const layer = document.getElementById('lc-react-layer');
    if (!layer || !row || !row.id || seenReact[row.id]) return;
    seenReact[row.id] = true;
    lastReact = Math.max(lastReact, parseInt(row.id, 10) || lastReact);
    const span = document.createElement('span');
    span.className = 'lc-float';
    span.textContent = emojiMap[row.emoji] || '👏';
    span.style.left = (12 + Math.random() * 70) + '%';
    layer.appendChild(span);
    window.setTimeout(function () { span.remove(); }, 2400);
  }

  const handBtn = document.getElementById('inst-hand-btn');
  handBtn?.addEventListener('click', function () {
    postForm(handUrl, {}).then(function (json) {
      if (!json || !json.ok) return;
      handBtn.setAttribute('data-raised', json.raised ? '1' : '0');
      const span = handBtn.querySelector('span');
      if (span) span.textContent = json.raised ? lowerLabel : raiseLabel;
      handBtn.title = json.raised ? lowerLabel : raiseLabel;
      renderList(document.getElementById('inst-hands'), json.hands, function (row) { return escapeHtml(row.name || ''); });
    });
  });

  function togglePop(btnId, menuId) {
    const menu = document.getElementById(menuId);
    document.getElementById(btnId)?.addEventListener('click', function () {
      if (!menu) return;
      menu.hidden = !menu.hidden;
    });
    document.addEventListener('click', function (e) {
      if (!menu || menu.hidden) return;
      if (!e.target.closest('#' + btnId) && !e.target.closest('#' + menuId)) menu.hidden = true;
    });
  }
  togglePop('lc-react-btn', 'lc-react-menu');
  togglePop('lc-pace-btn', 'lc-pace-menu');

  document.getElementById('lc-react-menu')?.addEventListener('click', function (e) {
    const btn = e.target.closest('[data-emoji]');
    if (!btn) return;
    postForm(reactUrl, { emoji: btn.getAttribute('data-emoji') }).then(function (json) {
      if (json && json.reaction) floatReact(json.reaction);
      document.getElementById('lc-react-menu').hidden = true;
    });
  });
  document.getElementById('lc-pace-menu')?.addEventListener('click', function (e) {
    const btn = e.target.closest('[data-kind]');
    if (!btn) return;
    postForm(signalUrl, { kind: btn.getAttribute('data-kind') }).then(function (json) {
      if (json && json.signals) renderSignals(json.signals);
      document.getElementById('lc-pace-menu').hidden = true;
    });
  });

  let noteTimer = null;
  const notes = document.getElementById('lc-notes');
  notes?.addEventListener('input', function () {
    window.clearTimeout(noteTimer);
    noteTimer = window.setTimeout(function () {
      postForm(noteUrl, { body: notes.value }).then(function (json) {
        if (json && json.ok) {
          const st = document.getElementById('lc-notes-status');
          if (st) st.textContent = notesSaved;
        }
      });
    }, 700);
  });

  (boot.messages || []).forEach(appendChat);
  renderRoster(boot.roster || []);
  renderPending((boot.roster || []).filter(function (r) { return r.pending; }).map(function (r) {
    return { user_id: r.user_id, name: r.name, joined: r.joined_at };
  }));
  renderList(document.getElementById('inst-hands'), boot.hands || [], function (row) { return escapeHtml(row.name || ''); });
  renderPoll(boot.poll && boot.poll.question ? boot.poll : null);
  renderAsks(boot.asks || []);
  renderSignals(boot.signals || {});
  renderPin(boot.pinned || null);
  if (isModerator && 'Notification' in window && Notification.permission === 'default') {
    try { Notification.requestPermission(); } catch (e) {}
  }

  function pulse() {
    if (!liveUrl) return;
    fetch(liveUrl + '?after=' + lastId + '&reactAfter=' + lastReact, { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (json) {
        rememberCsrf(json);
        if (!json || !json.ok) return;
        if (awaitAdmit && json.admitted) {
          window.location.reload();
          return;
        }
        if (json.phase && json.phase !== phase && (json.phase === 'live' || json.phase === 'recap') && !awaitAdmit) {
          window.location.reload();
          return;
        }
        if (json.status === 'live' && phase === 'lobby' && isModerator) {
          window.location.reload();
          return;
        }
        (json.messages || []).forEach(appendChat);
        (json.reactions || []).forEach(floatReact);
        if (json.roster) renderRoster(json.roster);
        if (json.pending) renderPending(json.pending);
        if (json.hands) renderList(document.getElementById('inst-hands'), json.hands, function (row) { return escapeHtml(row.name || ''); });
        if (json.poll) renderPoll(json.poll);
        if (json.asks) renderAsks(json.asks);
        if (json.signals) renderSignals(json.signals);
        if (json.pinned !== undefined) renderPin(json.pinned);
        if (json.counts && json.counts.inRoom != null) {
          const el = document.getElementById('lc-count');
          if (el) el.textContent = peopleTpl.replace('{n}', String(json.counts.inRoom));
        }
        if (json.status === 'live') {
          document.body.classList.add('is-class-live');
          const pill = document.querySelector('.lc-pill-live, .lc-pill-scheduled');
          if (pill && json.status === 'live') {
            pill.classList.add('lc-pill-live');
            pill.classList.remove('lc-pill-scheduled');
          }
        }
      })
      .catch(function () {});
  }

  pulse();
  window.setInterval(pulse, awaitAdmit ? 2500 : 3500);

  // Instructor lecture captions → Excel "what was taught"
  const transcriptUrl = script.getAttribute('data-transcript');
  const capEl = document.getElementById('lc-lecture-cap');
  const capOn = script.getAttribute('data-lecture-cap-on') || 'Lecture captions ON';
  const capOff = script.getAttribute('data-lecture-cap-off') || 'Captions off';
  const SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
  if (isModerator && transcriptUrl && SpeechRec) {
    let capBuffer = '';
    let capTimer = null;
    let recognition = null;

    function flushCaptions(force) {
      const text = capBuffer.trim();
      if (!text && !force) return;
      if (!text) return;
      const chunk = text;
      capBuffer = '';
      postForm(transcriptUrl, { chunk: chunk, mode: 'append' }).then(function (json) {
        if (json && json.ok && capEl) {
          capEl.textContent = capOn + ' (' + (json.points || 0) + ' pts)';
        }
      }).catch(function () {});
    }

    function startCaptions() {
      if (captionsStarted || phase !== 'live') return;
      captionsStarted = true;
      try {
        recognition = new SpeechRec();
        recognition.continuous = true;
        recognition.interimResults = true;
        recognition.lang = (document.documentElement.lang || 'en') + '';
        if (recognition.lang.length === 2) {
          recognition.lang = ({ en: 'en-US', ur: 'ur-PK', ar: 'ar-SA' })[recognition.lang] || 'en-US';
        }
        recognition.onresult = function (ev) {
          let interim = '';
          for (let i = ev.resultIndex; i < ev.results.length; i++) {
            const piece = ev.results[i][0].transcript || '';
            if (ev.results[i].isFinal) capBuffer += (capBuffer ? ' ' : '') + piece.trim();
            else interim += piece;
          }
          if (capEl && interim) capEl.textContent = capOn + '…';
          window.clearTimeout(capTimer);
          capTimer = window.setTimeout(function () { flushCaptions(false); }, 3500);
        };
        recognition.onstart = function () {
          if (capEl) capEl.textContent = capOn;
        };
        recognition.onerror = function () {
          if (capEl) capEl.textContent = capOff;
        };
        recognition.onend = function () {
          flushCaptions(true);
          if (phase === 'live') {
            window.setTimeout(function () {
              try { recognition.start(); } catch (e) {}
            }, 400);
          }
        };
        recognition.start();
      } catch (e) {
        captionsStarted = false;
        if (capEl) capEl.textContent = capOff;
      }
    }
    startCaptionsFn = startCaptions;
    if (phase === 'live') startCaptions();
    window.addEventListener('pagehide', function () { flushCaptions(true); try { recognition?.stop(); } catch (e) {} });
  } else if (isModerator && phase === 'live' && capEl) {
    capEl.textContent = capOff;
  }
})();
