/**
 * ColisTrak Driver — Fuel fill-up
 */
(function () {
    'use strict';

    var cfg = window.__DRIVER_FUEL__ || {};

    function t(key) {
        return (cfg.labels && cfg.labels[key]) || key;
    }

    function setFeedback(message, type) {
        var el = document.getElementById('fuelFeedback');
        if (!el) return;
        el.hidden = !message;
        el.textContent = message || '';
        el.className = 'drv-insp-feedback' + (type ? ' is-' + type : '');
    }

    function updateStickyLiters() {
        var litersEl = document.getElementById('fuelLiters');
        var sticky = document.getElementById('fuelStickyLiters');
        if (!sticky) return;
        var val = litersEl && litersEl.value ? parseFloat(litersEl.value) : 0;
        sticky.textContent = (isNaN(val) ? 0 : val).toLocaleString(undefined, { maximumFractionDigits: 1 }) + ' L';
    }

    function bindFuelTypePicker() {
        var input = document.getElementById('fuelTypeInput');
        document.querySelectorAll('#fuelTypePicker .drv-veh-type-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var type = btn.getAttribute('data-fuel-type');
                if (!type || !input) return;
                input.value = type;
                document.querySelectorAll('#fuelTypePicker .drv-veh-type-btn').forEach(function (b) {
                    b.classList.toggle('is-active', b === btn);
                });
            });
        });
    }

    function prefillOdometer() {
        var el = document.getElementById('fuelOdometer');
        if (!el || el.value || cfg.suggestedOdometer == null) return;
        el.value = String(cfg.suggestedOdometer);
    }

    function bindSubmit() {
        var btn = document.getElementById('fuelSubmitBtn');
        if (!btn || !cfg.saveApi) return;

        btn.addEventListener('click', function () {
            var litersEl = document.getElementById('fuelLiters');
            var liters = litersEl && litersEl.value ? parseFloat(litersEl.value) : 0;
            if (!liters || liters <= 0) {
                litersEl && litersEl.focus();
                return;
            }

            btn.disabled = true;
            btn.classList.add('is-loading');
            setFeedback('', '');

            var costEl = document.getElementById('fuelCost');
            var odoEl = document.getElementById('fuelOdometer');
            var stationEl = document.getElementById('fuelStation');
            var notesEl = document.getElementById('fuelNotes');
            var typeEl = document.getElementById('fuelTypeInput');
            var cost = costEl && costEl.value ? parseFloat(costEl.value) : null;
            var odometer = odoEl && odoEl.value ? parseInt(odoEl.value, 10) : null;

            fetch(cfg.saveApi, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({
                    vehicle_id: cfg.vehicleId,
                    fuel_type: typeEl ? typeEl.value : 'diesel',
                    liters: liters,
                    cost_amount: cost,
                    odometer_km: odometer,
                    station_name: stationEl ? stationEl.value.trim() : '',
                    notes: notesEl ? notesEl.value.trim() : '',
                }),
            })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    if (!data || !data.success) throw new Error('save');
                    setFeedback(t('fuel_saved'), 'success');
                    setTimeout(function () { window.location.reload(); }, 900);
                })
                .catch(function () {
                    setFeedback(t('fuel_error'), 'error');
                    btn.disabled = false;
                    btn.classList.remove('is-loading');
                });
        });
    }

    function init() {
        prefillOdometer();
        bindFuelTypePicker();
        bindSubmit();
        var litersEl = document.getElementById('fuelLiters');
        if (litersEl) {
            litersEl.addEventListener('input', updateStickyLiters);
            updateStickyLiters();
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
