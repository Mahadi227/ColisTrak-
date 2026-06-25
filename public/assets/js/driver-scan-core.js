/**
 * ColisTrak Driver — shared scan handler (camera + hardware wedge).
 */
window.DriverScan = (function () {
    const apiBase = () =>
        window.APP_CONFIG?.driverPortalApi || `${window.APP_CONFIG?.apiUrl}/driver_portal.php`;

    function normalizeCode(raw) {
        let code = String(raw || '').trim();
        code = code.replace(/[\x00-\x1F\x7F]/g, '');
        const urlMatch = code.match(/tracking=([^&\s]+)/i);
        if (urlMatch) {
            code = decodeURIComponent(urlMatch[1]);
        }
        return code.trim();
    }

    function playBeep(success = true) {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.frequency.value = success ? 1200 : 400;
            gain.gain.value = 0.08;
            osc.start();
            setTimeout(() => {
                osc.stop();
                ctx.close();
            }, success ? 80 : 150);
        } catch {
            /* silent */
        }
    }

    function vibrate(pattern) {
        if (navigator.vibrate) navigator.vibrate(pattern);
    }

    function feedback(success) {
        playBeep(success);
        vibrate(success ? 40 : [80, 40, 80]);
    }

    function setStatus(msg, isError = false) {
        document.querySelectorAll('#scanStatus, #scanStatusHardware').forEach((el) => {
            el.textContent = msg;
            el.classList.toggle('is-error', isError);
            el.classList.toggle('is-success', !isError && msg !== '');
        });
    }

    function paths() {
        const urls = window.APP_CONFIG?.driverUrls;
        if (urls) {
            return {
                updateStatus: urls.updateStatus,
                proof: urls.proof,
                details: urls.details,
            };
        }
        const base = window.location.pathname.replace(/\/[^/]+$/, '');
        return {
            base,
            updateStatus: `${base}/update_status.php`,
            proof: `${base}/../deliveries/proof.php`,
            details: `${base}/../deliveries/details.php`,
        };
    }

    async function loadParcel(tracking) {
        const res = await fetch(`${apiBase()}?action=parcel_load`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                tracking_number: tracking,
                mission_id: window.APP_CONFIG.missionId,
            }),
        });
        return res.json();
    }

    async function lookupParcel(tracking) {
        const res = await fetch(
            `${apiBase()}?action=parcel_lookup&tracking=${encodeURIComponent(tracking)}`,
            { credentials: 'same-origin' }
        );
        return res.json();
    }

    async function handle(tracking, options = {}) {
        const code = normalizeCode(tracking);
        if (!code) return { success: false, error: 'empty' };

        const labels = window.APP_CONFIG?.labels || {};
        const onStatus = options.onStatus || setStatus;
        onStatus(labels.lookup || 'Looking up…');

        if (window.APP_CONFIG?.scanMode === 'pickup' && window.APP_CONFIG?.missionId) {
            try {
                const json = await loadParcel(code);
                if (!json.success) {
                    feedback(false);
                    onStatus(json.error || 'Error', true);
                    return json;
                }
                feedback(true);
                onStatus(labels.loaded || 'Loaded!');
                options.onComplete?.();
                return json;
            } catch {
                feedback(false);
                onStatus('Network error', true);
                return { success: false, error: 'network' };
            }
        }

        try {
            const json = await lookupParcel(code);
            if (!json.success) {
                feedback(false);
                onStatus(json.error || 'Not found', true);
                return json;
            }

            feedback(true);
            const parcel = json.data;
            const p = paths();

            if (options.fillOnly) {
                const field = options.fillTarget;
                if (field) field.value = code;
                onStatus(code);
                return json;
            }

            if (options.redirect === false) {
                onStatus(code);
                return json;
            }

            if (parcel.status === 'delivered') {
                window.location.href = `${p.details}?id=${parcel.id}`;
                return json;
            }

            if (['out_for_delivery', 'in_transit'].includes(parcel.status)) {
                if (options.autoProof) {
                    window.location.href = `${p.proof}?tracking=${encodeURIComponent(code)}`;
                    return json;
                }
                const goProof = confirm(labels.scanDeliverPrompt || 'Open delivery proof?');
                window.location.href = goProof
                    ? `${p.proof}?tracking=${encodeURIComponent(code)}`
                    : `${p.updateStatus}?tracking=${encodeURIComponent(code)}`;
                return json;
            }

            window.location.href = `${p.updateStatus}?tracking=${encodeURIComponent(code)}`;
            return json;
        } catch {
            feedback(false);
            onStatus('Network error', true);
            return { success: false, error: 'network' };
        }
    }

    return {
        normalizeCode,
        handle,
        feedback,
        setStatus,
    };
})();
