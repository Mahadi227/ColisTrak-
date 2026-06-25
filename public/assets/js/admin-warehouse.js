/**
 * ColisTrak Admin — Warehouse (WMS) module
 */
(function () {
    'use strict';

    var cfg = window.__COLISTRAK_WAREHOUSE__ || {};
    var apiUrl = cfg.apiUrl || '';
    var agenciesData = [];
    var warehousesData = [];
    var currentSlot = null;
    var canManage = !!cfg.canManage;

    function t(key, vars) {
        var text = (cfg.labels && cfg.labels[key]) || key;
        if (!vars) return text;
        Object.keys(vars).forEach(function (k) {
            text = text.replace(':' + k, String(vars[k]));
        });
        return text;
    }

    function statusLabel(status) {
        return (cfg.slotStatusLabels && cfg.slotStatusLabels[status]) || status;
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

    function slotStatusClass(status) {
        if (status === 'available') return 'is-available';
        if (status === 'occupied') return 'is-occupied';
        if (status === 'reserved') return 'is-reserved';
        if (status === 'damaged') return 'is-damaged';
        return '';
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
        var banner = document.getElementById('warehouseBanner');
        if (!banner) return;
        banner.hidden = false;
        banner.className = 'admin-parcels-banner' + (type ? ' is-' + type : '');
        banner.textContent = message;
    }

    function hideBanner() {
        var banner = document.getElementById('warehouseBanner');
        if (banner) banner.hidden = true;
    }

    function updateKpis(stats) {
        if (!stats) return;
        var map = {
            kpiSlots: stats.slots,
            kpiAvailable: stats.available,
            kpiOccupied: stats.occupied,
            kpiReserved: stats.reserved,
            kpiDamaged: stats.damaged,
        };
        Object.keys(map).forEach(function (id) {
            var el = document.getElementById(id);
            if (el) el.textContent = map[id] != null ? String(map[id]) : '0';
        });
    }

    function flattenWarehouses(agencies) {
        var list = [];
        (agencies || []).forEach(function (agency) {
            (agency.warehouses || []).forEach(function (warehouse) {
                list.push(Object.assign({}, warehouse, {
                    agency_id: agency.id,
                    agency_name: agency.name,
                    agency_type: agency.type,
                    agency_city: agency.city,
                }));
            });
        });
        return list;
    }

    function populateAgencyFilter(agencies) {
        var sel = document.getElementById('agencyFilter');
        if (!sel) return;
        var current = sel.value;
        sel.innerHTML = '<option value="">' + escapeHtml(t('warehouse_filter_all')) + '</option>';
        agencies.forEach(function (agency) {
            var opt = document.createElement('option');
            opt.value = String(agency.id);
            opt.textContent = agency.name + (agency.city ? ' · ' + agency.city : '');
            sel.appendChild(opt);
        });
        if (current) sel.value = current;
    }

    function populateWarehouseFilter(warehouses) {
        var sel = document.getElementById('warehouseFilter');
        if (!sel) return;
        var current = sel.value;
        sel.innerHTML = '<option value="">' + escapeHtml(t('warehouse_filter_all')) + '</option>';
        warehouses.forEach(function (w) {
            var opt = document.createElement('option');
            opt.value = String(w.id);
            opt.textContent = w.name + (w.agency_name ? ' · ' + w.agency_name : '');
            sel.appendChild(opt);
        });
        if (current) sel.value = current;
    }

    function getFilters() {
        return {
            agencyId: document.getElementById('agencyFilter')?.value || '',
            warehouseId: document.getElementById('warehouseFilter')?.value || '',
            status: document.getElementById('statusFilter')?.value || '',
        };
    }

    function slotPassesFilter(slot, statusFilter) {
        if (!statusFilter) return true;
        return (slot.effective_status || slot.status) === statusFilter;
    }

    function renderWarehousePanel(warehouse, filters) {
        if (filters.warehouseId && String(warehouse.id) !== filters.warehouseId) {
            return null;
        }

        var panel = document.createElement('article');
        panel.className = 'admin-panel admin-warehouse-panel';

        var head = document.createElement('header');
        head.className = 'admin-panel-head';
        head.innerHTML =
            '<div>' +
                '<h2><i class="fa-solid fa-warehouse" aria-hidden="true"></i> ' + escapeHtml(warehouse.name) + '</h2>' +
                '<p class="admin-parcels-hint">' + escapeHtml(warehouse.code || warehouse.agency_name || '') + '</p>' +
            '</div>';
        panel.appendChild(head);

        var body = document.createElement('div');
        body.className = 'admin-warehouse-panel-body';

        var hasVisibleSlots = false;
        (warehouse.zones || []).forEach(function (zone) {
            var visibleSlots = (zone.slots || []).filter(function (s) {
                return slotPassesFilter(s, filters.status);
            });
            if (!visibleSlots.length) return;
            hasVisibleSlots = true;

            var zoneBlock = document.createElement('section');
            zoneBlock.className = 'admin-warehouse-zone';
            zoneBlock.innerHTML =
                '<h3 class="admin-warehouse-zone-title">' +
                    '<i class="fa-solid fa-layer-group" aria-hidden="true"></i> ' +
                    escapeHtml(zone.name) +
                '</h3>';

            var slotsGrid = document.createElement('div');
            slotsGrid.className = 'admin-warehouse-slots';

            visibleSlots.forEach(function (slot) {
                var effective = slot.effective_status || slot.status;
                var card = document.createElement('button');
                card.type = 'button';
                card.className = 'admin-warehouse-slot ' + slotStatusClass(effective);

                var parcelsHtml = '';
                (slot.parcels || []).forEach(function (p) {
                    var tn = typeof p === 'string' ? p : p.tracking_number;
                    parcelsHtml += '<span class="admin-warehouse-parcel-tag">' + escapeHtml(tn) + '</span>';
                });

                card.innerHTML =
                    '<span class="admin-warehouse-slot-name">' + escapeHtml(slot.name) + '</span>' +
                    '<span class="admin-status-pill ' + slotStatusClass(effective) + '">' + escapeHtml(statusLabel(effective)) + '</span>' +
                    (parcelsHtml || '<span class="admin-warehouse-slot-empty">' + escapeHtml(t('warehouse_no_parcels')) + '</span>');

                card.addEventListener('click', function () {
                    openSlotModal(warehouse, zone, slot);
                });

                slotsGrid.appendChild(card);
            });

            zoneBlock.appendChild(slotsGrid);
            body.appendChild(zoneBlock);
        });

        if (!hasVisibleSlots) {
            body.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(t('warehouse_empty')) + '</div>';
        }

        panel.appendChild(body);
        return panel;
    }

    function renderAgencies(agencies) {
        var grid = document.getElementById('warehouseGrid');
        if (!grid) return;

        var filters = getFilters();
        var filteredAgencies = agencies.filter(function (agency) {
            return !filters.agencyId || String(agency.id) === filters.agencyId;
        });

        if (!filteredAgencies.length) {
            grid.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(t('warehouse_empty')) + '</div>';
            return;
        }

        grid.innerHTML = '';
        var hasContent = false;

        filteredAgencies.forEach(function (agency) {
            var group = document.createElement('section');
            group.className = 'admin-warehouse-agency-group ' + typeClass(agency.type);
            if (agency.parent_agency_id) {
                group.classList.add('is-child');
            }

            var groupHead = document.createElement('header');
            groupHead.className = 'admin-warehouse-agency-head';
            groupHead.innerHTML =
                '<div>' +
                    '<h2>' + escapeHtml(agency.name) + '</h2>' +
                    '<p class="admin-parcels-hint">' +
                        escapeHtml([agency.code, agency.city].filter(Boolean).join(' · ')) +
                    '</p>' +
                '</div>' +
                '<span class="admin-status-pill ' + typeClass(agency.type) + '">' + escapeHtml(agency.type) + '</span>';

            group.appendChild(groupHead);

            var warehousesWrap = document.createElement('div');
            warehousesWrap.className = 'admin-warehouse-agency-body';

            if (!agency.warehouses || !agency.warehouses.length) {
                var empty = document.createElement('div');
                empty.className = 'admin-warehouse-agency-empty';
                empty.innerHTML =
                    '<p>' + escapeHtml(t('warehouse_no_warehouse')) + '</p>' +
                    (canManage
                        ? '<p class="admin-parcels-hint">' + escapeHtml(t('warehouse_provision_hint')) + '</p>' +
                          '<button type="button" class="admin-parcels-primary admin-warehouse-provision-btn" data-agency-id="' + agency.id + '">' +
                              '<i class="fa-solid fa-warehouse"></i> ' + escapeHtml(t('warehouse_provision')) +
                          '</button>'
                        : '');

                if (canManage) {
                    empty.querySelector('button').addEventListener('click', function () {
                        provisionWarehouse(agency.id);
                    });
                }

                warehousesWrap.appendChild(empty);
                hasContent = true;
            } else {
                var visibleCount = 0;
                agency.warehouses.forEach(function (warehouse) {
                    var warehouseWithAgency = Object.assign({}, warehouse, {
                        agency_name: agency.name,
                    });
                    var panel = renderWarehousePanel(warehouseWithAgency, filters);
                    if (panel) {
                        warehousesWrap.appendChild(panel);
                        visibleCount++;
                        hasContent = true;
                    }
                });

                if (!visibleCount && agency.warehouses.length) {
                    warehousesWrap.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(t('warehouse_empty')) + '</div>';
                    hasContent = true;
                }
            }

            group.appendChild(warehousesWrap);
            grid.appendChild(group);
        });

        if (!hasContent) {
            grid.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(t('warehouse_empty')) + '</div>';
        }
    }

    function openSlotModal(warehouse, zone, slot) {
        currentSlot = {
            id: slot.id,
            name: slot.name,
            status: slot.status,
            parcels: slot.parcels || [],
            warehouse: warehouse.name,
            zone: zone.name,
        };

        document.getElementById('slotModalSubtitle').textContent =
            warehouse.name + ' · ' + zone.name + ' · ' + slot.name;

        document.getElementById('slotStatusSelect').value =
            slot.status === 'occupied' ? 'available' : slot.status;

        var list = document.getElementById('slotParcelsList');
        list.innerHTML = '';
        var parcels = slot.parcels || [];

        if (!parcels.length) {
            list.innerHTML = '<span class="admin-parcels-hint">' + escapeHtml(t('warehouse_no_parcels')) + '</span>';
        } else {
            parcels.forEach(function (p) {
                var tn = typeof p === 'string' ? p : p.tracking_number;
                var row = document.createElement('div');
                row.className = 'admin-warehouse-slot-parcel-row';
                row.innerHTML =
                    '<span class="admin-tracking-code">' + escapeHtml(tn) + '</span>' +
                    '<button type="button" class="admin-parcels-secondary admin-warehouse-unassign-btn">' +
                        escapeHtml(t('warehouse_slot_unassign')) +
                    '</button>';
                row.querySelector('button').addEventListener('click', function () {
                    unassignParcel(tn);
                });
                list.appendChild(row);
            });
        }

        document.getElementById('assignParcelInput').value = '';
        openModal('slotModal');
    }

    async function fetchWMS() {
        var grid = document.getElementById('warehouseGrid');
        var btn = document.getElementById('warehouseRefreshBtn');
        hideBanner();

        if (btn) {
            var icon = btn.querySelector('i');
            if (icon) icon.classList.add('fa-spin');
        }

        try {
            var res = await fetch(apiUrl, { credentials: 'same-origin' });
            var result = await res.json();
            if (!res.ok || !result.success) {
                throw new Error(result.error || t('warehouse_error'));
            }

            agenciesData = result.agencies || [];
            warehousesData = result.data || flattenWarehouses(agenciesData);
            canManage = !!result.can_manage;
            updateKpis(result.stats);
            populateAgencyFilter(agenciesData);

            var filters = getFilters();
            var scopedWarehouses = warehousesData;
            if (filters.agencyId) {
                scopedWarehouses = warehousesData.filter(function (w) {
                    return String(w.agency_id) === filters.agencyId;
                });
            }
            populateWarehouseFilter(scopedWarehouses);
            renderAgencies(agenciesData);
        } catch (err) {
            if (grid) {
                grid.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(err.message || t('warehouse_error')) + '</div>';
            }
            showBanner(err.message || t('warehouse_error'), 'error');
        } finally {
            if (btn) {
                var iconDone = btn.querySelector('i');
                if (iconDone) iconDone.classList.remove('fa-spin');
            }
        }
    }

    async function provisionWarehouse(agencyId) {
        hideBanner();
        try {
            var res = await fetch(apiUrl + '?action=provision', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ agency_id: agencyId }),
            });
            var result = await res.json();
            if (!res.ok || !result.success) throw new Error(result.error || t('warehouse_error'));
            await fetchWMS();
        } catch (err) {
            showBanner(err.message || t('warehouse_error'), 'error');
        }
    }

    async function updateSlotStatus() {
        if (!currentSlot) return;
        var btn = document.getElementById('updateSlotBtn');
        var status = document.getElementById('slotStatusSelect').value;
        btn.disabled = true;

        try {
            var res = await fetch(apiUrl, {
                method: 'PUT',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ slot_id: currentSlot.id, status: status }),
            });
            var result = await res.json();
            if (!res.ok || !result.success) throw new Error(result.error || t('warehouse_error'));
            closeModal('slotModal');
            await fetchWMS();
        } catch (err) {
            showBanner(err.message || t('warehouse_error'), 'error');
        } finally {
            btn.disabled = false;
        }
    }

    async function assignParcel() {
        if (!currentSlot) return;
        var tracking = document.getElementById('assignParcelInput').value.trim();
        if (!tracking) return;

        var btn = document.getElementById('assignParcelBtn');
        btn.disabled = true;

        try {
            var res = await fetch(apiUrl, {
                method: 'PATCH',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ slot_id: currentSlot.id, tracking_number: tracking }),
            });
            var result = await res.json();
            if (!res.ok || !result.success) throw new Error(result.error || t('warehouse_error'));
            closeModal('slotModal');
            await fetchWMS();
        } catch (err) {
            showBanner(err.message || t('warehouse_error'), 'error');
        } finally {
            btn.disabled = false;
        }
    }

    async function unassignParcel(tracking) {
        if (!tracking) return;

        try {
            var res = await fetch(apiUrl, {
                method: 'PATCH',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ slot_id: null, tracking_number: tracking }),
            });
            var result = await res.json();
            if (!res.ok || !result.success) throw new Error(result.error || t('warehouse_error'));
            closeModal('slotModal');
            await fetchWMS();
        } catch (err) {
            showBanner(err.message || t('warehouse_error'), 'error');
        }
    }

    function bindControls() {
        document.getElementById('warehouseRefreshBtn')?.addEventListener('click', fetchWMS);
        document.getElementById('agencyFilter')?.addEventListener('change', function () {
            var filters = getFilters();
            var scopedWarehouses = warehousesData;
            if (filters.agencyId) {
                scopedWarehouses = warehousesData.filter(function (w) {
                    return String(w.agency_id) === filters.agencyId;
                });
            }
            populateWarehouseFilter(scopedWarehouses);
            document.getElementById('warehouseFilter').value = '';
            renderAgencies(agenciesData);
        });
        document.getElementById('warehouseFilter')?.addEventListener('change', function () {
            renderAgencies(agenciesData);
        });
        document.getElementById('statusFilter')?.addEventListener('change', function () {
            renderAgencies(agenciesData);
        });
        document.getElementById('updateSlotBtn')?.addEventListener('click', updateSlotStatus);
        document.getElementById('assignParcelBtn')?.addEventListener('click', assignParcel);
        document.getElementById('assignParcelInput')?.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                assignParcel();
            }
        });

        document.querySelectorAll('[data-modal-close]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                closeModal(btn.getAttribute('data-modal-close'));
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        bindControls();
        fetchWMS();
    });
})();
