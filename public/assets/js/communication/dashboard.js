(function () {
    'use strict';

    var cfg = window.__UCC__ || {};
    var refreshTimer = null;

    function escapeHtml(v) {
        var d = document.createElement('div');
        d.textContent = v == null ? '' : String(v);
        return d.innerHTML;
    }

    function relativeTime(iso) {
        if (!iso) return '';
        var then = new Date(iso).getTime();
        if (isNaN(then)) return String(iso);
        var diff = Math.max(0, Date.now() - then);
        var mins = Math.floor(diff / 60000);
        if (mins < 1) return cfg.locale === 'en' ? 'just now' : 'à l\'instant';
        if (mins < 60) return mins + (cfg.locale === 'en' ? ' min' : ' min');
        var hours = Math.floor(mins / 60);
        if (hours < 24) return hours + 'h';
        var days = Math.floor(hours / 24);
        return days + (cfg.locale === 'en' ? 'd' : 'j');
    }

    function notifLabel(type) {
        var map = {
            new_message: 'comm_notif_new_message',
            incoming_call: 'comm_notif_incoming_call',
            missed_call: 'comm_notif_missed_call',
            voice_note: 'comm_notif_voice_note',
            video_invite: 'comm_notif_video_invite',
            mention: 'comm_notif_mention',
        };
        return UCC.label(map[type] || 'comm_notifications');
    }

    function notifIcon(type) {
        var icons = {
            new_message: 'fa-envelope',
            incoming_call: 'fa-phone',
            missed_call: 'fa-phone-slash',
            voice_note: 'fa-microphone',
            video_invite: 'fa-video',
            mention: 'fa-at',
        };
        return icons[type] || 'fa-bell';
    }

    function callStatusClass(status) {
        if (status === 'answered' || status === 'completed') return 'is-ok';
        if (status === 'missed' || status === 'failed') return 'is-alert';
        return '';
    }

    function setText(id, value) {
        var el = document.getElementById(id);
        if (el) el.textContent = String(value);
    }

    function setUpdated() {
        var el = document.getElementById('uccDashUpdated');
        if (!el) return;
        var now = new Date();
        var time = now.toLocaleTimeString(cfg.locale === 'en' ? 'en-GB' : 'fr-FR', {
            hour: '2-digit',
            minute: '2-digit',
        });
        el.textContent = UCC.label('comm_dash_updated') + ' ' + time;
    }

    function updatePresence(presence) {
        var dot = document.getElementById('uccPresenceDot');
        if (!dot) return;
        var status = presence && presence.status ? String(presence.status) : 'online';
        dot.className = 'ucc-presence-dot is-' + status;
    }

    function renderThreads(threads) {
        var el = document.getElementById('uccDashThreads');
        if (!el) return;
        if (!threads || !threads.length) {
            el.innerHTML = '<li class="ucc-empty">' + escapeHtml(UCC.label('comm_no_threads')) + '</li>';
            return;
        }
        el.innerHTML = threads.slice(0, 8).map(function (t) {
            var badge = t.unread_count > 0
                ? '<span class="ucc-badge">' + t.unread_count + '</span>'
                : '';
            var when = t.last_message_at
                ? '<time class="ucc-thread-time">' + escapeHtml(relativeTime(t.last_message_at)) + '</time>'
                : '';
            var typeIcon = t.thread_type === 'dispatch' ? 'fa-truck' : 'fa-comment';
            return '<li><a class="ucc-thread-btn" href="chat.php?thread=' + t.id + '">' +
                '<span class="ucc-thread-row">' +
                '<i class="fa-solid ' + typeIcon + ' ucc-thread-type"></i>' +
                '<strong>' + escapeHtml(t.subject || UCC.label('comm_dispatch')) + badge + '</strong>' +
                when +
                '</span>' +
                '<span>' + escapeHtml(t.last_preview || '') + '</span>' +
                '</a></li>';
        }).join('');
    }

    function renderNotifications(notifs) {
        var el = document.getElementById('uccDashNotifs');
        if (!el) return;
        if (!notifs || !notifs.length) {
            el.innerHTML = '<li class="ucc-empty">' + escapeHtml(UCC.label('comm_no_notifications')) + '</li>';
            return;
        }
        el.innerHTML = notifs.slice(0, 8).map(function (n) {
            var href = n.thread_id ? 'chat.php?thread=' + n.thread_id : '#';
            return '<li><a class="ucc-notif-item" href="' + href + '">' +
                '<i class="fa-solid ' + notifIcon(n.event_type) + '"></i>' +
                '<div><strong>' + escapeHtml(notifLabel(n.event_type)) + '</strong>' +
                '<span>' + escapeHtml(relativeTime(n.created_at)) + '</span></div>' +
                '</a></li>';
        }).join('');
    }

    function renderCalls(calls) {
        var el = document.getElementById('uccDashCalls');
        if (!el) return;
        if (!calls || !calls.length) {
            el.innerHTML = '<li class="ucc-empty">' + escapeHtml(UCC.label('comm_no_calls')) + '</li>';
            return;
        }
        el.innerHTML = calls.slice(0, 6).map(function (c) {
            var dir = c.direction === 'outgoing'
                ? '<i class="fa-solid fa-arrow-up-right ucc-call-dir"></i>'
                : '<i class="fa-solid fa-arrow-down-left ucc-call-dir"></i>';
            return '<li class="ucc-call-item">' +
                dir +
                '<div class="ucc-call-main">' +
                '<strong>' + escapeHtml(c.peer_name || '—') + '</strong>' +
                '<span class="ucc-badge ' + callStatusClass(c.status) + '">' + escapeHtml(c.status || '') + '</span>' +
                '</div>' +
                '<time>' + escapeHtml(relativeTime(c.started_at || c.created_at)) + '</time>' +
                '</li>';
        }).join('');
    }

    function loadSla() {
        if (!cfg.canAnalytics) return;
        UCC.fetch('sla_status').then(function (res) {
            if (!res.success || !res.data) return;
            var d = res.data;
            var banner = document.getElementById('uccDashSlaBanner');
            var text = document.getElementById('uccDashSlaText');
            if (!banner || !text) return;
            if (!d.enabled) {
                banner.hidden = true;
                return;
            }
            banner.hidden = false;
            if (!d.healthy && d.alerts && d.alerts.length) {
                banner.className = 'ucc-sla-banner is-alert';
                text.innerHTML = d.alerts.map(function (a) {
                    return '<div>' + escapeHtml(a.message) + '</div>';
                }).join('');
            } else {
                banner.className = 'ucc-sla-banner is-ok';
                text.textContent = UCC.label('comm_sla_healthy');
            }
        });
    }

    function loadDashboard() {
        var btn = document.getElementById('uccDashRefresh');
        if (btn) btn.classList.add('is-loading');

        var dashReq = UCC.fetch('dashboard');
        var summaryReq = UCC.fetch('comm_summary');
        var callsReq = UCC.fetch('call_history', { params: { limit: 6 } });

        Promise.all([dashReq, summaryReq, callsReq]).then(function (results) {
            var dash = results[0];
            var summary = results[1];
            var calls = results[2];

            if (dash.success && dash.data) {
                var d = dash.data;
                var threads = d.threads || [];
                setText('uccStatUnread', d.unread_messages || 0);
                setText('uccStatThreads', threads.length);
                setText('uccStatNotifs', (d.notifications || []).length);
                renderThreads(threads);
                renderNotifications(d.notifications || []);
                updatePresence(d.presence);
            }

            if (summary.success && summary.data) {
                var s = summary.data;
                if (cfg.isStaff) setText('uccStatQueue', s.queue_waiting || 0);
                setText('uccStatActiveCalls', s.active_calls || 0);
                if (cfg.canDispatch) setText('uccStatDispatch', s.unread_dispatch || 0);
            }

            if (calls.success) {
                renderCalls(calls.data || []);
            }

            setUpdated();
            loadSla();
        }).catch(function () {
            var threadsEl = document.getElementById('uccDashThreads');
            if (threadsEl) {
                threadsEl.innerHTML = '<li class="ucc-empty">' + escapeHtml(UCC.label('comm_error')) + '</li>';
            }
        }).finally(function () {
            if (btn) btn.classList.remove('is-loading');
        });
    }

    document.getElementById('uccDashRefresh')?.addEventListener('click', function () {
        loadDashboard();
    });

    document.addEventListener('ucc:ws', function (ev) {
        var msg = ev.detail;
        if (!msg || !msg.type) return;
        if (msg.type === 'message.new' || msg.type === 'call.ringing' || msg.type === 'call.ended' || msg.type === 'notification.new') {
            loadDashboard();
        }
    });

    loadDashboard();
    refreshTimer = setInterval(loadDashboard, 30000);

    window.addEventListener('beforeunload', function () {
        if (refreshTimer) clearInterval(refreshTimer);
    });
})();
