/**
 * ColisTrak Admin — Operations Console JS
 */
(function () {
    'use strict';

    var ACCENT = '#d4a017';
    var TEAL = '#14b8a6';
    var MONO = "'IBM Plex Mono', monospace";
    var SANS = "'Outfit', sans-serif";

    function initSidebar() {
        var toggle = document.getElementById('admin-menu-toggle');
        var sidebar = document.getElementById('admin-sidebar');
        var overlay = document.getElementById('admin-overlay');
        if (!toggle || !sidebar || !overlay) return;

        function close() {
            sidebar.classList.remove('is-open');
            overlay.hidden = true;
        }

        toggle.addEventListener('click', function () {
            var open = sidebar.classList.toggle('is-open');
            overlay.hidden = !open;
        });

        overlay.addEventListener('click', close);
    }

    function chartColors() {
        var theme = document.documentElement.getAttribute('data-theme') || 'dark';
        var isLight = theme === 'light';
        return {
            text: isLight ? '#5a6372' : '#8b95a8',
            grid: isLight ? 'rgba(15, 23, 42, 0.07)' : 'rgba(255, 255, 255, 0.06)',
            tooltipBg: isLight ? '#ffffff' : '#141820',
            tooltipText: isLight ? '#12151c' : '#eef0f4',
            tooltipBorder: isLight ? '#d4d9e2' : '#2a3344',
            pointBg: isLight ? '#ffffff' : '#141820',
            accent: isLight ? '#b8860b' : ACCENT,
            teal: isLight ? '#0d9488' : TEAL,
        };
    }

    function buildDashboardChart(config) {
        var canvas = document.getElementById('revenueChart');
        if (!canvas || typeof Chart === 'undefined') return;

        var colors = chartColors();

        var chart = new Chart(canvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: config.labels,
                datasets: [
                    {
                        type: 'bar',
                        label: config.parcelsLabel,
                        data: config.parcelsData,
                        backgroundColor: colors.accent + '99',
                        borderColor: colors.accent,
                        borderWidth: 1,
                        borderRadius: 0,
                        yAxisID: 'y',
                        order: 2,
                    },
                    {
                        type: 'line',
                        label: config.revenueLabel,
                        data: config.revenueData,
                        borderColor: colors.teal,
                        backgroundColor: 'transparent',
                        borderWidth: 2,
                        tension: 0.2,
                        pointBackgroundColor: colors.pointBg,
                        pointBorderColor: colors.teal,
                        pointRadius: 3,
                        pointHoverRadius: 5,
                        yAxisID: 'y1',
                        order: 1,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end',
                        labels: {
                            color: colors.text,
                            font: { family: SANS, size: 11 },
                            boxWidth: 12,
                            boxHeight: 12,
                            padding: 16,
                            usePointStyle: true,
                        },
                    },
                    tooltip: {
                        backgroundColor: colors.tooltipBg,
                        titleColor: colors.tooltipText,
                        bodyColor: colors.tooltipText,
                        borderColor: colors.tooltipBorder,
                        borderWidth: 1,
                        titleFont: { family: MONO, size: 11 },
                        bodyFont: { family: MONO, size: 11 },
                        padding: 10,
                        cornerRadius: 0,
                    },
                },
                scales: {
                    y: {
                        position: 'left',
                        beginAtZero: true,
                        grid: { color: colors.grid, drawBorder: false },
                        ticks: {
                            color: colors.text,
                            font: { family: MONO, size: 10 },
                            precision: 0,
                        },
                    },
                    y1: {
                        position: 'right',
                        beginAtZero: true,
                        grid: { display: false, drawBorder: false },
                        ticks: {
                            color: colors.teal,
                            font: { family: MONO, size: 10 },
                        },
                    },
                    x: {
                        grid: { display: false, drawBorder: false },
                        ticks: {
                            color: colors.text,
                            font: { family: MONO, size: 10 },
                        },
                    },
                },
                interaction: { intersect: false, mode: 'index' },
            },
        });

        window.addEventListener('colistrak-theme-change', function () {
            var c = chartColors();
            chart.data.datasets[0].backgroundColor = c.accent + '99';
            chart.data.datasets[0].borderColor = c.accent;
            chart.data.datasets[1].borderColor = c.teal;
            chart.data.datasets[1].pointBorderColor = c.teal;
            chart.data.datasets[1].pointBackgroundColor = c.pointBg;
            chart.options.plugins.legend.labels.color = c.text;
            chart.options.scales.y.ticks.color = c.text;
            chart.options.scales.y1.ticks.color = c.teal;
            chart.options.scales.x.ticks.color = c.text;
            chart.options.scales.y.grid.color = c.grid;
            chart.options.plugins.tooltip.backgroundColor = c.tooltipBg;
            chart.options.plugins.tooltip.titleColor = c.tooltipText;
            chart.options.plugins.tooltip.bodyColor = c.tooltipText;
            chart.options.plugins.tooltip.borderColor = c.tooltipBorder;
            chart.update();
        });

        return chart;
    }

    function updateNotifBadge(count) {
        var badge = document.getElementById('adminNotifBadge');
        if (!badge) return;
        var n = parseInt(count, 10) || 0;
        if (n > 0) {
            badge.hidden = false;
            badge.textContent = n > 99 ? '99+' : String(n);
        } else {
            badge.hidden = true;
        }
    }

    function initNotificationBadge() {
        var link = document.querySelector('.admin-notifications-link');
        if (!link) return;
        var apiBase = link.getAttribute('data-notifications-api');
        if (!apiBase) return;

        fetch(apiBase + '?action=unread_count', { credentials: 'same-origin' })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data && data.success) updateNotifBadge(data.unread);
            })
            .catch(function () { /* ignore */ });
    }

    function updateCommBadge(count) {
        var badge = document.getElementById('adminCommBadge');
        if (!badge) return;
        var n = parseInt(count, 10) || 0;
        if (n > 0) {
            badge.hidden = false;
            badge.textContent = n > 99 ? '99+' : String(n);
        } else {
            badge.hidden = true;
        }
    }

    function initCommWidget() {
        var link = document.querySelector('.admin-comm-link');
        if (!link) return;
        var apiBase = link.getAttribute('data-comm-api');
        if (!apiBase) return;

        function poll() {
            fetch(apiBase + '?action=comm_summary', { credentials: 'same-origin' })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    if (data && data.success && data.data) {
                        updateCommBadge(data.data.badge_total || 0);
                    }
                })
                .catch(function () {});
        }

        poll();
        setInterval(poll, 45000);
    }

    window.ColisTrakAdmin = {
        initSidebar: initSidebar,
        buildDashboardChart: buildDashboardChart,
        initNotificationBadge: initNotificationBadge,
        initCommWidget: initCommWidget,
        updateNotifBadge: updateNotifBadge,
        updateCommBadge: updateCommBadge,
    };

    document.addEventListener('DOMContentLoaded', function () {
        initSidebar();
        initNotificationBadge();
        initCommWidget();
    });
})();
