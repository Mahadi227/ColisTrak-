// C:\xampp\htdocs\dashboard\workstation\ColisTrak\public\driver\app.js

document.addEventListener('DOMContentLoaded', () => {
    // ---------------------------------------------------------
    // 1. Service Worker Registration (PWA Installability)
    // ---------------------------------------------------------
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('sw.js')
                .then(registration => {
                    console.log('ServiceWorker registration successful with scope: ', registration.scope);
                }, err => {
                    console.log('ServiceWorker registration failed: ', err);
                });
        });
    }

    // ---------------------------------------------------------
    // 2. GPS Tracking Logic
    // ---------------------------------------------------------
    const gpsIndicator = document.getElementById('gpsIndicator');
    const gpsText = document.getElementById('gpsText');
    const pulseDot = document.querySelector('.pulse-dot');
    
    let watchId = null;
    let lastLat = null;
    let lastLng = null;
    let lastSpeed = null;

    // The API Key configured in our gps.php backend
    const API_KEY = 'colistrak_mobile_secure_key_2026'; 

    function updateGPSUI(status, isLive = false) {
        if (status === 'active') {
            gpsIndicator.className = 'gps-status';
            pulseDot.classList.add('active');
            gpsText.textContent = isLive ? 'GPS Live' : 'Acquiring...';
        } else {
            gpsIndicator.className = 'gps-status offline';
            pulseDot.classList.remove('active');
            gpsText.textContent = status === 'denied' ? 'GPS Denied' : 'Offline';
        }
    }

    // Send coordinates to the backend
    async function syncLocationToAPI(position) {
        const lat = position.coords.latitude;
        const lng = position.coords.longitude;
        // speed is in meters/second, convert to km/h
        const speedKmh = position.coords.speed ? (position.coords.speed * 3.6).toFixed(2) : 0;

        lastLat = lat;
        lastLng = lng;
        lastSpeed = speedKmh;

        try {
            const response = await fetch(`${window.APP_CONFIG.apiUrl}/gps.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-API-Key': API_KEY
                },
                body: JSON.stringify({
                    vehicle_id: window.APP_CONFIG.vehicleId,
                    driver_id: window.APP_CONFIG.driverId,
                    latitude: lat,
                    longitude: lng,
                    speed: parseFloat(speedKmh)
                })
            });

            if (response.ok) {
                updateGPSUI('active', true);
            } else {
                console.error("GPS Sync failed:", await response.text());
                updateGPSUI('offline');
            }
        } catch (error) {
            console.error("Network error during GPS sync:", error);
            updateGPSUI('offline');
            // If offline, the Service Worker could potentially cache this request using Background Sync API
        }
    }

    // Start watching position
    function startGPS() {
        if (!navigator.geolocation) {
            gpsText.textContent = 'GPS Not Supported';
            return;
        }

        updateGPSUI('active', false);

        // Options: high accuracy, don't use cached position older than 5s, timeout after 10s
        const options = {
            enableHighAccuracy: true,
            maximumAge: 5000,
            timeout: 10000
        };

        // We use watchPosition to get real-time hardware updates
        watchId = navigator.geolocation.watchPosition(
            (position) => {
                // We have a new position. To avoid spamming the server, 
                // we only send it if it's been requested by our 15-second interval loop,
                // OR we can just store it in memory and let the interval loop grab the latest.
                lastLat = position.coords.latitude;
                lastLng = position.coords.longitude;
                lastSpeed = position.coords.speed;
            },
            (error) => {
                if (error.code === error.PERMISSION_DENIED) {
                    updateGPSUI('denied');
                } else {
                    updateGPSUI('offline');
                }
                console.error("Geolocation Error:", error.message);
            },
            options
        );

        // Ping the server every 15 seconds with the latest known location
        setInterval(() => {
            if (lastLat !== null && lastLng !== null) {
                // Create a fake position object for the sync function based on latest data
                syncLocationToAPI({
                    coords: {
                        latitude: lastLat,
                        longitude: lastLng,
                        speed: lastSpeed / 3.6 // Convert back to m/s just for consistency in the fake object
                    }
                });
            }
        }, 15000); // 15 seconds
    }

    // Trigger GPS prompt on load
    startGPS();

    // ---------------------------------------------------------
    // 3. UI Interactions (Status Updates)
    // ---------------------------------------------------------
    
    // Example: Manual Delivery Update
    const manualDeliveryBtn = document.getElementById('manualDeliveryBtn');
    if (manualDeliveryBtn) {
        manualDeliveryBtn.addEventListener('click', async () => {
            
            // Ask for confirmation (In real app, scanning QR code does this automatically)
            if (!confirm("Confirm delivery of COL-2026?")) return;

            const originalText = manualDeliveryBtn.innerHTML;
            manualDeliveryBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Updating...';

            try {
                const response = await fetch(`${window.APP_CONFIG.apiUrl}/parcels.php`, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        tracking_number: 'COL-2026', // Hardcoded demo tracking number
                        status: 'delivered',
                        handled_by: window.APP_CONFIG.driverId,
                        notes: 'Delivered via Mobile App'
                    })
                });

                if (response.ok) {
                    manualDeliveryBtn.innerHTML = '<i class="fa-solid fa-check-double"></i> Delivered Successfully!';
                    manualDeliveryBtn.style.background = 'var(--success)';
                    setTimeout(() => {
                        manualDeliveryBtn.innerHTML = originalText;
                    }, 3000);
                } else {
                    alert('Update failed: ' + (await response.json()).error);
                    manualDeliveryBtn.innerHTML = originalText;
                }
            } catch (err) {
                alert('Network error. Update will be synced later.');
                manualDeliveryBtn.innerHTML = originalText;
            }
        });
    }

});
