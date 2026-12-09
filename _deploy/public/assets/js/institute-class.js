(function () {
  const script = document.currentScript;
  if (!script) return;

  const classId = script.getAttribute('data-class-id');
  const phase = script.getAttribute('data-phase') || 'live';
  const uploadUrl = script.getAttribute('data-upload');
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

  const jitsiEl = document.getElementById('jitsi-container');
  let api = null;
  let audioMuted = true;
  let videoMuted = false;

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

  if (phase === 'live' && jitsiEl && window.JitsiMeetExternalAPI) {
    api = new window.JitsiMeetExternalAPI(jitsiEl.getAttribute('data-domain'), {
      roomName: jitsiEl.getAttribute('data-room'),
      parentNode: jitsiEl,
      width: '100%',
      height: '100%',
      userInfo: { displayName: jitsiEl.getAttribute('data-name') || 'Guest' },
      configOverwrite: {
        prejoinPageEnabled: false,
        startWithAudioMuted: true,
        startWithVideoMuted: false,
        disableDeepLinking: true,
        disableInviteFunctions: true,
        hideConferenceSubject: true,
        toolbarButtons: [],
        analytics: { disabled: true },
        whiteboard: { enabled: true },
      },
      interfaceConfigOverwrite: {
        SHOW_JITSI_WATERMARK: false,
        SHOW_BRAND_WATERMARK: false,
        SHOW_WATERMARK_FOR_GUESTS: false,
        TOOLBAR_BUTTONS: [],
        DISABLE_JOIN_LEAVE_NOTIFICATIONS: true,
        FILM_STRIP_MAX_HEIGHT: 96,
      },
    });
    if (jitsiEl.getAttribute('data-moderator') === '1') {
      api.executeCommand('subject', document.querySelector('.lc-head h1')?.textContent || 'Class');
    }
    api.addListener('audioMuteStatusChanged', function (ev) {
      audioMuted = !!ev.muted;
      setCtrlLabel('lc-mic', audioMuted ? micOff : micOn, !audioMuted);
    });
    api.addListener('videoMuteStatusChanged', function (ev) {
      videoMuted = !!ev.muted;
      setCtrlLabel('lc-cam', videoMuted ? camOff : camOn, !videoMuted);
    });
  }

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

  let recorder = null;
  let chunks = [];
  const recBtn = document.getElementById('inst-record-btn');
  const stopBtn = document.getElementById('inst-stop-btn');
  const statusEl = document.getElementById('inst-record-status');
  function setStatus(text) {
    if (statusEl) statusEl.textContent = text;
  }
  async function startRecording() {
    const stream = await navigator.mediaDevices.getDisplayMedia({ video: true, audio: true });
    chunks = [];
    recorder = new MediaRecorder(stream, { mimeType: MediaRecorder.isTypeSupported('video/webm;codecs=vp9') ? 'video/webm;codecs=vp9' : 'video/webm' });
    recorder.ondataavailable = function (ev) {
      if (ev.data && ev.data.size > 0) chunks.push(ev.data);
    };
    recorder.onstop = function () {
      stream.getTracks().forEach(function (t) { t.stop(); });
      uploadBlob(new Blob(chunks, { type: 'video/webm' }));
    };
    recorder.start(4000);
    recBtn.hidden = true;
    stopBtn.hidden = false;
    setStatus('Recording…');
  }
  let recordSource = source;
  function uploadBlob(blob) {
    const data = withCsrf(new FormData());
    data.append('class_id', classId);
    data.append('source', recordSource);
    data.append('clip', blob, 'class-' + classId + '-' + recordSource + '.webm');
    setStatus('Uploading…');
    fetch(uploadUrl, { method: 'POST', body: data, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (json) {
        rememberCsrf(json);
        setStatus(json && json.ok ? 'Saved — available in Recordings' : (json.error || 'Upload failed'));
        if (json && json.ok) {
          recordSource = source === 'auto' ? (isModerator ? 'instructor' : 'student') : source;
        }
      })
      .catch(function () { setStatus('Upload failed'); });
  }
  recBtn?.addEventListener('click', function () {
    recordSource = isModerator ? 'instructor' : 'student';
    startRecording().catch(function () { setStatus('Allow screen share to record this class.'); });
  });
  stopBtn?.addEventListener('click', function () {
    if (recorder && recorder.state !== 'inactive') recorder.stop();
    recBtn.hidden = false;
    stopBtn.hidden = true;
  });
  if (autoRecord && phase === 'live' && isModerator) {
    recordSource = 'auto';
    window.setTimeout(function () {
      startRecording().catch(function () {
        setStatus('Auto-record needs screen share — click Record.');
        recordSource = 'instructor';
      });
    }, 1200);
  }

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
})();
