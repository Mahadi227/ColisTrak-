/**
 * ColisTrak Admin — Driver management
 */
(function () {
    'use strict';

    var cfg = window.__COLISTRAK_DRIVERS__ || {};
    var apiUrl = cfg.apiUrl || '';
    var page = cfg.page || 'drivers';
    var listAction = cfg.listAction || 'list';
    var saveAction = cfg.saveAction || 'availability';
    var canManage = !!cfg.canManage;
    var profileBaseUrl = cfg.profileBaseUrl || 'profile.php';

    var drivers = [];
    var rows = [];

    function t(key) {
        return (cfg.labels && cfg.labels[key]) || key;
    }

    function availLabel(status) {
        return (cfg.availabilityLabels && cfg.availabilityLabels[status]) || status;
    }

    function availClass(status) {
        if (status === 'available') return 'is-delivered';
        if (status === 'on_mission') return 'is-transit';
        return 'is-alert';
    }

    function accountStatusLabel(status) {
        var key = 'drivers_status_' + status;
        return (cfg.labels && cfg.labels[key]) || status;
    }

    function escapeHtml(v) {
        var d = document.createElement('div');
        d.textContent = v == null ? '' : String(v);
        return d.innerHTML;
    }

    function driverName(d) {
        return ((d.first_name || '') + ' ' + (d.last_name || '')).trim() || '—';
    }

    function showBanner(msg, type) {
        var b = document.getElementById('driversBanner');
        if (!b) return;
        b.hidden = false;
        b.className = 'admin-parcels-banner' + (type ? ' is-' + type : '');
        b.textContent = msg;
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

    function renderKpis(stats) {
        var el = document.getElementById('driversKpis');
        if (!el) return;
        var cards = [];

        if (page === 'performance') {
            cards = [
                { label: t('drivers_kpi_total'), value: stats.drivers || 0 },
                { label: t('drivers_kpi_avg_score'), value: stats.avg_score != null ? stats.avg_score : 0 },
                { label: t('drivers_col_score'), value: stats.top_score != null ? stats.top_score : 0 },
            ];
        } else if (page === 'deliveries') {
            cards = [
                { label: t('drivers_kpi_deliveries'), value: stats.total || 0 },
                { label: t('drivers_kpi_parcels'), value: stats.parcels || 0 },
            ];
        } else if (page === 'availability') {
            cards = [
                { label: t('drivers_kpi_total'), value: stats.total || 0 },
                { label: t('drivers_kpi_available'), value: stats.available || 0 },
                { label: t('drivers_kpi_on_mission'), value: stats.on_mission || 0 },
                { label: t('drivers_kpi_off_duty'), value: stats.off_duty || 0 },
            ];
        } else {
            cards = [
                { label: t('drivers_kpi_total'), value: stats.total || 0 },
                { label: t('drivers_kpi_available'), value: stats.available || 0 },
                { label: t('drivers_kpi_on_mission'), value: stats.on_mission || 0 },
                { label: t('drivers_kpi_off_duty'), value: stats.off_duty || 0 },
            ];
        }

        el.innerHTML = cards.map(function (c) {
            return '<article class="admin-metric-card"><span class="admin-metric-label">' + escapeHtml(c.label) +
                '</span><strong class="admin-metric-value">' + escapeHtml(String(c.value)) + '</strong></article>';
        }).join('');
    }

    function editBtnHtml(attr, id) {
        if (!canManage) return '';
        return '<td><button type="button" class="admin-table-action" ' + attr + '="' + id + '" title="' + escapeHtml(t('drivers_edit')) + '">' +
            '<i class="fa-solid fa-pen"></i></button></td>';
    }

    function profileLinkHtml(id) {
        return '<a href="' + escapeHtml(profileBaseUrl + '?id=' + id) + '" class="admin-table-action" title="' + escapeHtml(t('drivers_view_profile')) + '">' +
            '<i class="fa-solid fa-user"></i></a>';
    }

    function renderDriversTable(data) {
        var wrap = document.getElementById('driversTableWrap');
        if (!wrap) return;
        if (!data.length) {
            wrap.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(t('drivers_empty')) + '</div>';
            return;
        }
        var actionsHead = '<th>' + escapeHtml(t('drivers_col_actions')) + '</th>';
        var body = data.map(function (d) {
            var av = d.availability_status || 'available';
            var missions = d.metrics ? d.metrics.missions_total : 0;
            var actions = '<td class="admin-table-actions">' + profileLinkHtml(d.id);
            if (canManage) {
                actions += '<button type="button" class="admin-table-action" data-edit-avail="' + d.id + '" title="' + escapeHtml(t('drivers_avail_edit')) + '"><i class="fa-solid fa-pen"></i></button>';
            }
            actions += '</td>';
            return '<tr>' +
                '<td><strong>' + escapeHtml(driverName(d)) + '</strong></td>' +
                '<td>' + escapeHtml(d.email || '—') + '</td>' +
                '<td>' + escapeHtml(d.agency_name || '—') + '</td>' +
                '<td><span class="admin-status-pill ' + (d.status === 'active' ? 'is-delivered' : 'is-alert') + '">' +
                    escapeHtml(accountStatusLabel(d.status || 'inactive')) + '</span></td>' +
                '<td><span class="admin-status-pill ' + availClass(av) + '">' + escapeHtml(availLabel(av)) + '</span></td>' +
                '<td>' + escapeHtml(String(missions)) + '</td>' +
                actions +
            '</tr>';
        }).join('');
        wrap.innerHTML = '<table class="admin-parcels-table"><thead><tr>' +
            '<th>' + escapeHtml(t('drivers_col_name')) + '</th>' +
            '<th>' + escapeHtml(t('drivers_col_email')) + '</th>' +
            '<th>' + escapeHtml(t('drivers_col_agency')) + '</th>' +
            '<th>' + escapeHtml(t('drivers_col_status')) + '</th>' +
            '<th>' + escapeHtml(t('drivers_col_availability')) + '</th>' +
            '<th>' + escapeHtml(t('drivers_col_missions')) + '</th>' +
            actionsHead +
        '</tr></thead><tbody>' + body + '</tbody></table>';

        wrap.querySelectorAll('[data-edit-avail]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = parseInt(btn.getAttribute('data-edit-avail'), 10);
                var row = data.find(function (r) { return r.id === id; });
                if (row) openAvailDrawer(row);
            });
        });
    }

    function renderPerformanceTable(data) {
        var wrap = document.getElementById('driversTableWrap');
        if (!wrap) return;
        if (!data.length) {
            wrap.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(t('drivers_empty')) + '</div>';
            return;
        }
        var body = data.map(function (d, idx) {
            var score = d.score != null ? d.score : (d.metrics ? d.metrics.score : 0);
            var missions = d.metrics ? d.metrics.missions_completed : 0;
            var parcels = d.metrics ? d.metrics.parcels_delivered : 0;
            return '<tr>' +
                '<td>' + escapeHtml(String(idx + 1)) + '</td>' +
                '<td><strong>' + escapeHtml(driverName(d)) + '</strong></td>' +
                '<td>' + escapeHtml(d.agency_name || '—') + '</td>' +
                '<td>' + escapeHtml(String(missions)) + '</td>' +
                '<td>' + escapeHtml(String(parcels)) + '</td>' +
                '<td><strong>' + escapeHtml(String(score)) + '</strong></td>' +
                '<td>' + profileLinkHtml(d.id) + '</td>' +
            '</tr>';
        }).join('');
        wrap.innerHTML = '<table class="admin-parcels-table"><thead><tr>' +
            '<th>#</th>' +
            '<th>' + escapeHtml(t('drivers_col_name')) + '</th>' +
            '<th>' + escapeHtml(t('drivers_col_agency')) + '</th>' +
            '<th>' + escapeHtml(t('drivers_metric_missions_completed')) + '</th>' +
            '<th>' + escapeHtml(t('drivers_metric_parcels_delivered')) + '</th>' +
            '<th>' + escapeHtml(t('drivers_col_score')) + '</th>' +
            '<th></th>' +
        '</tr></thead><tbody>' + body + '</tbody></table>';
    }

    function renderDeliveriesTable(data) {
        var wrap = document.getElementById('driversTableWrap');
        if (!wrap) return;
        if (!data.length) {
            wrap.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(t('drivers_empty')) + '</div>';
            return;
        }
        var body = data.map(function (r) {
            var driver = ((r.first_name || '') + ' ' + (r.last_name || '')).trim();
            var route = (r.origin_name || '') + ' → ' + (r.destination_name || '');
            var date = r.actual_arrival_time || r.created_at || '—';
            return '<tr>' +
                '<td><span class="admin-tracking-code">' + escapeHtml(r.reference || '—') + '</span></td>' +
                '<td>' + escapeHtml(driver) + '</td>' +
                '<td>' + escapeHtml(route) + '</td>' +
                '<td>' + escapeHtml(r.registration_number || '—') + '</td>' +
                '<td>' + escapeHtml(String(r.parcel_count != null ? r.parcel_count : 0)) + '</td>' +
                '<td>' + escapeHtml(date) + '</td>' +
            '</tr>';
        }).join('');
        wrap.innerHTML = '<table class="admin-parcels-table"><thead><tr>' +
            '<th>' + escapeHtml(t('drivers_col_reference')) + '</th>' +
            '<th>' + escapeHtml(t('drivers_col_name')) + '</th>' +
            '<th>' + escapeHtml(t('drivers_col_route')) + '</th>' +
            '<th>' + escapeHtml(t('drivers_col_vehicle')) + '</th>' +
            '<th>' + escapeHtml(t('drivers_col_parcels')) + '</th>' +
            '<th>' + escapeHtml(t('drivers_col_date')) + '</th>' +
        '</tr></thead><tbody>' + body + '</tbody></table>';
    }

    function renderAvailabilityTable(data) {
        var wrap = document.getElementById('driversTableWrap');
        if (!wrap) return;
        if (!data.length) {
            wrap.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(t('drivers_empty')) + '</div>';
            return;
        }
        var actionsHead = canManage ? '<th>' + escapeHtml(t('drivers_col_actions')) + '</th>' : '';
        var body = data.map(function (d) {
            var av = d.availability_status || 'available';
            return '<tr>' +
                '<td><strong>' + escapeHtml(driverName(d)) + '</strong></td>' +
                '<td>' + escapeHtml(d.agency_name || '—') + '</td>' +
                '<td><span class="admin-status-pill ' + availClass(av) + '">' + escapeHtml(availLabel(av)) + '</span></td>' +
                '<td>' + escapeHtml(d.availability_notes || '—') + '</td>' +
                (canManage ? editBtnHtml('data-edit-avail', d.id) : '') +
            '</tr>';
        }).join('');
        wrap.innerHTML = '<table class="admin-parcels-table"><thead><tr>' +
            '<th>' + escapeHtml(t('drivers_col_name')) + '</th>' +
            '<th>' + escapeHtml(t('drivers_col_agency')) + '</th>' +
            '<th>' + escapeHtml(t('drivers_col_availability')) + '</th>' +
            '<th>' + escapeHtml(t('drivers_avail_notes')) + '</th>' +
            actionsHead +
        '</tr></thead><tbody>' + body + '</tbody></table>';

        wrap.querySelectorAll('[data-edit-avail]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = parseInt(btn.getAttribute('data-edit-avail'), 10);
                var row = data.find(function (r) { return r.id === id; });
                if (row) openAvailDrawer(row);
            });
        });
    }

    function renderTable(data) {
        if (page === 'performance') renderPerformanceTable(data);
        else if (page === 'deliveries') renderDeliveriesTable(data);
        else if (page === 'availability') renderAvailabilityTable(data);
        else renderDriversTable(data);
    }

    function setAvailStatus(status) {
        var input = document.getElementById('availStatusInput');
        if (input) input.value = status;
        document.querySelectorAll('#availStatusPicker .admin-vehicle-type-option').forEach(function (btn) {
            btn.classList.toggle('is-active', btn.getAttribute('data-avail-status') === status);
        });
        syncAvailPreview();
    }

    function syncAvailPreview() {
        var status = document.getElementById('availStatusInput');
        var previewStatus = document.getElementById('availPreviewStatus');
        if (previewStatus && status) {
            previewStatus.textContent = availLabel(status.value);
            previewStatus.className = 'admin-status-pill ' + availClass(status.value);
        }
    }

    function openAvailDrawer(driver) {
        document.getElementById('availDriverId').value = driver.id;
        document.getElementById('availPreviewName').textContent = driverName(driver);
        document.getElementById('availPreviewMeta').textContent = driver.agency_name || '—';
        document.getElementById('availNotes').value = driver.availability_notes || '';
        setAvailStatus(driver.availability_status || 'available');
        openDrawer('availDrawer');
    }

    function populateProfileSelect() {
        var sel = document.getElementById('profileDriverSelect');
        if (!sel) return;
        sel.innerHTML = drivers.map(function (d) {
            return '<option value="' + escapeHtml(d.id) + '">' + escapeHtml(driverName(d)) + '</option>';
        }).join('');
    }

    function renderProfile(driver, metrics, missions, activity) {
        var el = document.getElementById('profileContent');
        if (!el) return;

        var av = driver.availability_status || 'available';
        var metricsHtml = [
            { label: t('drivers_metric_missions_total'), value: metrics.missions_total },
            { label: t('drivers_metric_missions_completed'), value: metrics.missions_completed },
            { label: t('drivers_metric_missions_active'), value: metrics.missions_active },
            { label: t('drivers_metric_parcels_delivered'), value: metrics.parcels_delivered },
            { label: t('drivers_metric_score'), value: metrics.score },
        ].map(function (m) {
            return '<article class="admin-metric-card"><span class="admin-metric-label">' + escapeHtml(m.label) +
                '</span><strong class="admin-metric-value">' + escapeHtml(String(m.value != null ? m.value : 0)) + '</strong></article>';
        }).join('');

        var missionsHtml = missions.length ? missions.map(function (m) {
            return '<tr>' +
                '<td><span class="admin-tracking-code">' + escapeHtml(m.reference) + '</span></td>' +
                '<td>' + escapeHtml((m.origin_name || '') + ' → ' + (m.destination_name || '')) + '</td>' +
                '<td>' + escapeHtml(m.registration_number || '—') + '</td>' +
                '<td><span class="admin-status-pill ' + (m.status === 'completed' ? 'is-delivered' : 'is-transit') + '">' + escapeHtml(m.status) + '</span></td>' +
                '<td>' + escapeHtml(m.created_at || '—') + '</td>' +
            '</tr>';
        }).join('') : '<tr><td colspan="5">' + escapeHtml(t('drivers_empty')) + '</td></tr>';

        var activityHtml = activity.length ? activity.map(function (a) {
            return '<li><span class="admin-status-pill is-transit">' + escapeHtml(a.type || '—') + '</span> ' +
                escapeHtml(a.description || '') + ' <small>' + escapeHtml(a.created_at || '') + '</small></li>';
        }).join('') : '<li>' + escapeHtml(t('drivers_empty')) + '</li>';

        el.innerHTML =
            '<div class="admin-drawer-preview" style="margin-bottom:1.5rem;">' +
                '<div class="admin-drawer-preview-icon"><i class="fa-solid fa-id-card"></i></div>' +
                '<div class="admin-drawer-preview-body">' +
                    '<strong>' + escapeHtml(driverName(driver)) + '</strong>' +
                    '<span>' + escapeHtml(driver.email || '') + ' · ' + escapeHtml(driver.agency_name || '—') + '</span>' +
                    '<span>' + escapeHtml(t('drivers_last_login')) + ': ' + escapeHtml(driver.last_login_at || '—') + '</span>' +
                '</div>' +
                '<span class="admin-status-pill ' + availClass(av) + '">' + escapeHtml(availLabel(av)) + '</span>' +
            '</div>' +
            '<section class="admin-metric-strip">' + metricsHtml + '</section>' +
            '<h3 style="margin:1.5rem 0 0.75rem;">' + escapeHtml(t('drivers_profile_missions')) + '</h3>' +
            '<div class="admin-parcels-table-wrap"><table class="admin-parcels-table"><thead><tr>' +
                '<th>' + escapeHtml(t('drivers_col_reference')) + '</th>' +
                '<th>' + escapeHtml(t('drivers_col_route')) + '</th>' +
                '<th>' + escapeHtml(t('drivers_col_vehicle')) + '</th>' +
                '<th>' + escapeHtml(t('drivers_col_status')) + '</th>' +
                '<th>' + escapeHtml(t('drivers_col_date')) + '</th>' +
            '</tr></thead><tbody>' + missionsHtml + '</tbody></table></div>' +
            '<h3 style="margin:1.5rem 0 0.75rem;">' + escapeHtml(t('drivers_profile_activity')) + '</h3>' +
            '<ul class="admin-activity-list">' + activityHtml + '</ul>';
    }

    async function loadProfile(driverId) {
        var el = document.getElementById('profileContent');
        if (!el) return;
        try {
            var res = await fetch(apiUrl + '?action=' + encodeURIComponent(cfg.profileAction || 'profile') + '&id=' + driverId, { credentials: 'same-origin' });
            var data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.error || t('drivers_error'));
            renderProfile(data.driver, data.metrics || {}, data.missions || [], data.activity || []);
            if (window.history && window.history.replaceState) {
                window.history.replaceState({}, '', profileBaseUrl + '?id=' + driverId);
            }
        } catch (err) {
            el.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(err.message) + '</div>';
            showBanner(err.message, 'error');
        }
    }

    async function loadList() {
        try {
            var res = await fetch(apiUrl + '?action=' + encodeURIComponent(listAction), { credentials: 'same-origin' });
            var data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.error || t('drivers_error'));

            if (page === 'drivers') {
                drivers = data.drivers || [];
                rows = drivers;
                renderKpis(data.stats || {});
            } else {
                rows = data.rows || [];
                renderKpis(data.stats || {});
            }
            renderTable(rows);
        } catch (err) {
            var wrap = document.getElementById('driversTableWrap');
            if (wrap) wrap.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(err.message) + '</div>';
            showBanner(err.message, 'error');
        }
    }

    async function loadDriversForProfile() {
        try {
            var res = await fetch(apiUrl + '?action=list', { credentials: 'same-origin' });
            var data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.error || t('drivers_error'));
            drivers = data.drivers || [];
            populateProfileSelect();
            if (!drivers.length) {
                document.getElementById('profileContent').innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(t('drivers_empty')) + '</div>';
                return;
            }
            var initialId = cfg.initialDriverId || parseInt(drivers[0].id, 10);
            var sel = document.getElementById('profileDriverSelect');
            if (sel) sel.value = String(initialId);
            await loadProfile(initialId);
        } catch (err) {
            document.getElementById('profileContent').innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(err.message) + '</div>';
            showBanner(err.message, 'error');
        }
    }

    function bindAvailDrawer() {
        document.querySelectorAll('[data-drawer-close]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                closeDrawer(btn.getAttribute('data-drawer-close'));
            });
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeDrawer('availDrawer');
        });

        document.getElementById('availStatusPicker')?.addEventListener('click', function (e) {
            var btn = e.target.closest('.admin-vehicle-type-option');
            if (!btn) return;
            setAvailStatus(btn.getAttribute('data-avail-status'));
        });

        document.getElementById('availNotes')?.addEventListener('input', syncAvailPreview);

        document.getElementById('availForm')?.addEventListener('submit', async function (e) {
            e.preventDefault();
            var submitBtn = document.getElementById('availSubmitBtn');
            if (submitBtn) submitBtn.disabled = true;
            try {
                var fd = new FormData(e.target);
                var body = Object.fromEntries(fd.entries());
                body.driver_id = parseInt(body.driver_id, 10);
                var res = await fetch(apiUrl + '?action=' + saveAction, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(body),
                });
                var data = await res.json();
                if (!res.ok || !data.success) throw new Error(data.error || t('drivers_error'));
                closeDrawer('availDrawer');
                showBanner(t('drivers_save'), 'success');
                if (page === 'profile') {
                    var sel = document.getElementById('profileDriverSelect');
                    if (sel && sel.value) loadProfile(parseInt(sel.value, 10));
                } else {
                    loadList();
                }
            } catch (err) {
                showBanner(err.message, 'error');
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.getElementById('driversRefreshBtn')?.addEventListener('click', function () {
            if (page === 'profile') {
                var sel = document.getElementById('profileDriverSelect');
                if (sel && sel.value) loadProfile(parseInt(sel.value, 10));
                else loadDriversForProfile();
            } else {
                loadList();
            }
        });

        document.getElementById('profileDriverSelect')?.addEventListener('change', function () {
            loadProfile(parseInt(this.value, 10));
        });

        if (canManage && document.getElementById('availForm')) bindAvailDrawer();

        if (page === 'profile') {
            loadDriversForProfile();
        } else {
            loadList();
        }
    });
})();
