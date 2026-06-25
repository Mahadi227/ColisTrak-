/**
 * ColisTrak Driver — Earnings hub
 */
(function () {
    'use strict';

    var cfg = window.__DRIVER_EARNINGS__ || {};
    var currentFilter = 'month';

    function t(key) {
        return (cfg.labels && cfg.labels[key]) || key;
    }

    function formatMoney(amount) {
        var rates = cfg.rates || {};
        var currency = rates.currency || 'FCFA';
        var locale = cfg.locale === 'en' ? 'en-US' : 'fr-FR';
        var formatted = Math.round(amount).toLocaleString(locale);
        if (currency === '€' || currency === '$') {
            return currency + formatted;
        }
        return formatted + ' ' + currency;
    }

    function periodStart(filter) {
        var now = new Date();
        var y = now.getFullYear();
        var m = now.getMonth();
        var d = now.getDate();

        if (filter === 'week') {
            var start = new Date(y, m, d - 6);
            return start.toISOString().slice(0, 10);
        }
        if (filter === 'month') {
            return y + '-' + String(m + 1).padStart(2, '0') + '-01';
        }
        return '1970-01-01';
    }

    function entryInFilter(entry, filter) {
        if (filter === 'all') return true;
        var date = String(entry.occurred_at || '').slice(0, 10);
        if (!date) return false;
        if (filter === 'today') {
            return date === new Date().toISOString().slice(0, 10);
        }
        return date >= periodStart(filter);
    }

    function sumFiltered(filter) {
        var total = 0;
        var deliveries = 0;
        var missions = 0;
        (cfg.entries || []).forEach(function (entry) {
            if (!entryInFilter(entry, filter)) return;
            var amount = entry.type === 'mission'
                ? Number((cfg.rates && cfg.rates.per_mission) || 0)
                : Number((cfg.rates && cfg.rates.per_delivery) || 0);
            total += amount;
            if (entry.type === 'mission') missions++;
            else deliveries++;
        });
        return { amount: total, deliveries: deliveries, missions: missions };
    }

    function updateHero(filter) {
        var hero = document.getElementById('earningsHeroAmount');
        if (!hero) return;
        var sums = sumFiltered(filter);
        hero.textContent = formatMoney(sums.amount);
    }

    function applyFilter(filter) {
        currentFilter = filter || 'month';
        var items = document.querySelectorAll('#earningsList .drv-earnings-item');
        var visible = 0;

        items.forEach(function (item) {
            var date = item.getAttribute('data-date') || '';
            var show = entryInFilter({ occurred_at: date }, currentFilter);
            item.hidden = !show;
            if (show) visible++;
        });

        var countEl = document.getElementById('earningsVisibleCount');
        if (countEl) countEl.textContent = String(visible);

        var emptyEl = document.getElementById('earningsEmptyFilter');
        if (emptyEl) emptyEl.hidden = visible > 0 || items.length === 0;

        document.querySelectorAll('.drv-earnings-filter').forEach(function (btn) {
            var active = btn.getAttribute('data-filter') === currentFilter;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-selected', active ? 'true' : 'false');
        });

        document.querySelectorAll('.drv-earnings-stat').forEach(function (stat) {
            stat.classList.toggle('is-active', stat.getAttribute('data-period') === currentFilter
                || (currentFilter === 'all' && stat.getAttribute('data-period') === 'total'));
        });

        updateHero(currentFilter === 'all' ? 'all' : currentFilter);
        renderChart(currentFilter);
    }

    function renderChart(filter) {
        var chartEl = document.getElementById('earningsChart');
        if (!chartEl) return;

        var chartData = cfg.chart || [];
        if (filter === 'all') {
            chartData = chartData;
        }

        var max = 0;
        chartData.forEach(function (day) {
            if (day.amount > max) max = day.amount;
        });
        if (max <= 0) max = 1;

        chartEl.innerHTML = chartData.map(function (day) {
            var height = Math.max(6, Math.round((day.amount / max) * 88));
            return (
                '<div class="drv-earnings-bar-wrap">' +
                    '<span class="drv-earnings-bar-value">' + (day.amount > 0 ? formatMoney(day.amount) : '—') + '</span>' +
                    '<div class="drv-earnings-bar" style="height:' + height + 'px"></div>' +
                    '<span class="drv-earnings-bar-label">' + day.label + '</span>' +
                '</div>'
            );
        }).join('');
    }

    function bindFilters() {
        document.querySelectorAll('.drv-earnings-filter').forEach(function (btn) {
            btn.addEventListener('click', function () {
                applyFilter(btn.getAttribute('data-filter') || 'month');
            });
        });

        document.querySelectorAll('.drv-earnings-stat').forEach(function (stat) {
            stat.addEventListener('click', function () {
                var period = stat.getAttribute('data-period') || 'month';
                var filter = period === 'total' ? 'all' : period;
                applyFilter(filter);

                document.querySelectorAll('.drv-earnings-filter').forEach(function (btn) {
                    var btnFilter = btn.getAttribute('data-filter') || '';
                    var match = btnFilter === filter || (filter === 'today' && btnFilter === 'week');
                    btn.classList.toggle('is-active', match);
                    btn.setAttribute('aria-selected', match ? 'true' : 'false');
                });
            });
        });
    }

    function init() {
        bindFilters();
        renderChart('month');
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
