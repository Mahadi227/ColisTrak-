/**
 * ColisTrak Admin — Notifications inbox (dynamic feed + detail drawer)
 */
(function () {
    'use strict';

    var cfg = window.__COLISTRAK_NOTIFICATIONS__ || {};
    var apiUrl = cfg.apiUrl || '';
    var urls = cfg.urls || {};
    var state = { filter: 'all', q: '', items: [], activeId: null, searchTimer: null };

    function t(key) {
        return (cfg.labels && cfg.labels[key]) || key;
    }

    function escapeHtml(value) {
        var div = document.createElement('div');
        div.textContent = value == null ? '' : String(value);
        return div.innerHTML;
    }

    function showBanner(message, type) {
        var banner = document.getElementById('notifBanner');
        if (!banner) return;
        banner.hidden = false;
        banner.className = 'admin-parcels-banner' + (type ? ' is-' + type : '');
        banner.textContent = message;
    }

    function formatDate(value) {
        var d = new Date(value);
        if (isNaN(d.getTime())) return String(value);
        return d.toLocaleString(cfg.locale === 'en' ? 'en-GB' : 'fr-FR', {
            dateStyle: 'medium',
            timeStyle: 'short',
        });
    }

    function formatRelative(value) {
        var d = new Date(value);
        if (isNaN(d.getTime())) return String(value);
        var diff = Date.now() - d.getTime();
        var mins = Math.floor(diff / 60000);
        if (mins < 1) return t('notifications_relative_now');
        if (mins < 60) return t('notifications_relative_minutes').replace('%d', String(mins));
        var hours = Math.floor(mins / 60);
        if (hours < 24) return t('notifications_relative_hours').replace('%d', String(hours));
        var days = Math.floor(hours / 24);
        if (days < 7) return t('notifications_relative_days').replace('%d', String(days));
        return formatDate(value);
    }

    function categoryMeta(category) {
        var map = {
            parcel: { icon: 'fa-box', label: t('notifications_type_parcel'), pill: 'is-transit' },
            mission: { icon: 'fa-truck-fast', label: t('notifications_type_mission'), pill: 'is-pending' },
            payment: { icon: 'fa-credit-card', label: t('notifications_type_payment'), pill: 'is-delivered' },
            system: { icon: 'fa-gear', label: t('notifications_type_system'), pill: 'is-default' },
        };
        return map[category] || map.system;
    }

    function channelLabel(channel) {
        if (!channel) return '';
        var key = 'notifications_channel_' + String(channel).toLowerCase();
        return t(key) || channel;
    }

    function truncate(text, max) {
        var s = String(text || '');
        if (s.length <= max) return s;
        return s.slice(0, max - 1) + '…';
    }

    function dateGroupKey(value) {
        var d = new Date(value);
        if (isNaN(d.getTime())) return 'older';
        var now = new Date();
        var startToday = new Date(now.getFullYear(), now.getMonth(), now.getDate());
        var startYesterday = new Date(startToday);
        startYesterday.setDate(startYesterday.getDate() - 1);
        if (d >= startToday) return 'today';
        if (d >= startYesterday) return 'yesterday';
        return 'older';
    }

    function groupLabel(key) {
        if (key === 'today') return t('notifications_group_today');
        if (key === 'yesterday') return t('notifications_group_yesterday');
        return t('notifications_group_older');
    }

    function updateKpis(stats) {
        if (!stats) return;
        var map = {
            notifKpiTotal: stats.total || 0,
            notifKpiUnread: stats.unread || 0,
            notifKpiToday: stats.today || 0,
            notifKpiParcels: stats.parcels || 0,
        };
        Object.keys(map).forEach(function (id) {
            var el = document.getElementById(id);
            if (el) el.textContent = String(map[id]);
        });
        if (window.ColisTrakAdmin && window.ColisTrakAdmin.updateNotifBadge) {
            window.ColisTrakAdmin.updateNotifBadge(stats.unread || 0);
        }
    }

    function relatedUrl(item) {
        if (!item || !item.notifiable_id) return '';
        var cat = item.category || 'system';
        var base = urls[cat] || '';
        if (!base) return '';
        return base + (base.indexOf('?') >= 0 ? '&' : '?') + 'id=' + encodeURIComponent(item.notifiable_id);
    }

    function renderCard(n) {
        var unread = !(parseInt(n.is_read, 10));
        var meta = categoryMeta(n.category || 'system');
        return (
            '<button type="button" class="admin-notification-card' + (unread ? ' is-unread' : ' is-read') + '" data-id="' + n.id + '">' +
                '<span class="admin-notification-icon" aria-hidden="true"><i class="fa-solid ' + meta.icon + '"></i></span>' +
                '<span class="admin-notification-main">' +
                    '<span class="admin-notification-head">' +
                        '<strong>' + escapeHtml(n.title) + '</strong>' +
                        '<span class="admin-status-pill ' + meta.pill + '">' + escapeHtml(meta.label) + '</span>' +
                    '</span>' +
                    '<p>' + escapeHtml(truncate(n.message, 140)) + '</p>' +
                    '<span class="admin-notification-meta">' +
                        '<time datetime="' + escapeHtml(n.created_at || '') + '">' + escapeHtml(formatRelative(n.created_at)) + '</time>' +
                        (n.channel ? '<span class="admin-notif-channel-pill">' + escapeHtml(channelLabel(n.channel)) + '</span>' : '') +
                    '</span>' +
                '</span>' +
                (unread ? '<span class="admin-notification-dot" aria-hidden="true"></span>' : '') +
            '</button>'
        );
    }

    function renderList(items) {
        var list = document.getElementById('notifList');
        if (!list) return;

        if (!items.length) {
            list.innerHTML = '<div class="admin-parcels-empty admin-notif-empty">' +
                '<i class="fa-regular fa-bell-slash" aria-hidden="true"></i>' +
                '<p>' + escapeHtml(t('notifications_empty')) + '</p></div>';
            return;
        }

        var groups = { today: [], yesterday: [], older: [] };
        items.forEach(function (n) {
            groups[dateGroupKey(n.created_at)].push(n);
        });

        var html = '';
        ['today', 'yesterday', 'older'].forEach(function (key) {
            if (!groups[key].length) return;
            html += '<section class="admin-notif-group">' +
                '<h3 class="admin-notif-group-title">' + escapeHtml(groupLabel(key)) + '</h3>' +
                '<div class="admin-notifications-list">' +
                    groups[key].map(renderCard).join('') +
                '</div></section>';
        });

        list.innerHTML = html;
        list.querySelectorAll('.admin-notification-card').forEach(function (btn) {
            btn.addEventListener('click', function () {
                openDetail(parseInt(btn.getAttribute('data-id'), 10));
            });
        });
    }

    function openDrawer(id) {
        var el = document.getElementById(id);
        if (!el) return;
        el.classList.add('is-open');
        document.body.style.overflow = 'hidden';
    }

    function closeDrawer(id) {
        var el = document.getElementById(id);
        if (!el) return;
        el.classList.remove('is-open');
        if (!document.querySelector('.admin-drawer.is-open')) {
            document.body.style.overflow = '';
        }
    }

    function renderDetail(item) {
        if (!item) return;
        var meta = categoryMeta(item.category || 'system');
        var title = document.getElementById('notifDetailTitle');
        var icon = document.getElementById('notifDetailIcon');
        var category = document.getElementById('notifDetailCategory');
        var channel = document.getElementById('notifDetailChannel');
        var body = document.getElementById('notifDetailBody');
        var foot = document.getElementById('notifDetailFoot');
        var unread = !(parseInt(item.is_read, 10));
        var link = relatedUrl(item);

        if (title) title.textContent = item.title || '—';
        if (icon) icon.innerHTML = '<i class="fa-solid ' + meta.icon + '"></i>';
        if (category) {
            category.className = 'admin-status-pill ' + meta.pill;
            category.textContent = meta.label;
        }
        if (channel) {
            if (item.channel) {
                channel.hidden = false;
                channel.textContent = channelLabel(item.channel);
            } else {
                channel.hidden = true;
            }
        }
        if (body) {
            body.innerHTML =
                '<p class="admin-notif-detail-message">' + escapeHtml(item.message || '') + '</p>' +
                '<dl class="admin-notif-detail-meta">' +
                    '<div><dt>' + escapeHtml(t('notifications_received_at')) + '</dt><dd>' + escapeHtml(formatDate(item.created_at)) + '</dd></div>' +
                    (item.read_at ? '<div><dt>' + escapeHtml(t('notifications_read_at')) + '</dt><dd>' + escapeHtml(formatDate(item.read_at)) + '</dd></div>' : '') +
                    (item.notifiable_id ? '<div><dt>ID</dt><dd>#' + escapeHtml(String(item.notifiable_id)) + '</dd></div>' : '') +
                '</dl>';
        }
        if (foot) {
            var actions = '';
            if (link) {
                actions += '<a href="' + escapeHtml(link) + '" class="admin-parcels-primary">' +
                    '<i class="fa-solid fa-arrow-up-right-from-square"></i> ' + escapeHtml(t('notifications_view_related')) + '</a>';
            }
            if (unread) {
                actions += '<button type="button" class="admin-parcels-secondary" id="notifDetailMarkRead">' +
                    '<i class="fa-solid fa-check"></i> ' + escapeHtml(t('notifications_mark_read')) + '</button>';
            } else {
                actions += '<button type="button" class="admin-parcels-secondary" id="notifDetailMarkUnread">' +
                    '<i class="fa-solid fa-envelope"></i> ' + escapeHtml(t('notifications_mark_unread')) + '</button>';
            }
            foot.innerHTML = actions;
            foot.querySelector('#notifDetailMarkRead')?.addEventListener('click', function () {
                markRead(item.id, true);
            });
            foot.querySelector('#notifDetailMarkUnread')?.addEventListener('click', function () {
                markUnread(item.id);
            });
        }
    }

    async function openDetail(id) {
        state.activeId = id;
        try {
            var res = await fetch(apiUrl + '?action=get&id=' + encodeURIComponent(id), { credentials: 'same-origin' });
            var data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.error || t('notifications_error'));
            var item = data.notification;
            renderDetail(item);
            openDrawer('notifDetailDrawer');
            if (!(parseInt(item.is_read, 10))) {
                await markRead(id, false);
            }
        } catch (err) {
            showBanner(err.message || t('notifications_error'), 'error');
        }
    }

    async function fetchList() {
        var list = document.getElementById('notifList');
        try {
            var params = new URLSearchParams({
                action: 'list',
                filter: state.filter,
            });
            if (state.q) params.set('q', state.q);

            var res = await fetch(apiUrl + '?' + params.toString(), { credentials: 'same-origin' });
            var data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.error || t('notifications_error'));

            state.items = data.notifications || [];
            updateKpis(data.stats);
            renderList(state.items);
        } catch (err) {
            if (list) {
                list.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(err.message || t('notifications_error')) + '</div>';
            }
            showBanner(err.message || t('notifications_error'), 'error');
        }
    }

    async function postAction(action, payload) {
        var res = await fetch(apiUrl + '?action=' + encodeURIComponent(action), {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload || {}),
        });
        var data = await res.json();
        if (!res.ok || !data.success) throw new Error(data.error || t('notifications_error'));
        return data;
    }

    async function markRead(id, refreshDetail) {
        try {
            var data = await postAction('mark_read', { id: id });
            updateKpis(data.stats);
            if (refreshDetail && data.notification) renderDetail(data.notification);
            await fetchList();
        } catch (err) {
            showBanner(err.message, 'error');
        }
    }

    async function markUnread(id) {
        try {
            var data = await postAction('mark_unread', { id: id });
            updateKpis(data.stats);
            if (data.notification) renderDetail(data.notification);
            await fetchList();
        } catch (err) {
            showBanner(err.message, 'error');
        }
    }

    async function markAllRead() {
        try {
            var data = await postAction('mark_all_read', {});
            updateKpis(data.stats);
            closeDrawer('notifDetailDrawer');
            await fetchList();
        } catch (err) {
            showBanner(err.message, 'error');
        }
    }

    function setActiveTab(filter) {
        state.filter = filter;
        document.querySelectorAll('#notifTabs [data-filter]').forEach(function (btn) {
            btn.classList.toggle('is-active', btn.getAttribute('data-filter') === filter);
        });
        fetchList();
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('#notifTabs [data-filter]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                setActiveTab(btn.getAttribute('data-filter') || 'all');
            });
        });

        document.getElementById('notifSearch')?.addEventListener('input', function (e) {
            clearTimeout(state.searchTimer);
            state.searchTimer = setTimeout(function () {
                state.q = (e.target.value || '').trim();
                fetchList();
            }, 280);
        });

        document.getElementById('notifRefreshBtn')?.addEventListener('click', fetchList);
        document.getElementById('notifMarkAllBtn')?.addEventListener('click', markAllRead);

        document.querySelectorAll('[data-drawer-close]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                closeDrawer(btn.getAttribute('data-drawer-close'));
            });
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeDrawer('notifDetailDrawer');
        });

        fetchList();
    });
})();
