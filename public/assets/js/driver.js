// ColisTrak Driver Portal — shared mobile runtime

document.addEventListener('DOMContentLoaded', () => {
    registerServiceWorker();
    initGpsTracking();
    initScanInput();
    initDeliveryActions();
    initMissionActions();
});

function driverApiUrl(action) {
    const base = window.APP_CONFIG?.driverPortalApi || `${window.APP_CONFIG?.apiUrl}/driver_portal.php`;
    return `${base}?action=${action}`;
}

function registerServiceWorker() {
    if (!('serviceWorker' in navigator)) return;
    const swPath = document.querySelector('link[rel="manifest"]')?.href?.replace('manifest.json', 'sw.js');
    if (!swPath) return;
    navigator.serviceWorker.register(swPath).catch(() => {});
}

function initGpsTracking() {
    if (document.body.classList.contains('drv-body-map')) return;
    const indicator = document.getElementById('gpsIndicator');
    const textEl = document.getElementById('gpsText');
    if (!indicator || !textEl || !window.APP_CONFIG?.vehicleId) return;

    let gpsBackground = true;
    let gpsHighAccuracy = true;
    try {
        const bg = localStorage.getItem('colistrak-driver-gps-background');
        const hi = localStorage.getItem('colistrak-driver-gps-high-accuracy');
        if (bg !== null) gpsBackground = bg !== 'false';
        if (hi !== null) gpsHighAccuracy = hi !== 'false';
    } catch { /* ignore */ }

    const labels = {
        connecting: indicator.dataset.labelConnecting || 'Connecting…',
        live: indicator.dataset.labelLive || 'GPS live',
        denied: indicator.dataset.labelDenied || 'GPS denied',
        offline: indicator.dataset.labelOffline || 'Offline',
    };

    let lastLat = null;
    let lastLng = null;
    let lastSpeed = null;
    let lastHeading = null;
    let lastAccuracy = null;

    function setGpsState(state, isLive = false) {
        indicator.classList.remove('is-offline', 'is-live');
        if (state === 'active') {
            if (isLive) indicator.classList.add('is-live');
            textEl.textContent = isLive ? labels.live : labels.connecting;
        } else if (state === 'denied') {
            indicator.classList.add('is-offline');
            textEl.textContent = labels.denied;
        } else {
            indicator.classList.add('is-offline');
            textEl.textContent = labels.offline;
        }
    }

    async function syncLocation() {
        if (lastLat === null || lastLng === null) return;
        const speedKmh = lastSpeed !== null ? (lastSpeed * 3.6).toFixed(2) : 0;
        const heading = lastHeading != null ? lastHeading : null;
        const accuracy = lastAccuracy != null ? lastAccuracy : null;
        try {
            const res = await fetch(driverApiUrl('location_update'), {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    vehicle_id: window.APP_CONFIG.vehicleId,
                    latitude: lastLat,
                    longitude: lastLng,
                    speed: parseFloat(speedKmh),
                    heading,
                    accuracy,
                }),
            });
            setGpsState(res.ok ? 'active' : 'offline', res.ok);
        } catch {
            setGpsState('offline');
        }
    }

    if (!gpsBackground) {
        setGpsState('offline');
        return;
    }

    if (!navigator.geolocation) {
        setGpsState('offline');
        return;
    }

    setGpsState('active');
    navigator.geolocation.watchPosition(
        (pos) => {
            lastLat = pos.coords.latitude;
            lastLng = pos.coords.longitude;
            lastSpeed = pos.coords.speed;
            lastHeading = pos.coords.heading;
            lastAccuracy = pos.coords.accuracy;
        },
        (err) => setGpsState(err.code === err.PERMISSION_DENIED ? 'denied' : 'offline'),
        { enableHighAccuracy: gpsHighAccuracy, maximumAge: 5000, timeout: 10000 }
    );

    setInterval(syncLocation, 10000);
}

function initScanInput() {
    const input = document.getElementById('scanTrackingInput');
    const btn = document.getElementById('scanSubmitBtn');
    if (!input || !btn) return;
    if (document.getElementById('qrReader') && document.getElementById('hardwareScanInput')) return;

    const submit = () => {
        const tracking = input.value.trim();
        if (!tracking || !window.DriverScan) return;
        window.DriverScan.handle(tracking);
    };

    btn.addEventListener('click', submit);
    input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') submit();
    });
}

function initDeliveryActions() {
    document.querySelectorAll('[data-delivery-confirm]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const tracking = btn.dataset.tracking;
            if (!tracking) return;
            const proofUrl = btn.dataset.proofUrl;
            if (proofUrl) {
                window.location.href = proofUrl;
                return;
            }
            const base = window.location.pathname.replace(/\/[^/]+$/, '');
            window.location.href = `${base}/proof.php?tracking=${encodeURIComponent(tracking)}`;
        });
    });
}

function initMissionActions() {
    document.querySelectorAll('[data-mission-start]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const missionId = btn.dataset.missionStart;
            if (!missionId) return;
            btn.disabled = true;
            try {
                const res = await fetch(driverApiUrl('mission_start'), {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ mission_id: parseInt(missionId, 10) }),
                });
                const json = await res.json();
                if (json.success) window.location.reload();
                else alert(json.error || 'Error');
            } catch {
                alert('Network error');
            }
            btn.disabled = false;
        });
    });
}
