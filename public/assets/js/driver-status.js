// ColisTrak — parcel status update via driver API

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('statusForm');
    if (!form) return;

    const trackingInput = document.getElementById('tracking');
    const proofLink = document.getElementById('goProofLink');
    const feedback = document.getElementById('statusFeedback');
    const submitBtn = document.getElementById('statusSubmitBtn');
    const apiBase = window.APP_CONFIG?.driverPortalApi || `${window.APP_CONFIG?.apiUrl}/driver_portal.php`;

    if (trackingInput && proofLink) {
        const proofBase = proofLink.dataset.proofBase || proofLink.href.split('?')[0];
        trackingInput.addEventListener('input', () => {
            const t = trackingInput.value.trim();
            if (t) {
                proofLink.hidden = false;
                proofLink.href = `${proofBase}?tracking=${encodeURIComponent(t)}`;
            } else {
                proofLink.hidden = true;
            }
        });
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const tracking = trackingInput?.value?.trim();
        const status = form.querySelector('[name="status"]')?.value;
        if (!tracking || !status) return;

        const original = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';

        try {
            const res = await fetch(`${apiBase}?action=parcel_status`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ tracking_number: tracking, status }),
            });
            const json = await res.json();
            if (!res.ok || !json.success) {
                show(json.error || 'Error', true);
                submitBtn.disabled = false;
                submitBtn.innerHTML = original;
                return;
            }
            show(window.APP_CONFIG?.labels?.saved || 'Saved', false);
            submitBtn.innerHTML = '<i class="fa-solid fa-check"></i>';
            if (status === 'out_for_delivery') {
                setTimeout(() => {
                    window.location.href = proofLink?.href || '../deliveries/active.php';
                }, 800);
            }
        } catch {
            show('Network error', true);
            submitBtn.disabled = false;
            submitBtn.innerHTML = original;
        }
    });

    function show(msg, isError) {
        if (!feedback) return;
        feedback.textContent = msg;
        feedback.className = 'drv-proof-feedback' + (isError ? ' is-error' : ' is-success');
    }
});
