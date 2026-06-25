(function () {
    'use strict';

    var cfg = window.__UCC__ || {};

    function renderThreads(threads) {
        var el = document.getElementById('uccDashThreads');
        if (!el) return;
        if (!threads || !threads.length) {
            el.innerHTML = '<li class="ucc-empty">' + UCC.label('comm_no_threads') + '</li>';
            return;
        }
        el.innerHTML = threads.map(function (t) {
            var badge = t.unread_count > 0 ? '<span class="ucc-badge">' + t.unread_count + '</span>' : '';
            return '<li><a class="ucc-thread-btn" href="chat.php?thread=' + t.id + '"><strong>' +
                escapeHtml(t.subject || UCC.label('comm_dispatch')) + badge + '</strong><span>' +
                escapeHtml(t.last_preview || '') + '</span></a></li>';
        }).join('');
    }

    function escapeHtml(v) {
        var d = document.createElement('div');
        d.textContent = v == null ? '' : String(v);
        return d.innerHTML;
    }

  function loadDashboard() {
        UCC.fetch('dashboard').then(function (res) {
            if (!res.success || !res.data) return;
            var d = res.data;
            var unread = document.getElementById('uccStatUnread');
            var threads = document.getElementById('uccStatThreads');
            var notifs = document.getElementById('uccStatNotifs');
            if (unread) unread.textContent = String(d.unread_messages || 0);
            if (threads) threads.textContent = String((d.threads || []).length);
            if (notifs) notifs.textContent = String((d.notifications || []).length);
            renderThreads(d.threads || []);
        });

        UCC.fetch('comm_summary').then(function (res) {
            if (!res.success || !res.data) return;
            var q = document.getElementById('uccStatQueue');
            var c = document.getElementById('uccStatActiveCalls');
            if (q) q.textContent = String(res.data.queue_waiting || 0);
            if (c) c.textContent = String(res.data.active_calls || 0);
        });
    }

    loadDashboard();
    setInterval(loadDashboard, 30000);
})();
