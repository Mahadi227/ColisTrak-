/**
 * ColisTrak Admin — Vehicle maintenance
 */
(function () {
    'use strict';

    var cfg = window.__COLISTRAK_VEHICLES__ || {};
    var apiUrl = cfg.apiUrl || '';
    var vehicles = [];
    var maintRows = [];

    var typeIcons = {
        service: 'fa-oil-can',
        repair: 'fa-screwdriver-wrench',
        inspection: 'fa-clipboard-check',
        tires: 'fa-circle',
    };

    function t(key) { return (cfg.labels && cfg.labels[key]) || key; }

    function maintTypeLabel(type) {
        return (cfg.maintenanceTypeLabels && cfg.maintenanceTypeLabels[type]) || type;
    }

    function escapeHtml(v) {
        var d = document.createElement('div');
        d.textContent = v == null ? '' : String(v);
        return d.innerHTML;
    }

    function showBanner(msg, type) {
        var b = document.getElementById('vehiclesBanner');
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
        document.body.style.overflow = '';
    }

    function todayIso() {
        return new Date().toISOString().slice(0, 10);
    }

    function vehicleLabelById(id) {
        var match = vehicles.find(function (v) { return String(v.id) === String(id); });
        return match ? match.registration_number : '—';
    }

    function vehicleOdometerById(id) {
        var match = vehicles.find(function (v) { return String(v.id) === String(id); });
        return match && match.odometer_km != null ? match.odometer_km : null;
    }

    function maintStatusLabel(status) {
        if (status === 'scheduled') return t('vehicles_maint_status_scheduled');
        return t('vehicles_maint_status_completed');
    }

    function maintStatusClass(status) {
        return status === 'scheduled' ? 'is-transit' : 'is-delivered';
    }

    function setMaintType(type) {
        var input = document.getElementById('maintTypeInput');
        if (input) input.value = type;
        document.querySelectorAll('#maintTypePicker .admin-vehicle-type-option').forEach(function (btn) {
            btn.classList.toggle('is-active', btn.getAttribute('data-maint-type') === type);
        });
        syncMaintPreview();
    }

    function syncMaintPreview() {
        var title = document.getElementById('maintTitle');
        var vehicle = document.getElementById('maintVehicleSelect');
        var type = document.getElementById('maintTypeInput');
        var vendor = document.getElementById('maintVendor');
        var cost = document.getElementById('maintCost');
        var odo = document.getElementById('maintOdometer');
        var performed = document.getElementById('maintPerformed');
        var nextDate = document.getElementById('maintNextDate');
        var nextKm = document.getElementById('maintNextKm');
        var status = document.getElementById('maintStatusInput');

        var titleVal = title && title.value.trim() ? title.value.trim() : t('vehicles_maint_name_ph');
        var typeVal = type ? type.value : 'service';
        var statusVal = status ? status.value : 'completed';

        var metaParts = [vehicleLabelById(vehicle ? vehicle.value : ''), maintTypeLabel(typeVal)];
        if (vendor && vendor.value.trim()) metaParts.push(vendor.value.trim());
        if (performed && performed.value) metaParts.push(performed.value);
        if (cost && cost.value) metaParts.push(cost.value + ' XOF');
        if (odo && odo.value) metaParts.push(odo.value + ' km');
        if (nextDate && nextDate.value) metaParts.push('→ ' + nextDate.value);
        if (nextKm && nextKm.value) metaParts.push(nextKm.value + ' km');

        var previewTitle = document.getElementById('maintPreviewTitle');
        var previewMeta = document.getElementById('maintPreviewMeta');
        var previewStatus = document.getElementById('maintPreviewStatus');
        var previewIcon = document.getElementById('maintPreviewIcon');

        if (previewTitle) previewTitle.textContent = titleVal;
        if (previewMeta) previewMeta.textContent = metaParts.filter(Boolean).join(' · ');
        if (previewStatus) {
            previewStatus.textContent = maintStatusLabel(statusVal);
            previewStatus.className = 'admin-status-pill ' + maintStatusClass(statusVal);
        }
        if (previewIcon) {
            previewIcon.innerHTML = '<i class="fa-solid ' + (typeIcons[typeVal] || 'fa-wrench') + '"></i>';
        }
    }

    function resetMaintForm() {
        var form = document.getElementById('maintForm');
        if (!form) return;
        form.reset();
        document.getElementById('maintId').value = '';
        setMaintType('service');
        document.getElementById('maintStatusInput').value = 'completed';
        document.getElementById('maintPerformed').value = todayIso();
        document.getElementById('maintDrawerTitle').textContent = t('vehicles_maint_add');
        document.getElementById('maintDrawerSubtitle').textContent = t('vehicles_maint_form_subtitle_new');
        var vehicleSel = document.getElementById('maintVehicleSelect');
        if (vehicleSel && vehicles.length) {
            vehicleSel.value = String(vehicles[0].id);
            var odo = vehicleOdometerById(vehicles[0].id);
            if (odo != null) document.getElementById('maintOdometer').value = odo;
        }
        syncMaintPreview();
    }

    function fillMaintForm(row) {
        document.getElementById('maintId').value = row.id;
        document.getElementById('maintVehicleSelect').value = String(row.vehicle_id || '');
        document.getElementById('maintTitle').value = row.title || '';
        setMaintType(row.maintenance_type || 'service');
        document.getElementById('maintVendor').value = row.vendor || '';
        document.getElementById('maintCost').value = row.cost_amount != null ? row.cost_amount : '';
        document.getElementById('maintOdometer').value = row.odometer_km != null ? row.odometer_km : '';
        document.getElementById('maintPerformed').value = row.performed_at || '';
        document.getElementById('maintNextDate').value = row.next_due_date || '';
        document.getElementById('maintNextKm').value = row.next_due_km != null ? row.next_due_km : '';
        document.getElementById('maintStatusInput').value = row.status || 'completed';
        document.getElementById('maintDrawerTitle').textContent = t('vehicles_maint_edit');
        document.getElementById('maintDrawerSubtitle').textContent = t('vehicles_maint_form_subtitle_edit');
        syncMaintPreview();
    }

    function openMaintDrawer(row) {
        resetMaintForm();
        if (row) fillMaintForm(row);
        openDrawer('maintDrawer');
        document.getElementById('maintTitle')?.focus();
    }

    function populateVehicleSelect() {
        var sel = document.getElementById('maintVehicleSelect');
        if (!sel) return;
        if (!vehicles.length) {
            sel.innerHTML = '<option value="">—</option>';
            return;
        }
        sel.innerHTML = vehicles.map(function (v) {
            return '<option value="' + v.id + '">' + escapeHtml(v.registration_number) + '</option>';
        }).join('');
    }

    function renderKpis(stats) {
        var el = document.getElementById('maintKpis');
        if (!el) return;
        el.innerHTML =
            '<div class="admin-metric-cell"><label>' + escapeHtml(t('vehicles_kpi_maint_scheduled')) + '</label><strong>' + (stats.scheduled || 0) + '</strong></div>' +
            '<div class="admin-metric-cell"><label>' + escapeHtml(t('vehicles_kpi_maint_done')) + '</label><strong class="is-ok">' + (stats.completed || 0) + '</strong></div>';
    }

    function renderTable(rows) {
        var wrap = document.getElementById('maintTableWrap');
        if (!wrap) return;
        if (!rows.length) {
            wrap.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(t('vehicles_maint_empty')) + '</div>';
            return;
        }
        var canManage = !!cfg.canManage;
        var body = rows.map(function (r) {
            var editBtn = canManage
                ? '<td><button type="button" class="admin-vehicles-row-action" data-edit-maint="' + r.id + '" title="' + escapeHtml(t('vehicles_maint_edit')) + '"><i class="fa-solid fa-pen"></i></button></td>'
                : '';
            return '<tr>' +
                '<td><span class="admin-tracking-code">' + escapeHtml(r.registration_number) + '</span></td>' +
                '<td>' + escapeHtml(r.title) + '</td>' +
                '<td>' + escapeHtml(maintTypeLabel(r.maintenance_type)) + '</td>' +
                '<td>' + escapeHtml(r.performed_at) + '</td>' +
                '<td>' + escapeHtml(r.odometer_km != null ? String(r.odometer_km) + ' km' : '—') + '</td>' +
                '<td>' + escapeHtml(r.cost_amount != null ? String(r.cost_amount) + ' XOF' : '—') + '</td>' +
                editBtn +
            '</tr>';
        }).join('');
        var actionsHead = canManage ? '<th>' + escapeHtml(t('vehicles_col_actions')) + '</th>' : '';
        wrap.innerHTML = '<table class="admin-parcels-table"><thead><tr>' +
            '<th>' + escapeHtml(t('transport_vehicle')) + '</th>' +
            '<th>' + escapeHtml(t('vehicles_maint_name')) + '</th>' +
            '<th>' + escapeHtml(t('vehicles_maint_type')) + '</th>' +
            '<th>' + escapeHtml(t('vehicles_maint_date')) + '</th>' +
            '<th>' + escapeHtml(t('vehicles_odometer')) + '</th>' +
            '<th>' + escapeHtml(t('vehicles_maint_cost')) + '</th>' +
            actionsHead +
        '</tr></thead><tbody>' + body + '</tbody></table>';

        wrap.querySelectorAll('[data-edit-maint]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = parseInt(btn.getAttribute('data-edit-maint'), 10);
                var row = maintRows.find(function (r) { return r.id === id; });
                if (row) openMaintDrawer(row);
            });
        });
    }

    async function loadVehicles() {
        var res = await fetch(apiUrl + '?action=list', { credentials: 'same-origin' });
        var data = await res.json();
        if (data.success) {
            vehicles = data.vehicles || [];
            populateVehicleSelect();
        }
    }

    async function load() {
        try {
            await loadVehicles();
            var res = await fetch(apiUrl + '?action=maintenance_list', { credentials: 'same-origin' });
            var data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.error || t('vehicles_error'));
            maintRows = data.rows || [];
            renderKpis(data.stats || {});
            renderTable(maintRows);
        } catch (err) {
            document.getElementById('maintTableWrap').innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(err.message) + '</div>';
            showBanner(err.message, 'error');
        }
    }

    function bindDrawer() {
        document.querySelectorAll('[data-drawer-close]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                closeDrawer(btn.getAttribute('data-drawer-close'));
            });
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeDrawer('maintDrawer');
        });

        document.getElementById('maintTypePicker')?.addEventListener('click', function (e) {
            var btn = e.target.closest('.admin-vehicle-type-option');
            if (!btn) return;
            setMaintType(btn.getAttribute('data-maint-type'));
        });

        document.getElementById('maintVehicleSelect')?.addEventListener('change', function () {
            var odo = vehicleOdometerById(this.value);
            var odoField = document.getElementById('maintOdometer');
            if (odoField && odo != null && !odoField.value) odoField.value = odo;
            syncMaintPreview();
        });

        ['maintTitle', 'maintVehicleSelect', 'maintVendor', 'maintCost', 'maintOdometer',
            'maintPerformed', 'maintNextDate', 'maintNextKm'].forEach(function (id) {
            document.getElementById(id)?.addEventListener('input', syncMaintPreview);
            document.getElementById(id)?.addEventListener('change', syncMaintPreview);
        });

        document.getElementById('maintForm')?.addEventListener('submit', async function (e) {
            e.preventDefault();
            var submitBtn = document.getElementById('maintSubmitBtn');
            if (submitBtn) submitBtn.disabled = true;
            try {
                var fd = new FormData(e.target);
                var body = Object.fromEntries(fd.entries());
                if (!body.id || String(body.id).trim() === '') delete body.id;
                else body.id = parseInt(body.id, 10);
                if (!body.id) body.status = 'completed';
                var res = await fetch(apiUrl + '?action=maintenance_save', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(body),
                });
                var data = await res.json();
                if (!res.ok || !data.success) throw new Error(data.error || t('vehicles_error'));
                closeDrawer('maintDrawer');
                resetMaintForm();
                showBanner(t('vehicles_save'), 'success');
                load();
            } catch (err) {
                showBanner(err.message, 'error');
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.getElementById('maintRefreshBtn')?.addEventListener('click', load);
        document.getElementById('maintAddBtn')?.addEventListener('click', function () {
            if (!vehicles.length) {
                showBanner(t('vehicles_empty'), 'error');
                return;
            }
            openMaintDrawer(null);
        });
        if (cfg.canManage) bindDrawer();
        load();
    });
})();
