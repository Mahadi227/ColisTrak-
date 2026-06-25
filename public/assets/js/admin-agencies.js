/**
 * ColisTrak Admin — Agency network module
 */
(function () {
    'use strict';

    var cfg = window.__COLISTRAK_AGENCIES__ || {};
    var apiUrl = cfg.apiUrl || '';
    var allAgencies = [];
    var currentAgencyId = null;
    var canManage = !!cfg.canManage;

    function t(key) {
        return (cfg.labels && cfg.labels[key]) || key;
    }

    function typeLabel(type) {
        return (cfg.agencyTypeLabels && cfg.agencyTypeLabels[type]) || type;
    }

    function escapeHtml(value) {
        var div = document.createElement('div');
        div.textContent = value == null ? '' : String(value);
        return div.innerHTML;
    }

    function typeClass(type) {
        if (type === 'hub') return 'is-hub';
        if (type === 'branch') return 'is-branch';
        return 'is-partner';
    }

    function openModal(id) {
        var el = document.getElementById(id);
        if (el) el.classList.add('is-open');
    }

    function closeModal(id) {
        var el = document.getElementById(id);
        if (el) el.classList.remove('is-open');
    }

    function showBanner(message, type) {
        var banner = document.getElementById('agenciesBanner');
        if (!banner) return;
        banner.hidden = false;
        banner.className = 'admin-parcels-banner' + (type ? ' is-' + type : '');
        banner.textContent = message;
    }

    function hideBanner() {
        var banner = document.getElementById('agenciesBanner');
        if (banner) banner.hidden = true;
    }

    function updateNetworkKpis(stats) {
        if (!stats) return;
        var map = {
            kpiHubs: stats.hubs,
            kpiBranches: stats.branches,
            kpiStaff: stats.staff,
            kpiTotal: stats.total,
        };
        Object.keys(map).forEach(function (id) {
            var el = document.getElementById(id);
            if (el) el.textContent = map[id] != null ? String(map[id]) : '0';
        });
    }

    function populateParentDropdown() {
        var sel = document.getElementById('parentAgency');
        if (!sel) return;
        var hubs = allAgencies.filter(function (a) { return a.type === 'hub'; });
        sel.innerHTML = '<option value="">' + escapeHtml(t('agencies_parent_ph')) + '</option>';
        hubs.forEach(function (h) {
            var opt = document.createElement('option');
            opt.value = String(h.id);
            opt.textContent = h.name;
            sel.appendChild(opt);
        });
    }

    function agencyIdEq(a, b) {
        return Number(a) === Number(b);
    }

    function toggleParentField() {
        var typeSel = document.getElementById('agencyType');
        var parentGroup = document.getElementById('parentGroup');
        if (!typeSel || !parentGroup) return;
        parentGroup.hidden = typeSel.value === 'hub';
    }

    function renderDirectory() {
        var list = document.getElementById('agencyList');
        if (!list) return;

        if (!allAgencies.length) {
            list.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(t('agencies_empty')) + '</div>';
            return;
        }

        var hubs = allAgencies.filter(function (a) { return a.type === 'hub'; });
        var others = allAgencies.filter(function (a) { return a.type !== 'hub'; });
        var html = '';

        function card(a, indent) {
            var active = agencyIdEq(currentAgencyId, a.id) ? ' is-selected' : '';
            var indentClass = indent ? ' is-child' : '';
            return (
                '<button type="button" class="admin-agencies-card ' + typeClass(a.type) + active + indentClass + '" data-id="' + a.id + '">' +
                    '<div class="admin-agencies-card-top">' +
                        '<span class="admin-agencies-card-name">' + escapeHtml(a.name) + '</span>' +
                        '<span class="admin-status-pill ' + typeClass(a.type) + '">' + escapeHtml(typeLabel(a.type)) + '</span>' +
                    '</div>' +
                    '<div class="admin-agencies-card-meta">' +
                        '<span><i class="fa-solid fa-users"></i> ' + escapeHtml(String(a.staff_count || 0)) + '</span>' +
                        '<span><i class="fa-solid fa-location-dot"></i> ' + escapeHtml(a.city || '—') + '</span>' +
                        (a.code ? '<span class="admin-tracking-code">' + escapeHtml(a.code) + '</span>' : '') +
                    '</div>' +
                '</button>'
            );
        }

        hubs.forEach(function (hub) {
            html += card(hub, false);
            others.filter(function (b) { return Number(b.parent_agency_id) === Number(hub.id); })
                .forEach(function (child) { html += card(child, true); });
        });

        others.filter(function (b) { return !b.parent_agency_id; }).forEach(function (o) {
            if (o.type !== 'hub') html += card(o, false);
        });

        list.innerHTML = html;
        list.querySelectorAll('.admin-agencies-card').forEach(function (btn) {
            btn.addEventListener('click', function () {
                loadDetails(parseInt(btn.getAttribute('data-id'), 10));
            });
        });
    }

    function renderPlaceholder() {
        document.getElementById('detailTitle').textContent = t('agencies_detail');
        document.getElementById('detailSubtitle').textContent = t('agencies_select');
        var actions = document.getElementById('detailActions');
        if (actions) actions.hidden = true;
        document.getElementById('detailBody').innerHTML =
            '<div class="admin-agencies-placeholder">' +
                '<i class="fa-solid fa-hand-pointer" aria-hidden="true"></i>' +
                '<p>' + escapeHtml(t('agencies_select')) + '</p>' +
            '</div>';
    }

    function renderDetails(data) {
        var agency = data.agency;
        var m = data.metrics || {};
        var body = document.getElementById('detailBody');
        var actions = document.getElementById('detailActions');
        var editLink = document.getElementById('detailEditLink');
        var employeesLink = document.getElementById('detailEmployeesLink');

        document.getElementById('detailTitle').textContent = agency.name;
        document.getElementById('detailSubtitle').textContent =
            [agency.code, typeLabel(agency.type), agency.city].filter(Boolean).join(' · ');

        if (actions) actions.hidden = false;
        if (editLink) editLink.href = 'edit.php?id=' + encodeURIComponent(agency.id);
        if (employeesLink) employeesLink.href = 'employees.php?agency_id=' + encodeURIComponent(agency.id);

        var rows = (data.employees || []).map(function (u) {
            return (
                '<tr>' +
                    '<td>' + escapeHtml(u.first_name + ' ' + u.last_name) + '</td>' +
                    '<td>' + escapeHtml(u.email) + '</td>' +
                    '<td><span class="admin-status-pill is-transit">' + escapeHtml(u.role_name.replace(/_/g, ' ')) + '</span></td>' +
                '</tr>'
            );
        }).join('');

        if (!rows) {
            rows = '<tr><td colspan="3" class="admin-parcels-empty">' + escapeHtml(t('agencies_no_staff')) + '</td></tr>';
        }

        body.innerHTML =
            '<section class="admin-metric-strip admin-agencies-detail-kpis">' +
                '<div class="admin-metric-cell"><label>' + escapeHtml(t('agencies_kpi_parcels')) + '</label><strong>' + (m.total_parcels || 0) + '</strong></div>' +
                '<div class="admin-metric-cell"><label>' + escapeHtml(t('agencies_kpi_missions')) + '</label><strong>' + (m.missions_originated || 0) + '</strong></div>' +
                '<div class="admin-metric-cell"><label>' + escapeHtml(t('agencies_kpi_revenue')) + '</label><strong class="is-ok">' + Number(m.revenue_est || 0).toLocaleString() + '</strong></div>' +
                '<div class="admin-metric-cell"><label>' + escapeHtml(t('agencies_kpi_incidents')) + '</label><strong class="is-alert">' + (m.active_incidents || 0) + '</strong></div>' +
            '</section>' +
            '<div class="admin-agencies-roster-head">' +
                '<h3>' + escapeHtml(t('agencies_roster')) + ' (' + (data.employees || []).length + ')</h3>' +
                '<a href="employees.php?agency_id=' + encodeURIComponent(agency.id) + '" class="admin-parcels-secondary">' +
                    '<i class="fa-solid fa-users"></i> ' + escapeHtml(t('agencies_view_employees')) +
                '</a>' +
            '</div>' +
            '<div class="admin-parcels-table-wrap">' +
                '<table class="admin-parcels-table">' +
                    '<thead><tr>' +
                        '<th>' + escapeHtml(t('agencies_col_name')) + '</th>' +
                        '<th>' + escapeHtml(t('agencies_col_email')) + '</th>' +
                        '<th>' + escapeHtml(t('agencies_col_role')) + '</th>' +
                    '</tr></thead>' +
                    '<tbody>' + rows + '</tbody>' +
                '</table>' +
            '</div>';
    }

    async function fetchList() {
        var list = document.getElementById('agencyList');
        var btn = document.getElementById('agenciesRefreshBtn');
        hideBanner();

        if (btn) {
            var icon = btn.querySelector('i');
            if (icon) icon.classList.add('fa-spin');
        }

        try {
            var res = await fetch(apiUrl + '?action=list', { credentials: 'same-origin' });
            var data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.error || t('agencies_error'));

            allAgencies = data.agencies || [];
            canManage = !!data.can_manage;
            updateNetworkKpis(data.stats);
            renderDirectory();

            if (currentAgencyId) {
                var still = allAgencies.find(function (a) { return agencyIdEq(a.id, currentAgencyId); });
                if (still) loadDetails(currentAgencyId);
                else {
                    currentAgencyId = null;
                    renderPlaceholder();
                }
            }
        } catch (err) {
            if (list) list.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(err.message || t('agencies_error')) + '</div>';
            showBanner(err.message || t('agencies_error'), 'error');
        } finally {
            if (btn) {
                var iconDone = btn.querySelector('i');
                if (iconDone) iconDone.classList.remove('fa-spin');
            }
        }
    }

    async function loadDetails(id) {
        currentAgencyId = id;
        renderDirectory();

        var body = document.getElementById('detailBody');
        body.innerHTML = '<div class="admin-parcels-loading"><i class="fa-solid fa-spinner fa-spin"></i> ' + escapeHtml(t('agencies_loading')) + '</div>';

        try {
            var res = await fetch(apiUrl + '?action=details&id=' + encodeURIComponent(id), { credentials: 'same-origin' });
            var data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.error || t('agencies_error'));
            renderDetails(data);
        } catch (err) {
            body.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(err.message || t('agencies_error')) + '</div>';
            showBanner(err.message || t('agencies_error'), 'error');
        }
    }

    function bindControls() {
        document.getElementById('agenciesRefreshBtn')?.addEventListener('click', fetchList);
    }

    document.addEventListener('DOMContentLoaded', function () {
        if ((cfg.page || 'list') !== 'list') return;
        bindControls();
        fetchList().then(function () {
            var params = new URLSearchParams(window.location.search);
            var selected = parseInt(params.get('selected') || '', 10);
            if (selected) loadDetails(selected);
        });
    });
})();
