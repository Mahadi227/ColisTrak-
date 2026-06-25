/**
 * ColisTrak Admin — Network routes (routes, cities, distances, costs)
 */
(function () {
    'use strict';

    var cfg = window.__COLISTRAK_ROUTES__ || {};
    var apiUrl = cfg.apiUrl || '';
    var page = cfg.page || 'routes';
    var listAction = cfg.listAction || 'routes_list';
    var saveAction = cfg.saveAction || 'route_save';
    var canManage = !!cfg.canManage;

    var rows = [];
    var cities = [];
    var routes = [];

    function t(key, replace) {
        var text = (cfg.labels && cfg.labels[key]) || key;
        if (replace) {
            Object.keys(replace).forEach(function (k) {
                text = text.replace(':' + k, replace[k]);
            });
        }
        return text;
    }

    function statusLabel(status) {
        return (cfg.statusLabels && cfg.statusLabels[status]) || status;
    }

    function roadTypeLabel(type) {
        return (cfg.roadTypeLabels && cfg.roadTypeLabels[type]) || type;
    }

    function costTypeLabel(type) {
        return (cfg.costTypeLabels && cfg.costTypeLabels[type]) || type;
    }

    function statusClass(status) {
        if (status === 'active') return 'is-delivered';
        if (status === 'planned') return 'is-transit';
        return 'is-alert';
    }

    function escapeHtml(v) {
        var d = document.createElement('div');
        d.textContent = v == null ? '' : String(v);
        return d.innerHTML;
    }

    function showBanner(msg, type) {
        var b = document.getElementById('routeNetBanner');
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

    function formatKm(km) {
        if (km == null || km === '') return '—';
        return t('route_net_km', { value: km });
    }

    function formatMin(min) {
        if (min == null || min === '') return '—';
        return t('route_net_min', { value: min });
    }

    function cityLabelById(id) {
        var match = cities.find(function (c) { return String(c.id) === String(id); });
        return match ? match.name + ' (' + match.code + ')' : '—';
    }

    function populateCitySelects() {
        ['routeOrigin', 'routeDestination'].forEach(function (id) {
            var sel = document.getElementById(id);
            if (!sel) return;
            var current = sel.value;
            sel.innerHTML = '<option value="">—</option>' + cities.filter(function (c) {
                return String(c.is_active) === '1' || c.is_active === 1 || c.is_active === true;
            }).map(function (c) {
                return '<option value="' + escapeHtml(c.id) + '">' + escapeHtml(c.name + ' (' + c.code + ')') + '</option>';
            }).join('');
            if (current) sel.value = current;
        });
    }

    function populateRouteSelect() {
        var sel = document.getElementById('costRoute');
        if (!sel) return;
        var current = sel.value;
        sel.innerHTML = '<option value="">—</option>' + routes.map(function (r) {
            var label = (r.route_code || '') + ' — ' + (r.name || '');
            return '<option value="' + escapeHtml(r.id) + '">' + escapeHtml(label) + '</option>';
        }).join('');
        if (current) sel.value = current;
    }

    function renderKpis(stats) {
        var el = document.getElementById('routeNetKpis');
        if (!el) return;
        var cards = [];

        if (page === 'cities') {
            cards = [
                { label: t('route_net_kpi_cities_total'), value: stats.total || 0 },
                { label: t('route_net_kpi_cities_active'), value: stats.active || 0 },
            ];
        } else if (page === 'costs') {
            cards = [
                { label: t('route_net_kpi_cost_entries'), value: stats.entries || 0 },
                { label: t('route_net_kpi_total_cost'), value: (stats.total_cost != null ? stats.total_cost : 0) + ' XOF' },
            ];
        } else {
            cards = [
                { label: t('route_net_kpi_total'), value: stats.total || 0 },
                { label: t('route_net_kpi_active'), value: stats.active || 0 },
                { label: t('route_net_kpi_with_distance'), value: stats.with_distance || 0 },
                { label: t('route_net_kpi_avg_km'), value: formatKm(stats.avg_km || 0) },
            ];
        }

        el.innerHTML = cards.map(function (c) {
            return '<article class="admin-metric-card"><span class="admin-metric-label">' + escapeHtml(c.label) +
                '</span><strong class="admin-metric-value">' + escapeHtml(String(c.value)) + '</strong></article>';
        }).join('');
    }

    function editBtnHtml(attr, id) {
        if (!canManage) return '';
        return '<td><button type="button" class="admin-table-action" ' + attr + '="' + id + '" title="' + escapeHtml(t('route_net_edit')) + '">' +
            '<i class="fa-solid fa-pen"></i></button></td>';
    }

    function renderRoutesTable(data) {
        var wrap = document.getElementById('routeNetTableWrap');
        if (!wrap) return;
        if (!data.length) {
            wrap.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(t('route_net_empty')) + '</div>';
            return;
        }
        var actionsHead = canManage ? '<th>' + escapeHtml(t('route_net_col_actions')) + '</th>' : '';
        var body = data.map(function (r) {
            return '<tr>' +
                '<td><span class="admin-tracking-code">' + escapeHtml(r.route_code) + '</span></td>' +
                '<td>' + escapeHtml(r.name) + '</td>' +
                '<td>' + escapeHtml(r.origin_label || r.origin_name) + '</td>' +
                '<td>' + escapeHtml(r.destination_label || r.destination_name) + '</td>' +
                '<td>' + escapeHtml(formatKm(r.distance_km)) + '</td>' +
                '<td>' + escapeHtml(formatMin(r.duration_min)) + '</td>' +
                '<td><span class="admin-status-pill ' + statusClass(r.status) + '">' + escapeHtml(statusLabel(r.status)) + '</span></td>' +
                editBtnHtml('data-edit-route', r.id) +
            '</tr>';
        }).join('');
        wrap.innerHTML = '<table class="admin-parcels-table"><thead><tr>' +
            '<th>' + escapeHtml(t('route_net_col_code')) + '</th>' +
            '<th>' + escapeHtml(t('route_net_col_name')) + '</th>' +
            '<th>' + escapeHtml(t('route_net_col_origin')) + '</th>' +
            '<th>' + escapeHtml(t('route_net_col_destination')) + '</th>' +
            '<th>' + escapeHtml(t('route_net_col_distance')) + '</th>' +
            '<th>' + escapeHtml(t('route_net_col_duration')) + '</th>' +
            '<th>' + escapeHtml(t('route_net_col_status')) + '</th>' +
            actionsHead +
        '</tr></thead><tbody>' + body + '</tbody></table>';

        wrap.querySelectorAll('[data-edit-route]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = parseInt(btn.getAttribute('data-edit-route'), 10);
                var row = rows.find(function (r) { return r.id === id; });
                if (row) openRouteDrawer(row);
            });
        });
    }

    function renderCitiesTable(data) {
        var wrap = document.getElementById('routeNetTableWrap');
        if (!wrap) return;
        if (!data.length) {
            wrap.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(t('route_net_empty')) + '</div>';
            return;
        }
        var actionsHead = canManage ? '<th>' + escapeHtml(t('route_net_col_actions')) + '</th>' : '';
        var body = data.map(function (r) {
            var active = String(r.is_active) === '1' || r.is_active === 1;
            return '<tr>' +
                '<td><span class="admin-tracking-code">' + escapeHtml(r.code) + '</span></td>' +
                '<td>' + escapeHtml(r.name) + '</td>' +
                '<td>' + escapeHtml(r.region || '—') + '</td>' +
                '<td>' + escapeHtml(r.country_code || '—') + '</td>' +
                '<td><span class="admin-status-pill ' + (active ? 'is-delivered' : 'is-alert') + '">' +
                    escapeHtml(active ? t('route_net_status_active') : t('route_net_status_inactive')) + '</span></td>' +
                editBtnHtml('data-edit-city', r.id) +
            '</tr>';
        }).join('');
        wrap.innerHTML = '<table class="admin-parcels-table"><thead><tr>' +
            '<th>' + escapeHtml(t('route_net_col_code')) + '</th>' +
            '<th>' + escapeHtml(t('route_net_col_name')) + '</th>' +
            '<th>' + escapeHtml(t('route_net_col_region')) + '</th>' +
            '<th>' + escapeHtml(t('route_net_col_country')) + '</th>' +
            '<th>' + escapeHtml(t('route_net_col_active')) + '</th>' +
            actionsHead +
        '</tr></thead><tbody>' + body + '</tbody></table>';

        wrap.querySelectorAll('[data-edit-city]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = parseInt(btn.getAttribute('data-edit-city'), 10);
                var row = rows.find(function (r) { return r.id === id; });
                if (row) openCityDrawer(row);
            });
        });
    }

    function renderDistancesTable(data) {
        var wrap = document.getElementById('routeNetTableWrap');
        if (!wrap) return;
        if (!data.length) {
            wrap.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(t('route_net_empty')) + '</div>';
            return;
        }
        var actionsHead = canManage ? '<th>' + escapeHtml(t('route_net_col_actions')) + '</th>' : '';
        var body = data.map(function (r) {
            return '<tr>' +
                '<td><span class="admin-tracking-code">' + escapeHtml(r.route_code) + '</span></td>' +
                '<td>' + escapeHtml(r.origin_label || r.origin_name) + ' → ' + escapeHtml(r.destination_label || r.destination_name) + '</td>' +
                '<td>' + escapeHtml(formatKm(r.distance_km)) + '</td>' +
                '<td>' + escapeHtml(formatMin(r.duration_min)) + '</td>' +
                '<td>' + escapeHtml(roadTypeLabel(r.road_type)) + '</td>' +
                editBtnHtml('data-edit-distance', r.id) +
            '</tr>';
        }).join('');
        wrap.innerHTML = '<table class="admin-parcels-table"><thead><tr>' +
            '<th>' + escapeHtml(t('route_net_col_code')) + '</th>' +
            '<th>' + escapeHtml(t('route_net_col_route')) + '</th>' +
            '<th>' + escapeHtml(t('route_net_col_distance')) + '</th>' +
            '<th>' + escapeHtml(t('route_net_col_duration')) + '</th>' +
            '<th>' + escapeHtml(t('route_net_col_road_type')) + '</th>' +
            actionsHead +
        '</tr></thead><tbody>' + body + '</tbody></table>';

        wrap.querySelectorAll('[data-edit-distance]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = parseInt(btn.getAttribute('data-edit-distance'), 10);
                var row = rows.find(function (r) { return r.id === id; });
                if (row) openDistanceDrawer(row);
            });
        });
    }

    function renderCostsTable(data) {
        var wrap = document.getElementById('routeNetTableWrap');
        if (!wrap) return;
        if (!data.length) {
            wrap.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(t('route_net_empty')) + '</div>';
            return;
        }
        var actionsHead = canManage ? '<th>' + escapeHtml(t('route_net_col_actions')) + '</th>' : '';
        var body = data.map(function (r) {
            var routeLabel = (r.route_code || '') + ' — ' + (r.origin_name || '') + ' → ' + (r.destination_name || '');
            return '<tr>' +
                '<td>' + escapeHtml(routeLabel) + '</td>' +
                '<td>' + escapeHtml(costTypeLabel(r.cost_type)) + '</td>' +
                '<td>' + escapeHtml(r.label) + '</td>' +
                '<td>' + escapeHtml(String(r.amount) + ' ' + (r.currency_code || 'XOF')) + '</td>' +
                editBtnHtml('data-edit-cost', r.id) +
            '</tr>';
        }).join('');
        wrap.innerHTML = '<table class="admin-parcels-table"><thead><tr>' +
            '<th>' + escapeHtml(t('route_net_col_route')) + '</th>' +
            '<th>' + escapeHtml(t('route_net_col_cost_type')) + '</th>' +
            '<th>' + escapeHtml(t('route_net_col_label')) + '</th>' +
            '<th>' + escapeHtml(t('route_net_col_amount')) + '</th>' +
            actionsHead +
        '</tr></thead><tbody>' + body + '</tbody></table>';

        wrap.querySelectorAll('[data-edit-cost]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = parseInt(btn.getAttribute('data-edit-cost'), 10);
                var row = rows.find(function (r) { return r.id === id; });
                if (row) openCostDrawer(row);
            });
        });
    }

    function renderTable(data) {
        if (page === 'cities') renderCitiesTable(data);
        else if (page === 'distances') renderDistancesTable(data);
        else if (page === 'costs') renderCostsTable(data);
        else renderRoutesTable(data);
    }

    function syncRoutePreview() {
        var code = document.getElementById('routeCode');
        var name = document.getElementById('routeName');
        var origin = document.getElementById('routeOrigin');
        var dest = document.getElementById('routeDestination');
        var status = document.getElementById('routeStatus');
        var dist = document.getElementById('routeDistance');

        var codeVal = code && code.value.trim() ? code.value.trim().toUpperCase() : t('route_net_route_code');
        var meta = [];
        if (name && name.value.trim()) meta.push(name.value.trim());
        if (origin && origin.value) meta.push(cityLabelById(origin.value));
        if (dest && dest.value) meta.push('→ ' + cityLabelById(dest.value));
        if (dist && dist.value) meta.push(formatKm(dist.value));

        var previewCode = document.getElementById('routePreviewCode');
        var previewMeta = document.getElementById('routePreviewMeta');
        var previewStatus = document.getElementById('routePreviewStatus');
        if (previewCode) previewCode.textContent = codeVal;
        if (previewMeta) previewMeta.textContent = meta.join(' · ') || '—';
        if (previewStatus && status) {
            previewStatus.textContent = statusLabel(status.value);
            previewStatus.className = 'admin-status-pill ' + statusClass(status.value);
        }
    }

    function resetRouteForm() {
        var form = document.getElementById('routeForm');
        if (!form) return;
        form.reset();
        document.getElementById('routeId').value = '';
        var code = document.getElementById('routeCode');
        if (code) code.disabled = false;
        document.getElementById('routeDrawerTitle').textContent = t('route_net_new');
        document.getElementById('routeDrawerSubtitle').textContent = t('route_net_form_subtitle_new');
        document.getElementById('routeStatus').value = 'active';
        document.getElementById('routeRoadType').value = 'highway';
        syncRoutePreview();
    }

    function openRouteDrawer(row) {
        resetRouteForm();
        populateCitySelects();
        if (row) {
            document.getElementById('routeId').value = row.id;
            var code = document.getElementById('routeCode');
            if (code) {
                code.value = row.route_code || '';
                code.disabled = true;
            }
            document.getElementById('routeName').value = row.name || '';
            document.getElementById('routeOrigin').value = String(row.origin_city_id || '');
            document.getElementById('routeDestination').value = String(row.destination_city_id || '');
            document.getElementById('routeDistance').value = row.distance_km != null ? row.distance_km : '';
            document.getElementById('routeDuration').value = row.duration_min != null ? row.duration_min : '';
            document.getElementById('routeRoadType').value = row.road_type || 'highway';
            document.getElementById('routeStatus').value = row.status || 'active';
            document.getElementById('routeNotes').value = row.notes || '';
            document.getElementById('routeDrawerTitle').textContent = t('route_net_edit');
            document.getElementById('routeDrawerSubtitle').textContent = t('route_net_form_subtitle_edit');
        }
        syncRoutePreview();
        openDrawer('routeDrawer');
    }

    function syncCityPreview() {
        var name = document.getElementById('cityName');
        var code = document.getElementById('cityCode');
        var region = document.getElementById('cityRegion');
        var active = document.getElementById('cityActive');

        var nameVal = name && name.value.trim() ? name.value.trim() : t('route_net_city_name');
        var meta = [];
        if (code && code.value.trim()) meta.push(code.value.trim().toUpperCase());
        if (region && region.value.trim()) meta.push(region.value.trim());

        var previewName = document.getElementById('cityPreviewName');
        var previewMeta = document.getElementById('cityPreviewMeta');
        var previewStatus = document.getElementById('cityPreviewStatus');
        if (previewName) previewName.textContent = nameVal;
        if (previewMeta) previewMeta.textContent = meta.join(' · ') || '—';
        if (previewStatus && active) {
            var isActive = active.checked;
            previewStatus.textContent = isActive ? t('route_net_status_active') : t('route_net_status_inactive');
            previewStatus.className = 'admin-status-pill ' + (isActive ? 'is-delivered' : 'is-alert');
        }
    }

    function resetCityForm() {
        var form = document.getElementById('cityForm');
        if (!form) return;
        form.reset();
        document.getElementById('cityId').value = '';
        var code = document.getElementById('cityCode');
        if (code) code.disabled = false;
        document.getElementById('cityCountry').value = 'CI';
        document.getElementById('cityActive').checked = true;
        document.getElementById('cityDrawerTitle').textContent = t('route_net_city_new');
        document.getElementById('cityDrawerSubtitle').textContent = t('route_net_city_form_subtitle_new');
        syncCityPreview();
    }

    function openCityDrawer(row) {
        resetCityForm();
        if (row) {
            document.getElementById('cityId').value = row.id;
            var code = document.getElementById('cityCode');
            if (code) {
                code.value = row.code || '';
                code.disabled = true;
            }
            document.getElementById('cityName').value = row.name || '';
            document.getElementById('cityRegion').value = row.region || '';
            document.getElementById('cityCountry').value = row.country_code || 'CI';
            document.getElementById('cityLat').value = row.latitude != null ? row.latitude : '';
            document.getElementById('cityLng').value = row.longitude != null ? row.longitude : '';
            document.getElementById('cityActive').checked = String(row.is_active) === '1' || row.is_active === 1;
            document.getElementById('cityDrawerTitle').textContent = t('route_net_city_edit');
            document.getElementById('cityDrawerSubtitle').textContent = t('route_net_city_form_subtitle_edit');
        }
        syncCityPreview();
        openDrawer('cityDrawer');
    }

    function syncDistancePreview() {
        var km = document.getElementById('distanceKm');
        var min = document.getElementById('distanceMin');
        var label = document.getElementById('distanceRouteLabel');
        var previewKm = document.getElementById('distancePreviewKm');
        if (previewKm) previewKm.textContent = km && km.value ? formatKm(km.value) : '—';
        var previewMeta = document.getElementById('distancePreviewMeta');
        if (previewMeta && min && min.value) previewMeta.textContent = formatMin(min.value);
    }

    function openDistanceDrawer(row) {
        document.getElementById('distanceId').value = row.id;
        document.getElementById('distanceRouteLabel').value = (row.route_code || '') + ' — ' +
            (row.origin_label || row.origin_name) + ' → ' + (row.destination_label || row.destination_name);
        document.getElementById('distancePreviewCode').textContent = row.route_code || '—';
        document.getElementById('distancePreviewMeta').textContent = row.name || '—';
        document.getElementById('distanceKm').value = row.distance_km != null ? row.distance_km : '';
        document.getElementById('distanceMin').value = row.duration_min != null ? row.duration_min : '';
        document.getElementById('distanceRoadType').value = row.road_type || 'highway';
        syncDistancePreview();
        openDrawer('distanceDrawer');
    }

    function syncCostPreview() {
        var label = document.getElementById('costLabel');
        var amount = document.getElementById('costAmount');
        var type = document.getElementById('costType');
        var route = document.getElementById('costRoute');

        var previewLabel = document.getElementById('costPreviewLabel');
        var previewMeta = document.getElementById('costPreviewMeta');
        var previewAmount = document.getElementById('costPreviewAmount');

        if (previewLabel) previewLabel.textContent = label && label.value.trim() ? label.value.trim() : t('route_net_cost_label');
        var meta = [];
        if (type) meta.push(costTypeLabel(type.value));
        if (route && route.value) {
            var match = routes.find(function (r) { return String(r.id) === String(route.value); });
            if (match) meta.push(match.route_code);
        }
        if (previewMeta) previewMeta.textContent = meta.join(' · ') || '—';
        if (previewAmount) previewAmount.textContent = amount && amount.value ? amount.value + ' XOF' : '—';
    }

    function resetCostForm() {
        var form = document.getElementById('costForm');
        if (!form) return;
        form.reset();
        document.getElementById('costId').value = '';
        document.getElementById('costCurrency').value = 'XOF';
        document.getElementById('costType').value = 'operating';
        document.getElementById('costDrawerTitle').textContent = t('route_net_cost_new');
        document.getElementById('costDrawerSubtitle').textContent = t('route_net_cost_form_subtitle_new');
        populateRouteSelect();
        syncCostPreview();
    }

    function openCostDrawer(row) {
        resetCostForm();
        if (row) {
            document.getElementById('costId').value = row.id;
            document.getElementById('costRoute').value = String(row.route_id || '');
            document.getElementById('costType').value = row.cost_type || 'operating';
            document.getElementById('costLabel').value = row.label || '';
            document.getElementById('costAmount').value = row.amount != null ? row.amount : '';
            document.getElementById('costCurrency').value = row.currency_code || 'XOF';
            document.getElementById('costNotes').value = row.notes || '';
            document.getElementById('costDrawerTitle').textContent = t('route_net_cost_edit');
            document.getElementById('costDrawerSubtitle').textContent = t('route_net_cost_form_subtitle_edit');
        }
        syncCostPreview();
        openDrawer('costDrawer');
    }

    async function load() {
        try {
            var res = await fetch(apiUrl + '?action=' + encodeURIComponent(listAction), { credentials: 'same-origin' });
            var data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.error || t('route_net_error'));
            rows = data.rows || [];
            if (data.cities) cities = data.cities;
            if (data.routes) routes = data.routes;
            renderKpis(data.stats || {});
            renderTable(rows);
        } catch (err) {
            var wrap = document.getElementById('routeNetTableWrap');
            if (wrap) wrap.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(err.message) + '</div>';
            showBanner(err.message, 'error');
        }
    }

    async function loadCitiesForRoutes() {
        if (page !== 'routes' && page !== 'cities') return;
        try {
            var res = await fetch(apiUrl + '?action=cities_list', { credentials: 'same-origin' });
            var data = await res.json();
            if (data.success) cities = data.rows || [];
        } catch (e) {
            // ignore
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
                ['routeDrawer', 'cityDrawer', 'distanceDrawer', 'costDrawer'].forEach(closeDrawer);
            }
        });

        ['routeCode', 'routeName', 'routeOrigin', 'routeDestination', 'routeStatus', 'routeDistance'].forEach(function (id) {
            document.getElementById(id)?.addEventListener('input', syncRoutePreview);
            document.getElementById(id)?.addEventListener('change', syncRoutePreview);
        });

        ['cityName', 'cityCode', 'cityRegion', 'cityActive'].forEach(function (id) {
            document.getElementById(id)?.addEventListener('input', syncCityPreview);
            document.getElementById(id)?.addEventListener('change', syncCityPreview);
        });

        ['distanceKm', 'distanceMin'].forEach(function (id) {
            document.getElementById(id)?.addEventListener('input', syncDistancePreview);
        });

        ['costLabel', 'costAmount', 'costType', 'costRoute'].forEach(function (id) {
            document.getElementById(id)?.addEventListener('input', syncCostPreview);
            document.getElementById(id)?.addEventListener('change', syncCostPreview);
        });

        document.getElementById('routeForm')?.addEventListener('submit', async function (e) {
            e.preventDefault();
            var submitBtn = document.getElementById('routeSubmitBtn');
            if (submitBtn) submitBtn.disabled = true;
            try {
                var fd = new FormData(e.target);
                var body = Object.fromEntries(fd.entries());
                if (!body.id || String(body.id).trim() === '') delete body.id;
                else body.id = parseInt(body.id, 10);
                var res = await fetch(apiUrl + '?action=' + saveAction, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(body),
                });
                var data = await res.json();
                if (!res.ok || !data.success) throw new Error(data.error || t('route_net_error'));
                closeDrawer('routeDrawer');
                resetRouteForm();
                showBanner(t('route_net_save'), 'success');
                load();
            } catch (err) {
                showBanner(err.message, 'error');
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });

        document.getElementById('cityForm')?.addEventListener('submit', async function (e) {
            e.preventDefault();
            var submitBtn = document.getElementById('citySubmitBtn');
            if (submitBtn) submitBtn.disabled = true;
            try {
                var fd = new FormData(e.target);
                var body = Object.fromEntries(fd.entries());
                body.is_active = document.getElementById('cityActive').checked ? 1 : 0;
                if (!body.id || String(body.id).trim() === '') delete body.id;
                else body.id = parseInt(body.id, 10);
                var res = await fetch(apiUrl + '?action=' + saveAction, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(body),
                });
                var data = await res.json();
                if (!res.ok || !data.success) throw new Error(data.error || t('route_net_error'));
                closeDrawer('cityDrawer');
                resetCityForm();
                showBanner(t('route_net_save'), 'success');
                load();
            } catch (err) {
                showBanner(err.message, 'error');
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });

        document.getElementById('distanceForm')?.addEventListener('submit', async function (e) {
            e.preventDefault();
            var submitBtn = document.getElementById('distanceSubmitBtn');
            if (submitBtn) submitBtn.disabled = true;
            try {
                var fd = new FormData(e.target);
                var body = Object.fromEntries(fd.entries());
                body.id = parseInt(body.id, 10);
                var res = await fetch(apiUrl + '?action=' + saveAction, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(body),
                });
                var data = await res.json();
                if (!res.ok || !data.success) throw new Error(data.error || t('route_net_error'));
                closeDrawer('distanceDrawer');
                showBanner(t('route_net_save'), 'success');
                load();
            } catch (err) {
                showBanner(err.message, 'error');
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });

        document.getElementById('costForm')?.addEventListener('submit', async function (e) {
            e.preventDefault();
            var submitBtn = document.getElementById('costSubmitBtn');
            if (submitBtn) submitBtn.disabled = true;
            try {
                var fd = new FormData(e.target);
                var body = Object.fromEntries(fd.entries());
                if (!body.id || String(body.id).trim() === '') delete body.id;
                else body.id = parseInt(body.id, 10);
                body.route_id = parseInt(body.route_id, 10);
                body.amount = parseFloat(body.amount);
                var res = await fetch(apiUrl + '?action=' + saveAction, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(body),
                });
                var data = await res.json();
                if (!res.ok || !data.success) throw new Error(data.error || t('route_net_error'));
                closeDrawer('costDrawer');
                resetCostForm();
                showBanner(t('route_net_save'), 'success');
                load();
            } catch (err) {
                showBanner(err.message, 'error');
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    }

    document.addEventListener('DOMContentLoaded', async function () {
        document.getElementById('routeNetRefreshBtn')?.addEventListener('click', load);

        document.getElementById('routeNetPrimaryBtn')?.addEventListener('click', async function () {
            if (page === 'routes') {
                await loadCitiesForRoutes();
                if (!cities.length) {
                    showBanner(t('route_net_empty'), 'error');
                    return;
                }
                openRouteDrawer(null);
            } else if (page === 'cities') {
                openCityDrawer(null);
            } else if (page === 'costs') {
                if (!routes.length) {
                    showBanner(t('route_net_empty'), 'error');
                    return;
                }
                openCostDrawer(null);
            }
        });

        if (canManage) bindDrawers();
        await load();
        if (page === 'routes') {
            cities = cities.length ? cities : rows;
            await loadCitiesForRoutes();
        }
    });
})();
