/**
 * ColisTrak Admin — Agency employees management
 */
(function () {
    'use strict';

    var cfg = window.__COLISTRAK_AGENCIES__ || {};
    var apiUrl = cfg.apiUrl || '';
    var allAgencies = [];
    var currentAgencyId = cfg.initialAgencyId || null;
    var canManage = !!cfg.canManage;

    function t(key) {
        return (cfg.labels && cfg.labels[key]) || key;
    }

    function escapeHtml(value) {
        var div = document.createElement('div');
        div.textContent = value == null ? '' : String(value);
        return div.innerHTML;
    }

    function showBanner(message, type) {
        var banner = document.getElementById('agenciesBanner');
        if (!banner) return;
        banner.hidden = false;
        banner.className = 'admin-parcels-banner' + (type ? ' is-' + type : '');
        banner.textContent = message;
    }

    function populateAgencyFilter() {
        var sel = document.getElementById('employeesAgencyFilter');
        if (!sel) return;
        sel.innerHTML = allAgencies.map(function (a) {
            return '<option value="' + a.id + '">' + escapeHtml(a.name) + '</option>';
        }).join('');
        if (currentAgencyId) sel.value = String(currentAgencyId);
        else if (allAgencies.length) currentAgencyId = allAgencies[0].id;
        sel.value = String(currentAgencyId);
    }

    function renderEmployeesTable(employees) {
        var wrap = document.getElementById('employeesTableWrap');
        if (!wrap) return;

        var rows = (employees || []).map(function (u) {
            var unassign = canManage
                ? '<button type="button" class="admin-parcels-secondary admin-agencies-unassign" data-user-id="' + u.id + '">' +
                    escapeHtml(t('agencies_unassign')) + '</button>'
                : '';
            return (
                '<tr>' +
                    '<td>' + escapeHtml(u.first_name + ' ' + u.last_name) + '</td>' +
                    '<td>' + escapeHtml(u.email) + '</td>' +
                    '<td><span class="admin-status-pill is-transit">' + escapeHtml(String(u.role_name).replace(/_/g, ' ')) + '</span></td>' +
                    (canManage ? '<td>' + unassign + '</td>' : '') +
                '</tr>'
            );
        }).join('');

        if (!rows) {
            rows = '<tr><td colspan="' + (canManage ? 4 : 3) + '" class="admin-parcels-empty">' + escapeHtml(t('agencies_no_staff')) + '</td></tr>';
        }

        wrap.innerHTML =
            '<table class="admin-parcels-table">' +
                '<thead><tr>' +
                    '<th>' + escapeHtml(t('agencies_col_name')) + '</th>' +
                    '<th>' + escapeHtml(t('agencies_col_email')) + '</th>' +
                    '<th>' + escapeHtml(t('agencies_col_role')) + '</th>' +
                    (canManage ? '<th>' + escapeHtml(t('agencies_actions')) + '</th>' : '') +
                '</tr></thead>' +
                '<tbody>' + rows + '</tbody>' +
            '</table>';

        wrap.querySelectorAll('.admin-agencies-unassign').forEach(function (btn) {
            btn.addEventListener('click', function () {
                unassignEmployee(parseInt(btn.getAttribute('data-user-id'), 10));
            });
        });
    }

    function populateUnassigned(unassigned) {
        var sel = document.getElementById('assignUserSelect');
        var block = document.getElementById('employeesAssignBlock');
        if (!sel || !block) return;
        if (!canManage || !unassigned.length) {
            block.hidden = true;
            return;
        }
        block.hidden = false;
        sel.innerHTML = '<option value="">' + escapeHtml(t('agencies_assign_ph')) + '</option>' +
            unassigned.map(function (u) {
                return '<option value="' + u.id + '">' + escapeHtml(u.first_name + ' ' + u.last_name + ' (' + u.role_name + ')') + '</option>';
            }).join('');
    }

    async function loadAgencyEmployees() {
        if (!currentAgencyId) return;
        var wrap = document.getElementById('employeesTableWrap');
        if (wrap) wrap.innerHTML = '<div class="admin-parcels-loading"><i class="fa-solid fa-spinner fa-spin"></i> ' + escapeHtml(t('agencies_loading')) + '</div>';

        try {
            var res = await fetch(apiUrl + '?action=details&id=' + encodeURIComponent(currentAgencyId), { credentials: 'same-origin' });
            var data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.error || t('agencies_error'));
            renderEmployeesTable(data.employees);
            populateUnassigned(data.unassigned || []);
        } catch (err) {
            if (wrap) wrap.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(err.message) + '</div>';
        }
    }

    async function fetchAgencies() {
        try {
            var res = await fetch(apiUrl + '?action=list', { credentials: 'same-origin' });
            var data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.error || t('agencies_error'));
            allAgencies = data.agencies || [];
            canManage = !!data.can_manage;
            populateAgencyFilter();
            await loadAgencyEmployees();
        } catch (err) {
            showBanner(err.message || t('agencies_error'), 'error');
        }
    }

    async function assignEmployee() {
        var sel = document.getElementById('assignUserSelect');
        if (!sel || !sel.value || !currentAgencyId) return;
        try {
            var res = await fetch(apiUrl + '?action=assign_employee', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ agency_id: currentAgencyId, user_id: parseInt(sel.value, 10) }),
            });
            var data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.error || t('agencies_error'));
            await loadAgencyEmployees();
        } catch (err) {
            showBanner(err.message || t('agencies_error'), 'error');
        }
    }

    async function unassignEmployee(userId) {
        try {
            var res = await fetch(apiUrl + '?action=unassign_employee', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ user_id: userId }),
            });
            var data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.error || t('agencies_error'));
            await loadAgencyEmployees();
        } catch (err) {
            showBanner(err.message || t('agencies_error'), 'error');
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        if ((cfg.page || '') !== 'employees') return;

        document.getElementById('employeesRefreshBtn')?.addEventListener('click', fetchAgencies);
        document.getElementById('employeesAgencyFilter')?.addEventListener('change', function (e) {
            currentAgencyId = parseInt(e.target.value, 10);
            loadAgencyEmployees();
        });
        document.getElementById('assignEmployeeBtn')?.addEventListener('click', assignEmployee);

        fetchAgencies();
    });
})();
