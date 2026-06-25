/**
 * ColisTrak Admin — Agency network statistics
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

    function updateKpis(stats, ops) {
        var map = {
            kpiHubs: stats.hubs,
            kpiBranches: stats.branches,
            kpiStaff: stats.staff,
            kpiTotal: stats.total,
            kpiParcels: ops.total_parcels,
            kpiMissions: ops.missions_originated,
            kpiRevenue: Number(ops.revenue_est || 0).toLocaleString(),
            kpiIncidents: ops.active_incidents,
        };
        Object.keys(map).forEach(function (id) {
            var el = document.getElementById(id);
            if (el) el.textContent = map[id] != null ? String(map[id]) : '0';
        });
    }

    function renderTable(agencies) {
        var wrap = document.getElementById('statsTableWrap');
        if (!wrap) return;

        if (!agencies.length) {
            wrap.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(t('agencies_empty')) + '</div>';
            return;
        }

        var rows = agencies.map(function (a) {
            var m = a.metrics || {};
            return (
                '<tr>' +
                    '<td>' + escapeHtml(a.name) + '</td>' +
                    '<td><span class="admin-status-pill is-transit">' + escapeHtml(typeLabel(a.type)) + '</span></td>' +
                    '<td>' + escapeHtml(a.city || '—') + '</td>' +
                    '<td>' + escapeHtml(String(a.staff_count || 0)) + '</td>' +
                    '<td>' + escapeHtml(String(m.total_parcels || 0)) + '</td>' +
                    '<td>' + escapeHtml(String(m.missions_originated || 0)) + '</td>' +
                '</tr>'
            );
        }).join('');

        wrap.innerHTML =
            '<table class="admin-parcels-table">' +
                '<thead><tr>' +
                    '<th>' + escapeHtml(t('agencies_name')) + '</th>' +
                    '<th>' + escapeHtml(t('agencies_type')) + '</th>' +
                    '<th>' + escapeHtml(t('agencies_city')) + '</th>' +
                    '<th>' + escapeHtml(t('agencies_staff')) + '</th>' +
                    '<th>' + escapeHtml(t('agencies_kpi_parcels')) + '</th>' +
                    '<th>' + escapeHtml(t('agencies_kpi_missions')) + '</th>' +
                '</tr></thead>' +
                '<tbody>' + rows + '</tbody>' +
            '</table>';
    }

    async function fetchStats() {
        var btn = document.getElementById('statsRefreshBtn');
        if (btn) btn.querySelector('i')?.classList.add('fa-spin');

        try {
            var res = await fetch(apiUrl + '?action=stats', { credentials: 'same-origin' });
            var data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.error || t('agencies_error'));
            updateKpis(data.stats || {}, data.ops || {});
            renderTable(data.agencies || []);
        } catch (err) {
            showBanner(err.message || t('agencies_error'), 'error');
        } finally {
            if (btn) btn.querySelector('i')?.classList.remove('fa-spin');
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        if ((cfg.page || '') !== 'stats') return;
        document.getElementById('statsRefreshBtn')?.addEventListener('click', fetchStats);
        fetchStats();
    });
})();
