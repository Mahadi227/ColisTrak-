/**
 * ColisTrak Driver — Deliveries hub list filter (scan / search field)
 */
(function () {
    'use strict';

    var filterTimer = null;
    var MIN_FILTER_LEN = 2;

    function getRows() {
        return document.querySelectorAll(
            '#deliveriesActiveList .drv-deliveries-active-row, .drv-deliveries-active-queue .drv-deliveries-active-row'
        );
    }

    function applyFilter(query) {
        var q = String(query || '').trim().toLowerCase();
        var items = getRows();
        var spotlight = document.querySelector('#deliveriesActiveSpotlight .drv-deliveries-active-spotlight-card');
        var visible = 0;

        if (q.length < MIN_FILTER_LEN) {
            q = '';
        }

        items.forEach(function (item) {
            var hay = item.getAttribute('data-search') || '';
            var show = !q || hay.indexOf(q) !== -1;
            item.hidden = !show;
            if (show) visible++;
        });

        document.querySelectorAll('.drv-deliveries-hub-group').forEach(function (group) {
            var hasVisible = !!group.querySelector('.drv-deliveries-active-row:not([hidden])');
            group.hidden = !hasVisible && q !== '';
        });

        if (spotlight) {
            var spotHay = spotlight.getAttribute('data-search') || '';
            var spotSection = document.getElementById('deliveriesActiveSpotlight');
            if (spotSection) {
                spotSection.hidden = q !== '' && spotHay.indexOf(q) === -1;
            }
        }

        var countEl = document.getElementById('deliveriesHubVisible')
            || document.getElementById('deliveriesActiveVisible');
        if (countEl) countEl.textContent = String(visible);

        var emptyFilter = document.getElementById('deliveriesHubEmptyFilter')
            || document.getElementById('deliveriesActiveEmptyFilter');
        if (emptyFilter) {
            emptyFilter.hidden = visible > 0 || items.length === 0;
        }
    }

    function bindScanFilter() {
        var input = document.getElementById('deliveriesScanInput');
        if (!input) return;

        input.addEventListener('input', function () {
            clearTimeout(filterTimer);
            filterTimer = setTimeout(function () {
                applyFilter(input.value);
            }, 220);
        });

        input.addEventListener('blur', function () {
            if (!input.value.trim()) {
                applyFilter('');
            }
        });
    }

    function init() {
        bindScanFilter();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
