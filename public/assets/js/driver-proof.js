// ColisTrak — delivery proof (signature + photo + geo)

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('proofForm');
    if (!form) return;

    const canvas = document.getElementById('signatureCanvas');
    const clearBtn = document.getElementById('clearSignatureBtn');
    const photoInput = document.getElementById('proofPhoto');
    const photoPreview = document.getElementById('photoPreview');
    const submitBtn = document.getElementById('proofSubmitBtn');
    const feedback = document.getElementById('proofFeedback');

    const settings = window.APP_CONFIG?.deliverySettings || { require_photo: true, require_signature: true };
    const apiBase = window.APP_CONFIG?.driverPortalApi || `${window.APP_CONFIG?.apiUrl}/driver_portal.php`;

    let drawing = false;
    let hasSignature = false;
    let geo = { latitude: null, longitude: null };

    if (canvas) {
        const ctx = canvas.getContext('2d');
        const dpr = window.devicePixelRatio || 1;
        const rect = canvas.getBoundingClientRect();
        canvas.width = rect.width * dpr;
        canvas.height = rect.height * dpr;
        ctx.scale(dpr, dpr);
        ctx.strokeStyle = '#1e293b';
        ctx.lineWidth = 2.5;
        ctx.lineCap = 'round';

        const pos = (e) => {
            const r = canvas.getBoundingClientRect();
            const t = e.touches ? e.touches[0] : e;
            return { x: t.clientX - r.left, y: t.clientY - r.top };
        };

        const start = (e) => {
            drawing = true;
            hasSignature = true;
            const p = pos(e);
            ctx.beginPath();
            ctx.moveTo(p.x, p.y);
            e.preventDefault();
        };

        const move = (e) => {
            if (!drawing) return;
            const p = pos(e);
            ctx.lineTo(p.x, p.y);
            ctx.stroke();
            e.preventDefault();
        };

        const end = () => { drawing = false; };

        canvas.addEventListener('mousedown', start);
        canvas.addEventListener('mousemove', move);
        canvas.addEventListener('mouseup', end);
        canvas.addEventListener('mouseleave', end);
        canvas.addEventListener('touchstart', start, { passive: false });
        canvas.addEventListener('touchmove', move, { passive: false });
        canvas.addEventListener('touchend', end);

        if (clearBtn) {
            clearBtn.addEventListener('click', () => {
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                hasSignature = false;
            });
        }
    }

    if (photoInput && photoPreview) {
        photoInput.addEventListener('change', () => {
            const file = photoInput.files?.[0];
            if (!file) {
                photoPreview.innerHTML = '';
                return;
            }
            const url = URL.createObjectURL(file);
            photoPreview.innerHTML = `<img src="${url}" alt="Preview" style="max-width:100%;border-radius:12px">`;
        });
    }

    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            (p) => {
                geo.latitude = p.coords.latitude;
                geo.longitude = p.coords.longitude;
            },
            () => {},
            { enableHighAccuracy: true, timeout: 8000 }
        );
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!submitBtn) return;

        const tracking = form.querySelector('[name="tracking_number"]')?.value?.trim();
        const recipient = form.querySelector('[name="recipient_name"]')?.value?.trim();

        if (!tracking || !recipient) {
            showFeedback(window.APP_CONFIG?.labels?.fillRequired || 'Fill required fields', true);
            return;
        }

        if (settings.require_signature && canvas && !hasSignature) {
            showFeedback(window.APP_CONFIG?.labels?.signatureRequired || 'Signature required', true);
            return;
        }

        if (settings.require_photo && (!photoInput?.files?.length)) {
            showFeedback(window.APP_CONFIG?.labels?.photoRequired || 'Photo required', true);
            return;
        }

        const fd = new FormData(form);
        if (settings.require_signature && canvas && hasSignature) {
            fd.append('signature_data', canvas.toDataURL('image/png'));
        }
        if (geo.latitude !== null) fd.append('latitude', String(geo.latitude));
        if (geo.longitude !== null) fd.append('longitude', String(geo.longitude));

        const original = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';

        try {
            const res = await fetch(`${apiBase}?action=parcel_deliver`, {
                method: 'POST',
                body: fd,
                credentials: 'same-origin',
            });
            const json = await res.json();
            if (!res.ok || !json.success) {
                showFeedback(json.error || 'Error', true);
                submitBtn.disabled = false;
                submitBtn.innerHTML = original;
                return;
            }

            showFeedback(window.APP_CONFIG?.labels?.delivered || 'Delivered!', false);
            submitBtn.innerHTML = '<i class="fa-solid fa-check-double"></i>';
            setTimeout(() => {
                const detailsBase = form.dataset.detailsUrl || '../deliveries/active.php';
                window.location.href = detailsBase;
            }, 1500);
        } catch {
            showFeedback('Network error', true);
            submitBtn.disabled = false;
            submitBtn.innerHTML = original;
        }
    });

    function showFeedback(msg, isError) {
        if (!feedback) return;
        feedback.textContent = msg;
        feedback.className = 'drv-proof-feedback' + (isError ? ' is-error' : ' is-success');
    }
});
