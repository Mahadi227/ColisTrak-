/**
 * ColisTrak Driver — Call center sheet
 */
(function () {
    'use strict';

    var cfg = window.__DRIVER_CALL_CENTER__ || {};
    var sheet = document.getElementById('driverCallSheet');
    if (!sheet) return;

    var els = {
        backdrop: document.getElementById('driverCallBackdrop'),
        closeBtn: document.getElementById('driverCallCloseBtn'),
        hours: document.getElementById('driverCallHours'),
        lines: document.getElementById('driverCallLines'),
        actions: document.getElementById('driverCallActions'),
        callback: document.getElementById('driverCallCallback'),
        callbackPhone: document.getElementById('driverCallCallbackPhone'),
        callbackNote: document.getElementById('driverCallCallbackNote'),
        callbackBtn: document.getElementById('driverCallCallbackBtn'),
        toast: document.getElementById('driverCallToast'),
        subtitle: document.getElementById('driverCallSheetSubtitle'),
    };

    var state = {
        open: false,
        source: 'support',
        bundle: cfg.bundle || null,
    };

    function t(key) {
        return (cfg.labels && cfg.labels[key]) || key;
    }

    function escapeHtml(v) {
        var d = document.createElement('div');
        d.textContent = v == null ? '' : String(v);
        return d.innerHTML;
    }

    function showToast(msg, isError) {
        if (!els.toast) return;
        els.toast.hidden = !msg;
        els.toast.className = 'drv-call-sheet-toast' + (isError ? ' is-error' : '');
        els.toast.textContent = msg;
        if (msg && !isError) {
            setTimeout(function () {
                if (els.toast) els.toast.hidden = true;
            }, 3200);
        }
    }

    function logCall(channel, phone) {
        if (!cfg.api || !cfg.api.log) return Promise.resolve();
        return fetch(cfg.api.log, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                channel: channel,
                phone: phone || '',
                source: state.source,
                mission_id: cfg.missionId || null,
            }),
        }).catch(function () {});
    }

    function dial(channel, tel, phone) {
        logCall(channel, phone).finally(function () {
            if (tel) window.location.href = 'tel:' + tel;
        });
    }

    function renderBundle(bundle) {
        if (!bundle) return;
        state.bundle = bundle;

        if (els.subtitle) {
            els.subtitle.textContent = bundle.dispatch_label || bundle.label || t('call_center_subtitle');
        }
        if (els.hours) {
            els.hours.innerHTML = '<i class="fa-regular fa-clock" aria-hidden="true"></i> ' + escapeHtml(bundle.hours || '');
        }

        if (els.lines) {
            els.lines.innerHTML = '';
            (bundle.lines || []).forEach(function (line, index) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'drv-call-line-btn' + (index === 0 ? ' is-primary' : '');
                btn.innerHTML =
                    '<span class="drv-call-line-icon"><i class="fa-solid fa-' + escapeHtml(line.icon || 'phone') + '" aria-hidden="true"></i></span>' +
                    '<span class="drv-call-line-meta"><strong>' + escapeHtml(line.label) + '</strong><span>' + escapeHtml(line.phone_display || line.phone) + '</span></span>' +
                    '<i class="fa-solid fa-phone drv-call-line-chevron" aria-hidden="true"></i>';
                btn.addEventListener('click', function () {
                    dial(line.id === 'secondary' ? 'phone_secondary' : 'phone', line.phone_tel, line.phone);
                });
                els.lines.appendChild(btn);
            });
        }

        if (els.actions) {
            els.actions.innerHTML = '';
            if (bundle.whatsapp_url) {
                var wa = document.createElement('a');
                wa.className = 'drv-call-action-btn is-whatsapp';
                wa.href = bundle.whatsapp_url;
                wa.target = '_blank';
                wa.rel = 'noopener noreferrer';
                wa.innerHTML = '<i class="fa-brands fa-whatsapp" aria-hidden="true"></i> WhatsApp';
                wa.addEventListener('click', function () {
                    logCall('whatsapp', bundle.whatsapp);
                });
                els.actions.appendChild(wa);
            }
            if (bundle.email) {
                var em = document.createElement('a');
                em.className = 'drv-call-action-btn is-email';
                em.href = 'mailto:' + encodeURIComponent(bundle.email);
                em.innerHTML = '<i class="fa-solid fa-envelope" aria-hidden="true"></i> ' + escapeHtml(t('call_center_email'));
                em.addEventListener('click', function () {
                    logCall('email', bundle.email);
                });
                els.actions.appendChild(em);
            }
            if (bundle.callback_enabled) {
                var cb = document.createElement('button');
                cb.type = 'button';
                cb.className = 'drv-call-action-btn is-callback-toggle';
                cb.innerHTML = '<i class="fa-solid fa-phone-volume" aria-hidden="true"></i> ' + escapeHtml(t('call_center_callback'));
                cb.addEventListener('click', function () {
                    if (els.callback) els.callback.hidden = !els.callback.hidden;
                });
                els.actions.appendChild(cb);
            }
        }

        if (els.callback) {
            els.callback.hidden = true;
        }
        if (els.callbackPhone && cfg.driverPhone && !els.callbackPhone.value) {
            els.callbackPhone.value = cfg.driverPhone;
        }
    }

    function openSheet(source) {
        state.source = source || 'support';
        sheet.hidden = false;
        sheet.setAttribute('aria-hidden', 'false');
        requestAnimationFrame(function () {
            sheet.classList.add('is-open');
        });
        state.open = true;
        document.body.style.overflow = 'hidden';
        if (cfg.api && cfg.api.center) {
            fetch(cfg.api.center + '&source=' + encodeURIComponent(state.source), { credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (payload) {
                    if (payload && payload.success && payload.data) renderBundle(payload.data);
                })
                .catch(function () {});
        }
    }

    function closeSheet() {
        sheet.classList.remove('is-open');
        state.open = false;
        document.body.style.overflow = '';
        setTimeout(function () {
            sheet.hidden = true;
            sheet.setAttribute('aria-hidden', 'true');
            showToast('', false);
        }, 240);
    }

    function requestCallback() {
        if (!cfg.api || !cfg.api.callback) return;
        var phone = els.callbackPhone ? els.callbackPhone.value.trim() : '';
        var note = els.callbackNote ? els.callbackNote.value.trim() : '';
        if (!phone) {
            showToast(t('call_center_phone_required'), true);
            return;
        }
        if (els.callbackBtn) els.callbackBtn.disabled = true;
        fetch(cfg.api.callback, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                phone: phone,
                notes: note,
                source: state.source,
                mission_id: cfg.missionId || null,
            }),
        })
            .then(function (r) { return r.json(); })
            .then(function (payload) {
                if (!payload || !payload.success) throw new Error('failed');
                showToast(t('call_center_callback_sent'), false);
                if (els.callbackNote) els.callbackNote.value = '';
            })
            .catch(function () {
                showToast(t('call_center_callback_error'), true);
            })
            .finally(function () {
                if (els.callbackBtn) els.callbackBtn.disabled = false;
            });
    }

    document.querySelectorAll('[data-call-center-open]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            openSheet(btn.getAttribute('data-call-source') || 'support');
        });
    });

    if (els.backdrop) els.backdrop.addEventListener('click', closeSheet);
    if (els.closeBtn) els.closeBtn.addEventListener('click', closeSheet);
    if (els.callbackBtn) els.callbackBtn.addEventListener('click', requestCallback);

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && state.open) closeSheet();
    });

    renderBundle(state.bundle);
    window.DriverCallCenter = { open: openSheet, close: closeSheet };
})();
