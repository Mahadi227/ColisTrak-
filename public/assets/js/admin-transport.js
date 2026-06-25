/**
 * ColisTrak Admin — Transport & Fleet module
 */
(function () {
    'use strict';

    var cfg = window.__COLISTRAK_TRANSPORT__ || {};
    var apiUrl = cfg.apiUrl || '';
    var currentMissionId = null;
    var currentMissionStatus = null;

    function t(key) {
        return (cfg.labels && cfg.labels[key]) || key;
    }

    function missionLabel(status) {
        return (cfg.missionStatusLabels && cfg.missionStatusLabels[status]) || status.replace(/_/g, ' ');
    }

    function vehicleLabel(status) {
        return (cfg.vehicleStatusLabels && cfg.vehicleStatusLabels[status]) || status.replace(/_/g, ' ');
    }

    function escapeHtml(value) {
        var div = document.createElement('div');
        div.textContent = value == null ? '' : String(value);
        return div.innerHTML;
    }

    function missionStatusClass(status) {
        if (status === 'in_progress') return 'is-transit';
        if (status === 'completed') return 'is-delivered';
        if (status === 'cancelled') return 'is-alert';
        return '';
    }

    function vehicleStatusClass(status) {
        if (status === 'available') return 'is-delivered';
        if (status === 'in_transit') return 'is-transit';
        return 'is-alert';
    }

    function openModal(id) {
        var el = document.getElementById(id);
        if (el) el.classList.add('is-open');
    }

    function closeModal(id) {
        var el = document.getElementById(id);
        if (el) el.classList.remove('is-open');
    }

    function buildInitQuery() {
        var status = document.getElementById('missionStatusFilter');
        var params = new URLSearchParams();
        params.set('action', 'init');
        if (status && status.value) params.set('status', status.value);
        return '?' + params.toString();
    }

    function updateKpis(stats) {
        if (!stats) return;
        var map = {
            kpiScheduled: stats.scheduled,
            kpiProgress: stats.in_progress,
            kpiCompleted: stats.completed,
            kpiFleet: stats.fleet_available,
        };
        Object.keys(map).forEach(function (id) {
            var el = document.getElementById(id);
            if (el) el.textContent = map[id] != null ? String(map[id]) : '0';
        });
    }

    function populateSelects(data) {
        var vSel = document.getElementById('selVehicle');
        var dSel = document.getElementById('selDriver');
        var oSel = document.getElementById('selOrigin');
        var deSel = document.getElementById('selDest');
        if (!vSel || !dSel || !oSel || !deSel) return;

        vSel.innerHTML = (data.vehicles || []).map(function (v) {
            return '<option value="' + v.id + '">' + escapeHtml(v.registration_number) + ' (' + escapeHtml(v.type || '—') + ')</option>';
        }).join('') || '<option value="">—</option>';

        dSel.innerHTML = (data.drivers || []).map(function (d) {
            return '<option value="' + d.id + '">' + escapeHtml(d.first_name + ' ' + d.last_name) + '</option>';
        }).join('') || '<option value="">—</option>';

        var agencyOptions = (data.agencies || []).map(function (a) {
            var selected = cfg.defaultAgencyId && String(a.id) === String(cfg.defaultAgencyId) ? ' selected' : '';
            return '<option value="' + a.id + '"' + selected + '>' + escapeHtml(a.name) + '</option>';
        }).join('');

        oSel.innerHTML = agencyOptions;
        deSel.innerHTML = agencyOptions;
    }

    function renderMissions(missions) {
        var list = document.getElementById('missionList');
        if (!list) return;

        if (!missions || missions.length === 0) {
            list.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(t('transport_empty')) + '</div>';
            return;
        }

        list.innerHTML = missions.map(function (m) {
            var driver = escapeHtml((m.first_name || '') + ' ' + (m.last_name || ''));
            var weight = m.total_weight_kg ? ' · ' + m.total_weight_kg + ' kg' : '';
            return (
                '<article class="admin-transport-mission-card" data-mission-id="' + m.id + '" data-status="' + escapeHtml(m.status) + '">' +
                    '<div class="admin-transport-mission-top">' +
                        '<span class="admin-tracking-code">' + escapeHtml(m.reference) + '</span>' +
                        '<span class="admin-status-pill ' + missionStatusClass(m.status) + '">' + escapeHtml(missionLabel(m.status)) + '</span>' +
                    '</div>' +
                    '<div class="admin-parcels-route">' +
                        escapeHtml(m.origin || '—') + ' <i class="fa-solid fa-arrow-right"></i> ' + escapeHtml(m.destination || '—') +
                    '</div>' +
                    '<div class="admin-transport-mission-meta">' +
                        '<span><i class="fa-solid fa-truck"></i> ' + escapeHtml(m.registration_number) + '</span>' +
                        '<span><i class="fa-solid fa-user"></i> ' + driver + '</span>' +
                        '<span><i class="fa-solid fa-boxes-stacked"></i> ' + escapeHtml(String(m.parcel_count || 0)) + weight + '</span>' +
                    '</div>' +
                    '<button type="button" class="admin-parcels-btn admin-transport-manifest-btn" data-action="manifest">' +
                        '<i class="fa-solid fa-clipboard-list"></i> ' + escapeHtml(t('transport_open_manifest')) +
                    '</button>' +
                '</article>'
            );
        }).join('');

        list.querySelectorAll('[data-action="manifest"]').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                var card = btn.closest('.admin-transport-mission-card');
                if (card) openManifest(parseInt(card.getAttribute('data-mission-id'), 10));
            });
        });
    }

    function renderFleet(vehicles) {
        var list = document.getElementById('fleetList');
        if (!list) return;

        if (!vehicles || vehicles.length === 0) {
            list.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(t('transport_fleet_empty')) + '</div>';
            return;
        }

        list.innerHTML = vehicles.map(function (v) {
            return (
                '<div class="admin-transport-fleet-row">' +
                    '<div class="admin-transport-fleet-info">' +
                        '<strong>' + escapeHtml(v.registration_number) + '</strong>' +
                        '<span>' + escapeHtml(v.type || '—') + ' · ' + escapeHtml(v.capacity_kg || '?') + ' kg</span>' +
                    '</div>' +
                    '<span class="admin-status-pill ' + vehicleStatusClass(v.status) + '">' + escapeHtml(vehicleLabel(v.status)) + '</span>' +
                '</div>'
            );
        }).join('');
    }

    async function fetchInit() {
        var missionList = document.getElementById('missionList');
        if (missionList) {
            missionList.innerHTML = '<div class="admin-parcels-loading"><i class="fa-solid fa-spinner fa-spin"></i> ' + escapeHtml(t('transport_loading')) + '</div>';
        }

        try {
            var res = await fetch(apiUrl + buildInitQuery(), { credentials: 'same-origin' });
            var data = await res.json();
            if (!res.ok) throw new Error(data.error || t('transport_error'));

            updateKpis(data.stats);
            renderMissions(data.missions);
            renderFleet(data.vehicles);
            populateSelects(data);
        } catch (err) {
            if (missionList) {
                missionList.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(err.message) + '</div>';
            }
        }
    }

    function renderManifestList(container, items, mode) {
        if (!container) return;
        if (!items || items.length === 0) {
            container.innerHTML = '<div class="admin-customer-empty">—</div>';
            return;
        }

        container.innerHTML = items.map(function (p) {
            var btn = mode === 'pending'
                ? '<button type="button" class="admin-transport-manifest-action is-add" data-parcel-id="' + p.id + '" title="' + escapeHtml(t('transport_add')) + '"><i class="fa-solid fa-circle-plus"></i></button>'
                : '<button type="button" class="admin-transport-manifest-action is-remove" data-parcel-id="' + p.id + '" title="' + escapeHtml(t('transport_remove')) + '"><i class="fa-solid fa-circle-minus"></i></button>';

            return (
                '<div class="admin-transport-manifest-item">' +
                    '<div>' +
                        '<span class="admin-tracking-code">' + escapeHtml(p.tracking_number) + '</span><br>' +
                        '<span class="admin-parcels-sub">' + escapeHtml(p.receiver_name) + ' · ' + escapeHtml(p.weight_kg) + ' kg</span>' +
                    '</div>' + btn +
                '</div>'
            );
        }).join('');

        container.querySelectorAll('[data-parcel-id]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var parcelId = parseInt(btn.getAttribute('data-parcel-id'), 10);
                var action = btn.classList.contains('is-add') ? 'add_to_manifest' : 'remove_from_manifest';
                updateManifest(action, parcelId);
            });
        });
    }

    function toggleManifestActions(status) {
        var actions = document.getElementById('manifestActions');
        if (!actions) return;
        actions.hidden = status === 'completed' || status === 'cancelled';
    }

    async function openManifest(missionId) {
        currentMissionId = missionId;
        openModal('manifestModal');
        await loadManifestData();
    }

    async function loadManifestData() {
        try {
            var res = await fetch(apiUrl + '?action=get_manifest&mission_id=' + currentMissionId, { credentials: 'same-origin' });
            var data = await res.json();
            if (!res.ok) throw new Error(data.error || t('transport_error'));

            currentMissionStatus = data.mission ? data.mission.status : null;
            document.getElementById('manifestRef').textContent = data.mission ? data.mission.reference : '—';

            renderManifestList(document.getElementById('pendingList'), data.pending, 'pending');
            renderManifestList(document.getElementById('loadedList'), data.manifest, 'loaded');

            var stats = document.getElementById('manifestStats');
            if (stats) {
                stats.textContent = t('transport_parcels_count').replace(':count', String((data.manifest || []).length));
            }

            toggleManifestActions(currentMissionStatus);
        } catch (err) {
            alert(err.message || t('transport_error'));
        }
    }

    async function updateManifest(action, parcelId) {
        try {
            var res = await fetch(apiUrl + '?action=' + action, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'same-origin',
                body: JSON.stringify({ mission_id: currentMissionId, parcel_id: parcelId }),
            });
            if (!res.ok) {
                var data = await res.json();
                throw new Error(data.error || t('transport_error'));
            }
            await loadManifestData();
            fetchInit();
        } catch (err) {
            alert(err.message || t('transport_error'));
        }
    }

    async function updateMissionStatus(status) {
        try {
            var res = await fetch(apiUrl + '?action=update_mission_status', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'same-origin',
                body: JSON.stringify({ mission_id: currentMissionId, status: status }),
            });
            if (!res.ok) {
                var data = await res.json();
                throw new Error(data.error || t('transport_error'));
            }
            closeModal('manifestModal');
            fetchInit();
        } catch (err) {
            alert(err.message || t('transport_error'));
        }
    }

    function bindCreateForm() {
        var form = document.getElementById('createMissionForm');
        if (!form) return;

        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            var btn = document.getElementById('createMissionBtn');
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> ' + escapeHtml(t('transport_processing'));
            btn.disabled = true;

            try {
                var payload = {
                    vehicle_id: document.getElementById('selVehicle').value,
                    driver_id: document.getElementById('selDriver').value,
                    origin_agency_id: document.getElementById('selOrigin').value,
                    destination_agency_id: document.getElementById('selDest').value,
                };

                var res = await fetch(apiUrl + '?action=create_mission', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    credentials: 'same-origin',
                    body: JSON.stringify(payload),
                });
                var data = await res.json();
                if (!res.ok) throw new Error(data.error || t('transport_error'));

                closeModal('missionModal');
                form.reset();
                await fetchInit();
            } catch (err) {
                alert(err.message || t('transport_error'));
            } finally {
                btn.innerHTML = escapeHtml(t('transport_create_submit'));
                btn.disabled = false;
            }
        });
    }

    function bindModals() {
        document.querySelectorAll('[data-modal-open]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                openModal(btn.getAttribute('data-modal-open'));
            });
        });

        document.querySelectorAll('[data-modal-close]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                closeModal(btn.getAttribute('data-modal-close'));
            });
        });

        document.querySelectorAll('.admin-modal').forEach(function (modal) {
            modal.addEventListener('click', function (e) {
                if (e.target === modal) closeModal(modal.id);
            });
        });
    }

    function bindFilters() {
        var status = document.getElementById('missionStatusFilter');
        var refresh = document.getElementById('transportRefreshBtn');

        if (status) {
            if (cfg.initialStatus) status.value = cfg.initialStatus;
            status.addEventListener('change', fetchInit);
        }
        if (refresh) refresh.addEventListener('click', fetchInit);

        var startBtn = document.getElementById('startMissionBtn');
        var completeBtn = document.getElementById('completeMissionBtn');
        if (startBtn) startBtn.addEventListener('click', function () { updateMissionStatus('in_progress'); });
        if (completeBtn) completeBtn.addEventListener('click', function () { updateMissionStatus('completed'); });
    }

    document.addEventListener('DOMContentLoaded', function () {
        bindModals();
        bindCreateForm();
        bindFilters();
        fetchInit();
    });

    window.ColisTrakTransport = { fetchInit: fetchInit, openManifest: openManifest };
})();
