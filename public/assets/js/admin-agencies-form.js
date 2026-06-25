/**
 * ColisTrak Admin — Agency create / edit forms
 */
(function () {
    'use strict';

    var cfg = window.__COLISTRAK_AGENCIES__ || {};
    var apiUrl = cfg.apiUrl || '';
    var page = cfg.page || '';

    function t(key) {
        return (cfg.labels && cfg.labels[key]) || key;
    }

    function showBanner(message, type) {
        var banner = document.getElementById('agenciesBanner');
        if (!banner) return;
        banner.hidden = false;
        banner.className = 'admin-parcels-banner' + (type ? ' is-' + type : '');
        banner.textContent = message;
    }

    function toggleParentField() {
        var typeSel = document.getElementById('agencyType');
        var parentGroup = document.getElementById('parentGroup');
        if (!typeSel || !parentGroup) return;
        parentGroup.hidden = typeSel.value === 'hub';
    }

    async function loadHubs() {
        var sel = document.getElementById('parentAgency');
        if (!sel) return;
        try {
            var res = await fetch(apiUrl + '?action=list', { credentials: 'same-origin' });
            var data = await res.json();
            if (!res.ok || !data.success) return;
            var hubs = (data.agencies || []).filter(function (a) { return a.type === 'hub'; });
            sel.innerHTML = '<option value="">' + t('agencies_parent_ph') + '</option>';
            hubs.forEach(function (h) {
                var opt = document.createElement('option');
                opt.value = String(h.id);
                opt.textContent = h.name;
                sel.appendChild(opt);
            });
        } catch (e) { /* ignore */ }
    }

    async function loadEditForm() {
        var agencyId = cfg.agencyId;
        var form = document.getElementById('editAgencyForm');
        var loading = document.getElementById('editLoading');
        if (!agencyId || !form) return;

        try {
            var res = await fetch(apiUrl + '?action=details&id=' + encodeURIComponent(agencyId), { credentials: 'same-origin' });
            var data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.error || t('agencies_error'));

            var agency = data.agency;
            document.getElementById('agencyName').value = agency.name || '';
            document.getElementById('agencyType').value = agency.type || 'branch';
            document.getElementById('agencyCity').value = agency.city || '';
            document.getElementById('agencyAddress').value = agency.address || '';
            document.getElementById('agencyPhone').value = agency.phone || '';
            document.getElementById('agencyEmail').value = agency.email || '';
            document.getElementById('agencyCode').value = agency.code || '';
            if (agency.parent_agency_id) {
                document.getElementById('parentAgency').value = String(agency.parent_agency_id);
            }
            toggleParentField();
            if (loading) loading.hidden = true;
            form.hidden = false;
        } catch (err) {
            showBanner(err.message || t('agencies_error'), 'error');
            if (loading) loading.textContent = err.message || t('agencies_error');
        }
    }

    async function submitForm(e, action) {
        e.preventDefault();
        var form = e.target;
        var btn = form.querySelector('button[type="submit"]');
        var payload = Object.fromEntries(new FormData(form).entries());
        if (payload.type === 'hub') delete payload.parent_agency_id;

        if (btn) btn.disabled = true;
        try {
            var res = await fetch(apiUrl + '?action=' + action, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload),
            });
            var data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.error || t('agencies_error'));
            window.location.href = 'index.php' + (data.agency_id ? '?selected=' + data.agency_id : '');
        } catch (err) {
            showBanner(err.message || t('agencies_error'), 'error');
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (page !== 'create' && page !== 'edit') return;

        document.getElementById('agencyType')?.addEventListener('change', toggleParentField);
        loadHubs().then(function () {
            if (page === 'edit') loadEditForm();
            else toggleParentField();
        });

        document.getElementById('createAgencyForm')?.addEventListener('submit', function (e) {
            submitForm(e, 'create');
        });
        document.getElementById('editAgencyForm')?.addEventListener('submit', function (e) {
            submitForm(e, 'update');
        });
    });
})();
