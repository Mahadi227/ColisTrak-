/**
 * ColisTrak Driver — Today's route
 */
(function () {
    'use strict';

    function applyFilter(filter) {
        var stops = document.querySelectorAll('#routeStopsList .drv-route-today-stop');
        var visible = 0;

        stops.forEach(function (item) {
            var state = item.getAttribute('data-filter-state') || 'pending';
            var show = filter === 'all'
                || (filter === 'pending' && state === 'pending')
                || (filter === 'done' && state === 'done');
            item.hidden = !show;
            if (show) visible++;
        });

        var countEl = document.getElementById('routeStopsCount');
        if (countEl) countEl.textContent = String(visible);

        var emptyEl = document.getElementById('routeStopsEmptyFilter');
        if (emptyEl) emptyEl.hidden = visible > 0;

        document.querySelectorAll('.drv-route-today-filter').forEach(function (btn) {
            var active = btn.getAttribute('data-filter') === filter;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-selected', active ? 'true' : 'false');
        });
    }

    function bindFilters() {
        document.querySelectorAll('.drv-route-today-filter').forEach(function (btn) {
            btn.addEventListener('click', function () {
                applyFilter(btn.getAttribute('data-filter') || 'all');
            });
        });
    }

    function bindStartMission() {
        document.querySelectorAll('[data-mission-start]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var missionId = btn.getAttribute('data-mission-start');
                if (!missionId) return;
                btn.disabled = true;
                var base = (window.APP_CONFIG && window.APP_CONFIG.driverPortalApi)
                    || ((window.APP_CONFIG && window.APP_CONFIG.apiUrl) ? window.APP_CONFIG.apiUrl + '/driver_portal.php' : '');
                var url = base + (base.indexOf('?') >= 0 ? '&' : '?') + 'action=mission_start';
                fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                    body: JSON.stringify({ mission_id: parseInt(missionId, 10) }),
                })
                    .then(function (res) { return res.json(); })
                    .then(function (data) {
                        if (!data || !data.success) throw new Error('start');
                        window.location.reload();
                    })
                    .catch(function () {
                        btn.disabled = false;
                    });
            });
        });
    }

    function init() {
        bindFilters();
        bindStartMission();
        applyFilter('all');
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
