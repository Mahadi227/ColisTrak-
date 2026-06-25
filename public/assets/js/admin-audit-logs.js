/**
 * ColisTrak Admin — Audit logs
 */
(function () {
    'use strict';

    var cfg = window.__COLISTRAK_AUDIT_LOGS__ || {};
    var apiUrl = cfg.apiUrl || '';

    function t(key) {
        return (cfg.labels && cfg.labels[key]) || key;
    }

    function escapeHtml(value) {
        var div = document.createElement('div');
        div.textContent = value == null ? '' : String(value);
        return div.innerHTML;
    }

    function formatDate(value) {
        var d = new Date(value);
        if (isNaN(d.getTime())) return String(value);
        return d.toLocaleString(cfg.locale === 'en' ? 'en-GB' : 'fr-FR');
    }

    function summarizeChanges(oldVal, newVal) {
        try {
            var oldObj = oldVal ? JSON.parse(oldVal) : null;
            var newObj = newVal ? JSON.parse(newVal) : null;
            if (!oldObj && !newObj) return '—';
            return escapeHtml(JSON.stringify({ from: oldObj, to: newObj }));
        } catch (e) {
            return escapeHtml(String(newVal || oldVal || '—'));
        }
    }

    function showBanner(message, type) {
        var banner = document.getElementById('auditBanner');
        if (!banner) return;
        banner.hidden = false;
        banner.className = 'admin-parcels-banner' + (type ? ' is-' + type : '');
        banner.textContent = message;
    }

    function renderTable(rows) {
        var wrap = document.getElementById('auditTableWrap');
        if (!wrap) return;

        if (!rows.length) {
            wrap.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(t('audit_logs_empty')) + '</div>';
            return;
        }

        var body = rows.map(function (r) {
            return '<tr>' +
                '<td>' + escapeHtml(formatDate(r.created_at)) + '</td>' +
                '<td>' + escapeHtml(r.user_name || '—') + '</td>' +
                '<td><code>' + escapeHtml(r.action) + '</code></td>' +
                '<td>' + escapeHtml(r.auditable_type) + ' #' + escapeHtml(String(r.auditable_id)) + '</td>' +
                '<td class="admin-audit-changes">' + summarizeChanges(r.old_values, r.new_values) + '</td>' +
                '<td>' + escapeHtml(r.ip_address || '—') + '</td>' +
            '</tr>';
        }).join('');

        wrap.innerHTML =
            '<table class="admin-parcels-table">' +
                '<thead><tr>' +
                    '<th>' + escapeHtml(t('audit_logs_col_time')) + '</th>' +
                    '<th>' + escapeHtml(t('audit_logs_col_user')) + '</th>' +
                    '<th>' + escapeHtml(t('audit_logs_col_action')) + '</th>' +
                    '<th>' + escapeHtml(t('audit_logs_col_entity')) + '</th>' +
                    '<th>' + escapeHtml(t('audit_logs_col_changes')) + '</th>' +
                    '<th>' + escapeHtml(t('audit_logs_col_ip')) + '</th>' +
                '</tr></thead>' +
                '<tbody>' + body + '</tbody>' +
            '</table>';
    }

    async function fetchLogs() {
        var wrap = document.getElementById('auditTableWrap');
        var actionFilter = document.getElementById('auditActionFilter')?.value.trim() || '';
        var entityFilter = document.getElementById('auditEntityFilter')?.value.trim() || '';
        var q = document.getElementById('auditSearch')?.value.trim() || '';
        var url = apiUrl + '?action=audit';
        if (actionFilter) url += '&action_filter=' + encodeURIComponent(actionFilter);
        if (entityFilter) url += '&entity_type=' + encodeURIComponent(entityFilter);
        if (q) url += '&q=' + encodeURIComponent(q);

        try {
            var res = await fetch(url, { credentials: 'same-origin' });
            var data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.error || t('audit_logs_error'));
            renderTable(data.rows || []);
        } catch (err) {
            if (wrap) wrap.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(err.message || t('audit_logs_error')) + '</div>';
            showBanner(err.message || t('audit_logs_error'), 'error');
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.getElementById('auditRefreshBtn')?.addEventListener('click', fetchLogs);
        ['auditActionFilter', 'auditEntityFilter', 'auditSearch'].forEach(function (id) {
            document.getElementById(id)?.addEventListener('input', function () {
                clearTimeout(window.__auditSearchTimer);
                window.__auditSearchTimer = setTimeout(fetchLogs, 300);
            });
        });
        fetchLogs();
    });
})();
