(function () {
    'use strict';

    var state = { filter: '', threadId: null, driverId: null, messages: [], threads: [] };

    function escapeHtml(v) {
        var d = document.createElement('div');
        d.textContent = v == null ? '' : String(v);
        return d.innerHTML;
    }

    function loadInbox() {
        var params = {};
        if (state.filter) params.filter = state.filter;
        return UCC.fetch('dispatch_inbox', { params: params }).then(function (res) {
            if (!res.success || !res.data) return;
            var stats = res.data.stats || {};
            var total = document.getElementById('uccInboxTotal');
            var unread = document.getElementById('uccInboxUnread');
            var today = document.getElementById('uccInboxToday');
            if (total) total.textContent = String(stats.total || 0);
            if (unread) unread.textContent = String(stats.unread || 0);
            if (today) today.textContent = String(stats.active_today || 0);
            state.threads = res.data.threads || [];
            renderList(state.threads);
        });
    }

    function renderList(threads) {
        var el = document.getElementById('uccDispatchList');
        var q = (document.getElementById('uccDispatchSearch') || {}).value || '';
        q = q.trim().toLowerCase();
        if (!el) return;
        var filtered = threads.filter(function (t) {
            if (!q) return true;
            return (t.driver_name || t.subject || '').toLowerCase().indexOf(q) >= 0
                || (t.driver_phone || '').indexOf(q) >= 0;
        });
        if (!filtered.length) {
            el.innerHTML = '<li class="ucc-empty">—</li>';
            return;
        }
        el.innerHTML = filtered.map(function (t) {
            var active = state.threadId === t.id ? ' is-active' : '';
            var badge = t.unread_count > 0 ? ' <span class="ucc-badge">' + t.unread_count + '</span>' : '';
            var presence = t.presence === 'online' ? ' ucc-presence-online' : '';
            return '<li><button type="button" class="ucc-dispatch-item' + active + presence + '" data-id="' + t.id + '" data-driver="' + t.driver_id + '">' +
                '<strong>' + escapeHtml(t.driver_name || t.subject) + badge + '</strong>' +
                '<span>' + escapeHtml(t.last_preview || '') + '</span>' +
                '<small>' + escapeHtml(t.agency_name || '') + '</small></button></li>';
        }).join('');
        el.querySelectorAll('[data-id]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                openThread(
                    parseInt(btn.getAttribute('data-id'), 10),
                    parseInt(btn.getAttribute('data-driver'), 10),
                    btn.querySelector('strong').textContent
                );
            });
        });
    }

    function openThread(threadId, driverId, title) {
        state.threadId = threadId;
        state.driverId = driverId;
        var empty = document.getElementById('uccDispatchEmpty');
        var active = document.getElementById('uccDispatchActive');
        if (empty) empty.hidden = true;
        if (active) active.hidden = false;
        var nameEl = document.getElementById('uccDispatchDriverName');
        if (nameEl) nameEl.textContent = title || '—';
        loadMessages();
        loadContext();
        renderList(state.threads);
    }

    function loadMessages(afterId) {
        if (!state.threadId) return Promise.resolve();
        var params = { thread_id: state.threadId };
        if (afterId) params.after_id = afterId;
        return UCC.fetch('messages', { params: params }).then(function (res) {
            if (!res.success || !res.data) return;
            var incoming = res.data.messages || [];
            state.messages = afterId ? state.messages.concat(incoming) : incoming;
            renderMessages();
        });
    }

    function renderMessages() {
        var el = document.getElementById('uccDispatchMessages');
        if (!el) return;
        el.innerHTML = state.messages.map(function (m) {
            var mine = m.is_mine ? ' is-mine' : '';
            return '<div class="ucc-msg' + mine + '"><div class="ucc-msg-body">' +
                escapeHtml(m.body || m.preview || '') + '</div>' +
                '<time>' + escapeHtml(m.time_label || '') + '</time></div>';
        }).join('');
        el.scrollTop = el.scrollHeight;
    }

    function loadContext() {
        if (!state.threadId) return;
        UCC.fetch('dispatch_context', { params: { thread_id: state.threadId } }).then(function (res) {
            var body = document.getElementById('uccDispatchContextBody');
            var meta = document.getElementById('uccDispatchDriverMeta');
            if (!body || !res.success || !res.data) return;
            var u = res.data.user || {};
            var parcels = res.data.parcels || [];
            if (meta) meta.textContent = [u.phone, u.agency].filter(Boolean).join(' · ');
            body.innerHTML = '<p><strong>' + escapeHtml(u.name) + '</strong><br>' +
                escapeHtml(u.phone) + '<br>' + escapeHtml(u.agency) + '</p>' +
                '<h3>Colis</h3><ul>' + parcels.slice(0, 8).map(function (p) {
                    return '<li>' + escapeHtml(p.tracking_number) + ' — ' + escapeHtml(p.status) + '</li>';
                }).join('') + '</ul>';
        });
    }

    document.getElementById('uccDispatchFilters')?.querySelectorAll('[data-filter]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            state.filter = btn.getAttribute('data-filter') || '';
            document.querySelectorAll('#uccDispatchFilters .ucc-pill').forEach(function (p) {
                p.classList.toggle('is-active', p === btn);
            });
            loadInbox();
        });
    });

    var search = document.getElementById('uccDispatchSearch');
    if (search) search.addEventListener('input', function () { renderList(state.threads); });

    var claim = document.getElementById('uccDispatchClaim');
    if (claim) {
        claim.addEventListener('click', function () {
            if (!state.threadId) return;
            UCC.fetch('dispatch_claim', { method: 'POST', body: { thread_id: state.threadId } })
                .then(function () { loadInbox(); });
        });
    }

    var callBtn = document.getElementById('uccDispatchCall');
    if (callBtn) {
        callBtn.addEventListener('click', function () {
            if (state.driverId && UCC.WebRTC) {
                UCC.WebRTC.initiate(state.driverId, 'audio').catch(function () {});
            }
        });
    }

    var composer = document.getElementById('uccDispatchComposer');
    if (composer) {
        composer.addEventListener('submit', function (e) {
            e.preventDefault();
            var input = document.getElementById('uccDispatchInput');
            var body = input ? input.value.trim() : '';
            if (!body || !state.threadId) return;
            UCC.fetch('messages', { method: 'POST', body: { thread_id: state.threadId, body: body } })
                .then(function () {
                    if (input) input.value = '';
                    loadMessages();
                    loadInbox();
                });
        });
    }

    loadInbox();
    setInterval(function () {
        if (state.threadId) loadMessages(state.messages.length ? state.messages[state.messages.length - 1].id : null);
        loadInbox();
    }, 12000);
})();
