/**
 * ColisTrak Driver — Notifications hub
 */
(function () {
    'use strict';

    var cfg = window.__DRIVER_NOTIFICATIONS__ || {};
    var apiUrl = cfg.apiUrl || '';
    var state = { filter: 'all', q: '', items: [], activeId: null, searchTimer: null, refreshTimer: null };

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
        banner.hidden = !message;
        banner.className = 'drv-notif-banner' + (type ? ' is-' + type : '');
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
            parcel: { icon: 'fa-box', label: t('notifications_type_parcel'), cls: 'is-parcel' },
            mission: { icon: 'fa-truck-fast', label: t('notifications_type_mission'), cls: 'is-mission' },
            payment: { icon: 'fa-credit-card', label: t('notifications_type_parcel'), cls: 'is-parcel' },
            system: { icon: 'fa-gear', label: t('notifications_type_system'), cls: 'is-system' },
        };
        return map[category] || map.system;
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
            notifKpiMissions: stats.missions || 0,
        };
        Object.keys(map).forEach(function (id) {
            var el = document.getElementById(id);
            if (el) el.textContent = String(map[id]);
        });

        var badge = document.getElementById('notifHeroBadge');
        if (badge) {
            var unread = stats.unread || 0;
            badge.hidden = unread <= 0;
            badge.textContent = String(unread);
        }
    }

    function relatedUrl(item) {
        if (!item) return '';
        var cat = item.category || 'system';
        var base = (cfg.urls && cfg.urls[cat]) || (cfg.urls && cfg.urls.system) || '';
        if (!base) return '';
        if (item.notifiable_id && (cat === 'parcel' || cat === 'mission')) {
            return base + (base.indexOf('?') >= 0 ? '&' : '?') + 'id=' + encodeURIComponent(item.notifiable_id);
        }
        return base;
    }

    function renderCard(n) {
        var unread = !(parseInt(n.is_read, 10));
        var meta = categoryMeta(n.category || 'system');
        return (
            '<button type="button" class="drv-notif-card-btn' + (unread ? ' is-unread' : '') + ' ' + meta.cls + '" data-id="' + n.id + '">' +
                '<span class="drv-notif-card-icon" aria-hidden="true"><i class="fa-solid ' + meta.icon + '"></i></span>' +
                '<span class="drv-notif-card-main">' +
                    '<span class="drv-notif-card-head">' +
                        '<strong>' + escapeHtml(n.title) + '</strong>' +
                        '<span class="drv-notif-card-pill">' + escapeHtml(meta.label) + '</span>' +
                    '</span>' +
                    '<p class="drv-notif-card-message">' + escapeHtml(truncate(n.message, 120)) + '</p>' +
                    '<span class="drv-notif-card-meta">' + escapeHtml(formatRelative(n.created_at)) + '</span>' +
                '</span>' +
                (unread ? '<span class="drv-notif-card-dot" aria-hidden="true"></span>' : '') +
            '</button>'
        );
    }

    function renderList() {
        var list = document.getElementById('notifList');
        if (!list) return;

        if (!state.items.length) {
            list.innerHTML =
                '<div class="drv-notif-empty">' +
                    '<i class="fa-regular fa-bell-slash" aria-hidden="true"></i>' +
                    '<p>' + escapeHtml(t('notifications_empty')) + '</p>' +
                '</div>';
            return;
        }

        var groups = { today: [], yesterday: [], older: [] };
        state.items.forEach(function (n) {
            groups[dateGroupKey(n.created_at)].push(n);
        });

        var html = '';
        ['today', 'yesterday', 'older'].forEach(function (key) {
            if (!groups[key].length) return;
            html +=
                '<section class="drv-notif-group">' +
                    '<h3 class="drv-notif-group-title">' + escapeHtml(groupLabel(key)) + '</h3>' +
                    '<div class="drv-notif-list">' +
                        groups[key].map(renderCard).join('') +
                    '</div>' +
                '</section>';
        });

        list.innerHTML = html;

        list.querySelectorAll('.drv-notif-card-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = parseInt(btn.getAttribute('data-id'), 10);
                if (id > 0) openDetail(id);
            });
        });
    }

    function renderDetail(item) {
        var sheet = document.getElementById('notifDetailSheet');
        var title = document.getElementById('notifDetailTitle');
        var icon = document.getElementById('notifDetailIcon');
        var category = document.getElementById('notifDetailCategory');
        var body = document.getElementById('notifDetailBody');
        var foot = document.getElementById('notifDetailFoot');
        if (!sheet || !title || !body || !foot) return;

        var meta = categoryMeta(item.category || 'system');
        title.textContent = item.title || '—';
        if (icon) icon.innerHTML = '<i class="fa-solid ' + meta.icon + '"></i>';
        if (category) category.textContent = meta.label;

        body.innerHTML =
            '<p>' + escapeHtml(item.message || '') + '</p>' +
            '<dl class="drv-notif-sheet-meta">' +
                '<div><dt>' + escapeHtml(t('notifications_received_at')) + '</dt><dd>' + escapeHtml(formatDate(item.created_at)) + '</dd></div>' +
                (item.read_at ? '<div><dt>' + escapeHtml(t('notifications_read_at')) + '</dt><dd>' + escapeHtml(formatDate(item.read_at)) + '</dd></div>' : '') +
            '</dl>';

        var footHtml = '';
        var link = relatedUrl(item);
        if (link) {
            footHtml +=
                '<a href="' + escapeHtml(link) + '" class="drv-btn drv-btn-primary">' +
                    '<i class="fa-solid fa-arrow-up-right-from-square"></i> ' + escapeHtml(t('notifications_view_related')) +
                '</a>';
        }

        var unread = !(parseInt(item.is_read, 10));
        if (unread) {
            footHtml +=
                '<button type="button" class="drv-btn drv-btn-secondary" data-mark-read="' + item.id + '">' +
                    '<i class="fa-solid fa-check"></i> ' + escapeHtml(t('notifications_mark_read')) +
                '</button>';
        } else {
            footHtml +=
                '<button type="button" class="drv-btn drv-btn-secondary" data-mark-unread="' + item.id + '">' +
                    '<i class="fa-solid fa-envelope"></i> ' + escapeHtml(t('notifications_mark_unread')) +
                '</button>';
        }

        foot.innerHTML = footHtml;

        foot.querySelector('[data-mark-read]') && foot.querySelector('[data-mark-read]').addEventListener('click', function () {
            markRead(parseInt(item.id, 10), true);
        });
        foot.querySelector('[data-mark-unread]') && foot.querySelector('[data-mark-unread]').addEventListener('click', function () {
            markUnread(parseInt(item.id, 10), true);
        });

        sheet.hidden = false;
        document.body.style.overflow = 'hidden';
    }

    function closeSheet() {
        var sheet = document.getElementById('notifDetailSheet');
        if (!sheet) return;
        sheet.hidden = true;
        document.body.style.overflow = '';
        state.activeId = null;
    }

    function openDetail(id) {
        state.activeId = id;
        fetch(apiUrl + '?action=get&id=' + encodeURIComponent(id), {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (!data.success || !data.notification) throw new Error('load');
                renderDetail(data.notification);
                if (!(parseInt(data.notification.is_read, 10))) {
                    markRead(id, false);
                }
            })
            .catch(function () {
                showBanner(t('notifications_error'), 'error');
            });
    }

    function apiPost(action, payload) {
        return fetch(apiUrl + '?action=' + encodeURIComponent(action), {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify(payload || {}),
        }).then(function (res) { return res.json(); });
    }

    function markRead(id, refreshDetail) {
        return apiPost('mark_read', { id: id })
            .then(function (data) {
                if (!data.success) throw new Error('mark');
                state.items = state.items.map(function (n) {
                    if (parseInt(n.id, 10) === id) {
                        return Object.assign({}, n, { is_read: 1, read_at: data.notification ? data.notification.read_at : n.read_at });
                    }
                    return n;
                });
                renderList();
                updateKpis(data.stats);
                if (refreshDetail && data.notification) renderDetail(data.notification);
            })
            .catch(function () {
                showBanner(t('notifications_error'), 'error');
            });
    }

    function markUnread(id, refreshDetail) {
        return apiPost('mark_unread', { id: id })
            .then(function (data) {
                if (!data.success) throw new Error('mark');
                state.items = state.items.map(function (n) {
                    if (parseInt(n.id, 10) === id) {
                        return Object.assign({}, n, { is_read: 0, read_at: null });
                    }
                    return n;
                });
                renderList();
                updateKpis(data.stats);
                if (refreshDetail && data.notification) renderDetail(data.notification);
            })
            .catch(function () {
                showBanner(t('notifications_error'), 'error');
            });
    }

    function loadList() {
        var list = document.getElementById('notifList');
        if (!list || !cfg.moduleReady) return Promise.resolve();

        var params = new URLSearchParams({ action: 'list', filter: state.filter });
        if (state.q) params.set('q', state.q);

        return fetch(apiUrl + '?' + params.toString(), {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (!data.success) throw new Error('list');
                state.items = data.notifications || [];
                updateKpis(data.stats);
                renderList();
            })
            .catch(function () {
                list.innerHTML =
                    '<div class="drv-notif-empty">' + escapeHtml(t('notifications_error')) + '</div>';
                showBanner(t('notifications_error'), 'error');
            });
    }

    function markAllRead() {
        return apiPost('mark_all_read', {})
            .then(function (data) {
                if (!data.success) throw new Error('all');
                state.items = state.items.map(function (n) {
                    return Object.assign({}, n, { is_read: 1 });
                });
                renderList();
                updateKpis(data.stats);
                showBanner(t('notifications_mark_all_read'), 'success');
                if (state.activeId) closeSheet();
            })
            .catch(function () {
                showBanner(t('notifications_error'), 'error');
            });
    }

    function bindFilters() {
        document.querySelectorAll('#notifFilters .drv-notif-filter').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var filter = btn.getAttribute('data-filter') || 'all';
                state.filter = filter;
                document.querySelectorAll('#notifFilters .drv-notif-filter').forEach(function (b) {
                    var active = b === btn;
                    b.classList.toggle('is-active', active);
                    b.setAttribute('aria-selected', active ? 'true' : 'false');
                });
                loadList();
            });
        });
    }

    function bindSearch() {
        var input = document.getElementById('notifSearch');
        if (!input) return;
        input.addEventListener('input', function () {
            clearTimeout(state.searchTimer);
            state.searchTimer = setTimeout(function () {
                state.q = input.value.trim();
                loadList();
            }, 280);
        });
    }

    function bindSheet() {
        document.querySelectorAll('[data-sheet-close]').forEach(function (el) {
            el.addEventListener('click', closeSheet);
        });
    }

    function bindActions() {
        var markAll = document.getElementById('notifMarkAllBtn');
        if (markAll) {
            markAll.addEventListener('click', function () {
                markAll.disabled = true;
                markAllRead().finally(function () {
                    markAll.disabled = false;
                });
            });
        }

        var refresh = document.getElementById('notifRefreshBtn');
        if (refresh) {
            refresh.addEventListener('click', function () {
                refresh.classList.add('is-spinning');
                loadList().finally(function () {
                    setTimeout(function () { refresh.classList.remove('is-spinning'); }, 400);
                });
            });
        }
    }

    function init() {
        if (!cfg.moduleReady) return;

        bindFilters();
        bindSearch();
        bindSheet();
        bindActions();
        loadList();

        state.refreshTimer = setInterval(loadList, 60000);
        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) loadList();
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
