/**
 * ColisTrak Admin — Route history (MapLibre GL replay & analytics)
 */
(function () {
    'use strict';

    var cfg = window.__COLISTRAK_ROUTE__ || {};
    var map = null;
    var mapReady = false;
    var currentStyle = 'streets';
    var routePoints = [];
    var replayTimer = null;
    var panelOpen = true;
    var PANEL_KEY = 'colistrak_route_panel_open';
    var agenciesData = cfg.agencies || [];
    var agencyMarkers = {};
    var showAgencies = true;
    var vehiclesData = [];
    var vehicleMarkers = {};
    var showVehicles = true;
    var fleetSyncTimer = null;
    var hasFitOnce = false;
    var currentVehicle = null;
    var replayMarker = null;

    var CARTO_VOYAGER = 'https://basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}@2x.png';
    var ESRI_SAT = 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}';
    var ESRI_LABELS = 'https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}';
    var ESRI_ROADS = 'https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Transportation/MapServer/tile/{z}/{y}/{x}';

    function t(key, replace) {
        var text = (cfg.labels && cfg.labels[key]) || key;
        if (replace) {
            Object.keys(replace).forEach(function (k) {
                text = text.replace(':' + k, String(replace[k]));
            });
        }
        return text;
    }

    function escapeHtml(value) {
        var div = document.createElement('div');
        div.textContent = value == null ? '' : String(value);
        return div.innerHTML;
    }

    function accentColor() {
        return getComputedStyle(document.documentElement).getPropertyValue('--ops-accent').trim() || '#d4a017';
    }

    function tealColor() {
        return getComputedStyle(document.documentElement).getPropertyValue('--ops-teal').trim() || '#14b8a6';
    }

    function buildRasterStyle(sources, layers) {
        return { version: 8, glyphs: 'https://demotiles.maplibre.org/font/{fontstack}/{range}.pbf', sources: sources, layers: layers };
    }

    function getStyleSpec(styleId) {
        var key = cfg.maptilerKey || '';
        if (key && styleId === 'streets') {
            return 'https://api.maptiler.com/maps/streets-v2/style.json?key=' + encodeURIComponent(key);
        }
        if (key && (styleId === 'satellite' || styleId === 'hybrid')) {
            return 'https://api.maptiler.com/maps/hybrid/style.json?key=' + encodeURIComponent(key);
        }
        if (styleId === 'satellite') {
            return buildRasterStyle(
                { sat: { type: 'raster', tiles: [ESRI_SAT], tileSize: 256, maxzoom: 19 } },
                [{ id: 'sat', type: 'raster', source: 'sat' }]
            );
        }
        if (styleId === 'hybrid') {
            return buildRasterStyle({
                sat: { type: 'raster', tiles: [ESRI_SAT], tileSize: 256, maxzoom: 19 },
                roads: { type: 'raster', tiles: [ESRI_ROADS], tileSize: 256, maxzoom: 19 },
                labels: { type: 'raster', tiles: [ESRI_LABELS], tileSize: 256, maxzoom: 19 },
            }, [
                { id: 'sat', type: 'raster', source: 'sat' },
                { id: 'roads', type: 'raster', source: 'roads', paint: { 'raster-opacity': 0.85 } },
                { id: 'labels', type: 'raster', source: 'labels', paint: { 'raster-opacity': 0.9 } },
            ]);
        }
        return buildRasterStyle(
            { streets: { type: 'raster', tiles: [CARTO_VOYAGER], tileSize: 256, maxzoom: 20 } },
            [{ id: 'streets', type: 'raster', source: 'streets' }]
        );
    }

    function setMapLoading(loading) {
        var loader = document.getElementById('mapLoader');
        if (loader) loader.classList.toggle('is-hidden', !loading);
    }

    function setMapStatus(text) {
        var el = document.getElementById('mapStatusText');
        if (el) el.textContent = text;
    }

    function showBanner(message, type) {
        var banner = document.getElementById('routeBanner');
        if (!banner) return;
        banner.hidden = false;
        banner.className = 'admin-route-banner' + (type ? ' is-' + type : '');
        banner.textContent = message;
    }

    function hideBanner() {
        var banner = document.getElementById('routeBanner');
        if (banner) banner.hidden = true;
    }

    function vehicleIcon(type) {
        if (type === 'truck') return 'fa-truck';
        if (type === 'van') return 'fa-shuttle-van';
        if (type === 'motorcycle') return 'fa-motorcycle';
        return 'fa-truck-fast';
    }

    function vehicleTypeLabel(type) {
        return (cfg.vehicleTypeLabels && cfg.vehicleTypeLabels[type]) || type;
    }

    function vehicleStatusLabel(status) {
        return (cfg.vehicleStatusLabels && cfg.vehicleStatusLabels[status]) || status;
    }

    function vehicleStatusClass(status) {
        if (status === 'available') return 'is-delivered';
        if (status === 'in_transit') return 'is-transit';
        if (status === 'maintenance' || status === 'out_of_service') return 'is-alert';
        return 'is-transit';
    }

    function speedLabel(speed) {
        return t('livemap_speed', { speed: Math.round(speed || 0) });
    }

    function markerAccentColor(vehicle) {
        if (vehicle.status === 'maintenance' || vehicle.status === 'out_of_service') {
            return getComputedStyle(document.documentElement).getPropertyValue('--ops-danger').trim() || '#ef4444';
        }
        if (vehicle.is_live) return accentColor();
        return getComputedStyle(document.documentElement).getPropertyValue('--ops-muted').trim() || '#94a3b8';
    }

    function renderFleetMarkerContent(vehicle) {
        var liveClass = vehicle.is_live ? ' is-live' : '';
        var movingClass = vehicle.is_live && vehicle.speed >= 5 ? ' is-moving' : '';
        var parkedClass = !vehicle.is_live ? ' is-parked' : '';
        var maintClass = vehicle.status === 'maintenance' ? ' is-maintenance' : '';
        return (
            '<div class="admin-live-map-vehicle-marker' + liveClass + movingClass + parkedClass + maintClass + '">' +
                '<div class="admin-live-map-vehicle-marker-pin">' +
                    '<div class="admin-live-map-vehicle-marker-badge">' +
                        '<i class="fa-solid ' + vehicleIcon(vehicle.type) + '" aria-hidden="true"></i>' +
                    '</div>' +
                    '<div class="admin-live-map-vehicle-marker-tail" aria-hidden="true"></div>' +
                '</div>' +
            '</div>'
        );
    }

    function applyFleetMarkerStyle(wrap, vehicle) {
        var markerEl = wrap.querySelector('.admin-live-map-vehicle-marker');
        if (!markerEl) return;
        markerEl.classList.toggle('is-live', !!vehicle.is_live);
        markerEl.classList.toggle('is-moving', vehicle.is_live && vehicle.speed >= 5);
        markerEl.classList.toggle('is-parked', !vehicle.is_live);
        markerEl.classList.toggle('is-maintenance', vehicle.status === 'maintenance');
        markerEl.style.setProperty('--marker-color', markerAccentColor(vehicle));

        var badge = markerEl.querySelector('.admin-live-map-vehicle-marker-badge');
        if (badge) {
            badge.innerHTML = '<i class="fa-solid ' + vehicleIcon(vehicle.type) + '" aria-hidden="true"></i>';
        }
    }

    function createFleetMarkerElement(vehicle) {
        var wrap = document.createElement('div');
        wrap.className = 'admin-live-map-vehicle-marker-wrap';
        wrap.innerHTML = renderFleetMarkerContent(vehicle);
        applyFleetMarkerStyle(wrap, vehicle);
        return wrap;
    }

    function buildVehiclePopupHtml(vehicle) {
        return (
            '<div class="admin-live-map-vehicle-popup">' +
                '<div class="admin-live-map-popup-title">' + escapeHtml(vehicle.registration) + '</div>' +
                '<div class="admin-live-map-popup-badges">' +
                    '<span class="admin-status-pill is-transit">' + escapeHtml(vehicleTypeLabel(vehicle.type)) + '</span>' +
                    '<span class="admin-status-pill ' + vehicleStatusClass(vehicle.status) + '">' + escapeHtml(vehicleStatusLabel(vehicle.status)) + '</span>' +
                '</div>' +
                '<div class="admin-live-map-popup-row"><i class="fa-solid fa-user"></i> ' + escapeHtml(vehicle.driver || '—') + '</div>' +
                (vehicle.is_live
                    ? '<div class="admin-live-map-popup-row"><i class="fa-solid fa-gauge-high"></i> ' + escapeHtml(speedLabel(vehicle.speed)) + '</div>'
                    : '<div class="admin-live-map-popup-row"><i class="fa-solid fa-warehouse"></i> ' + escapeHtml(t('livemap_parked')) + '</div>') +
            '</div>'
        );
    }

    function clearVehicleMarkers() {
        Object.keys(vehicleMarkers).forEach(function (id) {
            vehicleMarkers[id].remove();
            delete vehicleMarkers[id];
        });
    }

    function clearStaleVehicleMarkers(vehicles) {
        var activeIds = {};
        vehicles.forEach(function (v) { activeIds[String(v.vehicle_id)] = true; });
        Object.keys(vehicleMarkers).forEach(function (id) {
            if (!activeIds[id]) {
                vehicleMarkers[id].remove();
                delete vehicleMarkers[id];
            }
        });
    }

    function closeAllVehiclePopups(exceptId) {
        Object.keys(vehicleMarkers).forEach(function (id) {
            if (exceptId != null && String(id) === String(exceptId)) return;
            var popup = vehicleMarkers[id].getPopup();
            if (popup && popup.isOpen()) popup.remove();
        });
    }

    function highlightFleetMarkers() {
        var selectedId = document.getElementById('vehicleSelect')?.value || '';
        Object.keys(vehicleMarkers).forEach(function (id) {
            var wrap = vehicleMarkers[id].getElement();
            if (wrap) {
                wrap.classList.toggle('is-selected', selectedId && String(selectedId) === String(id));
            }
        });
    }

    function selectVehicleFromMap(vehicle) {
        var select = document.getElementById('vehicleSelect');
        if (select) {
            select.value = String(vehicle.vehicle_id);
            highlightFleetMarkers();
        }
        closeAllVehiclePopups(vehicle.vehicle_id);
        var marker = vehicleMarkers[vehicle.vehicle_id];
        if (marker && marker.getPopup() && !marker.getPopup().isOpen()) {
            marker.togglePopup();
        }
    }

    function ensureVehicleMarker(vehicle) {
        if (!showVehicles || !map) return;

        var vid = vehicle.vehicle_id;
        var lngLat = [vehicle.lng, vehicle.lat];

        if (!vehicleMarkers[vid]) {
            var el = createFleetMarkerElement(vehicle);
            el.addEventListener('click', function (e) {
                e.stopPropagation();
                selectVehicleFromMap(vehicle);
            });

            var popup = new maplibregl.Popup({
                offset: 46,
                closeButton: false,
                maxWidth: '280px',
                className: 'admin-live-map-vehicle-popup-shell',
            }).setHTML(buildVehiclePopupHtml(vehicle));

            vehicleMarkers[vid] = new maplibregl.Marker({
                element: el,
                anchor: 'bottom',
            })
                .setLngLat(lngLat)
                .setPopup(popup)
                .addTo(map);
        } else {
            vehicleMarkers[vid].setLngLat(lngLat);
            applyFleetMarkerStyle(vehicleMarkers[vid].getElement(), vehicle);
            if (vehicleMarkers[vid].getPopup()) {
                vehicleMarkers[vid].getPopup().setHTML(buildVehiclePopupHtml(vehicle));
            }
        }

        highlightFleetMarkers();
    }

    function ensureFleetMarkers() {
        if (!showVehicles || !map) {
            clearVehicleMarkers();
            return;
        }
        vehiclesData.forEach(ensureVehicleMarker);
        clearStaleVehicleMarkers(vehiclesData);
    }

    function setVehicleVisibility(visible) {
        showVehicles = visible;
        if (!visible) {
            clearVehicleMarkers();
            updateRouteEmptyState();
            return;
        }
        ensureFleetMarkers();
        updateRouteEmptyState();
    }

    function processFleetData(vehicles, result) {
        vehiclesData = vehicles || [];
        if (result && result.agencies) {
            agenciesData = result.agencies;
            ensureAgencyMarkers();
        }
        ensureFleetMarkers();
        updateRouteEmptyState();

        var fitBtn = document.getElementById('routeFitBtn');
        if (fitBtn && (vehiclesData.length || agenciesData.length || routePoints.length)) {
            fitBtn.disabled = false;
        }
        updateFitButtonState();
    }

    async function fetchFleetLocations() {
        if (!cfg.fleetApiUrl) return;
        try {
            var res = await fetch(cfg.fleetApiUrl, { credentials: 'same-origin' });
            var result = await res.json();
            if (!res.ok || !result.success) return;
            processFleetData(result.data || [], result);
        } catch (e) { /* ignore background refresh */ }
    }

    function formatIsoDate(date) {
        var y = date.getFullYear();
        var m = String(date.getMonth() + 1).padStart(2, '0');
        var d = String(date.getDate()).padStart(2, '0');
        return y + '-' + m + '-' + d;
    }

    function stopReplay() {
        if (replayTimer) {
            clearInterval(replayTimer);
            replayTimer = null;
        }
        if (replayMarker) {
            replayMarker.remove();
            replayMarker = null;
        }
    }

    function createReplayMarkerElement(type) {
        var wrap = document.createElement('div');
        wrap.className = 'admin-live-map-vehicle-marker-wrap';
        wrap.innerHTML =
            '<div class="admin-live-map-vehicle-marker is-live is-moving">' +
                '<div class="admin-live-map-vehicle-marker-pin">' +
                    '<div class="admin-live-map-vehicle-marker-badge">' +
                        '<i class="fa-solid ' + vehicleIcon(type) + '" aria-hidden="true"></i>' +
                    '</div>' +
                    '<div class="admin-live-map-vehicle-marker-tail" aria-hidden="true"></div>' +
                '</div>' +
            '</div>';
        wrap.querySelector('.admin-live-map-vehicle-marker').style.setProperty('--marker-color', accentColor());
        return wrap;
    }

    function formatDuration(minutes) {
        if (!minutes) return '—';
        var h = Math.floor(minutes / 60);
        var m = minutes % 60;
        if (h > 0) return h + 'h ' + String(m).padStart(2, '0') + 'm';
        return m + ' min';
    }

    function clearAgencyMarkers() {
        Object.keys(agencyMarkers).forEach(function (id) {
            agencyMarkers[id].remove();
            delete agencyMarkers[id];
        });
    }

    function agencyTypeColor(type) {
        if (type === 'hub') return tealColor();
        if (type === 'partner') return getComputedStyle(document.documentElement).getPropertyValue('--ops-muted').trim() || '#94a3b8';
        return accentColor();
    }

    function buildAgencyPopupHtml(agency) {
        var rows = [
            '<div class="admin-live-map-popup-title">' + escapeHtml(agency.name) + '</div>',
            '<div class="admin-live-map-popup-row"><i class="fa-solid fa-barcode"></i> ' + escapeHtml(agency.code || '—') + '</div>',
            '<div class="admin-live-map-popup-row"><i class="fa-solid fa-building"></i> ' + escapeHtml(agency.type_label || agency.type || '—') + '</div>',
        ];
        if (agency.city) {
            rows.push('<div class="admin-live-map-popup-row"><i class="fa-solid fa-location-dot"></i> ' + escapeHtml(agency.city) + '</div>');
        }
        if (agency.phone) {
            rows.push('<div class="admin-live-map-popup-row"><i class="fa-solid fa-phone"></i> ' + escapeHtml(agency.phone) + '</div>');
        }
        return rows.join('');
    }

    function createAgencyMarkerElement(agency) {
        var el = document.createElement('div');
        el.className = 'admin-live-map-agency-marker is-' + (agency.type || 'branch');
        el.innerHTML = '<i class="fa-solid fa-warehouse"></i>';
        el.style.setProperty('--marker-color', agencyTypeColor(agency.type));
        return el;
    }

    function ensureAgencyMarkers() {
        if (!map || !showAgencies) {
            clearAgencyMarkers();
            return;
        }

        var activeIds = {};
        agenciesData.forEach(function (agency) {
            var aid = String(agency.id);
            activeIds[aid] = true;

            if (!agencyMarkers[aid]) {
                var el = createAgencyMarkerElement(agency);
                var popup = new maplibregl.Popup({ offset: 18, closeButton: true, maxWidth: '280px' })
                    .setHTML(buildAgencyPopupHtml(agency));

                agencyMarkers[aid] = new maplibregl.Marker({ element: el, anchor: 'bottom' })
                    .setLngLat([agency.lng, agency.lat])
                    .setPopup(popup)
                    .addTo(map);
            } else {
                agencyMarkers[aid].setLngLat([agency.lng, agency.lat]);
                if (agencyMarkers[aid].getPopup()) {
                    agencyMarkers[aid].getPopup().setHTML(buildAgencyPopupHtml(agency));
                }
            }
        });

        Object.keys(agencyMarkers).forEach(function (id) {
            if (!activeIds[id]) {
                agencyMarkers[id].remove();
                delete agencyMarkers[id];
            }
        });
    }

    function setAgencyVisibility(visible) {
        showAgencies = visible;
        ensureAgencyMarkers();
        updateRouteEmptyState();
    }

    function extendBoundsWithVehicles(bounds) {
        if (!showVehicles) return bounds;
        vehiclesData.forEach(function (v) { bounds.extend([v.lng, v.lat]); });
        return bounds;
    }

    function fitAllFleet() {
        if (!map) return;
        var bounds = new maplibregl.LngLatBounds();
        var hasPoint = false;

        if (showVehicles) {
            vehiclesData.forEach(function (v) {
                bounds.extend([v.lng, v.lat]);
                hasPoint = true;
            });
        }
        if (showAgencies) {
            agenciesData.forEach(function (a) {
                bounds.extend([a.lng, a.lat]);
                hasPoint = true;
            });
        }

        if (!hasPoint) return;
        map.fitBounds(bounds, { padding: 90, duration: 1200 });
        hasFitOnce = true;
    }

    function fitAllAgencies() {
        fitAllFleet();
    }

    function extendBoundsWithAgencies(bounds) {
        if (!showAgencies) return bounds;
        agenciesData.forEach(function (a) { bounds.extend([a.lng, a.lat]); });
        return extendBoundsWithVehicles(bounds);
    }

    function updateRouteEmptyState() {
        var hasContext = (showAgencies && agenciesData.length) || (showVehicles && vehiclesData.length);
        var show = mapReady && !routePoints.length && !hasContext;
        setRouteEmpty(show);
    }

    function setupRouteLayers() {
        if (!map || map.getSource('route-line')) return;

        map.addSource('route-line', {
            type: 'geojson',
            data: { type: 'FeatureCollection', features: [] },
        });

        map.addLayer({
            id: 'route-glow',
            type: 'line',
            source: 'route-line',
            layout: { 'line-cap': 'round', 'line-join': 'round' },
            paint: {
                'line-color': tealColor(),
                'line-width': 10,
                'line-opacity': 0.2,
                'line-blur': 3,
            },
        });

        map.addLayer({
            id: 'route-path',
            type: 'line',
            source: 'route-line',
            layout: { 'line-cap': 'round', 'line-join': 'round' },
            paint: {
                'line-color': accentColor(),
                'line-width': 4,
                'line-opacity': 0.9,
            },
        });

        map.addSource('route-points', {
            type: 'geojson',
            data: { type: 'FeatureCollection', features: [] },
        });

        map.addLayer({
            id: 'route-endpoints',
            type: 'circle',
            source: 'route-points',
            paint: {
                'circle-radius': 8,
                'circle-color': ['get', 'color'],
                'circle-stroke-width': 2,
                'circle-stroke-color': '#ffffff',
            },
        });
    }

    function afterStyleLoad() {
        clearAgencyMarkers();
        clearVehicleMarkers();
        setupRouteLayers();
        if (routePoints.length) drawRouteOnMap(routePoints, false);
        ensureAgencyMarkers();
        ensureFleetMarkers();
    }

    function initMap() {
        var center = cfg.center || { lat: 7.539989, lng: -5.54708, zoom: 6 };
        map = new maplibregl.Map({
            container: 'routeMap',
            style: getStyleSpec('streets'),
            center: [center.lng, center.lat],
            zoom: center.zoom,
            antialias: true,
        });

        map.addControl(new maplibregl.NavigationControl({ visualizePitch: true }), 'bottom-right');
        map.addControl(new maplibregl.ScaleControl({ maxWidth: 100, unit: 'metric' }), 'bottom-left');

        map.on('load', function () {
            mapReady = true;
            setMapLoading(false);
            afterStyleLoad();
            updateMapStatusBar();
            updateRouteEmptyState();
            if (!hasFitOnce && !routePoints.length && (agenciesData.length || vehiclesData.length)) {
                fitAllFleet();
            }
        });

        map.on('moveend', updateMapStatusBar);

        map.on('click', function () {
            closeAllVehiclePopups();
        });

        map.on('style.load', function () {
            if (map.isStyleLoaded()) {
                setMapLoading(false);
                afterStyleLoad();
                updateMapStatusBar();
            }
        });

        var viewport = document.querySelector('.admin-route-viewport');
        if (viewport && typeof ResizeObserver !== 'undefined') {
            new ResizeObserver(function () { if (map) map.resize(); }).observe(viewport);
        }

        setTimeout(function () { if (map) map.resize(); }, 200);
        window.addEventListener('resize', function () { if (map) map.resize(); });
    }

    function updateMapStatusBar() {
        if (!map || !mapReady) return;
        var c = map.getCenter();
        setMapStatus(t('routes_map_ready') + ' · Z' + map.getZoom().toFixed(1) + ' · ' + c.lat.toFixed(4) + ', ' + c.lng.toFixed(4));
    }

    function switchStyle(styleId) {
        currentStyle = styleId;
        document.querySelectorAll('[data-map-style]').forEach(function (btn) {
            btn.classList.toggle('is-active', btn.getAttribute('data-map-style') === styleId);
        });
        setMapLoading(true);
        map.setStyle(getStyleSpec(styleId));
    }

    function setRouteEmpty(show) {
        var empty = document.getElementById('routeEmpty');
        if (empty) empty.hidden = !show;
    }

    function setActionButtons(routeEnabled) {
        var replayBtn = document.getElementById('routeReplayBtn');
        if (replayBtn) replayBtn.disabled = !routeEnabled;
        updateFitButtonState();
    }

    function updateFitButtonState() {
        var fitBtn = document.getElementById('routeFitBtn');
        if (fitBtn) {
            fitBtn.disabled = !(routePoints.length || vehiclesData.length || agenciesData.length);
        }
    }

    function updateMetrics(stats, vehicle, date) {
        var wrap = document.getElementById('routeMetrics');
        if (!wrap || !stats) return;
        wrap.hidden = false;
        document.getElementById('metricPoints').textContent = String(stats.count || 0);
        document.getElementById('metricDistance').textContent = t('routes_km', { value: stats.distance_km || 0 });
        document.getElementById('metricDuration').textContent = formatDuration(stats.duration_min || 0);
        document.getElementById('metricMaxSpeed').textContent = t('routes_speed', { value: stats.max_speed || 0 });
        document.getElementById('metricAvgSpeed').textContent = t('routes_speed', { value: stats.avg_speed || 0 });
        document.getElementById('metricStart').textContent = stats.start_time || '—';
        document.getElementById('metricEnd').textContent = stats.end_time || '—';

        var statsVehicle = document.getElementById('routeStatsVehicle');
        if (statsVehicle && vehicle) {
            statsVehicle.textContent = vehicle.registration + ' · ' + (date || '');
        }
    }

    function clearRoute() {
        stopReplay();
        routePoints = [];
        currentVehicle = null;
        if (map && map.getSource('route-line')) {
            map.getSource('route-line').setData({ type: 'FeatureCollection', features: [] });
            map.getSource('route-points').setData({ type: 'FeatureCollection', features: [] });
        }
        document.getElementById('routeMetrics').hidden = true;
        setActionButtons(false);
        updateRouteEmptyState();
    }

    function drawRouteOnMap(points, fit) {
        if (!map || !map.getSource('route-line') || !points.length) return;

        routePoints = points;
        var coords = points.map(function (p) { return [p.lng, p.lat]; });

        map.getSource('route-line').setData({
            type: 'Feature',
            properties: {},
            geometry: { type: 'LineString', coordinates: coords },
        });

        map.getSource('route-points').setData({
            type: 'FeatureCollection',
            features: [
                { type: 'Feature', properties: { color: '#10b981', role: 'start' }, geometry: { type: 'Point', coordinates: coords[0] } },
                { type: 'Feature', properties: { color: '#ef4444', role: 'end' }, geometry: { type: 'Point', coordinates: coords[coords.length - 1] } },
            ],
        });

        setRouteEmpty(false);
        setActionButtons(true);

        if (fit !== false) {
            var bounds = coords.reduce(function (b, c) { return b.extend(c); }, new maplibregl.LngLatBounds(coords[0], coords[0]));
            extendBoundsWithAgencies(bounds);
            map.fitBounds(bounds, { padding: 70, duration: 1200 });
            hasFitOnce = true;
        }
    }

    function fitRoute() {
        if (!map) return;
        var bounds = new maplibregl.LngLatBounds();
        var hasPoint = false;

        if (routePoints.length) {
            routePoints.forEach(function (p) {
                bounds.extend([p.lng, p.lat]);
                hasPoint = true;
            });
        }

        if (showVehicles) {
            vehiclesData.forEach(function (v) {
                bounds.extend([v.lng, v.lat]);
                hasPoint = true;
            });
        }

        if (showAgencies) {
            agenciesData.forEach(function (a) {
                bounds.extend([a.lng, a.lat]);
                hasPoint = true;
            });
        }

        if (!hasPoint) return;
        map.fitBounds(bounds, { padding: 70, duration: 900 });
    }

    function replayRoute() {
        if (!routePoints.length || !map) return;
        stopReplay();

        var idx = 0;
        var vehicleType = currentVehicle && currentVehicle.type ? currentVehicle.type : 'truck';

        function step() {
            if (idx >= routePoints.length) {
                stopReplay();
                fitRoute();
                return;
            }
            var p = routePoints[idx];
            if (!replayMarker) {
                replayMarker = new maplibregl.Marker({
                    element: createReplayMarkerElement(vehicleType),
                    anchor: 'bottom',
                }).setLngLat([p.lng, p.lat]).addTo(map);
            } else {
                replayMarker.setLngLat([p.lng, p.lat]);
            }
            if (idx % 3 === 0) {
                map.easeTo({ center: [p.lng, p.lat], duration: 350, zoom: Math.max(map.getZoom(), 13) });
            }
            idx += 1;
        }

        step();
        replayTimer = setInterval(step, 280);
    }

    async function loadRoute() {
        var vehicleId = document.getElementById('vehicleSelect').value;
        var date = document.getElementById('dateSelect').value;
        var btn = document.getElementById('loadRouteBtn');

        if (!vehicleId || !date) {
            showBanner(t('routes_empty'), 'warn');
            return;
        }

        hideBanner();
        btn.disabled = true;
        var icon = btn.querySelector('i');
        if (icon) icon.className = 'fa-solid fa-spinner fa-spin';

        try {
            var url = cfg.apiUrl + '?vehicle_id=' + encodeURIComponent(vehicleId) + '&date=' + encodeURIComponent(date);
            var res = await fetch(url, { credentials: 'same-origin' });
            var data = await res.json();

            if (!res.ok || !data.success) {
                throw new Error(data.error || t('routes_error'));
            }

            if (!data.points || !data.points.length) {
                clearRoute();
                showBanner(t('routes_no_data'), 'warn');
                return;
            }

            updateMetrics(data.stats, data.vehicle, data.date);
            currentVehicle = data.vehicle;
            drawRouteOnMap(data.points, true);
            highlightFleetMarkers();
            showBanner(data.vehicle.registration + ' · ' + vehicleTypeLabel(data.vehicle.type) + ' · ' + date, 'ok');
        } catch (err) {
            clearRoute();
            showBanner(err.message || t('routes_error'), 'error');
        } finally {
            btn.disabled = false;
            if (icon) icon.className = 'fa-solid fa-map-location-dot';
        }
    }

    function setPanelOpen(open, persist) {
        panelOpen = open;
        var panel = document.getElementById('routePanel');
        var toggle = document.getElementById('routePanelToggle');
        var backdrop = document.getElementById('routeBackdrop');
        var isMobile = window.innerWidth <= 900;

        if (panel) panel.classList.toggle('is-open', open);
        if (toggle) {
            toggle.classList.toggle('is-active', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
        if (backdrop) backdrop.hidden = !(open && isMobile);

        if (persist !== false) {
            try { localStorage.setItem(PANEL_KEY, open ? '1' : '0'); } catch (e) { /* ignore */ }
        }

        setTimeout(function () { if (map) map.resize(); }, 300);
    }

    function initPanel() {
        var stored = null;
        try { stored = localStorage.getItem(PANEL_KEY); } catch (e) { /* ignore */ }
        var open = stored === null ? window.innerWidth > 900 : stored === '1';
        setPanelOpen(open, false);

        document.getElementById('routePanelToggle')?.addEventListener('click', function () {
            setPanelOpen(!panelOpen);
        });
        document.getElementById('routePanelClose')?.addEventListener('click', function () {
            setPanelOpen(false);
        });
        document.getElementById('routeBackdrop')?.addEventListener('click', function () {
            setPanelOpen(false);
        });
        window.addEventListener('resize', function () {
            var backdrop = document.getElementById('routeBackdrop');
            if (backdrop) backdrop.hidden = !(panelOpen && window.innerWidth <= 900);
        });
    }

    function getFullscreenTarget() {
        return document.querySelector('.admin-route-stage');
    }

    function getNativeFullscreenElement() {
        return document.fullscreenElement
            || document.webkitFullscreenElement
            || document.mozFullScreenElement
            || document.msFullscreenElement
            || null;
    }

    function isMapFullscreen() {
        var target = getFullscreenTarget();
        var native = getNativeFullscreenElement();
        return !!(target && (native === target || target.classList.contains('is-map-fullscreen')));
    }

    function resizeMapAfterLayout() {
        setTimeout(function () { if (map) map.resize(); }, 50);
        setTimeout(function () { if (map) map.resize(); }, 280);
    }

    function setCssFullscreen(active) {
        var target = getFullscreenTarget();
        if (!target) return;
        target.classList.toggle('is-map-fullscreen', active);
        document.body.classList.toggle('admin-live-map-is-fullscreen', active);
    }

    function updateFullscreenButton(active) {
        var btn = document.getElementById('fullscreenBtn');
        if (!btn) return;
        var icon = btn.querySelector('i');
        btn.classList.toggle('is-active', active);
        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        btn.title = active ? t('livemap_exit_fullscreen') : t('livemap_fullscreen');
        btn.setAttribute('aria-label', btn.title);
        if (icon) {
            icon.className = active ? 'fa-solid fa-minimize' : 'fa-solid fa-maximize';
        }
    }

    function syncFullscreenState() {
        var target = getFullscreenTarget();
        var native = getNativeFullscreenElement();
        var active = !!(target && (native === target || target.classList.contains('is-map-fullscreen')));
        if (!active) setCssFullscreen(false);
        updateFullscreenButton(active);
        resizeMapAfterLayout();
    }

    function enterMapFullscreen() {
        var target = getFullscreenTarget();
        if (!target) return;

        var request = target.requestFullscreen
            || target.webkitRequestFullscreen
            || target.mozRequestFullScreen
            || target.msRequestFullscreen;

        if (request) {
            Promise.resolve(request.call(target)).catch(function () {
                setCssFullscreen(true);
                updateFullscreenButton(true);
                resizeMapAfterLayout();
            });
            return;
        }

        setCssFullscreen(true);
        updateFullscreenButton(true);
        resizeMapAfterLayout();
    }

    function exitMapFullscreen() {
        var native = getNativeFullscreenElement();
        if (native) {
            var exit = document.exitFullscreen
                || document.webkitExitFullscreen
                || document.mozCancelFullScreen
                || document.msExitFullscreen;
            if (exit) {
                Promise.resolve(exit.call(document)).catch(function () {
                    setCssFullscreen(false);
                    updateFullscreenButton(false);
                    resizeMapAfterLayout();
                });
                return;
            }
        }

        setCssFullscreen(false);
        updateFullscreenButton(false);
        resizeMapAfterLayout();
    }

    function toggleMapFullscreen() {
        if (isMapFullscreen()) exitMapFullscreen();
        else enterMapFullscreen();
    }

    function bindControls() {
        document.getElementById('routeQueryForm')?.addEventListener('submit', function (e) {
            e.preventDefault();
            loadRoute();
        });

        document.querySelectorAll('[data-map-style]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                switchStyle(btn.getAttribute('data-map-style'));
            });
        });

        document.getElementById('routeReplayBtn')?.addEventListener('click', replayRoute);
        document.getElementById('routeFitBtn')?.addEventListener('click', fitRoute);

        var fullscreenBtn = document.getElementById('fullscreenBtn');
        if (fullscreenBtn) fullscreenBtn.addEventListener('click', toggleMapFullscreen);

        ['fullscreenchange', 'webkitfullscreenchange', 'mozfullscreenchange', 'MSFullscreenChange'].forEach(function (evt) {
            document.addEventListener(evt, syncFullscreenState);
        });

        document.querySelectorAll('.admin-route-quick-date').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var offset = parseInt(btn.getAttribute('data-date-offset') || '0', 10);
                var date = new Date();
                date.setDate(date.getDate() + offset);
                var input = document.getElementById('dateSelect');
                if (input) input.value = formatIsoDate(date);
            });
        });

        var agenciesToggle = document.getElementById('agenciesToggle');
        if (agenciesToggle) {
            agenciesToggle.addEventListener('change', function () {
                setAgencyVisibility(agenciesToggle.checked);
            });
        }

        var vehiclesToggle = document.getElementById('vehiclesToggle');
        if (vehiclesToggle) {
            vehiclesToggle.addEventListener('change', function () {
                setVehicleVisibility(vehiclesToggle.checked);
            });
        }

        var vehicleSelect = document.getElementById('vehicleSelect');
        if (vehicleSelect) {
            vehicleSelect.addEventListener('change', highlightFleetMarkers);
        }

        updateFitButtonState();
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (typeof maplibregl === 'undefined') {
            setMapStatus(t('routes_error'));
            return;
        }
        setMapLoading(true);
        initMap();
        initPanel();
        bindControls();
        fetchFleetLocations();
        fleetSyncTimer = setInterval(fetchFleetLocations, 8000);
        if (cfg.autoLoad) loadRoute();
    });
})();
