/**
 * ColisTrak Admin — Fuel & mileage
 */
(function () {
    'use strict';

    var cfg = window.__COLISTRAK_VEHICLES__ || {};
    var apiUrl = cfg.apiUrl || '';
    var page = cfg.page || 'fuel';
    var vehicles = [];
    var fuelRows = [];
    var mileageRows = [];

    var fuelIcons = { diesel: 'fa-gas-pump', gasoline: 'fa-gas-pump', electric: 'fa-bolt' };
    var mileageSourceIcons = { manual: 'fa-keyboard', fuel: 'fa-gas-pump', maintenance: 'fa-wrench', gps: 'fa-satellite' };

    function t(key) { return (cfg.labels && cfg.labels[key]) || key; }

    function fuelTypeLabel(type) {
        return (cfg.fuelTypeLabels && cfg.fuelTypeLabels[type]) || type;
    }

    function mileageSourceLabel(source) {
        return (cfg.mileageSourceLabels && cfg.mileageSourceLabels[source]) || source;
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

    function nowLocal() {
        var d = new Date();
        d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
        return d.toISOString().slice(0, 16);
    }

    function vehicleLabelById(id) {
        var match = vehicles.find(function (v) { return String(v.id) === String(id); });
        return match ? match.registration_number : '—';
    }

    function vehicleOdometerById(id) {
        var match = vehicles.find(function (v) { return String(v.id) === String(id); });
        return match && match.odometer_km != null ? match.odometer_km : null;
    }

    function populateVehicleSelects() {
        ['fuelVehicleSelect', 'mileageVehicleSelect'].forEach(function (id) {
            var sel = document.getElementById(id);
            if (!sel) return;
            if (!vehicles.length) {
                sel.innerHTML = '<option value="">—</option>';
                return;
            }
            sel.innerHTML = vehicles.map(function (v) {
                return '<option value="' + v.id + '">' + escapeHtml(v.registration_number) + '</option>';
            }).join('');
        });
    }

    function setFuelType(type) {
        var input = document.getElementById('fuelTypeInput');
        if (input) input.value = type;
        document.querySelectorAll('#fuelTypePicker .admin-vehicle-type-option').forEach(function (btn) {
            btn.classList.toggle('is-active', btn.getAttribute('data-fuel-type') === type);
        });
        var icon = document.getElementById('fuelPreviewIcon');
        if (icon) icon.innerHTML = '<i class="fa-solid ' + (fuelIcons[type] || 'fa-gas-pump') + '"></i>';
        syncFuelPreview();
    }

    function syncFuelPreview() {
        var liters = document.getElementById('fuelLiters');
        var vehicle = document.getElementById('fuelVehicleSelect');
        var type = document.getElementById('fuelTypeInput');
        var cost = document.getElementById('fuelCost');
        var station = document.getElementById('fuelStation');
        var logged = document.getElementById('fuelLoggedAt');
        var odo = document.getElementById('fuelOdometer');

        var litersVal = liters && liters.value ? parseFloat(liters.value) : 0;
        var typeVal = type ? type.value : 'diesel';

        var metaParts = [vehicleLabelById(vehicle ? vehicle.value : ''), fuelTypeLabel(typeVal)];
        if (station && station.value.trim()) metaParts.push(station.value.trim());
        if (logged && logged.value) metaParts.push(logged.value.replace('T', ' '));
        if (odo && odo.value) metaParts.push(odo.value + ' km');

        var previewLiters = document.getElementById('fuelPreviewLiters');
        var previewMeta = document.getElementById('fuelPreviewMeta');
        var previewCost = document.getElementById('fuelPreviewCost');

        if (previewLiters) previewLiters.textContent = litersVal > 0 ? litersVal + ' L' : '0 L';
        if (previewMeta) previewMeta.textContent = metaParts.filter(Boolean).join(' · ');
        if (previewCost) {
            if (cost && cost.value) {
                previewCost.textContent = cost.value + ' XOF';
                previewCost.className = 'admin-status-pill is-delivered';
            } else {
                previewCost.textContent = '—';
                previewCost.className = 'admin-status-pill';
            }
        }
    }

    function resetFuelForm() {
        var form = document.getElementById('fuelForm');
        if (!form) return;
        form.reset();
        document.getElementById('fuelId').value = '';
        setFuelType('diesel');
        document.getElementById('fuelLoggedAt').value = nowLocal();
        document.getElementById('fuelDrawerTitle').textContent = t('vehicles_fuel_add');
        document.getElementById('fuelDrawerSubtitle').textContent = t('vehicles_fuel_form_subtitle_new');
        var vehicleSel = document.getElementById('fuelVehicleSelect');
        if (vehicleSel && vehicles.length) {
            vehicleSel.value = String(vehicles[0].id);
            var odo = vehicleOdometerById(vehicles[0].id);
            if (odo != null) document.getElementById('fuelOdometer').value = odo;
        }
        syncFuelPreview();
    }

    function fillFuelForm(row) {
        document.getElementById('fuelId').value = row.id;
        document.getElementById('fuelVehicleSelect').value = String(row.vehicle_id || '');
        setFuelType(row.fuel_type || 'diesel');
        document.getElementById('fuelLiters').value = row.liters != null ? row.liters : '';
        document.getElementById('fuelCost').value = row.cost_amount != null ? row.cost_amount : '';
        document.getElementById('fuelStation').value = row.station_name || '';
        document.getElementById('fuelLoggedAt').value = row.logged_at ? String(row.logged_at).slice(0, 16) : nowLocal();
        document.getElementById('fuelOdometer').value = row.odometer_km != null ? row.odometer_km : '';
        document.getElementById('fuelDrawerTitle').textContent = t('vehicles_fuel_edit');
        document.getElementById('fuelDrawerSubtitle').textContent = t('vehicles_fuel_form_subtitle_edit');
        syncFuelPreview();
    }

    function openFuelDrawer(row) {
        resetFuelForm();
        if (row) fillFuelForm(row);
        openDrawer('fuelDrawer');
        document.getElementById('fuelLiters')?.focus();
    }

    function lastMileageForVehicle(vehicleId, excludeId) {
        if (!vehicleId) return null;
        var rows = mileageRows.filter(function (r) {
            if (String(r.vehicle_id) !== String(vehicleId)) return false;
            if (excludeId && r.id === excludeId) return false;
            return true;
        });
        if (rows.length) {
            rows.sort(function (a, b) {
                return String(b.recorded_at).localeCompare(String(a.recorded_at));
            });
            return rows[0];
        }
        var v = vehicles.find(function (item) { return String(item.id) === String(vehicleId); });
        if (v && v.odometer_km != null) {
            return { odometer_km: v.odometer_km, recorded_at: null, fromFleet: true };
        }
        return null;
    }

    function setMileageSource(source) {
        var input = document.getElementById('mileageSourceInput');
        if (input) input.value = source;
        document.querySelectorAll('#mileageSourcePicker .admin-vehicle-type-option').forEach(function (btn) {
            btn.classList.toggle('is-active', btn.getAttribute('data-mileage-source') === source);
        });
        var icon = document.getElementById('mileagePreviewIcon');
        if (icon) icon.innerHTML = '<i class="fa-solid ' + (mileageSourceIcons[source] || 'fa-gauge-high') + '"></i>';
        syncMileagePreview();
    }

    function syncMileagePreview() {
        var odo = document.getElementById('mileageOdometer');
        var vehicle = document.getElementById('mileageVehicleSelect');
        var recorded = document.getElementById('mileageRecordedAt');
        var source = document.getElementById('mileageSourceInput');
        var notes = document.getElementById('mileageNotes');
        var editId = parseInt(document.getElementById('mileageId')?.value || '0', 10) || 0;

        var odoVal = odo && odo.value ? parseInt(odo.value, 10) : 0;
        var sourceVal = source ? source.value : 'manual';
        var vehicleId = vehicle ? vehicle.value : '';

        var metaParts = [vehicleLabelById(vehicleId), mileageSourceLabel(sourceVal)];
        if (recorded && recorded.value) metaParts.push(recorded.value.replace('T', ' '));
        if (notes && notes.value.trim()) metaParts.push(notes.value.trim());

        var last = lastMileageForVehicle(vehicleId, editId || null);
        var hint = document.getElementById('mileageLastHint');
        if (hint) {
            if (last && last.odometer_km != null) {
                var hintText = t('vehicles_mileage_last_reading').replace(':km', String(last.odometer_km));
                if (last.recorded_at) hintText += ' (' + String(last.recorded_at).slice(0, 10) + ')';
                hint.textContent = hintText;
            } else {
                hint.textContent = '';
            }
        }

        var previewKm = document.getElementById('mileagePreviewKm');
        var previewMeta = document.getElementById('mileagePreviewMeta');
        var previewDelta = document.getElementById('mileagePreviewDelta');

        if (previewKm) previewKm.textContent = odoVal > 0 ? odoVal + ' km' : '0 km';
        if (previewMeta) previewMeta.textContent = metaParts.filter(Boolean).join(' · ');
        if (previewDelta) {
            if (last && odoVal > last.odometer_km) {
                previewDelta.textContent = t('vehicles_mileage_delta').replace(':km', String(odoVal - last.odometer_km));
                previewDelta.className = 'admin-status-pill is-delivered';
            } else if (last && odoVal > 0 && odoVal < last.odometer_km) {
                previewDelta.textContent = '−' + (last.odometer_km - odoVal) + ' km';
                previewDelta.className = 'admin-status-pill is-alert';
            } else {
                previewDelta.textContent = mileageSourceLabel(sourceVal);
                previewDelta.className = 'admin-status-pill is-transit';
            }
        }
    }

    function resetMileageForm() {
        var form = document.getElementById('mileageForm');
        if (!form) return;
        form.reset();
        document.getElementById('mileageId').value = '';
        setMileageSource('manual');
        document.getElementById('mileageRecordedAt').value = nowLocal();
        document.getElementById('mileageDrawerTitle').textContent = t('vehicles_mileage_add');
        document.getElementById('mileageDrawerSubtitle').textContent = t('vehicles_mileage_form_subtitle_new');
        var vehicleSel = document.getElementById('mileageVehicleSelect');
        if (vehicleSel && vehicles.length) {
            vehicleSel.value = String(vehicles[0].id);
            var odo = vehicleOdometerById(vehicles[0].id);
            if (odo != null) document.getElementById('mileageOdometer').value = odo;
        }
        syncMileagePreview();
    }

    function fillMileageForm(row) {
        document.getElementById('mileageId').value = row.id;
        document.getElementById('mileageVehicleSelect').value = String(row.vehicle_id || '');
        document.getElementById('mileageOdometer').value = row.odometer_km != null ? row.odometer_km : '';
        document.getElementById('mileageRecordedAt').value = row.recorded_at ? String(row.recorded_at).slice(0, 16) : nowLocal();
        document.getElementById('mileageNotes').value = row.notes || '';
        setMileageSource(row.source || 'manual');
        document.getElementById('mileageDrawerTitle').textContent = t('vehicles_mileage_edit');
        document.getElementById('mileageDrawerSubtitle').textContent = t('vehicles_mileage_form_subtitle_edit');
        syncMileagePreview();
    }

    function openMileageDrawer(row) {
        resetMileageForm();
        if (row) fillMileageForm(row);
        openDrawer('mileageDrawer');
        document.getElementById('mileageOdometer')?.focus();
    }

    function renderFuelKpis(stats) {
        var el = document.getElementById('fuelKpis');
        if (!el) return;
        el.innerHTML =
            '<div class="admin-metric-cell"><label>' + escapeHtml(t('vehicles_kpi_fuel_liters')) + '</label><strong>' + (stats.total_liters || 0) + '</strong></div>' +
            '<div class="admin-metric-cell"><label>' + escapeHtml(t('vehicles_kpi_fuel_cost')) + '</label><strong class="is-ok">' + (stats.total_cost || 0) + '</strong></div>';
    }

    function renderMileageKpis(stats) {
        var el = document.getElementById('fuelKpis');
        if (!el) return;
        el.innerHTML = '<div class="admin-metric-cell"><label>' + escapeHtml(t('vehicles_mileage_km')) + '</label><strong>' + (stats.entries || 0) + '</strong></div>';
    }

    function renderFuelTable(rows) {
        var wrap = document.getElementById('fuelTableWrap');
        if (!rows.length) {
            wrap.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(t('vehicles_fuel_empty')) + '</div>';
            return;
        }
        var canManage = !!cfg.canManage;
        var body = rows.map(function (r) {
            var editBtn = canManage
                ? '<td><button type="button" class="admin-vehicles-row-action" data-edit-fuel="' + r.id + '" title="' + escapeHtml(t('vehicles_fuel_edit')) + '"><i class="fa-solid fa-pen"></i></button></td>'
                : '';
            return '<tr>' +
                '<td><span class="admin-tracking-code">' + escapeHtml(r.registration_number) + '</span></td>' +
                '<td>' + escapeHtml(r.logged_at) + '</td>' +
                '<td>' + escapeHtml(r.liters) + ' L</td>' +
                '<td>' + escapeHtml(fuelTypeLabel(r.fuel_type)) + '</td>' +
                '<td>' + escapeHtml(r.odometer_km != null ? String(r.odometer_km) + ' km' : '—') + '</td>' +
                '<td>' + escapeHtml(r.cost_amount != null ? String(r.cost_amount) + ' XOF' : '—') + '</td>' +
                editBtn +
            '</tr>';
        }).join('');
        var actionsHead = canManage ? '<th>' + escapeHtml(t('vehicles_col_actions')) + '</th>' : '';
        wrap.innerHTML = '<table class="admin-parcels-table"><thead><tr>' +
            '<th>' + escapeHtml(t('transport_vehicle')) + '</th><th>' + escapeHtml(t('vehicles_fuel_date')) + '</th>' +
            '<th>' + escapeHtml(t('vehicles_fuel_liters')) + '</th><th>' + escapeHtml(t('vehicles_fuel_type')) + '</th>' +
            '<th>' + escapeHtml(t('vehicles_odometer')) + '</th><th>' + escapeHtml(t('vehicles_fuel_cost')) + '</th>' +
            actionsHead +
        '</tr></thead><tbody>' + body + '</tbody></table>';

        wrap.querySelectorAll('[data-edit-fuel]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = parseInt(btn.getAttribute('data-edit-fuel'), 10);
                var row = fuelRows.find(function (r) { return r.id === id; });
                if (row) openFuelDrawer(row);
            });
        });
    }

    function renderMileageTable(rows) {
        var wrap = document.getElementById('fuelTableWrap');
        if (!rows.length) {
            wrap.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(t('vehicles_mileage_empty')) + '</div>';
            return;
        }
        var canManage = !!cfg.canManage;
        var body = rows.map(function (r) {
            var editBtn = canManage
                ? '<td><button type="button" class="admin-vehicles-row-action" data-edit-mileage="' + r.id + '" title="' + escapeHtml(t('vehicles_mileage_edit')) + '"><i class="fa-solid fa-pen"></i></button></td>'
                : '';
            return '<tr>' +
                '<td><span class="admin-tracking-code">' + escapeHtml(r.registration_number) + '</span></td>' +
                '<td>' + escapeHtml(r.recorded_at) + '</td>' +
                '<td>' + escapeHtml(String(r.odometer_km) + ' km') + '</td>' +
                '<td>' + escapeHtml(mileageSourceLabel(r.source)) + '</td>' +
                '<td>' + escapeHtml(r.notes || '—') + '</td>' +
                editBtn +
            '</tr>';
        }).join('');
        var actionsHead = canManage ? '<th>' + escapeHtml(t('vehicles_col_actions')) + '</th>' : '';
        wrap.innerHTML = '<table class="admin-parcels-table"><thead><tr>' +
            '<th>' + escapeHtml(t('transport_vehicle')) + '</th><th>' + escapeHtml(t('vehicles_mileage_date')) + '</th>' +
            '<th>' + escapeHtml(t('vehicles_mileage_km')) + '</th><th>' + escapeHtml(t('vehicles_mileage_source')) + '</th><th>' + escapeHtml(t('vehicles_notes')) + '</th>' +
            actionsHead +
        '</tr></thead><tbody>' + body + '</tbody></table>';

        wrap.querySelectorAll('[data-edit-mileage]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = parseInt(btn.getAttribute('data-edit-mileage'), 10);
                var row = mileageRows.find(function (r) { return r.id === id; });
                if (row) openMileageDrawer(row);
            });
        });
    }

    async function loadVehicles() {
        var res = await fetch(apiUrl + '?action=list', { credentials: 'same-origin' });
        var data = await res.json();
        if (data.success) {
            vehicles = data.vehicles || [];
            populateVehicleSelects();
        }
    }

    async function load() {
        try {
            await loadVehicles();
            var action = page === 'mileage' ? 'mileage_list' : 'fuel_list';
            var res = await fetch(apiUrl + '?action=' + action, { credentials: 'same-origin' });
            var data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.error || t('vehicles_error'));
            if (page === 'mileage') {
                mileageRows = data.rows || [];
                renderMileageKpis(data.stats || {});
                renderMileageTable(mileageRows);
            } else {
                fuelRows = data.rows || [];
                renderFuelKpis(data.stats || {});
                renderFuelTable(fuelRows);
            }
        } catch (err) {
            document.getElementById('fuelTableWrap').innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(err.message) + '</div>';
            showBanner(err.message, 'error');
        }
    }

    function bindDrawers() {
        document.querySelectorAll('[data-drawer-close]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                closeDrawer(btn.getAttribute('data-drawer-close'));
            });
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeDrawer('fuelDrawer');
                closeDrawer('mileageDrawer');
            }
        });

        document.getElementById('fuelTypePicker')?.addEventListener('click', function (e) {
            var btn = e.target.closest('.admin-vehicle-type-option');
            if (!btn) return;
            setFuelType(btn.getAttribute('data-fuel-type'));
        });

        document.getElementById('mileageSourcePicker')?.addEventListener('click', function (e) {
            var btn = e.target.closest('.admin-vehicle-type-option');
            if (!btn) return;
            setMileageSource(btn.getAttribute('data-mileage-source'));
        });

        document.getElementById('fuelVehicleSelect')?.addEventListener('change', function () {
            var odo = vehicleOdometerById(this.value);
            var field = document.getElementById('fuelOdometer');
            if (field && odo != null && !field.value) field.value = odo;
            syncFuelPreview();
        });

        document.getElementById('mileageVehicleSelect')?.addEventListener('change', function () {
            var odo = vehicleOdometerById(this.value);
            var field = document.getElementById('mileageOdometer');
            if (field && odo != null) field.value = odo;
            syncMileagePreview();
        });

        ['fuelLiters', 'fuelVehicleSelect', 'fuelCost', 'fuelStation', 'fuelLoggedAt', 'fuelOdometer'].forEach(function (id) {
            document.getElementById(id)?.addEventListener('input', syncFuelPreview);
            document.getElementById(id)?.addEventListener('change', syncFuelPreview);
        });

        ['mileageOdometer', 'mileageVehicleSelect', 'mileageRecordedAt', 'mileageNotes'].forEach(function (id) {
            document.getElementById(id)?.addEventListener('input', syncMileagePreview);
            document.getElementById(id)?.addEventListener('change', syncMileagePreview);
        });

        document.getElementById('fuelForm')?.addEventListener('submit', async function (e) {
            e.preventDefault();
            var submitBtn = document.getElementById('fuelSubmitBtn');
            if (submitBtn) submitBtn.disabled = true;
            try {
                var fd = new FormData(e.target);
                var body = Object.fromEntries(fd.entries());
                if (!body.id || String(body.id).trim() === '') delete body.id;
                else body.id = parseInt(body.id, 10);
                if (!body.logged_at) body.logged_at = nowLocal();
                var res = await fetch(apiUrl + '?action=fuel_save', {
                    method: 'POST', credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(body),
                });
                var data = await res.json();
                if (!res.ok || !data.success) throw new Error(data.error || t('vehicles_error'));
                closeDrawer('fuelDrawer');
                resetFuelForm();
                showBanner(t('vehicles_save'), 'success');
                load();
            } catch (err) {
                showBanner(err.message, 'error');
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });

        document.getElementById('mileageForm')?.addEventListener('submit', async function (e) {
            e.preventDefault();
            var submitBtn = document.getElementById('mileageSubmitBtn');
            if (submitBtn) submitBtn.disabled = true;
            try {
                var fd = new FormData(e.target);
                var body = Object.fromEntries(fd.entries());
                if (!body.id || String(body.id).trim() === '') delete body.id;
                else body.id = parseInt(body.id, 10);
                if (!body.recorded_at) body.recorded_at = nowLocal();
                var editId = body.id ? parseInt(body.id, 10) : 0;
                var last = lastMileageForVehicle(body.vehicle_id, editId || null);
                if (last && parseInt(body.odometer_km, 10) < last.odometer_km) {
                    throw new Error(t('vehicles_mileage_error_low').replace(':km', String(last.odometer_km)));
                }
                var res = await fetch(apiUrl + '?action=mileage_save', {
                    method: 'POST', credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(body),
                });
                var data = await res.json();
                if (!res.ok || !data.success) throw new Error(data.error || t('vehicles_error'));
                closeDrawer('mileageDrawer');
                resetMileageForm();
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
        document.getElementById('fuelRefreshBtn')?.addEventListener('click', load);
        document.getElementById('fuelPrimaryBtn')?.addEventListener('click', function () {
            if (!vehicles.length) {
                showBanner(t('vehicles_empty'), 'error');
                return;
            }
            if (page === 'mileage') openMileageDrawer(null);
            else openFuelDrawer(null);
        });
        if (cfg.canManage) bindDrawers();
        load();
    });
})();
