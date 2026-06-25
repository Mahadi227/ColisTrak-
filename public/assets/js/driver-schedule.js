/**
 * ColisTrak Driver — Schedule hub
 */
(function () {
    'use strict';

    var cfg = window.__DRIVER_SCHEDULE__ || {};
    var currentFilter = 'all';

    function apiUrl(action) {
        var base = (window.APP_CONFIG && window.APP_CONFIG.driverPortalApi)
            || ((window.APP_CONFIG && window.APP_CONFIG.apiUrl) ? window.APP_CONFIG.apiUrl + '/driver_portal.php' : '');
        if (!base) return cfg.startApi || '';
        return base + (base.indexOf('?') >= 0 ? '&' : '?') + 'action=' + action;
    }

    function applyFilter(filter) {
        currentFilter = filter || 'all';
        var missions = document.querySelectorAll('#scheduleTimeline .drv-schedule-mission');
        var groups = document.querySelectorAll('#scheduleTimeline .drv-schedule-date-group');
        var visible = 0;

        missions.forEach(function (card) {
            var status = card.getAttribute('data-status') || '';
            var show = currentFilter === 'all' || status === currentFilter;
            card.hidden = !show;
            if (show) visible++;
        });

        groups.forEach(function (group) {
            var hasVisible = !!group.querySelector('.drv-schedule-mission:not([hidden])');
            group.hidden = !hasVisible;
        });

        var countEl = document.getElementById('scheduleVisibleCount');
        if (countEl) countEl.textContent = String(visible);

        var emptyEl = document.getElementById('scheduleEmptyFilter');
        if (emptyEl) emptyEl.hidden = visible > 0;

        var spotlight = document.getElementById('scheduleActiveCard');
        if (spotlight) {
            spotlight.hidden = currentFilter !== 'all' && currentFilter !== 'in_progress';
        }

        document.querySelectorAll('.drv-schedule-filter').forEach(function (btn) {
            var active = btn.getAttribute('data-filter') === currentFilter;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-selected', active ? 'true' : 'false');
        });
    }

    function bindFilters() {
        document.querySelectorAll('.drv-schedule-filter').forEach(function (btn) {
            btn.addEventListener('click', function () {
                applyFilter(btn.getAttribute('data-filter') || 'all');
            });
        });
    }

    function bindStartButtons() {
        document.querySelectorAll('[data-mission-start]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var missionId = btn.getAttribute('data-mission-start');
                if (!missionId) return;
                btn.disabled = true;
                fetch(apiUrl('mission_start'), {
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
                        alert((cfg.labels && cfg.labels.schedule_start_mission) || 'Error');
                    });
            });
        });
    }

    function init() {
        bindFilters();
        bindStartButtons();
        applyFilter('all');
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
