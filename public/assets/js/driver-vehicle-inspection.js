/**
 * ColisTrak Driver — Vehicle pre-trip inspection
 */
(function () {
    'use strict';

    var cfg = window.__DRIVER_INSPECTION__ || {};
    var total = cfg.totalChecks || 0;

    function t(key, replace) {
        var text = (cfg.labels && cfg.labels[key]) || key;
        if (replace) {
            Object.keys(replace).forEach(function (k) {
                text = text.replace(':' + k, String(replace[k]));
            });
        }
        return text;
    }

    function countChecked() {
        var done = 0;
        document.querySelectorAll('.drv-insp-checkbox').forEach(function (cb) {
            if (cb.checked) done++;
        });
        return done;
    }

    function updateProgress() {
        var boxes = document.querySelectorAll('.drv-insp-checkbox');
        var done = 0;
        boxes.forEach(function (cb) {
            if (cb.checked) done++;
            var row = cb.closest('.drv-insp-item');
            if (row) row.classList.toggle('is-checked', cb.checked);
        });

        var pct = total > 0 ? Math.round((done / total) * 100) : 0;
        var label = done + '/' + total;

        var arc = document.getElementById('inspProgressArc');
        if (arc) arc.setAttribute('stroke-dasharray', pct + ', 100');

        ['inspProgressText', 'inspPanelProgress', 'inspStickyProgress'].forEach(function (id) {
            var el = document.getElementById(id);
            if (el) el.textContent = label;
        });
    }

    function collectChecklist() {
        var out = {};
        document.querySelectorAll('.drv-insp-checkbox').forEach(function (cb) {
            var id = cb.getAttribute('data-check');
            if (id) out[id] = cb.checked;
        });
        return out;
    }

    function setFeedback(message, type) {
        var el = document.getElementById('inspFeedback');
        if (!el) return;
        el.hidden = !message;
        el.textContent = message || '';
        el.className = 'drv-insp-feedback' + (type ? ' is-' + type : '');
    }

    function prefillOdometer() {
        var el = document.getElementById('inspOdometer');
        if (!el || el.value) return;
        if (cfg.suggestedOdometer != null) {
            el.value = String(cfg.suggestedOdometer);
        }
    }

    function bindChecklist() {
        document.querySelectorAll('.drv-insp-checkbox').forEach(function (cb) {
            cb.addEventListener('change', updateProgress);
        });
        var allBtn = document.getElementById('inspCheckAllBtn');
        if (allBtn) {
            allBtn.addEventListener('click', function () {
                document.querySelectorAll('.drv-insp-checkbox').forEach(function (cb) {
                    cb.checked = true;
                });
                updateProgress();
            });
        }
        updateProgress();
    }

    function submitInspection(btn) {
        btn.disabled = true;
        btn.classList.add('is-loading');
        setFeedback('', '');

        var odometerEl = document.getElementById('inspOdometer');
        var notesEl = document.getElementById('inspNotes');
        var odometer = odometerEl && odometerEl.value ? parseInt(odometerEl.value, 10) : null;

        fetch(cfg.saveApi, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({
                vehicle_id: cfg.vehicleId,
                checklist: collectChecklist(),
                odometer_km: odometer,
                notes: notesEl ? notesEl.value.trim() : '',
            }),
        })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (!data || !data.success) throw new Error('save');
                setFeedback(t('insp_saved'), 'success');
                setTimeout(function () { window.location.reload(); }, 900);
            })
            .catch(function () {
                setFeedback(t('insp_error'), 'error');
                btn.disabled = false;
                btn.classList.remove('is-loading');
            });
    }

    function bindSubmit() {
        var btn = document.getElementById('inspSubmitBtn');
        if (!btn || !cfg.saveApi) return;

        btn.addEventListener('click', function () {
            if (countChecked() < total) {
                if (!window.confirm(t('insp_incomplete_confirm'))) return;
            }
            submitInspection(btn);
        });
    }

    function init() {
        prefillOdometer();
        bindChecklist();
        bindSubmit();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
