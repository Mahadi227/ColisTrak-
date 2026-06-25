(function () {
    'use strict';

    var cfg = window.__UCC__ || {};
    var state = { threadId: cfg.threadId || null, messages: [], pollTimer: null };

    var els = {
        threads: document.getElementById('uccThreads'),
        messages: document.getElementById('uccMessages'),
        empty: document.getElementById('uccChatEmpty'),
        active: document.getElementById('uccChatActive'),
        peerName: document.getElementById('uccPeerName'),
        input: document.getElementById('uccInput'),
        composer: document.getElementById('uccComposer'),
        app: document.getElementById('uccChatApp'),
    };

    function escapeHtml(v) {
        var d = document.createElement('div');
        d.textContent = v == null ? '' : String(v);
        return d.innerHTML;
    }

    function loadThreads() {
        return UCC.fetch('threads').then(function (res) {
            if (!res.success) return;
            renderThreadList(res.data || []);
        });
    }

    function renderThreadList(threads) {
        if (!els.threads) return;
        if (!threads.length) {
            els.threads.innerHTML = '<li class="ucc-empty">' + UCC.label('comm_no_threads') + '</li>';
            return;
        }
        els.threads.innerHTML = threads.map(function (t) {
            var active = state.threadId === t.id ? ' is-active' : '';
            var badge = t.unread_count > 0 ? ' <span class="ucc-badge">' + t.unread_count + '</span>' : '';
            return '<li><button type="button" class="ucc-thread-btn' + active + '" data-id="' + t.id + '">' +
                '<strong>' + escapeHtml(t.subject) + badge + '</strong>' +
                '<span>' + escapeHtml(t.last_preview || '') + '</span></button></li>';
        }).join('');

        els.threads.querySelectorAll('[data-id]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                openThread(parseInt(btn.getAttribute('data-id'), 10), btn.querySelector('strong').textContent);
            });
        });
    }

    function openThread(id, title) {
        state.threadId = id;
        if (els.empty) els.empty.hidden = true;
        if (els.active) els.active.hidden = false;
        if (els.peerName) els.peerName.textContent = title || UCC.label('comm_dispatch');
        if (els.app) els.app.classList.add('has-thread');
        loadMessages();
        startPoll();
    }

    function loadMessages(afterId) {
        if (!state.threadId) return Promise.resolve();
        var params = { thread_id: state.threadId };
        if (afterId) params.after_id = afterId;
        return UCC.fetch('messages', { params: params }).then(function (res) {
            if (!res.success || !res.data) return;
            var incoming = res.data.messages || [];
            if (afterId) {
                state.messages = state.messages.concat(incoming);
            } else {
                state.messages = incoming;
            }
            renderMessages();
        });
    }

    function renderMessages() {
        if (!els.messages) return;
        els.messages.innerHTML = state.messages.map(function (m) {
            var cls = m.is_mine ? 'is-mine' : 'is-theirs';
            var body = m.message_type === 'voice'
                ? '<i class="fa-solid fa-microphone"></i> Voice'
                : escapeHtml(m.body || '');
            return '<div class="ucc-msg ' + cls + '">' + body +
                '<div class="ucc-msg-meta">' + escapeHtml(m.time_label || '') + '</div></div>';
        }).join('');
        els.messages.scrollTop = els.messages.scrollHeight;
    }

    function sendMessage(text) {
        if (!state.threadId || !text.trim()) return;
        return UCC.fetch('messages', {
            method: 'POST',
            body: { thread_id: state.threadId, body: text.trim() },
        }).then(function (res) {
            if (res.success && res.data) {
                state.messages.push(res.data);
                renderMessages();
            }
        });
    }

    function startPoll() {
        stopPoll();
        state.pollTimer = setInterval(function () {
            if (!state.messages.length) {
                loadMessages();
                return;
            }
            var lastId = state.messages[state.messages.length - 1].id;
            loadMessages(lastId);
        }, 5000);
    }

    function stopPoll() {
        if (state.pollTimer) clearInterval(state.pollTimer);
    }

    if (els.composer) {
        els.composer.addEventListener('submit', function (e) {
            e.preventDefault();
            var text = els.input ? els.input.value : '';
            sendMessage(text).then(function () {
                if (els.input) els.input.value = '';
            });
        });
    }

    document.addEventListener('ucc:ws', function (ev) {
        var msg = ev.detail;
        if (msg && msg.type === 'message.new' && msg.payload && msg.payload.thread_id === state.threadId) {
            loadMessages(state.messages.length ? state.messages[state.messages.length - 1].id : null);
        }
    });

    loadThreads().then(function () {
        if (state.threadId) {
            openThread(state.threadId, UCC.label('comm_dispatch'));
        }
    });
})();
