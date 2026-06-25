/**
 * ColisTrak Driver — Maintenance report
 */
(function () {
    'use strict';

    var cfg = window.__DRIVER_MAINTENANCE__ || {};

    function t(key) {
        return (cfg.labels && cfg.labels[key]) || key;
    }

    function setFeedback(message, type) {
        var el = document.getElementById('maintFeedback');
        if (!el) return;
        el.hidden = !message;
        el.textContent = message || '';
        el.className = 'drv-insp-feedback' + (type ? ' is-' + type : '');
    }

    function bindIssuePicker() {
        var input = document.getElementById('maintIssueInput');
        document.querySelectorAll('#maintIssuePicker .drv-veh-issue-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var type = btn.getAttribute('data-issue-type');
                if (!type || !input) return;
                input.value = type;
                document.querySelectorAll('#maintIssuePicker .drv-veh-issue-btn').forEach(function (b) {
                    b.classList.toggle('is-active', b === btn);
                });
            });
        });
    }

    function prefillOdometer() {
        var el = document.getElementById('maintOdometer');
        if (!el || el.value || cfg.suggestedOdometer == null) return;
        el.value = String(cfg.suggestedOdometer);
    }

    function bindSubmit() {
        var btn = document.getElementById('maintSubmitBtn');
        if (!btn || !cfg.saveApi) return;

        btn.addEventListener('click', function () {
            var descEl = document.getElementById('maintDescription');
            var description = descEl ? descEl.value.trim() : '';
            if (!description) {
                descEl && descEl.focus();
                return;
            }

            btn.disabled = true;
            btn.classList.add('is-loading');
            setFeedback('', '');

            var issueEl = document.getElementById('maintIssueInput');
            var odoEl = document.getElementById('maintOdometer');
            var odometer = odoEl && odoEl.value ? parseInt(odoEl.value, 10) : null;

            fetch(cfg.saveApi, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({
                    vehicle_id: cfg.vehicleId,
                    issue_type: issueEl ? issueEl.value : 'mechanical',
                    description: description,
                    odometer_km: odometer,
                }),
            })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    if (!data || !data.success) throw new Error('save');
                    setFeedback(t('maint_saved'), 'success');
                    setTimeout(function () { window.location.reload(); }, 900);
                })
                .catch(function () {
                    setFeedback(t('maint_error'), 'error');
                    btn.disabled = false;
                    btn.classList.remove('is-loading');
                });
        });
    }

    function init() {
        prefillOdometer();
        bindIssuePicker();
        bindSubmit();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
