/**
 * ColisTrak Driver — Live navigation map (MapLibre GL, real-time GPS)
 * Architecture aligned with admin-live-map.js; driver-scoped data only.
 */
(function () {
    'use strict';

    var cfg = window.__COLISTRAK_DRIVERMAP__ || {};
    var app = window.APP_CONFIG || {};
    var apiUrl = cfg.apiUrl || '';
    var locationApi = cfg.locationApi || (app.driverPortalApi ? app.driverPortalApi + '?action=location_update' : '');
    var map = null;
    var mapSyncTimer = null;
    var gpsSyncTimer = null;
    var gpsWatchId = null;
    var animFrame = null;
    var hasFitOnce = false;
    var mapReady = false;
    var styleFallbackUsed = false;
    var dashPhase = 0;
    var routedCoords = null;
    var routeFetchToken = 0;
    var routeDebounceTimer = null;
    var lastRouteWaypointsKey = '';
    var routeMeta = { distance_km: null, duration_min: null };

    function readDriverPref(key, fallback) {
        try {
            var raw = localStorage.getItem('colistrak-driver-' + key);
            if (raw === null) return fallback;
            if (raw === 'true') return true;
            if (raw === 'false') return false;
            return raw;
        } catch (e) {
            return fallback;
        }
    }

    function writeDriverPref(key, value) {
        try {
            localStorage.setItem('colistrak-driver-' + key, String(value));
        } catch (e) {
        }
    }

    var followVehicle = readDriverPref('map-follow', true) !== false;
    var showTrails = readDriverPref('map-trails', true) !== false;
    var showRoute = readDriverPref('map-route', true) !== false;
    var showAgencies = readDriverPref('map-agencies', true) !== false;
    var currentStyle = readDriverPref('map-style', 'streets') || 'streets';
    var mapUiHidden = readDriverPref('map-ui-clean', false) === true;
    var missionSheetCollapsed = readDriverPref('map-mission-collapsed', true) !== false;

    var payloadData = null;
    var localPosition = null;
    var vehicleMarker = null;
    var vehiclePosition = null;
    var agencyMarkers = {};
    var stopMarkers = {};
    var selectedDeliveryId = null;
    var deliveriesPanelOpen = false;

    var CARTO_VOYAGER = 'https://basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}@2x.png';
    var ESRI_SAT = 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}';
    var ESRI_LABELS = 'https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}';
    var ESRI_ROADS = 'https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Transportation/MapServer/tile/{z}/{y}/{x}';

    var STATE_LABELS = {
        available: 'map_state_available',
        on_route: 'map_state_on_route',
        picking_up: 'map_state_picking_up',
        delivering: 'map_state_delivering',
        waiting: 'map_state_waiting',
        offline: 'map_state_offline',
    };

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
        return getComputedStyle(document.documentElement).getPropertyValue('--ct-accent').trim() || '#4f46e5';
    }

    function tealColor() {
        return '#14b8a6';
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
        if (speed < 5) return t('map_stopped');
        return t('map_speed', { speed: Math.round(speed) });
    }

    function currentSpeed() {
        if (localPosition && localPosition.speed != null) {
            return Math.max(0, localPosition.speed * 3.6);
        }
        if (payloadData && payloadData.vehicle) {
            return payloadData.vehicle.speed || 0;
        }
        return 0;
    }

    function buildRasterStyle(sources, layers) {
        return {
            version: 8,
            glyphs: 'https://demotiles.maplibre.org/font/{fontstack}/{range}.pbf',
            sources: sources,
            layers: layers,
        };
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
            return buildRasterStyle({ sat: { type: 'raster', tiles: [ESRI_SAT], tileSize: 256, maxzoom: 19 } },
                [{ id: 'sat', type: 'raster', source: 'sat' }]);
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
        return buildRasterStyle({ streets: { type: 'raster', tiles: [CARTO_VOYAGER], tileSize: 256, maxzoom: 20 } },
            [{ id: 'streets', type: 'raster', source: 'streets' }]);
    }

    function setMapLoading(loading) {
        var loader = document.getElementById('driverMapLoader');
        if (loader) loader.classList.toggle('is-hidden', !loading);
    }

    function setMapStatus(text) {
        var el = document.getElementById('driverMapStatusText');
        if (el) el.textContent = text;
    }

    function setEmptyOverlay(show) {
        var empty = document.getElementById('driverMapEmpty');
        if (empty) empty.hidden = !(show && mapReady);
    }

    function setLivePill(live) {
        var pill = document.getElementById('driverMapLivePill');
        if (pill) pill.classList.toggle('is-live', !!live);
    }

    function fallbackToRasterStreets() {
        if (styleFallbackUsed || !map) return;
        styleFallbackUsed = true;
        currentStyle = 'streets';
        map.setStyle(getStyleSpec('streets'));
    }

    function setupTrailLayers() {
        if (!map || map.getSource('driver-trails')) return;
        map.addSource('driver-trails', { type: 'geojson', data: { type: 'FeatureCollection', features: [] } });
        ['trail-glow', 'trail-base', 'trail-flow'].forEach(function (id, i) {
            map.addLayer({
                id: id,
                type: 'line',
                source: 'driver-trails',
                layout: { 'line-cap': 'round', 'line-join': 'round' },
                paint: {
                    'line-color': id === 'trail-flow' ? '#ffffff' : ['get', 'color'],
                    'line-width': [8, 4, 2][i],
                    'line-opacity': id === 'trail-glow' ? 0.18 : (id === 'trail-flow' ? 0.75 : 0.55),
                    'line-blur': id === 'trail-glow' ? 4 : 0,
                    'line-dasharray': id === 'trail-flow' ? [0, 2, 4] : undefined,
                },
            });
        });
    }

    function setupRouteLayer() {
        if (!map || map.getSource('mission-route')) return;
        map.addSource('mission-route', {
            type: 'geojson',
            data: { type: 'Feature', properties: {}, geometry: { type: 'LineString', coordinates: [] } },
        });
        map.addLayer({
            id: 'route-glow', type: 'line', source: 'mission-route',
            layout: { 'line-cap': 'round', 'line-join': 'round' },
            paint: { 'line-color': '#4f46e5', 'line-width': 12, 'line-opacity': 0.22, 'line-blur': 4 },
        });
        map.addLayer({
            id: 'route-line', type: 'line', source: 'mission-route',
            layout: { 'line-cap': 'round', 'line-join': 'round' },
            paint: { 'line-color': '#4f46e5', 'line-width': 5, 'line-opacity': 0.92 },
        });
        map.addLayer({
            id: 'route-flow', type: 'line', source: 'mission-route',
            layout: { 'line-cap': 'round', 'line-join': 'round' },
            paint: { 'line-color': '#c7d2fe', 'line-width': 2, 'line-opacity': 0.85, 'line-dasharray': [0, 2, 4] },
        });
    }

    function setRouteVisibility(visible) {
        ['route-glow', 'route-line', 'route-flow'].forEach(function (id) {
            if (map && map.getLayer(id)) {
                map.setLayoutProperty(id, 'visibility', visible ? 'visible' : 'none');
            }
        });
    }

    function waypointsKey(waypoints) {
        if (!waypoints || !waypoints.length) return '';
        return waypoints.map(function (p, index) {
            var precision = index === 1 ? 2 : 4;
            return Number(p[0]).toFixed(precision) + ',' + Number(p[1]).toFixed(precision);
        }).join('|');
    }

    function buildRouteWaypoints() {
        if (payloadData && payloadData.route_waypoints && payloadData.route_waypoints.length >= 2) {
            var wps = payloadData.route_waypoints.map(function (p) {
                return [Number(p[0]), Number(p[1])];
            });
            if (localPosition && wps.length >= 2) {
                wps[1] = [localPosition.lng, localPosition.lat];
            }
            return wps;
        }
        return buildClientRouteLine();
    }

    function parseRouteResponse(data, fallback) {
        if (!data || !data.routes || !data.routes[0]) return fallback;
        var route = data.routes[0];
        var coords = route.geometry && route.geometry.coordinates
            ? route.geometry.coordinates
            : (route.geometry && Array.isArray(route.geometry) ? route.geometry : null);
        if (!coords || coords.length < 2) return fallback;
        routeMeta.distance_km = route.distance != null ? Math.round(route.distance / 100) / 10 : null;
        routeMeta.duration_min = route.duration != null ? Math.round(route.duration / 60) : null;
        return coords;
    }

    function applyDirectionsPayload(data, fallbackWaypoints) {
        if (!data || !data.success || !data.coordinates || data.coordinates.length < 2) {
            return fallbackWaypoints;
        }
        routeMeta.distance_km = data.distance_m != null ? Math.round(data.distance_m / 100) / 10 : null;
        routeMeta.duration_min = data.duration_s != null ? Math.round(data.duration_s / 60) : null;
        return data.coordinates;
    }

    function fetchRoutedGeometry(waypoints) {
        if (!waypoints || waypoints.length < 2) {
            return Promise.resolve([]);
        }
        if (cfg.directionsApi) {
            return fetch(cfg.directionsApi, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({ waypoints: waypoints }),
            })
                .then(function (res) { return res.ok ? res.json() : null; })
                .then(function (data) { return applyDirectionsPayload(data, waypoints); })
                .catch(function () { return waypoints; });
        }
        var coordStr = waypoints.map(function (p) {
            return Number(p[0]).toFixed(6) + ',' + Number(p[1]).toFixed(6);
        }).join(';');
        var key = cfg.maptilerKey || '';
        if (key) {
            var maptilerUrl = 'https://api.maptiler.com/directions/driving/' + coordStr
                + '?geometries=geojson&key=' + encodeURIComponent(key);
            return fetch(maptilerUrl, { headers: { Accept: 'application/json' } })
                .then(function (res) { return res.ok ? res.json() : null; })
                .then(function (data) {
                    var coords = parseRouteResponse(data, null);
                    if (coords) return coords;
                    return fetchOsrmGeometry(coordStr, waypoints);
                })
                .catch(function () { return fetchOsrmGeometry(coordStr, waypoints); });
        }
        return fetchOsrmGeometry(coordStr, waypoints);
    }

    function fetchOsrmGeometry(coordStr, fallbackWaypoints) {
        var osrmUrl = 'https://router.project-osrm.org/route/v1/driving/' + coordStr
            + '?overview=full&geometries=geojson&steps=false';
        return fetch(osrmUrl, { headers: { Accept: 'application/json' } })
            .then(function (res) { return res.ok ? res.json() : null; })
            .then(function (data) {
                if (data && data.code === 'Ok') {
                    return parseRouteResponse(data, fallbackWaypoints);
                }
                return fallbackWaypoints;
            })
            .catch(function () { return fallbackWaypoints; });
    }

    function updateRouteStatusText() {
        if (!showRoute || !routedCoords || routedCoords.length < 2) return;
        var parts = [t('map_ready')];
        if (routeMeta.distance_km != null) {
            parts.push(routeMeta.distance_km + (cfg.locale === 'fr' ? ' km' : ' km'));
        }
        if (routeMeta.duration_min != null) {
            parts.push('~' + routeMeta.duration_min + (cfg.locale === 'fr' ? ' min' : ' min'));
        }
        setMapStatus(parts.join(' · '));
    }

    function buildClientRouteLine() {
        if (payloadData && payloadData.route_waypoints && payloadData.route_waypoints.length >= 2) {
            return payloadData.route_waypoints.map(function (p) { return [Number(p[0]), Number(p[1])]; });
        }
        if (!payloadData || !payloadData.mission) {
            return (payloadData && payloadData.route_line) || [];
        }
        var mission = payloadData.mission;
        var line = [];
        if (mission.origin && mission.origin.lat != null) {
            line.push([mission.origin.lng, mission.origin.lat]);
        }
        var pos = getDisplayPosition();
        if (pos) {
            line.push([pos.lng, pos.lat]);
        } else if (payloadData.vehicle && payloadData.vehicle.lat != null) {
            line.push([payloadData.vehicle.lng, payloadData.vehicle.lat]);
        }
        (payloadData.deliveries || []).forEach(function (d) {
            if (d.status === 'delivered' || d.status === 'cancelled' || d.status === 'returned' || d.status === 'lost') {
                return;
            }
            if (d.lat != null && d.lng != null) {
                line.push([d.lng, d.lat]);
            }
        });
        if (mission.destination && mission.destination.lat != null) {
            line.push([mission.destination.lng, mission.destination.lat]);
        }
        return line;
    }

    function refreshRouteLine(immediate) {
        if (!map || !map.getSource('mission-route')) return;
        if (!showRoute) {
            updateRouteGeoJSON([]);
            return;
        }
        var waypoints = buildRouteWaypoints();
        if (waypoints.length < 2) {
            routedCoords = null;
            updateRouteGeoJSON([]);
            return;
        }
        var key = waypointsKey(waypoints);
        if (key === lastRouteWaypointsKey && routedCoords && routedCoords.length >= 2) {
            updateRouteGeoJSON(routedCoords);
            return;
        }
        if (routeDebounceTimer) clearTimeout(routeDebounceTimer);
        var delay = immediate ? 0 : 400;
        routeDebounceTimer = setTimeout(function () {
            routeDebounceTimer = null;
            lastRouteWaypointsKey = key;
            var token = ++routeFetchToken;
            updateRouteGeoJSON(waypoints);
            fetchRoutedGeometry(waypoints).then(function (coords) {
                if (token !== routeFetchToken) return;
                routedCoords = coords && coords.length >= 2 ? coords : waypoints;
                updateRouteGeoJSON(routedCoords);
                updateRouteStatusText();
            });
        }, delay);
    }

    function updateTrailGeoJSON(vehicle) {
        if (!map || !map.getSource('driver-trails')) return;
        var features = [];
        if (showTrails && vehicle && vehicle.trail && vehicle.trail.length >= 1) {
            var coords = vehicle.trail.map(function (p) { return [p.lng, p.lat]; });
            if (localPosition) {
                var last = coords[coords.length - 1];
                if (!last || last[0] !== localPosition.lng || last[1] !== localPosition.lat) {
                    coords.push([localPosition.lng, localPosition.lat]);
                }
            }
            if (coords.length >= 2) {
                features.push({
                    type: 'Feature',
                    properties: { color: trailColor(currentSpeed()) },
                    geometry: { type: 'LineString', coordinates: coords },
                });
            }
        }
        map.getSource('driver-trails').setData({ type: 'FeatureCollection', features: features });
    }

    function updateRouteGeoJSON(coords) {
        if (!map || !map.getSource('mission-route')) return;
        map.getSource('mission-route').setData({
            type: 'Feature', properties: {},
            geometry: { type: 'LineString', coordinates: coords || [] },
        });
    }

    function trailColor(speed) {
        if (speed < 5) return '#ef4444';
        if (speed < 40) return accentColor();
        return tealColor();
    }

    function setTrailVisibility(visible) {
        ['trail-glow', 'trail-base', 'trail-flow'].forEach(function (id) {
            if (map.getLayer(id)) map.setLayoutProperty(id, 'visibility', visible ? 'visible' : 'none');
        });
    }

    function startDashAnimation() {
        if (animFrame) cancelAnimationFrame(animFrame);
        function tick() {
            dashPhase = (dashPhase + 0.15) % 6;
            var dash = [dashPhase, 2, 4];
            if (map && map.getLayer('trail-flow')) {
                map.setPaintProperty('trail-flow', 'line-dasharray', dash);
            }
            if (map && map.getLayer('route-flow')) {
                map.setPaintProperty('route-flow', 'line-dasharray', dash);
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

    function getDisplayPosition() {
        if (localPosition) {
            return { lat: localPosition.lat, lng: localPosition.lng, bearing: localPosition.heading, is_local: true };
        }
        if (payloadData && payloadData.vehicle) {
            return {
                lat: payloadData.vehicle.lat,
                lng: payloadData.vehicle.lng,
                bearing: payloadData.vehicle.bearing,
                is_local: false,
            };
        }
        return null;
    }

    function setupAgencyLayers() {
        if (!map || map.getSource('driver-agencies')) return;

        map.addSource('driver-agencies', {
            type: 'geojson',
            data: { type: 'FeatureCollection', features: [] },
        });

        map.addLayer({
            id: 'agency-circles-glow',
            type: 'circle',
            source: 'driver-agencies',
            paint: {
                'circle-radius': [
                    'case',
                    ['==', ['get', 'role'], 'origin'], 18,
                    ['==', ['get', 'role'], 'destination'], 18,
                    14,
                ],
                'circle-color': [
                    'match', ['get', 'role'],
                    'origin', '#14b8a6',
                    'destination', '#4f46e5',
                    ['match', ['get', 'type'], 'hub', '#14b8a6', 'partner', '#94a3b8', '#0d9488'],
                ],
                'circle-opacity': 0.22,
                'circle-blur': 0.6,
            },
        });

        map.addLayer({
            id: 'agency-circles',
            type: 'circle',
            source: 'driver-agencies',
            paint: {
                'circle-radius': [
                    'case',
                    ['==', ['get', 'role'], 'origin'], 11,
                    ['==', ['get', 'role'], 'destination'], 11,
                    8,
                ],
                'circle-color': [
                    'match', ['get', 'role'],
                    'origin', '#14b8a6',
                    'destination', '#4f46e5',
                    ['match', ['get', 'type'], 'hub', '#14b8a6', 'partner', '#94a3b8', '#0d9488'],
                ],
                'circle-stroke-width': 2,
                'circle-stroke-color': '#ffffff',
                'circle-opacity': 0.95,
            },
        });

        if (!map.__agencyLayerHandlers) {
            map.__agencyLayerHandlers = true;
            map.on('click', 'agency-circles', function (e) {
                if (!e.features || !e.features.length) return;
                var props = e.features[0].properties || {};
                var agency = {
                    name: props.name,
                    code: props.code,
                    city: props.city,
                    phone: props.phone,
                    role: props.role,
                    type: props.type,
                    type_label: props.type_label,
                };
                new maplibregl.Popup({ offset: 14, closeButton: true, maxWidth: '280px' })
                    .setLngLat(e.lngLat)
                    .setHTML(buildAgencyPopupHtml(agency))
                    .addTo(map);
            });
            map.on('mouseenter', 'agency-circles', function () { map.getCanvas().style.cursor = 'pointer'; });
            map.on('mouseleave', 'agency-circles', function () { map.getCanvas().style.cursor = ''; });
        }
    }

    function filteredAgencies(agencies) {
        return (agencies || []).filter(function (agency) {
            if (agency.lat == null || agency.lng == null) return false;
            return showAgencies || agency.role === 'origin' || agency.role === 'destination';
        });
    }

    function updateAgencyGeoJSON(agencies) {
        if (!map || !map.getSource('driver-agencies')) return;
        var features = filteredAgencies(agencies).map(function (agency) {
            return {
                type: 'Feature',
                properties: {
                    id: agency.id,
                    name: agency.name || '',
                    code: agency.code || '',
                    city: agency.city || '',
                    phone: agency.phone || '',
                    role: agency.role || 'agency',
                    type: agency.type || 'branch',
                    type_label: agency.type_label || '',
                },
                geometry: { type: 'Point', coordinates: [agency.lng, agency.lat] },
            };
        });
        map.getSource('driver-agencies').setData({ type: 'FeatureCollection', features: features });
    }

    function setAgencyLayerVisibility(visible) {
        ['agency-circles-glow', 'agency-circles'].forEach(function (id) {
            if (map && map.getLayer(id)) {
                map.setLayoutProperty(id, 'visibility', visible ? 'visible' : 'none');
            }
        });
    }

    function agencyMarkerKey(agency) {
        return String(agency.id) + '-' + (agency.role || 'agency');
    }

    function clearAgencyMarkers() {
        Object.keys(agencyMarkers).forEach(function (id) {
            agencyMarkers[id].remove();
            delete agencyMarkers[id];
        });
    }

    function clearStopMarkers() {
        Object.keys(stopMarkers).forEach(function (id) {
            stopMarkers[id].remove();
            delete stopMarkers[id];
        });
    }

    function agencyTypeColor(type) {
        if (type === 'hub') return tealColor();
        if (type === 'partner') return '#94a3b8';
        return accentColor();
    }

    function buildAgencyPopupHtml(agency) {
        var roleLabel = '';
        if (agency.role === 'origin') roleLabel = t('map_origin');
        else if (agency.role === 'destination') roleLabel = t('map_destination');
        else roleLabel = agency.type_label || agency.type || '';

        var rows = [
            '<div class="drv-live-map-popup-title">' + escapeHtml(agency.name) + '</div>',
            '<div class="drv-live-map-popup-row"><i class="fa-solid fa-barcode"></i> ' + escapeHtml(agency.code || '—') + '</div>',
            '<div class="drv-live-map-popup-row"><i class="fa-solid fa-building"></i> ' + escapeHtml(roleLabel) + '</div>',
        ];
        if (agency.city) {
            rows.push('<div class="drv-live-map-popup-row"><i class="fa-solid fa-location-dot"></i> ' + escapeHtml(agency.city) + '</div>');
        }
        if (agency.phone) {
            rows.push('<div class="drv-live-map-popup-row"><i class="fa-solid fa-phone"></i> ' + escapeHtml(agency.phone) + '</div>');
        }
        return rows.join('');
    }

    function createAgencyMarkerElement(agency) {
        var el = document.createElement('div');
        var roleClass = agency.role === 'origin' ? 'is-origin' : (agency.role === 'destination' ? 'is-destination' : 'is-' + (agency.type || 'branch'));
        el.className = 'drv-live-map-agency-marker ' + roleClass;
        el.innerHTML = '<i class="fa-solid fa-warehouse" aria-hidden="true"></i>';
        if (agency.role !== 'origin' && agency.role !== 'destination') {
            el.style.setProperty('--marker-color', agencyTypeColor(agency.type));
        }
        return el;
    }

    function ensureAgencyMarkers(agencies) {
        if (!map) return;
        updateAgencyGeoJSON(agencies);
        setAgencyLayerVisibility(true);

        var list = filteredAgencies(agencies);
        if (!list.length) {
            clearAgencyMarkers();
            updateAgencyGeoJSON([]);
            return;
        }

        var activeIds = {};
        list.forEach(function (agency) {
            var aid = agencyMarkerKey(agency);
            activeIds[aid] = true;

            if (!agencyMarkers[aid] || !agencyMarkers[aid].getElement() || !agencyMarkers[aid].getElement().parentElement) {
                if (agencyMarkers[aid]) {
                    agencyMarkers[aid].remove();
                    delete agencyMarkers[aid];
                }
                var el = createAgencyMarkerElement(agency);
                var popup = new maplibregl.Popup({ offset: 18, closeButton: true, maxWidth: '280px' })
                    .setHTML(buildAgencyPopupHtml(agency));
                agencyMarkers[aid] = new maplibregl.Marker({ element: el, anchor: 'bottom' })
                    .setLngLat([agency.lng, agency.lat])
                    .setPopup(popup)
                    .addTo(map);
            } else {
                agencyMarkers[aid].setLngLat([agency.lng, agency.lat]);
                var markerEl = agencyMarkers[aid].getElement();
                if (markerEl) {
                    markerEl.className = 'drv-live-map-agency-marker ' +
                        (agency.role === 'origin' ? 'is-origin' : (agency.role === 'destination' ? 'is-destination' : 'is-' + (agency.type || 'branch')));
                }
                if (agencyMarkers[aid].getPopup()) {
                    agencyMarkers[aid].getPopup().setHTML(buildAgencyPopupHtml(agency));
                }
            }
        });
        Object.keys(agencyMarkers).forEach(function (id) {
            if (!activeIds[id]) { agencyMarkers[id].remove(); delete agencyMarkers[id]; }
        });
    }

    function stopStatusClass(status) {
        if (status === 'delivered') return 'is-delivered';
        if (status === 'out_for_delivery') return 'is-active';
        return 'is-pending';
    }

    function ensureStopMarkers(deliveries) {
        if (!map) return;
        var activeIds = {};
        (deliveries || []).forEach(function (d) {
            if (!d.lat || !d.lng) return;
            var sid = String(d.parcel_id);
            activeIds[sid] = true;
            var isSelected = selectedDeliveryId === d.parcel_id;
            if (!stopMarkers[sid]) {
                var el = document.createElement('div');
                el.className = 'drv-live-map-stop-marker ' + stopStatusClass(d.status) + (isSelected ? ' is-selected' : '');
                el.innerHTML = '<span>' + escapeHtml(d.sort_order || '') + '</span>';
                el.addEventListener('click', function (e) {
                    e.stopPropagation();
                    selectDelivery(d.parcel_id);
                });
                var popup = new maplibregl.Popup({ offset: 14, maxWidth: '280px' })
                    .setHTML(
                        '<div class="drv-live-map-popup-title">' + escapeHtml(d.tracking_number) + '</div>' +
                        '<div class="drv-live-map-popup-row">' + escapeHtml(d.receiver_name) + '</div>' +
                        '<div class="drv-live-map-popup-row">' + escapeHtml(d.full_address || d.address) + '</div>'
                    );
                stopMarkers[sid] = new maplibregl.Marker({ element: el, anchor: 'center' })
                    .setLngLat([d.lng, d.lat]).setPopup(popup).addTo(map);
            } else {
                stopMarkers[sid].setLngLat([d.lng, d.lat]);
                var markerEl = stopMarkers[sid].getElement();
                if (markerEl) {
                    markerEl.className = 'drv-live-map-stop-marker ' + stopStatusClass(d.status) + (isSelected ? ' is-selected' : '');
                }
            }
        });
        Object.keys(stopMarkers).forEach(function (id) {
            if (!activeIds[id]) { stopMarkers[id].remove(); delete stopMarkers[id]; }
        });
    }

    function buildVehiclePopupHtml(reg, speed, lastUpdate) {
        return '<div class="drv-live-map-popup-title">' + escapeHtml(reg) + '</div>' +
            '<div class="drv-live-map-popup-row">' + escapeHtml(speedLabel(speed)) + '</div>' +
            (lastUpdate ? '<div class="drv-live-map-popup-row">' + escapeHtml(t('map_last_ping')) + ': ' + escapeHtml(formatTime(lastUpdate)) + '</div>' : '');
    }

    function ensureVehicleMarker(vehicle, displayPos) {
        if (!map) return;
        var pos = displayPos || (vehicle ? { lat: vehicle.lat, lng: vehicle.lng, bearing: vehicle.bearing } : null);
        if (!pos) {
            if (vehicleMarker) { vehicleMarker.remove(); vehicleMarker = null; vehiclePosition = null; }
            return;
        }

        var reg = (vehicle && vehicle.registration) || (payloadData && payloadData.mission && payloadData.mission.vehicle_reg) || '—';
        var type = (vehicle && vehicle.type) || 'van';
        var isLive = !!(localPosition || (vehicle && vehicle.is_live));
        var lngLat = [pos.lng, pos.lat];

        if (!vehicleMarker) {
            var wrap = document.createElement('div');
            wrap.className = 'drv-live-map-vehicle-marker-wrap';
            wrap.innerHTML = '<div class="drv-live-map-vehicle-marker' + (isLive ? ' is-live' : '') + '">' +
                '<div class="drv-live-map-vehicle-marker-badge"><i class="fa-solid ' + vehicleIcon(type) + '"></i></div></div>';
            var popup = new maplibregl.Popup({ offset: 28, closeButton: false, maxWidth: '240px' })
                .setHTML(buildVehiclePopupHtml(reg, currentSpeed(), vehicle && vehicle.last_update));
            vehicleMarker = new maplibregl.Marker({ element: wrap, anchor: 'bottom', rotationAlignment: 'map' })
                .setLngLat(lngLat).setPopup(popup).addTo(map);
            vehiclePosition = lngLat;
        } else {
            animateMarkerTo(pos.lng, pos.lat, localPosition ? 600 : 1400);
            var markerEl = vehicleMarker.getElement().querySelector('.drv-live-map-vehicle-marker');
            if (markerEl) markerEl.classList.toggle('is-live', isLive);
            if (vehicleMarker.getPopup()) {
                vehicleMarker.getPopup().setHTML(buildVehiclePopupHtml(reg, currentSpeed(), vehicle && vehicle.last_update));
            }
            if (pos.bearing != null && vehicleMarker.setRotation) {
                vehicleMarker.setRotation(pos.bearing);
            }
        }
    }

    function animateMarkerTo(toLng, toLat, duration) {
        if (!vehicleMarker) return;
        if (!vehiclePosition || duration <= 0) {
            vehicleMarker.setLngLat([toLng, toLat]);
            vehiclePosition = [toLng, toLat];
            return;
        }
        var from = vehiclePosition.slice();
        var start = performance.now();
        function frame(now) {
            var p = Math.min(1, (now - start) / duration);
            var eased = p < 0.5 ? 2 * p * p : 1 - Math.pow(-2 * p + 2, 2) / 2;
            var lng = from[0] + (toLng - from[0]) * eased;
            var lat = from[1] + (toLat - from[1]) * eased;
            vehicleMarker.setLngLat([lng, lat]);
            if (p < 1) requestAnimationFrame(frame);
            else vehiclePosition = [toLng, toLat];
        }
        requestAnimationFrame(frame);
    }

    function updateDriverStateBadge(driver) {
        var badge = document.getElementById('driverStateBadge');
        if (!badge || !driver) return;
        var state = driver.state || 'offline';
        badge.textContent = t(STATE_LABELS[state] || state);
        badge.className = 'drv-map-state-badge is-' + state;
    }

    function updateInfoCard(data) {
        var driver = data.driver || {};
        var stats = data.stats || {};
        var vehicle = data.vehicle || {};

        setText('infoDriverName', driver.name || cfg.driverName || '—');
        setText('infoVehicle', driver.vehicle_reg || (data.mission && data.mission.vehicle_reg) || '—');
        setText('infoSpeed', speedLabel(localPosition ? currentSpeed() : (vehicle.speed || 0)));
        setText('infoDistance', (stats.distance_km != null ? stats.distance_km + ' km' : '—'));
        setText('infoLastPing', formatTime(localPosition ? new Date().toISOString() : vehicle.last_update));
        setText('infoDelivered', String(stats.delivered_today != null ? stats.delivered_today : 0));
        setText('infoRemaining', String(stats.remaining != null ? stats.remaining : 0));
        updateDriverStateBadge(driver);
        setLivePill(!!localPosition || !!(vehicle && vehicle.is_live));
    }

    function setText(id, value) {
        var el = document.getElementById(id);
        if (el) el.textContent = value;
    }

    function renderDeliveriesList(deliveries) {
        var list = document.getElementById('driverDeliveriesList');
        var count = document.getElementById('driverDeliveriesCount');
        if (!list) return;
        deliveries = deliveries || [];
        if (count) count.textContent = String(deliveries.length);
        var cleanCount = document.getElementById('driverCleanDeliveriesCount');
        if (cleanCount) cleanCount.textContent = String(deliveries.length);

        if (!deliveries.length) {
            list.innerHTML = '<div class="drv-map-delivery-empty">' + escapeHtml(t('map_no_mission')) + '</div>';
            return;
        }

        list.innerHTML = deliveries.map(function (d) {
            var selected = selectedDeliveryId === d.parcel_id ? ' is-selected' : '';
            return '<button type="button" class="drv-map-delivery-item' + selected + '" data-parcel-id="' + d.parcel_id + '">' +
                '<div class="drv-map-delivery-top">' +
                    '<span class="drv-map-delivery-tracking">' + escapeHtml(d.tracking_number) + '</span>' +
                    '<span class="drv-map-delivery-status ' + stopStatusClass(d.status) + '">' + escapeHtml(d.status) + '</span>' +
                '</div>' +
                '<div class="drv-map-delivery-name">' + escapeHtml(d.receiver_name) + '</div>' +
                '<div class="drv-map-delivery-address">' + escapeHtml(d.full_address || d.address) + '</div>' +
            '</button>';
        }).join('');

        list.querySelectorAll('[data-parcel-id]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                selectDelivery(parseInt(btn.getAttribute('data-parcel-id'), 10));
            });
        });
    }

    function selectDelivery(parcelId) {
        selectedDeliveryId = parcelId;
        var deliveries = (payloadData && payloadData.deliveries) || [];
        var delivery = deliveries.find(function (d) { return d.parcel_id === parcelId; });
        renderDeliveriesList(deliveries);
        ensureStopMarkers(deliveries);
        updateNavLinks(delivery);

        if (delivery && delivery.lat && delivery.lng && map) {
            map.flyTo({ center: [delivery.lng, delivery.lat], zoom: 15, duration: 1200 });
        }
    }

    function updateNavLinks(delivery) {
        var googleBtn = document.getElementById('navGoogleBtn');
        var appleBtn = document.getElementById('navAppleBtn');
        if (!delivery || !delivery.lat || !delivery.lng) {
            if (googleBtn) googleBtn.href = '#';
            if (appleBtn) appleBtn.href = '#';
            return;
        }
        var q = encodeURIComponent(delivery.full_address || (delivery.lat + ',' + delivery.lng));
        if (googleBtn) {
            googleBtn.href = 'https://www.google.com/maps/dir/?api=1&destination=' + delivery.lat + ',' + delivery.lng + '&travelmode=driving';
        }
        if (appleBtn) {
            appleBtn.href = 'https://maps.apple.com/?daddr=' + delivery.lat + ',' + delivery.lng + '&q=' + q;
        }
    }

    function fitAllPoints() {
        if (!map) return;
        var bounds = new maplibregl.LngLatBounds();
        var has = false;
        if (showAgencies) {
            (payloadData?.agencies || []).forEach(function (a) {
                if (a.lat != null && a.lng != null) { bounds.extend([a.lng, a.lat]); has = true; }
            });
        } else {
            (payloadData?.agencies || []).forEach(function (a) {
                if (a.role === 'origin' || a.role === 'destination') {
                    bounds.extend([a.lng, a.lat]);
                    has = true;
                }
            });
        }
        (payloadData?.deliveries || []).forEach(function (d) {
            if (d.lat && d.lng) { bounds.extend([d.lng, d.lat]); has = true; }
        });
        if (routedCoords && routedCoords.length >= 2) {
            routedCoords.forEach(function (c) { bounds.extend(c); has = true; });
        }
        var pos = getDisplayPosition();
        if (pos) { bounds.extend([pos.lng, pos.lat]); has = true; }
        if (!has) return;
        map.fitBounds(bounds, { padding: { top: 140, bottom: 220, left: 36, right: 36 }, duration: 1200 });
    }

    function afterStyleLoad() {
        clearAgencyMarkers();
        setupTrailLayers();
        setupAgencyLayers();
        setupRouteLayer();
        if (payloadData) {
            updateTrailGeoJSON(payloadData.vehicle);
            refreshRouteLine(true);
            ensureAgencyMarkers(payloadData.agencies);
            ensureStopMarkers(payloadData.deliveries);
            ensureVehicleMarker(payloadData.vehicle, getDisplayPosition());
        }
        setTrailVisibility(showTrails);
        setRouteVisibility(showRoute);
    }

    function initMap() {
        var center = cfg.center || { lat: 7.539989, lng: -5.54708, zoom: 6 };
        map = new maplibregl.Map({
            container: 'driverLiveMap',
            style: getStyleSpec(currentStyle),
            center: [center.lng, center.lat],
            zoom: center.zoom || 6,
            antialias: true,
        });
        map.addControl(new maplibregl.NavigationControl({ visualizePitch: true }), 'bottom-right');
        map.addControl(new maplibregl.ScaleControl({ maxWidth: 80, unit: 'metric' }), 'bottom-left');

        map.on('load', function () {
            mapReady = true;
            setMapLoading(false);
            afterStyleLoad();
            startDashAnimation();
            setMapStatus(t('map_ready'));
            if (!hasFitOnce) { fitAllPoints(); hasFitOnce = true; }
        });
        map.on('error', function () { if (!mapReady) fallbackToRasterStreets(); });
        map.on('style.load', function () {
            if (map.isStyleLoaded()) { setMapLoading(false); afterStyleLoad(); }
        });

        var viewport = document.querySelector('.drv-live-map-viewport');
        if (viewport && typeof ResizeObserver !== 'undefined') {
            new ResizeObserver(function () { if (map) map.resize(); }).observe(viewport);
        }
        window.addEventListener('resize', function () { if (map) map.resize(); });
        setTimeout(function () { if (map) map.resize(); }, 150);
    }

    function switchStyle(styleId) {
        currentStyle = styleId;
        setMapLoading(true);
        document.querySelectorAll('[data-map-style]').forEach(function (btn) {
            btn.classList.toggle('is-active', btn.getAttribute('data-map-style') === styleId);
        });
        map.setStyle(getStyleSpec(styleId));
    }

    function applyPayload(data) {
        payloadData = data;
        updateInfoCard(data);
        updateMissionSheet(data.mission);
        renderDeliveriesList(data.deliveries || []);
        setEmptyOverlay(!data.has_mission && !localPosition);

        var line = document.getElementById('driverMapMissionLine');
        if (line) {
            if (data.mission) {
                var dest = data.mission.destination ? data.mission.destination.name : '';
                line.textContent = (data.mission.reference || '') + (dest ? ' · ' + dest : '');
            } else {
                line.textContent = t('map_no_mission');
            }
        }

        if (!mapReady) return;
        lastRouteWaypointsKey = '';
        updateTrailGeoJSON(data.vehicle);
        refreshRouteLine(true);
        ensureAgencyMarkers(data.agencies || []);
        var agencyCount = data.agencies_count != null ? data.agencies_count : (data.agencies || []).length;
        setMapStatus(t('map_ready') + ' · ' + agencyCount + (cfg.locale === 'fr' ? ' agences' : ' agencies'));
        ensureStopMarkers(data.deliveries || []);
        ensureVehicleMarker(data.vehicle, getDisplayPosition());

        if (followVehicle) {
            var pos = getDisplayPosition();
            if (pos) map.easeTo({ center: [pos.lng, pos.lat], duration: 800, zoom: Math.max(map.getZoom(), 14) });
        }

        if (!selectedDeliveryId && data.deliveries && data.deliveries.length) {
            var next = data.deliveries.find(function (d) { return d.status !== 'delivered'; }) || data.deliveries[0];
            if (next) updateNavLinks(next);
        }
    }

    function updateMissionSheet(mission) {
        var sheet = document.getElementById('driverMissionSheet');
        if (!sheet) return;
        sheet.hidden = !mission;
        if (!mission) return;
        setText('driverMissionRef', mission.reference || '—');
        setText('driverMissionRefCompact', mission.reference || '—');
        setText('driverMissionOrigin', mission.origin ? mission.origin.name : '—');
        setText('driverMissionDest', mission.destination ? mission.destination.name : '—');
        setText('driverMissionDestCompact', mission.destination ? mission.destination.name : '—');
    }

    function syncMap(manual) {
        if (!apiUrl) return Promise.resolve();
        var btn = document.getElementById('driverMapSyncBtn');
        if (btn && manual) {
            btn.disabled = true;
            btn.classList.add('is-spinning');
        }
        return fetch(apiUrl, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (!data || !data.success) throw new Error('sync');
                applyPayload(data);
            })
            .catch(function () { setMapStatus(t('map_loading')); })
            .finally(function () {
                if (btn) {
                    btn.disabled = false;
                    btn.classList.remove('is-spinning');
                }
            });
    }

    function pushLocationToServer() {
        if (!localPosition || !locationApi || !app.vehicleId) return Promise.resolve();
        var speedKmh = localPosition.speed != null ? localPosition.speed * 3.6 : 0;
        return fetch(locationApi, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                vehicle_id: app.vehicleId,
                latitude: localPosition.lat,
                longitude: localPosition.lng,
                speed: speedKmh,
                heading: localPosition.heading,
                accuracy: localPosition.accuracy,
            }),
        }).catch(function () { /* silent */ });
    }

    function onLocalPosition(pos) {
        localPosition = {
            lat: pos.coords.latitude,
            lng: pos.coords.longitude,
            speed: pos.coords.speed,
            heading: pos.coords.heading,
            accuracy: pos.coords.accuracy,
            time: Date.now(),
        };
        setLivePill(true);
        ensureVehicleMarker(payloadData && payloadData.vehicle, getDisplayPosition());
        refreshRouteLine();
        updateTrailGeoJSON(payloadData && payloadData.vehicle);
        setText('infoSpeed', speedLabel(currentSpeed()));
        setText('infoLastPing', formatTime(new Date().toISOString()));

        if (followVehicle && map) {
            map.easeTo({ center: [localPosition.lng, localPosition.lat], duration: 600, zoom: Math.max(map.getZoom(), 14) });
        }
    }

    function initGpsTracking() {
        var gpsText = document.getElementById('gpsText');
        var gpsIndicator = document.getElementById('gpsIndicator');
        if (!navigator.geolocation) {
            if (gpsText) gpsText.textContent = t('map_gps_denied');
            return;
        }
        if (!app.vehicleId) return;

        gpsWatchId = navigator.geolocation.watchPosition(
            onLocalPosition,
            function (err) {
                if (gpsIndicator) gpsIndicator.classList.add('is-offline');
                if (gpsText) gpsText.textContent = err.code === 1 ? t('map_gps_denied') : t('gps_offline');
            },
            { enableHighAccuracy: true, maximumAge: 5000, timeout: 10000 }
        );

        var gpsInterval = cfg.gpsSyncInterval || 8000;
        gpsSyncTimer = setInterval(pushLocationToServer, gpsInterval);
        pushLocationToServer();
    }

    function toggleDeliveriesPanel(open) {
        deliveriesPanelOpen = open != null ? open : !deliveriesPanelOpen;
        var panel = document.getElementById('driverDeliveriesPanel');
        var toggle = document.getElementById('driverDeliveriesToggle');
        if (panel) panel.classList.toggle('is-open', deliveriesPanelOpen);
        if (toggle) toggle.setAttribute('aria-expanded', deliveriesPanelOpen ? 'true' : 'false');
        setTimeout(function () { if (map) map.resize(); }, 320);
    }

    function toggleInfoCard(open) {
        var card = document.getElementById('driverInfoCard');
        var toggle = document.getElementById('driverInfoToggle');
        if (!card) return;
        var isOpen = open != null ? open : card.classList.contains('is-collapsed');
        card.classList.toggle('is-collapsed', !isOpen);
        if (toggle) toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    }

    function applyMapUiState() {
        var shell = document.querySelector('.drv-map-shell');
        var dock = document.getElementById('driverMapCleanDock');
        var uiToggle = document.getElementById('driverMapUiToggle');
        if (shell) shell.classList.toggle('is-ui-clean', mapUiHidden);
        if (dock) dock.hidden = !mapUiHidden;
        if (uiToggle) {
            uiToggle.setAttribute('aria-pressed', mapUiHidden ? 'true' : 'false');
            uiToggle.title = t(mapUiHidden ? 'map_ui_show' : 'map_ui_hide');
            var label = uiToggle.querySelector('.drv-map-ui-toggle-label');
            if (label) label.textContent = t(mapUiHidden ? 'map_ui_show' : 'map_ui_hide');
            var icon = uiToggle.querySelector('i');
            if (icon) icon.className = 'fa-solid ' + (mapUiHidden ? 'fa-eye' : 'fa-eye-slash');
        }
        syncCleanFollowBtn();
        setTimeout(function () { if (map) map.resize(); }, 220);
    }

    function toggleMapUi(hidden) {
        mapUiHidden = hidden != null ? hidden : !mapUiHidden;
        writeDriverPref('map-ui-clean', mapUiHidden);
        applyMapUiState();
    }

    function toggleMissionSheet(collapsed) {
        var sheet = document.getElementById('driverMissionSheet');
        var toggle = document.getElementById('driverMissionToggle');
        if (!sheet || sheet.hidden) return;
        missionSheetCollapsed = collapsed != null ? collapsed : !missionSheetCollapsed;
        sheet.classList.toggle('is-collapsed', missionSheetCollapsed);
        writeDriverPref('map-mission-collapsed', missionSheetCollapsed);
        if (toggle) {
            toggle.setAttribute('aria-expanded', missionSheetCollapsed ? 'false' : 'true');
            toggle.title = t(missionSheetCollapsed ? 'map_mission_expand' : 'map_mission_collapse');
        }
        setTimeout(function () { if (map) map.resize(); }, 220);
    }

    function syncCleanFollowBtn() {
        var btn = document.getElementById('driverCleanFollowBtn');
        if (!btn) return;
        btn.classList.toggle('is-active', followVehicle);
        btn.setAttribute('aria-pressed', followVehicle ? 'true' : 'false');
    }

    function bindControls() {
        document.querySelectorAll('[data-map-style]').forEach(function (btn) {
            btn.classList.toggle('is-active', btn.getAttribute('data-map-style') === currentStyle);
            btn.addEventListener('click', function () { switchStyle(btn.getAttribute('data-map-style')); });
        });
        var trailsToggle = document.getElementById('driverTrailsToggle');
        if (trailsToggle) {
            trailsToggle.checked = showTrails;
            trailsToggle.addEventListener('change', function () {
                showTrails = trailsToggle.checked;
                setTrailVisibility(showTrails);
                updateTrailGeoJSON(showTrails ? (payloadData && payloadData.vehicle) : null);
            });
        }
        var routeToggle = document.getElementById('driverRouteToggle');
        if (routeToggle) {
            routeToggle.checked = showRoute;
            showRoute = routeToggle.checked;
            routeToggle.addEventListener('change', function () {
                showRoute = routeToggle.checked;
                setRouteVisibility(showRoute);
                if (showRoute) {
                    lastRouteWaypointsKey = '';
                    refreshRouteLine(true);
                } else {
                    updateRouteGeoJSON([]);
                }
            });
        }
        var agenciesToggle = document.getElementById('driverAgenciesToggle');
        if (agenciesToggle) {
            agenciesToggle.checked = showAgencies;
            showAgencies = agenciesToggle.checked;
            agenciesToggle.addEventListener('change', function () {
                showAgencies = agenciesToggle.checked;
                ensureAgencyMarkers(payloadData && payloadData.agencies);
                if (!showAgencies) {
                    clearAgencyMarkers();
                }
            });
        }
        var followToggle = document.getElementById('driverFollowToggle');
        if (followToggle) {
            followToggle.checked = followVehicle;
            followVehicle = followToggle.checked;
            followToggle.addEventListener('change', function () {
                followVehicle = followToggle.checked;
                syncCleanFollowBtn();
                if (followVehicle) {
                    var pos = getDisplayPosition();
                    if (pos && map) map.easeTo({ center: [pos.lng, pos.lat], zoom: 14, duration: 1000 });
                }
            });
        }
        var fitBtn = document.getElementById('driverFitBtn');
        if (fitBtn) fitBtn.addEventListener('click', fitAllPoints);
        var syncBtn = document.getElementById('driverMapSyncBtn');
        if (syncBtn) syncBtn.addEventListener('click', function () { syncMap(true); });
        var delToggle = document.getElementById('driverDeliveriesToggle');
        if (delToggle) delToggle.addEventListener('click', function () { toggleDeliveriesPanel(); });
        var delClose = document.getElementById('driverDeliveriesClose');
        if (delClose) delClose.addEventListener('click', function () { toggleDeliveriesPanel(false); });
        var infoToggle = document.getElementById('driverInfoToggle');
        if (infoToggle) infoToggle.addEventListener('click', function () { toggleInfoCard(true); });
        var infoCard = document.getElementById('driverInfoCard');
        if (infoCard) {
            infoCard.addEventListener('click', function (e) {
                if (!infoCard.classList.contains('is-collapsed') && e.target.closest('.drv-map-info-body')) return;
            });
            document.addEventListener('click', function (e) {
                if (!infoCard.classList.contains('is-collapsed') && !infoCard.contains(e.target)) {
                    toggleInfoCard(false);
                }
            });
        }
        var uiToggle = document.getElementById('driverMapUiToggle');
        if (uiToggle) uiToggle.addEventListener('click', function () { toggleMapUi(); });
        var uiShowBtn = document.getElementById('driverMapUiShowBtn');
        if (uiShowBtn) uiShowBtn.addEventListener('click', function () { toggleMapUi(false); });
        var cleanFitBtn = document.getElementById('driverCleanFitBtn');
        if (cleanFitBtn) cleanFitBtn.addEventListener('click', fitAllPoints);
        var cleanFollowBtn = document.getElementById('driverCleanFollowBtn');
        if (cleanFollowBtn) {
            cleanFollowBtn.addEventListener('click', function () {
                followVehicle = !followVehicle;
                var followToggleEl = document.getElementById('driverFollowToggle');
                if (followToggleEl) followToggleEl.checked = followVehicle;
                syncCleanFollowBtn();
                if (followVehicle) {
                    var pos = getDisplayPosition();
                    if (pos && map) map.easeTo({ center: [pos.lng, pos.lat], zoom: 14, duration: 1000 });
                }
            });
        }
        var cleanDeliveriesBtn = document.getElementById('driverCleanDeliveriesBtn');
        if (cleanDeliveriesBtn) {
            cleanDeliveriesBtn.addEventListener('click', function () {
                toggleMapUi(false);
                toggleDeliveriesPanel(true);
            });
        }
        var missionToggle = document.getElementById('driverMissionToggle');
        if (missionToggle) missionToggle.addEventListener('click', function () { toggleMissionSheet(); });
    }

    function boot() {
        if (!window.maplibregl) { setMapStatus('MapLibre unavailable'); return; }
        toggleMissionSheet(missionSheetCollapsed);
        applyMapUiState();
        bindControls();
        initMap();
        initGpsTracking();
        syncMap(false).then(function () {
            if (!hasFitOnce) { fitAllPoints(); hasFitOnce = true; }
        });
        var mapInterval = cfg.mapSyncInterval || 15000;
        mapSyncTimer = setInterval(function () { syncMap(false); }, mapInterval);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
