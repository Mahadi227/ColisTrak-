/**
 * ColisTrak Driver — Dispatch chat (optimized)
 */
(function () {
    'use strict';

    var cfg = window.__DRIVER_CHAT__ || {};
    if (!cfg.ready || !cfg.threadId) {
        return;
    }

    var POLL_MS = cfg.pollMs || 5000;
    var GROUP_GAP_MS = 3 * 60 * 1000;
    var MIN_RECORD_MS = 550;
    var CANCEL_SLIDE_PX = 72;

    var state = {
        threadId: cfg.threadId,
        lastId: 0,
        pollTimer: null,
        pollAbort: null,
        recording: false,
        mediaRecorder: null,
        chunks: [],
        recordStartedAt: 0,
        recordTimer: null,
        recordPointerId: null,
        recordStartX: 0,
        recordStartY: 0,
        recordCancelReady: false,
        recordLocked: false,
        pendingSeq: 0,
        newWhileScrolled: 0,
        knownIds: new Set(),
        dateKeys: new Set(),
        messageMeta: [],
        lastMsg: null,
        scrollRaf: 0,
        isVisible: !document.hidden,
        activeAudio: null,
    };

    var els = {
        messages: document.getElementById('chatMessages'),
        empty: document.getElementById('chatEmptyState'),
        input: document.getElementById('chatInput'),
        composer: document.getElementById('chatComposer'),
        composerNormal: document.getElementById('chatComposerNormal'),
        composerRec: document.getElementById('chatComposerRec'),
        dock: document.getElementById('chatDock'),
        frame: document.getElementById('chatFrame'),
        sendBtn: document.getElementById('chatSendBtn'),
        micBtn: document.getElementById('chatMicBtn'),
        banner: document.getElementById('chatBanner'),
        recordingTimer: document.getElementById('chatRecordingTimer'),
        recDiscard: document.getElementById('chatRecDiscard'),
        recHint: document.getElementById('chatRecHint'),
        voiceSend: document.getElementById('chatVoiceSendBtn'),
        scrollBtn: document.getElementById('chatScrollBtn'),
        scrollBtnLabel: document.getElementById('chatScrollBtnLabel'),
        statusText: document.getElementById('chatStatusText'),
        unreadPill: document.getElementById('chatUnreadPill'),
        quickReplies: document.getElementById('chatQuickReplies'),
    };

    function t(key) {
        return (cfg.labels && cfg.labels[key]) || key;
    }

    function escapeHtml(value) {
        var div = document.createElement('div');
        div.textContent = value == null ? '' : String(value);
        return div.innerHTML;
    }

    function localeTime(date) {
        return date.toLocaleTimeString(cfg.locale === 'en' ? 'en-GB' : 'fr-FR', {
            hour: '2-digit',
            minute: '2-digit',
        });
    }

    function parseTs(msg) {
        var d = new Date(msg.created_at || '');
        return isNaN(d.getTime()) ? Date.now() : d.getTime();
    }

    function showBanner(message, type) {
        if (!els.banner) return;
        els.banner.hidden = !message;
        els.banner.className = 'drv-chat-banner' + (type ? ' is-' + type : '');
        els.banner.textContent = message;
    }

    function formatDuration(sec) {
        var s = Math.max(0, parseInt(sec, 10) || 0);
        var m = Math.floor(s / 60);
        var r = s % 60;
        return m + ':' + String(r).padStart(2, '0');
    }

    function rowClass(msg) {
        if (msg.is_system) return 'is-system';
        return msg.is_mine ? 'is-mine' : 'is-theirs';
    }

    function isNearBottom() {
        if (!els.messages) return true;
        return els.messages.scrollHeight - els.messages.scrollTop - els.messages.clientHeight < 72;
    }

    function scrollToBottom(smooth) {
        if (!els.messages) return;
        var top = els.messages.scrollHeight;
        if (smooth && 'scrollTo' in els.messages) {
            els.messages.scrollTo({ top: top, behavior: 'smooth' });
        } else {
            els.messages.scrollTop = top;
        }
        state.newWhileScrolled = 0;
        updateJumpBtn();
    }

    function updateJumpBtn() {
        if (!els.scrollBtn) return;
        var show = !isNearBottom() || state.newWhileScrolled > 0;
        els.scrollBtn.hidden = !show;
        els.scrollBtn.classList.toggle('is-new', state.newWhileScrolled > 0);
        if (els.scrollBtnLabel) {
            els.scrollBtnLabel.textContent = state.newWhileScrolled > 0
                ? t('chat_new_messages').replace('%d', String(state.newWhileScrolled))
                : t('chat_scroll_bottom');
        }
    }

    function toggleEmptyState() {
        if (!els.empty || !els.messages) return;
        var hasMessages = state.knownIds.size > 0;
        els.empty.hidden = hasMessages;
    }

    function updateComposerMode() {
        var hasText = !!(els.input && els.input.value.trim());
        if (els.sendBtn) els.sendBtn.hidden = !hasText;
        if (els.micBtn) els.micBtn.hidden = hasText;
    }

    function setSyncing(syncing) {
        if (!els.statusText) return;
        els.statusText.classList.toggle('is-syncing', syncing);
        els.statusText.innerHTML = syncing
            ? '<i class="fa-solid fa-circle" aria-hidden="true"></i> ' + escapeHtml(t('chat_status_syncing'))
            : '<i class="fa-solid fa-circle" aria-hidden="true"></i> ' + escapeHtml(t('chat_status_live'));
    }

    function updateUnread(unread) {
        if (!els.unreadPill) return;
        var n = parseInt(unread, 10) || 0;
        els.unreadPill.hidden = n <= 0;
        els.unreadPill.textContent = String(n);
    }

    function canGroup(prev, next) {
        if (!prev || !next) return false;
        if (prev.is_system || next.is_system) return false;
        if (rowClass(prev) !== rowClass(next)) return false;
        return Math.abs(parseTs(next) - parseTs(prev)) < GROUP_GAP_MS;
    }

    function buildRowMeta(msg, prevMsg, nextMsg) {
        var groupedWithPrev = canGroup(prevMsg, msg);
        var groupedWithNext = canGroup(msg, nextMsg);
        return {
            msg: msg,
            groupedWithPrev: groupedWithPrev,
            groupedWithNext: groupedWithNext,
        };
    }

    function ensureDateDivider(dateKey, dateLabel, fragment) {
        if (!dateKey || state.dateKeys.has(dateKey)) return;
        state.dateKeys.add(dateKey);
        var div = document.createElement('div');
        div.className = 'drv-chat-day-divider';
        div.dataset.dateKey = dateKey;
        div.innerHTML = '<span>' + escapeHtml(dateLabel || dateKey) + '</span>';
        fragment.appendChild(div);
    }

    function buildVoicePlayer(msg) {
        var voice = document.createElement('div');
        voice.className = 'drv-chat-voice';
        voice.innerHTML =
            '<button type="button" class="drv-chat-voice-btn" aria-label="Play">' +
                '<i class="fa-solid fa-play" aria-hidden="true"></i>' +
            '</button>' +
            '<div class="drv-chat-voice-track">' +
                '<div class="drv-chat-voice-progress"><i></i></div>' +
                '<div class="drv-chat-voice-meta">' +
                    '<span>' + escapeHtml(t('chat_voice_note')) + '</span>' +
                    '<span class="drv-chat-voice-time">' + escapeHtml(formatDuration(msg.media_duration_sec || 0)) + '</span>' +
                '</div>' +
            '</div>' +
            '<audio preload="none" src="' + escapeHtml(msg.media_url) + '"></audio>';
        return voice;
    }

    function renderRow(item) {
        var msg = item.msg;
        var row = document.createElement('div');
        row.className = 'drv-chat-row ' + rowClass(msg);
        row.dataset.id = String(msg.id);

        if (item.groupedWithPrev) row.classList.add('is-grouped');
        if (!item.groupedWithNext) row.classList.add('is-last-in-group');
        if (msg.pending) row.classList.add('is-pending');

        if (!msg.is_mine && !msg.is_system) {
            var avatar = document.createElement('div');
            avatar.className = 'drv-chat-row-avatar';
            avatar.innerHTML = '<i class="fa-solid fa-headset" aria-hidden="true"></i>';
            row.appendChild(avatar);
        }

        var bubble = document.createElement('div');
        bubble.className = 'drv-chat-bubble';
        var body = document.createElement('div');
        body.className = 'drv-chat-bubble-body';

        if (msg.message_type === 'voice' && msg.media_url) {
            body.appendChild(buildVoicePlayer(msg));
        } else {
            body.textContent = msg.body || '';
        }

        var foot = document.createElement('div');
        foot.className = 'drv-chat-bubble-foot';
        var time = msg.time_label || msg.relative_label || '';
        foot.innerHTML = '<span>' + escapeHtml(time) + '</span>';

        if (msg.is_mine && !msg.pending) {
            var tick = document.createElement('span');
            tick.className = 'drv-chat-read-tick' + (msg.is_read ? ' is-read' : '');
            tick.innerHTML = '<i class="fa-solid fa-check-double" aria-hidden="true"></i>';
            foot.appendChild(tick);
        }
        if (msg.pending) {
            foot.innerHTML += '<span>· ' + escapeHtml(t('chat_pending')) + '</span>';
        }

        bubble.appendChild(body);
        if (!item.groupedWithNext || msg.is_system) {
            bubble.appendChild(foot);
        }
        row.appendChild(bubble);
        return row;
    }

    function ingestMessages(list, scroll) {
        if (!els.messages || !Array.isArray(list) || !list.length) return;

        var fresh = list.filter(function (msg) {
            return msg && msg.id && !state.knownIds.has(String(msg.id));
        });
        if (!fresh.length) return;

        var wasNearBottom = isNearBottom();
        var incomingOthers = 0;
        var fragment = document.createDocumentFragment();
        var prevMsg = state.lastMsg;

        fresh.forEach(function (msg, index) {
            var nextMsg = index < fresh.length - 1 ? fresh[index + 1] : null;
            var item = buildRowMeta(msg, prevMsg, nextMsg);

            // Update previous row in DOM if it should now group with this message
            if (item.groupedWithPrev && prevMsg && els.messages) {
                var prevNode = els.messages.querySelector('[data-id="' + prevMsg.id + '"]');
                if (prevNode) {
                    prevNode.classList.add('is-grouped');
                    prevNode.classList.remove('is-last-in-group');
                    var prevFoot = prevNode.querySelector('.drv-chat-bubble-foot');
                    if (prevFoot) prevFoot.remove();
                }
            }

            ensureDateDivider(msg.date_key, msg.date_label, fragment);
            fragment.appendChild(renderRow(item));
            state.knownIds.add(String(msg.id));
            if (typeof msg.id === 'number' && msg.id > state.lastId) state.lastId = msg.id;
            if (!msg.is_mine && !msg.pending) incomingOthers++;
            prevMsg = msg;
            state.lastMsg = msg;
        });

        els.messages.appendChild(fragment);
        toggleEmptyState();

        if (scroll !== false && (wasNearBottom || fresh.some(function (m) { return m.is_mine || m.pending; }))) {
            requestAnimationFrame(function () { scrollToBottom(true); });
        } else if (incomingOthers > 0) {
            state.newWhileScrolled += incomingOthers;
            updateJumpBtn();
        }
    }

    function replacePending(tempId, realMsg) {
        var node = els.messages && els.messages.querySelector('[data-id="' + tempId + '"]');
        state.knownIds.delete(String(tempId));
        if (node) node.remove();
        ingestMessages([realMsg], true);
    }

    function removePending(tempId) {
        var node = els.messages && els.messages.querySelector('[data-id="' + tempId + '"]');
        if (node) node.remove();
        state.knownIds.delete(String(tempId));
        toggleEmptyState();
    }

    function fetchJson(url, options) {
        var opts = Object.assign({ credentials: 'same-origin' }, options || {});
        return fetch(url, opts).then(function (res) {
            return res.json();
        });
    }

    function markRead() {
        fetch(cfg.api.markRead, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ thread_id: state.threadId }),
        }).catch(function () {});
    }

    function loadMessages(afterId) {
        if (!state.isVisible) return Promise.resolve();

        if (state.pollAbort) state.pollAbort.abort();
        state.pollAbort = new AbortController();

        var url = cfg.api.messages + '&thread_id=' + encodeURIComponent(state.threadId);
        if (afterId) url += '&after_id=' + encodeURIComponent(afterId);

        setSyncing(true);
        return fetch(url, { credentials: 'same-origin', signal: state.pollAbort.signal })
            .then(function (res) { return res.json(); })
            .then(function (payload) {
                if (!payload || !payload.success) {
                    throw new Error((payload && payload.error) || 'load_failed');
                }
                ingestMessages(payload.data || [], afterId == null);
                if (payload.stats) updateUnread(payload.stats.unread);
                if (!afterId && state.lastId > 0) markRead();
            })
            .catch(function (err) {
                if (err && err.name === 'AbortError') return;
            })
            .finally(function () {
                setSyncing(false);
                state.pollAbort = null;
            });
    }

    function sendText(body) {
        body = (body || '').trim();
        if (!body) return;

        var tempId = 'pending-' + (++state.pendingSeq);
        var now = new Date();
        var pendingMsg = {
            id: tempId,
            pending: true,
            is_mine: true,
            message_type: 'text',
            body: body,
            created_at: now.toISOString(),
            time_label: localeTime(now),
            date_key: now.toISOString().slice(0, 10),
            date_label: '',
        };

        ingestMessages([pendingMsg], true);
        if (els.input) {
            els.input.value = '';
            autosizeInput();
            updateComposerMode();
        }
        if (els.sendBtn) els.sendBtn.disabled = true;

        fetch(cfg.api.send, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ thread_id: state.threadId, body: body }),
        })
            .then(function (res) { return res.json(); })
            .then(function (payload) {
                if (!payload || !payload.success) throw new Error('send_failed');
                if (payload.data) replacePending(tempId, payload.data);
            })
            .catch(function () {
                removePending(tempId);
                showBanner(t('chat_error'), 'error');
            })
            .finally(function () {
                if (els.sendBtn) els.sendBtn.disabled = false;
            });
    }

    function autosizeInput() {
        if (!els.input) return;
        els.input.style.height = 'auto';
        els.input.style.height = Math.min(els.input.scrollHeight, 108) + 'px';
    }

    function setRecordingUI(active) {
        if (els.composerNormal) els.composerNormal.hidden = active;
        if (els.composerRec) els.composerRec.hidden = !active;
        if (els.dock) els.dock.classList.toggle('is-recording', active);
        if (els.frame) els.frame.classList.toggle('is-recording', active);
        if (!active && els.composerRec) {
            els.composerRec.classList.remove('is-cancel-ready');
        }
    }

    function setCancelReady(ready) {
        state.recordCancelReady = ready;
        if (els.composerRec) els.composerRec.classList.toggle('is-cancel-ready', ready);
        if (els.recHint) {
            els.recHint.textContent = ready
                ? t('chat_voice_cancel')
                : t('chat_voice_release_send');
        }
    }

    function updateRecordTimer() {
        if (!els.recordingTimer) return;
        var elapsed = Math.floor((Date.now() - state.recordStartedAt) / 1000);
        els.recordingTimer.textContent = formatDuration(elapsed);
    }

    function startRecording() {
        if (state.recording || !navigator.mediaDevices || !window.MediaRecorder) {
            showBanner(t('chat_voice_unsupported'), 'error');
            return Promise.reject();
        }
        if (els.input && els.input.value.trim()) {
            return Promise.reject();
        }

        return navigator.mediaDevices.getUserMedia({ audio: true })
            .then(function (stream) {
                state.chunks = [];
                var mime = MediaRecorder.isTypeSupported('audio/webm;codecs=opus')
                    ? 'audio/webm;codecs=opus'
                    : (MediaRecorder.isTypeSupported('audio/webm') ? 'audio/webm' : '');
                state.mediaRecorder = mime
                    ? new MediaRecorder(stream, { mimeType: mime })
                    : new MediaRecorder(stream);
                state.mediaRecorder.ondataavailable = function (e) {
                    if (e.data && e.data.size > 0) state.chunks.push(e.data);
                };
                state.mediaRecorder.start();
                state.recording = true;
                state.recordCancelReady = false;
                state.recordStartedAt = Date.now();
                setRecordingUI(true);
                if (els.micBtn) els.micBtn.classList.add('is-recording', 'is-pressed');
                state.recordTimer = setInterval(updateRecordTimer, 200);
                updateRecordTimer();
            })
            .catch(function () {
                showBanner(t('chat_mic_denied'), 'error');
                throw new Error('mic_denied');
            });
    }

    function stopRecording(cancel) {
        if (!state.recording) return Promise.resolve(null);

        clearInterval(state.recordTimer);
        state.recordTimer = null;
        state.recording = false;
        state.recordLocked = false;
        setRecordingUI(false);
        setCancelReady(false);
        if (els.micBtn) els.micBtn.classList.remove('is-recording', 'is-pressed');

        return new Promise(function (resolve) {
            var recorder = state.mediaRecorder;
            if (!recorder) {
                resolve(null);
                return;
            }
            var stream = recorder.stream || null;
            recorder.onstop = function () {
                if (stream) stream.getTracks().forEach(function (tr) { tr.stop(); });
                var blob = null;
                if (!cancel && state.chunks.length) {
                    blob = new Blob(state.chunks, { type: recorder.mimeType || 'audio/webm' });
                }
                state.chunks = [];
                state.mediaRecorder = null;
                resolve(blob);
            };
            try {
                recorder.stop();
            } catch (e) {
                resolve(null);
            }
        });
    }

    function finishRecording(shouldCancel) {
        if (!state.recording || state.recordLocked) return;
        state.recordLocked = true;

        var duration = Date.now() - state.recordStartedAt;
        var cancel = shouldCancel || duration < MIN_RECORD_MS;

        stopRecording(cancel).then(function (blob) {
            if (blob && !cancel) {
                uploadVoice(blob);
            }
        });
    }

    function onRecordPointerMove(e) {
        if (!state.recording || state.recordPointerId !== e.pointerId) return;
        var deltaX = e.clientX - state.recordStartX;
        setCancelReady(deltaX < -CANCEL_SLIDE_PX);
    }

    function onRecordPointerUp(e) {
        if (state.recordPointerId !== e.pointerId) return;
        document.removeEventListener('pointermove', onRecordPointerMove);
        document.removeEventListener('pointerup', onRecordPointerUp);
        document.removeEventListener('pointercancel', onRecordPointerUp);
        state.recordPointerId = null;

        var duration = Date.now() - state.recordStartedAt;
        if (state.recordCancelReady) {
            finishRecording(true);
            return;
        }
        if (duration < MIN_RECORD_MS) {
            if (els.recHint) {
                els.recHint.textContent = t('chat_voice_send');
            }
            return;
        }
        finishRecording(false);
    }

    function bindMicInteraction() {
        if (!els.micBtn) return;

        els.micBtn.addEventListener('pointerdown', function (e) {
            if (state.recording || (els.input && els.input.value.trim())) return;
            e.preventDefault();
            state.recordPointerId = e.pointerId;
            state.recordStartX = e.clientX;
            state.recordStartY = e.clientY;
            if (els.micBtn.setPointerCapture) {
                try { els.micBtn.setPointerCapture(e.pointerId); } catch (err) {}
            }
            startRecording().then(function () {
                document.addEventListener('pointermove', onRecordPointerMove);
                document.addEventListener('pointerup', onRecordPointerUp);
                document.addEventListener('pointercancel', onRecordPointerUp);
            }).catch(function () {
                state.recordPointerId = null;
            });
        });

        // Tap without hold on desktop — pointerdown already started recording
        els.micBtn.addEventListener('click', function (e) {
            e.preventDefault();
        });
    }

    function uploadVoice(blob) {
        if (!blob) return;
        var durationSec = Math.max(1, Math.round((Date.now() - state.recordStartedAt) / 1000));
        var form = new FormData();
        form.append('thread_id', String(state.threadId));
        form.append('duration_sec', String(durationSec));
        form.append('voice', blob, 'voice-note.webm');

        if (els.voiceSend) els.voiceSend.disabled = true;
        fetch(cfg.api.voice, { method: 'POST', credentials: 'same-origin', body: form })
            .then(function (res) { return res.json(); })
            .then(function (payload) {
                if (!payload || !payload.success) throw new Error('upload_failed');
                if (payload.data) ingestMessages([payload.data], true);
            })
            .catch(function () {
                showBanner(t('chat_upload_failed'), 'error');
            })
            .finally(function () {
                if (els.voiceSend) els.voiceSend.disabled = false;
            });
    }

    function handleVoiceClick(btn) {
        var wrap = btn.closest('.drv-chat-voice');
        if (!wrap) return;
        var audio = wrap.querySelector('audio');
        var bar = wrap.querySelector('.drv-chat-voice-progress i');
        var timeEl = wrap.querySelector('.drv-chat-voice-time');
        if (!audio) return;

        if (state.activeAudio && state.activeAudio !== audio) {
            state.activeAudio.pause();
            var prev = state.activeAudio.closest('.drv-chat-voice');
            if (prev) {
                prev.classList.remove('is-playing');
                var prevBtn = prev.querySelector('.drv-chat-voice-btn');
                if (prevBtn) prevBtn.innerHTML = '<i class="fa-solid fa-play" aria-hidden="true"></i>';
            }
        }

        if (audio.paused) {
            state.activeAudio = audio;
            audio.play().catch(function () {});
            wrap.classList.add('is-playing');
            btn.innerHTML = '<i class="fa-solid fa-pause" aria-hidden="true"></i>';

            audio.ontimeupdate = function () {
                if (!audio.duration) return;
                if (bar) bar.style.width = ((audio.currentTime / audio.duration) * 100) + '%';
                if (timeEl) {
                    timeEl.textContent = formatDuration(Math.floor(audio.currentTime)) + ' / ' +
                        formatDuration(Math.floor(audio.duration));
                }
            };
            audio.onended = function () {
                wrap.classList.remove('is-playing');
                btn.innerHTML = '<i class="fa-solid fa-play" aria-hidden="true"></i>';
                if (bar) bar.style.width = '0%';
            };
        } else {
            audio.pause();
            wrap.classList.remove('is-playing');
            btn.innerHTML = '<i class="fa-solid fa-play" aria-hidden="true"></i>';
        }
    }

    function onScroll() {
        if (state.scrollRaf) return;
        state.scrollRaf = requestAnimationFrame(function () {
            state.scrollRaf = 0;
            updateJumpBtn();
        });
    }

    function schedulePoll() {
        if (state.pollTimer) clearInterval(state.pollTimer);
        state.pollTimer = setInterval(function () {
            if (state.isVisible && state.lastId > 0) {
                loadMessages(state.lastId);
            }
        }, POLL_MS);
    }

    function bindEvents() {
        if (els.composer) {
            els.composer.addEventListener('submit', function (e) {
                e.preventDefault();
                sendText(els.input && els.input.value);
            });
        }

        if (els.input) {
            els.input.addEventListener('input', function () {
                autosizeInput();
                updateComposerMode();
            });
            els.input.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    sendText(els.input.value);
                }
            });
        }

        if (els.micBtn) {
            bindMicInteraction();
        }

        if (els.recDiscard) {
            els.recDiscard.addEventListener('click', function () {
                finishRecording(true);
            });
        }

        if (els.voiceSend) {
            els.voiceSend.addEventListener('click', function () {
                finishRecording(false);
            });
        }

        if (els.scrollBtn) els.scrollBtn.addEventListener('click', function () { scrollToBottom(true); });
        if (els.messages) els.messages.addEventListener('scroll', onScroll, { passive: true });

        if (els.messages) {
            els.messages.addEventListener('click', function (e) {
                var btn = e.target.closest('.drv-chat-voice-btn');
                if (btn) handleVoiceClick(btn);
            });
        }

        if (els.quickReplies) {
            els.quickReplies.addEventListener('click', function (e) {
                var chip = e.target.closest('.drv-chat-quick-chip');
                if (!chip) return;
                sendText(chip.getAttribute('data-text') || '');
            });
        }

        document.addEventListener('visibilitychange', function () {
            state.isVisible = !document.hidden;
            if (state.isVisible && state.lastId > 0) {
                loadMessages(state.lastId);
            }
        });
    }

    function init() {
        bindEvents();
        autosizeInput();
        updateComposerMode();
        ingestMessages(cfg.initialMessages || [], true);
        updateUnread((cfg.initialStats && cfg.initialStats.unread) || 0);
        toggleEmptyState();
        schedulePoll();
        requestAnimationFrame(function () { scrollToBottom(false); });
    }

    init();
})();
