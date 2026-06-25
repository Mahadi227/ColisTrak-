/**
 * ColisTrak Admin — Agency performance ranking
 */
(function () {
    'use strict';

    var cfg = window.__COLISTRAK_AGENCIES__ || {};
    var apiUrl = cfg.apiUrl || '';

    function t(key) {
        return (cfg.labels && cfg.labels[key]) || key;
    }

    function escapeHtml(value) {
        var div = document.createElement('div');
        div.textContent = value == null ? '' : String(value);
        return div.innerHTML;
    }

    function typeLabel(type) {
        return (cfg.agencyTypeLabels && cfg.agencyTypeLabels[type]) || type;
    }

    function showBanner(message, type) {
        var banner = document.getElementById('agenciesBanner');
        if (!banner) return;
        banner.hidden = false;
        banner.className = 'admin-parcels-banner' + (type ? ' is-' + type : '');
        banner.textContent = message;
    }

    function renderTable(rows) {
        var wrap = document.getElementById('performanceTableWrap');
        if (!wrap) return;

        if (!rows.length) {
            wrap.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(t('agencies_empty')) + '</div>';
            return;
        }

        var html = rows.map(function (row, index) {
            var m = row.metrics || {};
            return (
                '<tr>' +
                    '<td><strong>#' + (index + 1) + '</strong></td>' +
                    '<td>' + escapeHtml(row.name) + '</td>' +
                    '<td><span class="admin-status-pill is-transit">' + escapeHtml(typeLabel(row.type)) + '</span></td>' +
                    '<td>' + escapeHtml(String(m.missions_originated || 0)) + '</td>' +
                    '<td>' + escapeHtml(String(m.total_parcels || 0)) + '</td>' +
                    '<td class="is-ok">' + Number(m.revenue_est || 0).toLocaleString() + '</td>' +
                    '<td class="is-alert">' + escapeHtml(String(m.active_incidents || 0)) + '</td>' +
                    '<td><strong>' + escapeHtml(String(row.score || 0)) + '</strong></td>' +
                '</tr>'
            );
        }).join('');

        wrap.innerHTML =
            '<table class="admin-parcels-table">' +
                '<thead><tr>' +
                    '<th>#</th>' +
                    '<th>' + escapeHtml(t('agencies_name')) + '</th>' +
                    '<th>' + escapeHtml(t('agencies_type')) + '</th>' +
                    '<th>' + escapeHtml(t('agencies_kpi_missions')) + '</th>' +
                    '<th>' + escapeHtml(t('agencies_kpi_parcels')) + '</th>' +
                    '<th>' + escapeHtml(t('agencies_kpi_revenue')) + '</th>' +
                    '<th>' + escapeHtml(t('agencies_kpi_incidents')) + '</th>' +
                    '<th>Score</th>' +
                '</tr></thead>' +
                '<tbody>' + html + '</tbody>' +
            '</table>';
    }

    async function fetchPerformance() {
        var btn = document.getElementById('performanceRefreshBtn');
        if (btn) btn.querySelector('i')?.classList.add('fa-spin');

        try {
            var res = await fetch(apiUrl + '?action=performance', { credentials: 'same-origin' });
            var data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.error || t('agencies_error'));
            renderTable(data.rows || []);
        } catch (err) {
            showBanner(err.message || t('agencies_error'), 'error');
        } finally {
            if (btn) btn.querySelector('i')?.classList.remove('fa-spin');
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        if ((cfg.page || '') !== 'performance') return;
        document.getElementById('performanceRefreshBtn')?.addEventListener('click', fetchPerformance);
        fetchPerformance();
    });
})();
