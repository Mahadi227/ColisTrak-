/**
 * ColisTrak Driver — hardware barcode/QR scanner (keyboard wedge).
 */
document.addEventListener('DOMContentLoaded', () => {
    if (!window.APP_CONFIG?.hardwareScanEnabled) return;

    const MAX_GAP_MS = 60;
    const MIN_LENGTH = 3;
    let buffer = '';
    let lastKeyTime = 0;
    let processing = false;

    const labels = window.APP_CONFIG?.labels || {};
    const headerPill = document.getElementById('headerScannerPill');
    const headerScannerText = document.getElementById('headerScannerText');
    const deliveriesInput = document.getElementById('deliveriesScanInput');
    const hardwareInput = document.getElementById('hardwareScanInput');

    function isScanInput(el) {
        return el?.matches?.('[data-scan-input], #hardwareScanInput, #scanTrackingInput, #deliveriesScanInput');
    }

    function isTypingField(el) {
        if (!el || el === document.body) return false;
        if (isScanInput(el)) return false;
        const tag = el.tagName?.toLowerCase();
        if (tag === 'textarea') return true;
        if (tag === 'select') return true;
        if (tag === 'input') {
            const type = (el.type || 'text').toLowerCase();
            return !['button', 'submit', 'checkbox', 'radio', 'file', 'hidden', 'range'].includes(type);
        }
        return el.isContentEditable;
    }

    function setScannerHeaderState(receiving = false) {
        if (!headerPill) return;
        if (deliveriesInput || window.APP_CONFIG?.scanContext === 'deliveries') {
            headerPill.hidden = false;
            headerPill.classList.toggle('is-receiving', receiving);
            if (headerScannerText) {
                headerScannerText.textContent = receiving
                    ? (labels.scanReceiving || 'Scan…')
                    : (labels.hardwareReady || 'Scanner ready');
            }
        }
    }

    function processCode(raw, options = {}) {
        if (processing) return;
        const code = window.DriverScan?.normalizeCode(raw);
        if (!code || code.length < MIN_LENGTH) return;

        processing = true;
        setScannerHeaderState(true);

        const active = document.activeElement;
        if (isScanInput(active) && options.fromGlobal !== true) {
            active.value = code;
        }

        window.DriverScan.handle(code, options).finally(() => {
            processing = false;
            setScannerHeaderState(false);
            buffer = '';
            refocusScanInput();
        });
    }

    function refocusScanInput() {
        const target = deliveriesInput || hardwareInput;
        if (!target) return;
        if (deliveriesInput || document.querySelector('[data-scan-mode="hardware"].is-active')) {
            setTimeout(() => target.focus(), 50);
        }
    }

    function bindScanField(input) {
        if (!input || input.dataset.scanBound === '1') return;
        input.dataset.scanBound = '1';

        input.addEventListener('keydown', async (e) => {
            if (e.key !== 'Enter') return;
            e.preventDefault();
            const code = window.DriverScan.normalizeCode(input.value);
            if (!code) return;

            if (input.dataset.scanAction === 'lookup-fill') {
                try {
                    const api = window.APP_CONFIG.driverPortalApi || `${window.APP_CONFIG.apiUrl}/driver_portal.php`;
                    const res = await fetch(
                        `${api}?action=parcel_lookup&tracking=${encodeURIComponent(code)}`,
                        { credentials: 'same-origin' }
                    );
                    const json = await res.json();
                    if (json.success) {
                        input.value = code;
                        const recipient = document.getElementById('recipientName');
                        if (recipient) recipient.value = json.data.receiver_name || '';
                        window.DriverScan.feedback(true);
                    } else {
                        window.DriverScan.feedback(false);
                    }
                } catch {
                    window.DriverScan.feedback(false);
                }
                return;
            }

            if (window.APP_CONFIG?.scanFillOnly) {
                window.DriverScan.handle(code, { fillOnly: true, fillTarget: input, redirect: false });
                return;
            }

            processCode(code);
        });
    }

    [deliveriesInput, hardwareInput].forEach(bindScanField);
    document.querySelectorAll('[data-scan-input]').forEach((input) => {
        if (input.id !== 'hardwareScanInput' && input.id !== 'deliveriesScanInput') {
            bindScanField(input);
        }
    });

    if (hardwareInput) {
        hardwareInput.addEventListener('blur', () => {
            if (document.querySelector('[data-scan-mode="hardware"].is-active')) {
                setTimeout(() => hardwareInput.focus(), 120);
            }
        });
    }

    if (deliveriesInput) {
        setScannerHeaderState(false);
        setTimeout(() => deliveriesInput.focus(), 300);

        deliveriesInput.addEventListener('blur', () => {
            if (document.querySelector('[data-deliveries-toolbar]')) {
                setTimeout(() => deliveriesInput.focus(), 150);
            }
        });

        const scanLabel = document.querySelector('.drv-deliveries-scan-label');
        if (scanLabel) {
            scanLabel.addEventListener('click', () => deliveriesInput.focus());
        }
    }

    document.addEventListener('keydown', (e) => {
        if (processing) return;
        if (e.ctrlKey || e.altKey || e.metaKey) return;

        const target = e.target;

        if (e.key === 'Enter' || e.key === 'Tab') {
            if (buffer.length >= MIN_LENGTH && !isTypingField(target)) {
                e.preventDefault();
                processCode(buffer, { fromGlobal: true });
            }
            buffer = '';
            return;
        }

        if (e.key.length !== 1 || isTypingField(target)) return;

        const now = Date.now();
        if (now - lastKeyTime > MAX_GAP_MS) buffer = '';
        buffer += e.key;
        lastKeyTime = now;

        if (buffer.length === 1) setScannerHeaderState(true);
    });

    document.addEventListener('keyup', () => {
        setTimeout(() => {
            if (buffer.length === 0) setScannerHeaderState(false);
        }, 200);
    });

    const modeBtns = document.querySelectorAll('[data-scan-mode]');
    const cameraPanel = document.getElementById('scanCameraPanel');
    const hardwarePanel = document.getElementById('scanHardwarePanel');

    function setMode(mode) {
        modeBtns.forEach((btn) => {
            btn.classList.toggle('is-active', btn.dataset.scanMode === mode);
        });
        if (cameraPanel) cameraPanel.hidden = mode !== 'camera';
        if (hardwarePanel) hardwarePanel.hidden = mode !== 'hardware';

        try {
            localStorage.setItem('colistrak-scan-mode', mode);
        } catch {
            /* ignore */
        }

        if (mode === 'hardware' && hardwareInput) {
            hardwareInput.focus();
            window.DriverScan?.setStatus(labels.hardwareReady || 'Scanner ready');
        }
    }

    modeBtns.forEach((btn) => {
        btn.addEventListener('click', () => setMode(btn.dataset.scanMode));
    });

    if (modeBtns.length) {
        let initial = 'camera';
        try {
            initial = localStorage.getItem('colistrak-scan-mode') || 'camera';
        } catch {
            /* ignore */
        }
        if (!document.getElementById('qrReader') && hardwarePanel) initial = 'hardware';
        setMode(initial);
    }
});
