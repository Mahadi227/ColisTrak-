// ColisTrak — QR camera scanner (html5-qrcode)

document.addEventListener('DOMContentLoaded', () => {
    const readerEl = document.getElementById('qrReader');
    if (!readerEl || typeof Html5Qrcode === 'undefined') return;

    const statusEl = document.getElementById('scanStatus');
    const manualInput = document.getElementById('scanTrackingInput');
    const manualBtn = document.getElementById('scanSubmitBtn');
    const toggleBtn = document.getElementById('toggleCameraBtn');

    let scanner = null;
    let scanning = false;

    function setStatus(msg, isError = false) {
        window.DriverScan?.setStatus(msg, isError);
    }

    async function onScanSuccess(decodedText) {
        const tracking = window.DriverScan.normalizeCode(decodedText);
        if (!tracking) return;

        if (scanner && scanning) {
            try {
                await scanner.stop();
            } catch {
                /* ignore */
            }
            scanning = false;
        }

        if (manualInput) manualInput.value = tracking;
        await window.DriverScan.handle(tracking, {
            onStatus: (msg, err) => setStatus(msg, err),
            onComplete: () => {
                if (window.APP_CONFIG?.scanMode === 'pickup') {
                    if (manualInput) manualInput.value = '';
                    setTimeout(() => startScanner(), 1500);
                }
            },
        });
    }

    async function startScanner() {
        if (scanning) return;
        if (document.querySelector('[data-scan-mode="hardware"].is-active')) return;

        scanner = new Html5Qrcode('qrReader');
        const config = { fps: 10, qrbox: { width: 240, height: 240 }, aspectRatio: 1.0 };

        try {
            await scanner.start(
                { facingMode: 'environment' },
                config,
                onScanSuccess,
                () => {}
            );
            scanning = true;
            setStatus(window.APP_CONFIG?.labels?.scanActive || 'Camera active');
            if (toggleBtn) toggleBtn.innerHTML = '<i class="fa-solid fa-stop"></i>';
        } catch (err) {
            setStatus(window.APP_CONFIG?.labels?.cameraDenied || 'Camera unavailable', true);
            console.warn(err);
        }
    }

    async function stopScanner() {
        if (!scanner || !scanning) return;
        try {
            await scanner.stop();
        } catch {
            /* ignore */
        }
        scanning = false;
        if (toggleBtn) toggleBtn.innerHTML = '<i class="fa-solid fa-camera"></i>';
        setStatus(window.APP_CONFIG?.labels?.cameraStopped || 'Camera stopped');
    }

    if (toggleBtn) {
        toggleBtn.addEventListener('click', () => {
            if (scanning) stopScanner();
            else startScanner();
        });
    }

    if (manualBtn && manualInput) {
        const submit = () => {
            const tracking = manualInput.value.trim();
            if (tracking) {
                window.DriverScan.handle(tracking, {
                    onStatus: (msg, err) => setStatus(msg, err),
                });
            }
        };
        manualBtn.addEventListener('click', submit);
        manualInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') submit();
        });
    }

    document.querySelectorAll('[data-scan-mode]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (btn.dataset.scanMode === 'hardware') stopScanner();
            else if (btn.dataset.scanMode === 'camera') startScanner();
        });
    });

    if (!document.querySelector('[data-scan-mode="hardware"].is-active')) {
        startScanner();
    }
});
