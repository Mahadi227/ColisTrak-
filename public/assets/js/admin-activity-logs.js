/**
 * ColisTrak Admin — Activity logs
 */
(function () {
    'use strict';

    var cfg = window.__COLISTRAK_ACTIVITY_LOGS__ || {};
    var apiUrl = cfg.apiUrl || '';

    function t(key) {
        return (cfg.labels && cfg.labels[key]) || key;
    }

    function escapeHtml(value) {
        var div = document.createElement('div');
        div.textContent = value == null ? '' : String(value);
        return div.innerHTML;
    }

    function levelLabel(level) {
        return t('log_level_' + level) || level;
    }

    function levelClass(level) {
        if (level === 'error') return 'is-alert';
        if (level === 'warning') return 'is-transit';
        return 'is-delivered';
    }

    function formatDate(value) {
        var d = new Date(value);
        if (isNaN(d.getTime())) return String(value);
        return d.toLocaleString(cfg.locale === 'en' ? 'en-GB' : 'fr-FR');
    }

    function showBanner(message, type) {
        var banner = document.getElementById('activityBanner');
        if (!banner) return;
        banner.hidden = false;
        banner.className = 'admin-parcels-banner' + (type ? ' is-' + type : '');
        banner.textContent = message;
    }

    function renderTable(rows) {
        var wrap = document.getElementById('activityTableWrap');
        if (!wrap) return;

        if (!rows.length) {
            wrap.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(t('activity_logs_empty')) + '</div>';
            return;
        }

        var body = rows.map(function (r) {
            return '<tr>' +
                '<td>' + escapeHtml(formatDate(r.created_at)) + '</td>' +
                '<td>' + escapeHtml(r.user_name || '—') + '</td>' +
                '<td><span class="admin-status-pill ' + levelClass(r.log_level) + '">' + escapeHtml(levelLabel(r.log_level)) + '</span></td>' +
                '<td>' + escapeHtml(r.description) + '</td>' +
                '<td>' + escapeHtml(r.ip_address || '—') + '</td>' +
            '</tr>';
        }).join('');

        wrap.innerHTML =
            '<table class="admin-parcels-table">' +
                '<thead><tr>' +
                    '<th>' + escapeHtml(t('activity_logs_col_time')) + '</th>' +
                    '<th>' + escapeHtml(t('activity_logs_col_user')) + '</th>' +
                    '<th>' + escapeHtml(t('activity_logs_col_level')) + '</th>' +
                    '<th>' + escapeHtml(t('activity_logs_col_message')) + '</th>' +
                    '<th>' + escapeHtml(t('activity_logs_col_ip')) + '</th>' +
                '</tr></thead>' +
                '<tbody>' + body + '</tbody>' +
            '</table>';
    }

    async function fetchLogs() {
        var wrap = document.getElementById('activityTableWrap');
        var level = document.getElementById('activityLevelFilter')?.value || '';
        var q = document.getElementById('activitySearch')?.value.trim() || '';
        var url = apiUrl + '?action=activity';
        if (level) url += '&level=' + encodeURIComponent(level);
        if (q) url += '&q=' + encodeURIComponent(q);

        try {
            var res = await fetch(url, { credentials: 'same-origin' });
            var data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.error || t('activity_logs_error'));
            renderTable(data.rows || []);
        } catch (err) {
            if (wrap) wrap.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(err.message || t('activity_logs_error')) + '</div>';
            showBanner(err.message || t('activity_logs_error'), 'error');
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.getElementById('activityRefreshBtn')?.addEventListener('click', fetchLogs);
        document.getElementById('activityLevelFilter')?.addEventListener('change', fetchLogs);
        document.getElementById('activitySearch')?.addEventListener('input', function () {
            clearTimeout(window.__activitySearchTimer);
            window.__activitySearchTimer = setTimeout(fetchLogs, 300);
        });
        fetchLogs();
    });
})();
