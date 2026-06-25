/**
 * ColisTrak Admin — Live fleet map (MapLibre GL: 3D, satellite, animated routes)
 */
(function () {
    'use strict';

    var cfg = window.__COLISTRAK_LIVEMAP__ || {};
    var apiUrl = cfg.apiUrl || '';
    var map = null;
    var syncTimer = null;
    var animFrame = null;
    var hasFitOnce = false;
    var currentStyle = 'streets';
    var terrainEnabled = false;
    var followVehicleId = null;
    var selectedVehicleId = null;
    var showTrails = true;
    var vehiclesData = [];
    var markers = {};
    var markerPositions = {};
    var dashPhase = 0;
    var mapReady = false;
    var styleFallbackUsed = false;
    var fleetPanelOpen = true;
    var FLEET_PANEL_KEY = 'colistrak_fleet_panel_open';
    var agenciesData = cfg.agencies || [];
    var agencyMarkers = {};
    var showAgencies = true;
    var showVehicles = true;

    var CARTO_VOYAGER = 'https://basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}@2x.png';
    var ESRI_SAT = 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}';
    var ESRI_LABELS = 'https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}';
    var ESRI_ROADS = 'https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Transportation/MapServer/tile/{z}/{y}/{x}';
    var TERRAIN_URL = 'https://demotiles.maplibre.org/terrain-tiles/tiles.json';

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

    function formatTime(value) {
        if (!value) return '—';
        var d = new Date(String(value).replace(' ', 'T'));
        if (isNaN(d.getTime())) return value;
        return cfg.locale === 'fr'
            ? d.toLocaleString('fr-FR', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' })
            : d.toLocaleString('en-US', { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' });
    }

    function speedLabel(speed) {
        if (speed < 5) return t('livemap_stopped');
        return t('livemap_speed', { speed: Math.round(speed) });
    }

    function buildRasterStyle(id, sources, layers) {
        return {
            version: 8,
            glyphs: 'https://demotiles.maplibre.org/font/{fontstack}/{range}.pbf',
            sources: sources,
            layers: layers,
        };
    }

    function getStyleSpec(styleId) {
        var key = cfg.maptilerKey || '';
        var baseId = styleId === 'terrain3d' ? 'hybrid' : styleId;

        if (key && baseId === 'streets') {
            return 'https://api.maptiler.com/maps/streets-v2/style.json?key=' + encodeURIComponent(key);
        }
        if (key && (baseId === 'satellite' || baseId === 'hybrid')) {
            return 'https://api.maptiler.com/maps/hybrid/style.json?key=' + encodeURIComponent(key);
        }

        if (baseId === 'satellite') {
            return buildRasterStyle('satellite', {
                sat: { type: 'raster', tiles: [ESRI_SAT], tileSize: 256, maxzoom: 19 },
            }, [{ id: 'sat', type: 'raster', source: 'sat' }]);
        }

        if (baseId === 'hybrid') {
            return buildRasterStyle('hybrid', {
                sat: { type: 'raster', tiles: [ESRI_SAT], tileSize: 256, maxzoom: 19 },
                roads: { type: 'raster', tiles: [ESRI_ROADS], tileSize: 256, maxzoom: 19 },
                labels: { type: 'raster', tiles: [ESRI_LABELS], tileSize: 256, maxzoom: 19 },
            }, [
                { id: 'sat', type: 'raster', source: 'sat' },
                { id: 'roads', type: 'raster', source: 'roads', paint: { 'raster-opacity': 0.85 } },
                { id: 'labels', type: 'raster', source: 'labels', paint: { 'raster-opacity': 0.9 } },
            ]);
        }

        return buildRasterStyle('streets', {
            streets: { type: 'raster', tiles: [CARTO_VOYAGER], tileSize: 256, maxzoom: 20 },
        }, [{ id: 'streets', type: 'raster', source: 'streets' }]);
    }

    function setMapLoading(loading) {
        var loader = document.getElementById('mapLoader');
        if (loader) loader.classList.toggle('is-hidden', !loading);
    }

    function setMapStatus(text) {
        var el = document.getElementById('mapStatusText');
        if (el) el.textContent = text;
    }

    function setEmptyOverlay(show) {
        var empty = document.getElementById('mapEmpty');
        if (!empty) return;
        if (show && mapReady) empty.hidden = false;
        else empty.hidden = true;
    }

    function updateMapStatusBar() {
        if (!map || !mapReady) return;
        var c = map.getCenter();
        var zoom = map.getZoom().toFixed(1);
        var lat = c.lat.toFixed(4);
        var lng = c.lng.toFixed(4);
        setMapStatus(t('livemap_map_ready') + ' · Z' + zoom + ' · ' + lat + ', ' + lng);
    }

    function fallbackToRasterStreets() {
        if (styleFallbackUsed || !map) return;
        styleFallbackUsed = true;
        currentStyle = 'streets';
        map.setStyle(getStyleSpec('streets'));
    }

    function setupTrailLayers() {
        if (!map || map.getSource('fleet-trails')) return;

        map.addSource('fleet-trails', {
            type: 'geojson',
            data: { type: 'FeatureCollection', features: [] },
        });

        map.addLayer({
            id: 'trail-glow',
            type: 'line',
            source: 'fleet-trails',
            layout: { 'line-cap': 'round', 'line-join': 'round' },
            paint: {
                'line-color': ['get', 'color'],
                'line-width': 8,
                'line-opacity': 0.18,
                'line-blur': 4,
            },
        });

        map.addLayer({
            id: 'trail-base',
            type: 'line',
            source: 'fleet-trails',
            layout: { 'line-cap': 'round', 'line-join': 'round' },
            paint: {
                'line-color': ['get', 'color'],
                'line-width': 4,
                'line-opacity': 0.55,
            },
        });

        map.addLayer({
            id: 'trail-flow',
            type: 'line',
            source: 'fleet-trails',
            layout: { 'line-cap': 'round', 'line-join': 'round' },
            paint: {
                'line-color': '#ffffff',
                'line-width': 2,
                'line-opacity': 0.75,
                'line-dasharray': [0, 2, 4],
            },
        });
    }

    function setupTerrain(enable) {
        if (!map) return;
        terrainEnabled = enable;

        if (enable) {
            if (!map.getSource('terrain-dem')) {
                map.addSource('terrain-dem', {
                    type: 'raster-dem',
                    url: TERRAIN_URL,
                    tileSize: 256,
                });
            }
            map.setTerrain({ source: 'terrain-dem', exaggeration: 1.35 });
            if (!map.getLayer('sky')) {
                map.addLayer({
                    id: 'sky',
                    type: 'sky',
                    paint: {
                        'sky-type': 'atmosphere',
                        'sky-atmosphere-sun': [0.0, 45.0],
                        'sky-atmosphere-sun-intensity': 12,
                    },
                });
            }
            map.easeTo({ pitch: 58, bearing: -24, duration: 1200 });
        } else {
            map.setTerrain(null);
            if (map.getLayer('sky')) map.removeLayer('sky');
            if (map.getSource('terrain-dem')) map.removeSource('terrain-dem');
            map.easeTo({ pitch: 0, bearing: 0, duration: 900 });
        }
    }

    function clearMarkers() {
        Object.keys(markers).forEach(function (id) {
            markers[id].remove();
            delete markers[id];
            delete markerPositions[id];
        });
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
    }

    function extendBoundsWithAgencies(bounds) {
        if (!showAgencies) return bounds;
        agenciesData.forEach(function (a) {
            bounds.extend([a.lng, a.lat]);
        });
        return bounds;
    }

    function fitAllAgencies() {
        if (!agenciesData.length || !map) return;
        var bounds = new maplibregl.LngLatBounds();
        agenciesData.forEach(function (a) { bounds.extend([a.lng, a.lat]); });
        map.fitBounds(bounds, { padding: 90, pitch: terrainEnabled ? 40 : 0, duration: 1200 });
    }

    function afterStyleLoad(styleId) {
        clearMarkers();
        clearAgencyMarkers();
        setupTrailLayers();
        updateTrailGeoJSON(vehiclesData);
        setTrailVisibility(showTrails);

        if (styleId === 'terrain3d') {
            setupTerrain(true);
        } else if (terrainEnabled) {
            setupTerrain(false);
        }

        vehiclesData.forEach(function (v) {
            ensureMarker(v);
        });
        ensureAgencyMarkers();
    }

    function initMap() {
        var center = cfg.center || { lat: 7.539989, lng: -5.54708, zoom: 6 };
        var style = getStyleSpec('streets');

        map = new maplibregl.Map({
            container: 'liveMap',
            style: style,
            center: [center.lng, center.lat],
            zoom: center.zoom,
            pitch: center.pitch || 0,
            bearing: center.bearing || 0,
            antialias: true,
            maxPitch: 72,
        });

        map.addControl(new maplibregl.NavigationControl({ visualizePitch: true }), 'bottom-right');
        map.addControl(new maplibregl.ScaleControl({ maxWidth: 100, unit: 'metric' }), 'bottom-left');

        map.on('load', function () {
            mapReady = true;
            setMapLoading(false);
            afterStyleLoad('streets');
            startDashAnimation();
            updateMapStatusBar();
            setEmptyOverlay(vehiclesData.length === 0);
            if (!hasFitOnce) {
                if (vehiclesData.length) {
                    fitAllVehicles(vehiclesData);
                } else if (agenciesData.length) {
                    fitAllAgencies();
                }
                hasFitOnce = true;
            }
        });

        map.on('error', function (e) {
            if (e && e.error && e.error.message) {
                console.warn('[LiveMap]', e.error.message);
            }
            if (!mapReady) fallbackToRasterStreets();
        });

        map.on('moveend', updateMapStatusBar);

        map.on('click', function () {
            hideVehicleDetail();
        });

        map.on('style.load', function () {
            if (map.isStyleLoaded()) {
                setMapLoading(false);
                afterStyleLoad(currentStyle);
                updateMapStatusBar();
            }
        });

        var viewport = document.querySelector('.admin-live-map-viewport');
        if (viewport && typeof ResizeObserver !== 'undefined') {
            var ro = new ResizeObserver(function () {
                if (map) map.resize();
            });
            ro.observe(viewport);
        }

        setTimeout(function () { if (map) map.resize(); }, 100);
        setTimeout(function () { if (map) map.resize(); }, 400);
        window.addEventListener('resize', function () { if (map) map.resize(); });
    }

    function switchStyle(styleId) {
        currentStyle = styleId;
        setMapLoading(true);
        document.querySelectorAll('[data-map-style]').forEach(function (btn) {
            btn.classList.toggle('is-active', btn.getAttribute('data-map-style') === styleId);
        });

        var spec = getStyleSpec(styleId);
        if (typeof spec === 'string') {
            map.setStyle(spec);
        } else {
            map.setStyle(spec);
        }
    }

    function trailColor(speed) {
        if (speed < 5) return '#ef4444';
        if (speed < 40) return accentColor();
        return tealColor();
    }

    function buildTrailFeatures(vehicles) {
        return vehicles.map(function (v) {
            var coords = (v.trail || []).map(function (p) { return [p.lng, p.lat]; });
            if (coords.length < 2) return null;
            var avgSpeed = v.speed || 0;
            return {
                type: 'Feature',
                properties: {
                    vehicle_id: v.vehicle_id,
                    color: trailColor(avgSpeed),
                },
                geometry: { type: 'LineString', coordinates: coords },
            };
        }).filter(Boolean);
    }

    function updateTrailGeoJSON(vehicles) {
        if (!map || !map.getSource('fleet-trails')) return;
        map.getSource('fleet-trails').setData({
            type: 'FeatureCollection',
            features: buildTrailFeatures(vehicles),
        });
    }

    function setTrailVisibility(visible) {
        ['trail-glow', 'trail-base', 'trail-flow'].forEach(function (id) {
            if (map.getLayer(id)) {
                map.setLayoutProperty(id, 'visibility', visible ? 'visible' : 'none');
            }
        });
    }

    function startDashAnimation() {
        if (animFrame) cancelAnimationFrame(animFrame);
        function tick() {
            dashPhase = (dashPhase + 0.15) % 6;
            if (map && map.getLayer('trail-flow')) {
                map.setPaintProperty('trail-flow', 'line-dasharray', [dashPhase, 2, 4]);
            }
            animFrame = requestAnimationFrame(tick);
        }
        tick();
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

    function closeAllVehiclePopups(exceptId) {
        Object.keys(markers).forEach(function (id) {
            if (exceptId != null && String(id) === String(exceptId)) return;
            var popup = markers[id].getPopup();
            if (popup && popup.isOpen()) popup.remove();
        });
    }

    function highlightVehicleMarkers() {
        Object.keys(markers).forEach(function (id) {
            var wrap = markers[id].getElement();
            if (wrap) {
                wrap.classList.toggle('is-selected', selectedVehicleId != null && String(selectedVehicleId) === String(id));
            }
        });
    }

    function clearStaleMarkers(vehicles) {
        var activeIds = {};
        vehicles.forEach(function (v) { activeIds[String(v.vehicle_id)] = true; });
        Object.keys(markers).forEach(function (id) {
            if (!activeIds[id]) {
                markers[id].remove();
                delete markers[id];
                delete markerPositions[id];
            }
        });
    }

    function setVehicleVisibility(visible) {
        showVehicles = visible;
        if (!visible) {
            clearMarkers();
            updateTrailGeoJSON([]);
            return;
        }
        vehiclesData.forEach(ensureMarker);
        updateTrailGeoJSON(vehiclesData);
    }

    function markerAccentColor(vehicle) {
        if (vehicle.status === 'maintenance' || vehicle.status === 'out_of_service') {
            return getComputedStyle(document.documentElement).getPropertyValue('--ops-danger').trim() || '#ef4444';
        }
        if (vehicle.is_live) return accentColor();
        return getComputedStyle(document.documentElement).getPropertyValue('--ops-muted').trim() || '#94a3b8';
    }

    function renderMarkerContent(vehicle) {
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

    function applyMarkerStyle(wrap, vehicle) {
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

    function createMarkerElement(vehicle) {
        var wrap = document.createElement('div');
        wrap.className = 'admin-live-map-vehicle-marker-wrap';
        wrap.innerHTML = renderMarkerContent(vehicle);
        applyMarkerStyle(wrap, vehicle);
        return wrap;
    }

    function buildPopupHtml(vehicle) {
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
                '<div class="admin-live-map-popup-hint">' + escapeHtml(t('livemap_vehicle_info')) + '</div>' +
            '</div>'
        );
    }

    function buildVehicleDetailHtml(vehicle) {
        var capacity = [];
        if (vehicle.capacity_kg) capacity.push(vehicle.capacity_kg + ' kg');
        if (vehicle.capacity_m3) capacity.push(vehicle.capacity_m3 + ' m³');

        return (
            '<dl class="admin-live-map-vehicle-detail-grid">' +
                '<div><dt>' + escapeHtml(t('livemap_vehicle_type')) + '</dt><dd>' + escapeHtml(vehicleTypeLabel(vehicle.type)) + '</dd></div>' +
                '<div><dt>' + escapeHtml(t('livemap_vehicle_status')) + '</dt><dd><span class="admin-status-pill ' + vehicleStatusClass(vehicle.status) + '">' + escapeHtml(vehicleStatusLabel(vehicle.status)) + '</span></dd></div>' +
                '<div><dt>' + escapeHtml(t('livemap_driver')) + '</dt><dd>' + escapeHtml(vehicle.driver || '—') + '</dd></div>' +
                '<div><dt>' + escapeHtml(t('livemap_agency_branch')) + '</dt><dd>' + escapeHtml(vehicle.agency_name || '—') + '</dd></div>' +
                (vehicle.is_live
                    ? '<div><dt>' + escapeHtml(t('livemap_speed_label')) + '</dt><dd>' + escapeHtml(speedLabel(vehicle.speed)) + '</dd></div>' +
                      '<div><dt>' + escapeHtml(t('livemap_last_ping')) + '</dt><dd>' + escapeHtml(formatTime(vehicle.last_update)) + '</dd></div>'
                    : '<div><dt>' + escapeHtml(t('livemap_at_agency')) + '</dt><dd>' + escapeHtml(t('livemap_parked')) + '</dd></div>') +
                '<div><dt>' + escapeHtml(t('livemap_mission')) + '</dt><dd>' + escapeHtml(vehicle.mission || t('livemap_no_mission')) + '</dd></div>' +
                (capacity.length
                    ? '<div class="admin-live-map-vehicle-detail-span"><dt>' + escapeHtml(t('livemap_vehicle_capacity')) + '</dt><dd>' + escapeHtml(capacity.join(' · ')) + '</dd></div>'
                    : '') +
                (vehicle.brand
                    ? '<div><dt>' + escapeHtml(t('livemap_vehicle_brand')) + '</dt><dd>' + escapeHtml(vehicle.brand) + '</dd></div>'
                    : '') +
            '</dl>'
        );
    }

    function showVehicleDetail(vehicle) {
        var panel = document.getElementById('vehicleDetailPanel');
        var body = document.getElementById('vehicleDetailBody');
        var reg = document.getElementById('vehicleDetailRegistration');
        if (!panel || !body || !reg) return;

        reg.textContent = vehicle.registration;
        body.innerHTML = buildVehicleDetailHtml(vehicle);
        panel.hidden = false;
        panel.classList.add('is-visible');
    }

    function hideVehicleDetail() {
        var panel = document.getElementById('vehicleDetailPanel');
        if (!panel) return;
        panel.hidden = true;
        panel.classList.remove('is-visible');
        selectedVehicleId = null;
        highlightVehicleMarkers();
        document.querySelectorAll('.admin-live-map-vehicle').forEach(function (c) {
            c.classList.remove('is-selected');
        });
        updateHud(null);
    }

    function selectVehicle(vehicle, zoom) {
        selectedVehicleId = vehicle.vehicle_id;
        flyToVehicle(vehicle, zoom || 15);
        showVehicleDetail(vehicle);
        closeAllVehiclePopups(vehicle.vehicle_id);
        highlightVehicleMarkers();

        var marker = markers[vehicle.vehicle_id];
        if (marker && marker.getPopup() && !marker.getPopup().isOpen()) {
            marker.togglePopup();
        }

        document.querySelectorAll('.admin-live-map-vehicle').forEach(function (c) {
            c.classList.toggle('is-selected', c.dataset.vehicleId === String(vehicle.vehicle_id));
        });
    }

    function animateMarkerTo(vehicleId, toLng, toLat, duration) {
        var marker = markers[vehicleId];
        var from = markerPositions[vehicleId];
        if (!marker) return;
        if (!from) {
            marker.setLngLat([toLng, toLat]);
            markerPositions[vehicleId] = [toLng, toLat];
            return;
        }

        var start = performance.now();
        function frame(now) {
            var t = Math.min(1, (now - start) / duration);
            var eased = t < 0.5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2;
            var lng = from[0] + (toLng - from[0]) * eased;
            var lat = from[1] + (toLat - from[1]) * eased;
            marker.setLngLat([lng, lat]);
            if (t < 1) requestAnimationFrame(frame);
            else markerPositions[vehicleId] = [toLng, toLat];
        }
        requestAnimationFrame(frame);
    }

    function ensureMarker(vehicle) {
        if (!showVehicles || !map) return;

        var vid = vehicle.vehicle_id;
        var lngLat = [vehicle.lng, vehicle.lat];

        if (!markers[vid]) {
            var el = createMarkerElement(vehicle);
            el.addEventListener('click', function (e) {
                e.stopPropagation();
                selectVehicle(vehicle, 15);
            });

            var popup = new maplibregl.Popup({
                offset: 46,
                closeButton: false,
                maxWidth: '280px',
                className: 'admin-live-map-vehicle-popup-shell',
            }).setHTML(buildPopupHtml(vehicle));

            markers[vid] = new maplibregl.Marker({
                element: el,
                rotationAlignment: 'map',
                pitchAlignment: 'map',
                anchor: 'bottom',
            })
                .setLngLat(lngLat)
                .setPopup(popup)
                .addTo(map);
            markerPositions[vid] = lngLat;
        } else {
            animateMarkerTo(vid, vehicle.lng, vehicle.lat, vehicle.is_live ? 1800 : 0);
            applyMarkerStyle(markers[vid].getElement(), vehicle);
            if (markers[vid].getPopup()) {
                markers[vid].getPopup().setHTML(buildPopupHtml(vehicle));
            }
            if (selectedVehicleId === vid) {
                showVehicleDetail(vehicle);
            }
        }

        if (vehicle.bearing != null && markers[vid].setRotation) {
            markers[vid].setRotation(vehicle.bearing);
        }
    }

    function flyToVehicle(vehicle, zoom) {
        map.flyTo({
            center: [vehicle.lng, vehicle.lat],
            zoom: zoom || 15,
            pitch: currentStyle === 'terrain3d' || terrainEnabled ? 55 : 45,
            bearing: vehicle.bearing || map.getBearing(),
            duration: 1600,
            essential: true,
        });
        updateHud(vehicle);
    }

    function updateHud(vehicle) {
        var hud = document.getElementById('mapHud');
        if (!hud) return;
        if (!vehicle) {
            hud.hidden = true;
            hud.classList.remove('is-visible');
            return;
        }
        hud.hidden = false;
        hud.classList.add('is-visible');
        document.getElementById('hudRegistration').textContent = vehicle.registration;
        document.getElementById('hudSpeed').textContent = speedLabel(vehicle.speed);
    }

    function updateVehicleCount(count, liveCount) {
        var live = liveCount != null ? liveCount : count;
        var el = document.getElementById('vehicleCount');
        if (el) el.textContent = t('livemap_fleet_total', { total: count, live: live });
        var railCount = document.getElementById('railVehicleCount');
        if (railCount) railCount.textContent = String(count);
        var toggleCount = document.getElementById('fleetToggleCount');
        if (toggleCount) toggleCount.textContent = String(count);
    }

    function setFleetPanelOpen(open, persist) {
        fleetPanelOpen = open;
        var panel = document.getElementById('fleetPanel');
        var toggle = document.getElementById('fleetPanelToggle');
        var backdrop = document.getElementById('fleetBackdrop');
        var isMobile = window.innerWidth <= 900;

        if (panel) panel.classList.toggle('is-open', open);
        if (toggle) {
            toggle.classList.toggle('is-active', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.title = open ? t('livemap_fleet_close') : t('livemap_fleet_open');
        }
        if (backdrop) {
            backdrop.hidden = !(open && isMobile);
            backdrop.setAttribute('aria-hidden', open && isMobile ? 'false' : 'true');
        }

        if (persist !== false) {
            try { localStorage.setItem(FLEET_PANEL_KEY, open ? '1' : '0'); } catch (e) { /* ignore */ }
        }

        setTimeout(function () {
            if (map) map.resize();
        }, 320);
    }

    function initFleetPanel() {
        var stored = null;
        try { stored = localStorage.getItem(FLEET_PANEL_KEY); } catch (e) { /* ignore */ }

        var defaultOpen = window.innerWidth > 900;
        var open = stored === null ? defaultOpen : stored === '1';
        setFleetPanelOpen(open, false);

        var toggle = document.getElementById('fleetPanelToggle');
        var closeBtn = document.getElementById('fleetPanelClose');
        var backdrop = document.getElementById('fleetBackdrop');

        if (toggle) {
            toggle.addEventListener('click', function () {
                setFleetPanelOpen(!fleetPanelOpen);
            });
        }
        if (closeBtn) {
            closeBtn.addEventListener('click', function () {
                setFleetPanelOpen(false);
            });
        }
        if (backdrop) {
            backdrop.addEventListener('click', function () {
                setFleetPanelOpen(false);
            });
        }

        window.addEventListener('resize', function () {
            var backdropEl = document.getElementById('fleetBackdrop');
            if (backdropEl) {
                backdropEl.hidden = !(fleetPanelOpen && window.innerWidth <= 900);
            }
        });
    }

    function updateSidebar(vehicles) {
        var listEl = document.getElementById('vehicleList');
        if (!listEl) return;

        listEl.innerHTML = '';

        if (!vehicles.length) {
            listEl.innerHTML =
                '<div class="admin-live-map-rail-empty">' +
                    '<i class="fa-solid fa-truck-ramp-box" aria-hidden="true"></i>' +
                    '<span>' + escapeHtml(t('livemap_empty')) + '</span>' +
                '</div>';
            return;
        }

        vehicles.forEach(function (vehicle) {
            var isStopped = vehicle.is_live ? vehicle.speed < 5 : true;
            var statusClass = vehicle.is_live ? (isStopped ? 'is-alert' : 'is-transit') : 'is-transit';
            var statusText = vehicle.is_live ? speedLabel(vehicle.speed) : t('livemap_parked');
            var card = document.createElement('button');
            card.type = 'button';
            card.className = 'admin-live-map-vehicle' + (selectedVehicleId === vehicle.vehicle_id ? ' is-selected' : '');
            card.dataset.vehicleId = String(vehicle.vehicle_id);
            card.innerHTML =
                '<div class="admin-live-map-vehicle-top">' +
                    '<span class="admin-tracking-code">' + escapeHtml(vehicle.registration) + '</span>' +
                    '<span class="admin-status-pill ' + statusClass + '">' + escapeHtml(statusText) + '</span>' +
                '</div>' +
                '<div class="admin-live-map-vehicle-meta">' +
                    '<span><i class="fa-solid fa-user"></i> ' + escapeHtml(vehicle.driver || '—') + '</span>' +
                    '<span><i class="fa-solid fa-building"></i> ' + escapeHtml(vehicle.agency_name || '—') + '</span>' +
                    '<span><i class="fa-solid fa-barcode"></i> ' + escapeHtml(vehicle.mission || t('livemap_no_mission')) + '</span>' +
                    (vehicle.is_live
                        ? '<span><i class="fa-regular fa-clock"></i> ' + escapeHtml(formatTime(vehicle.last_update)) + '</span>'
                        : '<span><i class="fa-solid fa-warehouse"></i> ' + escapeHtml(t('livemap_at_agency')) + '</span>') +
                '</div>';

            card.addEventListener('click', function () {
                followVehicleId = document.getElementById('followToggle')?.checked ? vehicle.vehicle_id : followVehicleId;
                selectVehicle(vehicle, 15);
            });

            listEl.appendChild(card);
        });
    }

    function fitAllVehicles(vehicles) {
        var bounds = new maplibregl.LngLatBounds();
        var hasPoint = false;

        vehicles.forEach(function (v) {
            bounds.extend([v.lng, v.lat]);
            hasPoint = true;
            (v.trail || []).forEach(function (p) { bounds.extend([p.lng, p.lat]); });
        });

        if (showAgencies) {
            agenciesData.forEach(function (a) {
                bounds.extend([a.lng, a.lat]);
                hasPoint = true;
            });
        }

        if (!hasPoint) return;
        map.fitBounds(bounds, { padding: 80, pitch: terrainEnabled ? 48 : 0, duration: 1400 });
    }

    function replaySelectedRoute() {
        var vehicle = vehiclesData.find(function (v) { return v.vehicle_id === selectedVehicleId; });
        if (!vehicle || !(vehicle.trail || []).length) return;

        var points = vehicle.trail;
        var idx = 0;
        flyToVehicle(vehicle, 14);

        function step() {
            if (idx >= points.length) return;
            var p = points[idx];
            map.easeTo({
                center: [p.lng, p.lat],
                zoom: 15,
                duration: 400,
                pitch: terrainEnabled ? 52 : 40,
            });
            if (markers[vehicle.vehicle_id]) {
                markers[vehicle.vehicle_id].setLngLat([p.lng, p.lat]);
            }
            idx += 1;
            setTimeout(step, 450);
        }
        step();
    }

    function processAgencies(agencies) {
        if (!Array.isArray(agencies)) return;
        agenciesData = agencies;
        ensureAgencyMarkers();
        setEmptyOverlay(vehiclesData.length === 0 && agenciesData.length === 0);
    }

    function processFleetData(vehicles, meta) {
        vehiclesData = vehicles;
        clearStaleMarkers(vehicles);
        updateTrailGeoJSON(showVehicles ? vehicles.filter(function (v) { return v.is_live; }) : []);
        if (showVehicles) {
            vehicles.forEach(ensureMarker);
        }

        if (followVehicleId) {
            var followed = vehicles.find(function (v) { return v.vehicle_id === followVehicleId; });
            if (followed) {
                map.easeTo({
                    center: [followed.lng, followed.lat],
                    duration: 800,
                    zoom: Math.max(map.getZoom(), 13),
                });
                updateHud(followed);
            }
        }

        updateSidebar(vehicles);
        setEmptyOverlay(vehicles.length === 0 && agenciesData.length === 0);

        var liveCount = meta && meta.live_count != null
            ? meta.live_count
            : vehicles.filter(function (v) { return v.is_live; }).length;
        updateVehicleCount(vehicles.length, liveCount);

        if (!hasFitOnce && vehicles.length) {
            fitAllVehicles(vehicles);
            hasFitOnce = true;
        }
    }

    async function fetchLocations() {
        var listEl = document.getElementById('vehicleList');
        try {
            var res = await fetch(apiUrl, { credentials: 'same-origin' });
            var result = await res.json();
            if (!res.ok) throw new Error(result.error || t('livemap_error'));
            processFleetData(result.data || [], result);
            if (result.agencies) {
                processAgencies(result.agencies);
            }
        } catch (err) {
            if (listEl) {
                listEl.innerHTML =
                    '<div class="admin-live-map-rail-empty">' +
                        '<i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>' +
                        '<span>' + escapeHtml(err.message || t('livemap_error')) + '</span>' +
                    '</div>';
            }
        }
    }

    function getFullscreenTarget() {
        return document.querySelector('.admin-live-map-stage');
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
        if (!active) {
            setCssFullscreen(false);
        }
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
        document.querySelectorAll('[data-map-style]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                switchStyle(btn.getAttribute('data-map-style'));
            });
        });

        var trailsToggle = document.getElementById('trailsToggle');
        if (trailsToggle) {
            trailsToggle.addEventListener('change', function () {
                showTrails = trailsToggle.checked;
                setTrailVisibility(showTrails);
            });
        }

        var followToggle = document.getElementById('followToggle');
        if (followToggle) {
            followToggle.addEventListener('change', function () {
                followVehicleId = followToggle.checked ? selectedVehicleId : null;
            });
        }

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

        var syncBtn = document.getElementById('manualSyncBtn');
        if (syncBtn) {
            syncBtn.addEventListener('click', function () {
                var icon = syncBtn.querySelector('i');
                if (icon) icon.classList.add('fa-spin');
                fetchLocations().finally(function () {
                    setTimeout(function () { if (icon) icon.classList.remove('fa-spin'); }, 400);
                });
            });
        }

        var fitBtn = document.getElementById('fitAllBtn');
        if (fitBtn) {
            fitBtn.addEventListener('click', function () {
                if (vehiclesData.length) fitAllVehicles(vehiclesData);
                else fitAllAgencies();
            });
        }

        var fullscreenBtn = document.getElementById('fullscreenBtn');
        if (fullscreenBtn) {
            fullscreenBtn.addEventListener('click', toggleMapFullscreen);
        }

        ['fullscreenchange', 'webkitfullscreenchange', 'mozfullscreenchange', 'MSFullscreenChange'].forEach(function (evt) {
            document.addEventListener(evt, syncFullscreenState);
        });

        var replayBtn = document.getElementById('replayBtn');
        if (replayBtn) replayBtn.addEventListener('click', replaySelectedRoute);

        document.getElementById('vehicleDetailClose')?.addEventListener('click', hideVehicleDetail);
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (typeof maplibregl === 'undefined') {
            setMapLoading(false);
            setMapStatus(t('livemap_error'));
            return;
        }
        setMapLoading(true);
        initMap();
        initFleetPanel();
        bindControls();
        fetchLocations();
        syncTimer = setInterval(fetchLocations, 8000);
    });

    window.ColisTrakLiveMap = {
        fetchLocations: fetchLocations,
        getMap: function () { return map; },
        switchStyle: switchStyle,
    };
})();
