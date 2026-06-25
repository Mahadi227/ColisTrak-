/**
 * ColisTrak Admin — Fleet & insurance
 */
(function () {
    'use strict';

    var cfg = window.__COLISTRAK_VEHICLES__ || {};
    var apiUrl = cfg.apiUrl || '';
    var page = cfg.page || 'fleet';
    var scopeAgencyId = cfg.scopeAgencyId || null;
    var vehicles = [];
    var agencies = [];
    var insuranceRows = [];

    var typeIcons = {
        truck: 'fa-truck',
        van: 'fa-shuttle-van',
        motorcycle: 'fa-motorcycle',
    };

    function t(key) {
        return (cfg.labels && cfg.labels[key]) || key;
    }

    function typeLabel(type) {
        return (cfg.vehicleTypeLabels && cfg.vehicleTypeLabels[type]) || type;
    }

    function coverageLabel(type) {
        return (cfg.coverageTypeLabels && cfg.coverageTypeLabels[type]) || type;
    }

    function statusLabel(status) {
        return (cfg.vehicleStatusLabels && cfg.vehicleStatusLabels[status]) || status;
    }

    function statusClass(status) {
        if (status === 'available') return 'is-delivered';
        if (status === 'in_transit') return 'is-transit';
        if (status === 'maintenance') return 'is-alert';
        return 'is-alert';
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
        if (!document.querySelector('.admin-drawer.is-open')) {
            document.body.style.overflow = '';
        }
    }

    function closeAnyDrawer() {
        document.querySelectorAll('.admin-drawer.is-open').forEach(function (el) {
            el.classList.remove('is-open');
        });
        document.body.style.overflow = '';
    }

    function todayIso() {
        return new Date().toISOString().slice(0, 10);
    }

    function addYearsIso(iso, years) {
        var d = new Date(iso + 'T12:00:00');
        d.setFullYear(d.getFullYear() + years);
        return d.toISOString().slice(0, 10);
    }

    function insuranceExpiryState(endDate) {
        if (!endDate) return { key: 'active', label: t('vehicles_kpi_ins_active'), cls: 'is-delivered' };
        var end = new Date(endDate + 'T23:59:59');
        var today = new Date();
        today.setHours(0, 0, 0, 0);
        var soon = new Date(today);
        soon.setDate(soon.getDate() + 30);
        if (end < today) {
            return { key: 'expired', label: t('vehicles_kpi_ins_expired'), cls: 'is-alert' };
        }
        if (end <= soon) {
            return { key: 'expiring', label: t('vehicles_kpi_ins_expiring'), cls: 'is-transit' };
        }
        return { key: 'active', label: t('vehicles_kpi_ins_active'), cls: 'is-delivered' };
    }

    function vehicleLabelById(id) {
        var match = vehicles.find(function (v) { return String(v.id) === String(id); });
        return match ? match.registration_number : '—';
    }

    function agencyNameById(id) {
        var match = agencies.find(function (a) { return String(a.id) === String(id); });
        return match ? match.name : '—';
    }

    function setVehicleType(type) {
        var input = document.getElementById('vehicleTypeInput');
        if (input) input.value = type;
        document.querySelectorAll('#vehicleTypePicker .admin-vehicle-type-option').forEach(function (btn) {
            btn.classList.toggle('is-active', btn.getAttribute('data-type') === type);
        });
        syncVehiclePreview();
    }

    function syncVehiclePreview() {
        var reg = document.getElementById('vehicleRegistration');
        var brand = document.getElementById('vehicleBrand');
        var agency = document.getElementById('vehicleAgencySelect');
        var status = document.getElementById('vehicleStatus');
        var type = document.getElementById('vehicleTypeInput');
        var capKg = document.getElementById('vehicleCapacityKg');
        var capM3 = document.getElementById('vehicleCapacityM3');
        var odo = document.getElementById('vehicleOdometer');

        var regVal = reg && reg.value.trim() ? reg.value.trim().toUpperCase() : t('vehicles_registration_ph');
        var typeVal = type ? type.value : 'truck';
        var brandVal = brand && brand.value.trim() ? brand.value.trim() : '';
        var agencyVal = agency ? agencyNameById(agency.value) : '—';
        var statusVal = status ? status.value : 'available';

        var metaParts = [typeLabel(typeVal), agencyVal];
        if (brandVal) metaParts.unshift(brandVal);
        var specParts = [];
        if (capKg && capKg.value) specParts.push(capKg.value + ' kg');
        if (capM3 && capM3.value) specParts.push(capM3.value + ' m³');
        if (odo && odo.value) specParts.push(odo.value + ' km');
        if (specParts.length) metaParts.push(specParts.join(' · '));

        var previewReg = document.getElementById('vehiclePreviewReg');
        var previewMeta = document.getElementById('vehiclePreviewMeta');
        var previewStatus = document.getElementById('vehiclePreviewStatus');
        var previewIcon = document.getElementById('vehiclePreviewIcon');

        if (previewReg) previewReg.textContent = regVal;
        if (previewMeta) previewMeta.textContent = metaParts.join(' · ');
        if (previewStatus) {
            previewStatus.textContent = statusLabel(statusVal);
            previewStatus.className = 'admin-status-pill ' + statusClass(statusVal);
        }
        if (previewIcon) {
            previewIcon.innerHTML = '<i class="fa-solid ' + (typeIcons[typeVal] || 'fa-truck') + '"></i>';
        }
    }

    function resetVehicleForm() {
        var form = document.getElementById('vehicleForm');
        if (!form) return;
        form.reset();
        document.getElementById('vehicleId').value = '';
        var reg = document.getElementById('vehicleRegistration');
        if (reg) reg.disabled = false;
        setVehicleType('truck');
        document.getElementById('vehicleStatus').value = 'available';
        document.getElementById('vehicleDrawerTitle').textContent = t('vehicles_new');
        document.getElementById('vehicleDrawerSubtitle').textContent = t('vehicles_form_subtitle_new');
        var agencySel = document.getElementById('vehicleAgencySelect');
        if (agencySel && scopeAgencyId) {
            agencySel.value = String(scopeAgencyId);
            agencySel.disabled = true;
        } else if (agencySel) {
            agencySel.disabled = false;
        }
        syncVehiclePreview();
    }

    function fillVehicleForm(vehicle) {
        document.getElementById('vehicleId').value = vehicle.id;
        var reg = document.getElementById('vehicleRegistration');
        if (reg) {
            reg.value = vehicle.registration_number || '';
            reg.disabled = true;
        }
        document.getElementById('vehicleBrand').value = vehicle.brand || '';
        document.getElementById('vehicleAgencySelect').value = String(vehicle.agency_id || '');
        document.getElementById('vehicleCapacityKg').value = vehicle.capacity_kg != null ? vehicle.capacity_kg : '';
        document.getElementById('vehicleCapacityM3').value = vehicle.capacity_m3 != null ? vehicle.capacity_m3 : '';
        document.getElementById('vehicleOdometer').value = vehicle.odometer_km != null ? vehicle.odometer_km : '';
        document.getElementById('vehicleStatus').value = vehicle.status || 'available';
        setVehicleType(vehicle.vehicle_type || 'truck');
        document.getElementById('vehicleDrawerTitle').textContent = t('vehicles_edit');
        document.getElementById('vehicleDrawerSubtitle').textContent = t('vehicles_form_subtitle_edit');
        var agencySel = document.getElementById('vehicleAgencySelect');
        if (agencySel && scopeAgencyId) agencySel.disabled = true;
        syncVehiclePreview();
    }

    function openVehicleDrawer(vehicle) {
        resetVehicleForm();
        if (vehicle) fillVehicleForm(vehicle);
        openDrawer('vehicleDrawer');
        document.getElementById('vehicleRegistration')?.focus();
    }

    function setInsuranceCoverage(type) {
        var input = document.getElementById('insuranceCoverageInput');
        if (input) input.value = type;
        document.querySelectorAll('#insuranceCoveragePicker .admin-vehicle-type-option').forEach(function (btn) {
            btn.classList.toggle('is-active', btn.getAttribute('data-coverage') === type);
        });
        syncInsurancePreview();
    }

    function syncInsurancePreview() {
        var provider = document.getElementById('insuranceProvider');
        var policy = document.getElementById('insurancePolicy');
        var vehicle = document.getElementById('insuranceVehicleSelect');
        var coverage = document.getElementById('insuranceCoverageInput');
        var premium = document.getElementById('insurancePremium');
        var start = document.getElementById('insuranceStart');
        var end = document.getElementById('insuranceEnd');

        var providerVal = provider && provider.value.trim() ? provider.value.trim() : t('vehicles_insurance_provider_ph');
        var policyVal = policy && policy.value.trim() ? policy.value.trim() : '—';
        var vehicleVal = vehicle ? vehicleLabelById(vehicle.value) : '—';
        var coverageVal = coverage ? coverage.value : 'comprehensive';
        var expiry = insuranceExpiryState(end ? end.value : '');

        var metaParts = [vehicleVal, coverageLabel(coverageVal), policyVal];
        if (premium && premium.value) metaParts.push(premium.value + ' XOF');
        if (start && start.value && end && end.value) {
            metaParts.push(start.value + ' → ' + end.value);
        }

        var previewProvider = document.getElementById('insurancePreviewProvider');
        var previewMeta = document.getElementById('insurancePreviewMeta');
        var previewStatus = document.getElementById('insurancePreviewStatus');
        var durationHint = document.getElementById('insuranceDurationHint');

        if (previewProvider) previewProvider.textContent = providerVal;
        if (previewMeta) previewMeta.textContent = metaParts.join(' · ');
        if (previewStatus) {
            previewStatus.textContent = expiry.label;
            previewStatus.className = 'admin-status-pill ' + expiry.cls;
        }
        if (durationHint && start && start.value && end && end.value) {
            var days = Math.round((new Date(end.value) - new Date(start.value)) / 86400000);
            durationHint.textContent = days > 0 ? days + ' ' + (cfg.locale === 'en' ? 'days' : 'j') : '';
        } else if (durationHint) {
            durationHint.textContent = '';
        }
    }

    function resetInsuranceForm() {
        var form = document.getElementById('insuranceForm');
        if (!form) return;
        form.reset();
        document.getElementById('insuranceId').value = '';
        setInsuranceCoverage('comprehensive');
        var start = todayIso();
        document.getElementById('insuranceStart').value = start;
        document.getElementById('insuranceEnd').value = addYearsIso(start, 1);
        document.getElementById('insuranceDrawerTitle').textContent = t('vehicles_insurance_add');
        document.getElementById('insuranceDrawerSubtitle').textContent = t('vehicles_insurance_form_subtitle_new');
        var vehicleSel = document.getElementById('insuranceVehicleSelect');
        if (vehicleSel && vehicles.length) vehicleSel.value = String(vehicles[0].id);
        syncInsurancePreview();
    }

    function fillInsuranceForm(row) {
        document.getElementById('insuranceId').value = row.id;
        document.getElementById('insuranceVehicleSelect').value = String(row.vehicle_id || '');
        document.getElementById('insuranceProvider').value = row.provider || '';
        document.getElementById('insurancePolicy').value = row.policy_number || '';
        setInsuranceCoverage(row.coverage_type || 'comprehensive');
        document.getElementById('insurancePremium').value = row.premium_amount != null ? row.premium_amount : '';
        document.getElementById('insuranceStart').value = row.start_date || '';
        document.getElementById('insuranceEnd').value = row.end_date || '';
        document.getElementById('insuranceDrawerTitle').textContent = t('vehicles_insurance_edit');
        document.getElementById('insuranceDrawerSubtitle').textContent = t('vehicles_insurance_form_subtitle_edit');
        syncInsurancePreview();
    }

    function openInsuranceDrawer(row) {
        resetInsuranceForm();
        if (row) fillInsuranceForm(row);
        openDrawer('insuranceDrawer');
        document.getElementById('insuranceProvider')?.focus();
    }

    function populateSelects() {
        var agSel = document.getElementById('vehicleAgencySelect');
        if (agSel) {
            agSel.innerHTML = agencies.map(function (a) {
                return '<option value="' + a.id + '">' + escapeHtml(a.name) + '</option>';
            }).join('');
            if (scopeAgencyId) {
                agSel.value = String(scopeAgencyId);
                agSel.disabled = true;
            }
        }
        ['insuranceVehicleSelect'].forEach(function (id) {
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

    function renderFleetKpis(stats) {
        var el = document.getElementById('vehiclesKpis');
        if (!el || !stats) return;
        el.innerHTML =
            '<div class="admin-metric-cell"><label>' + escapeHtml(t('vehicles_kpi_total')) + '</label><strong>' + stats.total + '</strong></div>' +
            '<div class="admin-metric-cell"><label>' + escapeHtml(t('vehicles_kpi_available')) + '</label><strong class="is-ok">' + stats.available + '</strong></div>' +
            '<div class="admin-metric-cell"><label>' + escapeHtml(t('vehicles_kpi_transit')) + '</label><strong class="is-transit">' + stats.in_transit + '</strong></div>' +
            '<div class="admin-metric-cell"><label>' + escapeHtml(t('vehicles_kpi_maintenance')) + '</label><strong class="is-alert">' + stats.maintenance + '</strong></div>';
    }

    function renderInsuranceKpis(stats) {
        var el = document.getElementById('vehiclesKpis');
        if (!el || !stats) return;
        el.innerHTML =
            '<div class="admin-metric-cell"><label>' + escapeHtml(t('vehicles_kpi_ins_active')) + '</label><strong class="is-ok">' + stats.active + '</strong></div>' +
            '<div class="admin-metric-cell"><label>' + escapeHtml(t('vehicles_kpi_ins_expiring')) + '</label><strong class="is-transit">' + stats.expiring + '</strong></div>' +
            '<div class="admin-metric-cell"><label>' + escapeHtml(t('vehicles_kpi_ins_expired')) + '</label><strong class="is-alert">' + stats.expired + '</strong></div>';
    }

    function renderFleetTable() {
        var wrap = document.getElementById('vehiclesTableWrap');
        if (!wrap) return;
        if (!vehicles.length) {
            wrap.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(t('vehicles_empty')) + '</div>';
            return;
        }
        var canManage = !!cfg.canManage;
        var rows = vehicles.map(function (v) {
            var editBtn = canManage
                ? '<td><button type="button" class="admin-vehicles-row-action" data-edit-vehicle="' + v.id + '" title="' + escapeHtml(t('vehicles_edit')) + '"><i class="fa-solid fa-pen"></i></button></td>'
                : '';
            return '<tr>' +
                '<td><span class="admin-tracking-code">' + escapeHtml(v.registration_number) + '</span></td>' +
                '<td>' + escapeHtml(typeLabel(v.vehicle_type)) + '</td>' +
                '<td>' + escapeHtml(v.agency_name || '—') + '</td>' +
                '<td><span class="admin-status-pill ' + statusClass(v.status) + '">' + escapeHtml(statusLabel(v.status)) + '</span></td>' +
                '<td>' + escapeHtml(v.odometer_km != null ? String(v.odometer_km) + ' km' : '—') + '</td>' +
                editBtn +
            '</tr>';
        }).join('');
        var actionsHead = canManage ? '<th>' + escapeHtml(t('vehicles_col_actions')) + '</th>' : '';
        wrap.innerHTML = '<table class="admin-parcels-table"><thead><tr>' +
            '<th>' + escapeHtml(t('vehicles_col_registration')) + '</th>' +
            '<th>' + escapeHtml(t('vehicles_col_type')) + '</th>' +
            '<th>' + escapeHtml(t('vehicles_col_agency')) + '</th>' +
            '<th>' + escapeHtml(t('vehicles_col_status')) + '</th>' +
            '<th>' + escapeHtml(t('vehicles_col_odometer')) + '</th>' +
            actionsHead +
        '</tr></thead><tbody>' + rows + '</tbody></table>';

        wrap.querySelectorAll('[data-edit-vehicle]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = parseInt(btn.getAttribute('data-edit-vehicle'), 10);
                var vehicle = vehicles.find(function (v) { return v.id === id; });
                if (vehicle) openVehicleDrawer(vehicle);
            });
        });
    }

    function renderInsuranceTable(rows) {
        var wrap = document.getElementById('vehiclesTableWrap');
        if (!wrap) return;
        if (!rows.length) {
            wrap.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(t('vehicles_insurance_empty')) + '</div>';
            return;
        }
        var canManage = !!cfg.canManage;
        var body = rows.map(function (r) {
            var editBtn = canManage
                ? '<td><button type="button" class="admin-vehicles-row-action" data-edit-insurance="' + r.id + '" title="' + escapeHtml(t('vehicles_insurance_edit')) + '"><i class="fa-solid fa-pen"></i></button></td>'
                : '';
            return '<tr>' +
                '<td><span class="admin-tracking-code">' + escapeHtml(r.registration_number) + '</span></td>' +
                '<td>' + escapeHtml(r.provider) + '</td>' +
                '<td>' + escapeHtml(r.policy_number) + '</td>' +
                '<td>' + escapeHtml(coverageLabel(r.coverage_type)) + '</td>' +
                '<td>' + escapeHtml(r.start_date) + ' → ' + escapeHtml(r.end_date) + '</td>' +
                '<td>' + escapeHtml(r.premium_amount != null ? String(r.premium_amount) + ' ' + (r.currency_code || 'XOF') : '—') + '</td>' +
                editBtn +
            '</tr>';
        }).join('');
        var actionsHead = canManage ? '<th>' + escapeHtml(t('vehicles_col_actions')) + '</th>' : '';
        wrap.innerHTML = '<table class="admin-parcels-table"><thead><tr>' +
            '<th>' + escapeHtml(t('transport_vehicle')) + '</th>' +
            '<th>' + escapeHtml(t('vehicles_insurance_provider')) + '</th>' +
            '<th>' + escapeHtml(t('vehicles_insurance_policy')) + '</th>' +
            '<th>' + escapeHtml(t('vehicles_insurance_coverage')) + '</th>' +
            '<th>' + escapeHtml(t('vehicles_insurance_period')) + '</th>' +
            '<th>' + escapeHtml(t('vehicles_insurance_premium')) + '</th>' +
            actionsHead +
        '</tr></thead><tbody>' + body + '</tbody></table>';

        wrap.querySelectorAll('[data-edit-insurance]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = parseInt(btn.getAttribute('data-edit-insurance'), 10);
                var row = insuranceRows.find(function (r) { return r.id === id; });
                if (row) openInsuranceDrawer(row);
            });
        });
    }

    async function loadFleet() {
        var res = await fetch(apiUrl + '?action=list', { credentials: 'same-origin' });
        var data = await res.json();
        if (!res.ok || !data.success) throw new Error(data.error || t('vehicles_error'));
        vehicles = data.vehicles || [];
        agencies = data.agencies || [];
        renderFleetKpis(data.stats);
        renderFleetTable();
        populateSelects();
    }

    async function loadInsurance() {
        var resList = await fetch(apiUrl + '?action=list', { credentials: 'same-origin' });
        var listData = await resList.json();
        if (listData.success) {
            vehicles = listData.vehicles || [];
            populateSelects();
        }
        var res = await fetch(apiUrl + '?action=insurance_list', { credentials: 'same-origin' });
        var data = await res.json();
        if (!res.ok || !data.success) throw new Error(data.error || t('vehicles_error'));
        insuranceRows = data.rows || [];
        renderInsuranceKpis(data.stats);
        renderInsuranceTable(insuranceRows);
    }

    async function load() {
        var wrap = document.getElementById('vehiclesTableWrap');
        try {
            if (page === 'insurance') await loadInsurance();
            else await loadFleet();
        } catch (err) {
            if (wrap) wrap.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(err.message) + '</div>';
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
            if (e.key === 'Escape') closeAnyDrawer();
        });

        document.getElementById('vehicleTypePicker')?.addEventListener('click', function (e) {
            var btn = e.target.closest('.admin-vehicle-type-option');
            if (!btn) return;
            setVehicleType(btn.getAttribute('data-type'));
        });

        document.getElementById('insuranceCoveragePicker')?.addEventListener('click', function (e) {
            var btn = e.target.closest('.admin-vehicle-type-option');
            if (!btn) return;
            setInsuranceCoverage(btn.getAttribute('data-coverage'));
        });

        ['vehicleRegistration', 'vehicleBrand', 'vehicleAgencySelect', 'vehicleStatus',
            'vehicleCapacityKg', 'vehicleCapacityM3', 'vehicleOdometer'].forEach(function (id) {
            document.getElementById(id)?.addEventListener('input', syncVehiclePreview);
            document.getElementById(id)?.addEventListener('change', syncVehiclePreview);
        });

        ['insuranceProvider', 'insurancePolicy', 'insuranceVehicleSelect', 'insurancePremium',
            'insuranceStart', 'insuranceEnd'].forEach(function (id) {
            document.getElementById(id)?.addEventListener('input', syncInsurancePreview);
            document.getElementById(id)?.addEventListener('change', syncInsurancePreview);
        });

        document.getElementById('insuranceStart')?.addEventListener('change', function () {
            var start = document.getElementById('insuranceStart');
            var end = document.getElementById('insuranceEnd');
            if (start && end && start.value && !document.getElementById('insuranceId').value) {
                end.value = addYearsIso(start.value, 1);
            }
            syncInsurancePreview();
        });

        document.getElementById('vehicleForm')?.addEventListener('submit', async function (e) {
            e.preventDefault();
            var submitBtn = document.getElementById('vehicleSubmitBtn');
            if (submitBtn) submitBtn.disabled = true;
            try {
                var fd = new FormData(e.target);
                var body = Object.fromEntries(fd.entries());
                var isEdit = body.id && String(body.id).trim() !== '';
                var action = isEdit ? 'update' : 'create';
                if (isEdit) {
                    body.id = parseInt(body.id, 10);
                    delete body.registration_number;
                    delete body.agency_id;
                } else {
                    delete body.id;
                }
                var res = await fetch(apiUrl + '?action=' + action, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(body),
                });
                var data = await res.json();
                if (!res.ok || !data.success) throw new Error(data.error || t('vehicles_error'));
                closeDrawer('vehicleDrawer');
                resetVehicleForm();
                showBanner(t('vehicles_save'), 'success');
                load();
            } catch (err) {
                showBanner(err.message, 'error');
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });

        document.getElementById('insuranceForm')?.addEventListener('submit', async function (e) {
            e.preventDefault();
            var submitBtn = document.getElementById('insuranceSubmitBtn');
            if (submitBtn) submitBtn.disabled = true;
            try {
                var fd = new FormData(e.target);
                var body = Object.fromEntries(fd.entries());
                if (!body.id || String(body.id).trim() === '') delete body.id;
                else body.id = parseInt(body.id, 10);
                var res = await fetch(apiUrl + '?action=insurance_save', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(body),
                });
                var data = await res.json();
                if (!res.ok || !data.success) throw new Error(data.error || t('vehicles_error'));
                closeDrawer('insuranceDrawer');
                resetInsuranceForm();
                showBanner(t('vehicles_save'), 'success');
                load();
            } catch (err) {
                showBanner(err.message, 'error');
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    }

    function bindModals() {
        document.getElementById('vehiclesPrimaryBtn')?.addEventListener('click', function () {
            if (page === 'insurance') {
                if (!vehicles.length) {
                    showBanner(t('vehicles_empty'), 'error');
                    return;
                }
                openInsuranceDrawer(null);
            } else {
                openVehicleDrawer(null);
            }
        });

        bindDrawers();
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.getElementById('vehiclesRefreshBtn')?.addEventListener('click', load);
        if (cfg.canManage) bindModals();
        load();
    });
})();
