(function () {
    'use strict';

    var cfg = window.__UCC__ || {};

    function escapeHtml(v) {
        var d = document.createElement('div');
        d.textContent = v == null ? '' : String(v);
        return d.innerHTML;
    }

    function exportUrl(format) {
        var base = cfg.api || '';
        var sep = base.indexOf('?') >= 0 ? '&' : '?';
        return base + sep + 'action=analytics_export&format=' + format + '&days=7';
    }

    function renderBarChart(el, series, color) {
        if (!el || !series || !series.length) {
            el.innerHTML = '<p class="ucc-empty">—</p>';
            return;
        }
        var max = Math.max.apply(null, series.map(function (s) { return s.count; })) || 1;
        el.innerHTML = series.map(function (s) {
            var pct = Math.round((s.count / max) * 100);
            var label = s.date ? s.date.slice(5) : '';
            return '<div class="ucc-bar-row"><span class="ucc-bar-label">' + escapeHtml(label) +
                '</span><div class="ucc-bar-track"><i style="width:' + pct + '%;background:' + color + '"></i></div>' +
                '<strong>' + s.count + '</strong></div>';
        }).join('');
    }

    function loadSla() {
        UCC.fetch('sla_status').then(function (res) {
            if (!res.success || !res.data) return;
            var d = res.data;
            var banner = document.getElementById('uccSlaBanner');
            var bannerText = document.getElementById('uccSlaBannerText');
            var statusEl = document.getElementById('uccSlaStatus');
            var recentEl = document.getElementById('uccSlaRecent');

            if (banner && bannerText) {
                if (!d.enabled) {
                    banner.hidden = true;
                } else if (!d.healthy && d.alerts && d.alerts.length) {
                    banner.hidden = false;
                    banner.className = 'ucc-sla-banner is-alert';
                    bannerText.innerHTML = d.alerts.map(function (a) {
                        return '<div>' + escapeHtml(a.message) + '</div>';
                    }).join('');
                } else {
                    banner.hidden = false;
                    banner.className = 'ucc-sla-banner is-ok';
                    bannerText.textContent = UCC.label('comm_sla_healthy');
                }
            }

            if (statusEl) {
                if (!d.enabled) {
                    statusEl.textContent = UCC.label('comm_sla_disabled');
                } else {
                    statusEl.innerHTML = '<span class="ucc-badge">' + (d.healthy ? 'OK' : 'SLA') + '</span> ' +
                        'Queue ' + ((d.settings && d.settings.queue_wait_minutes) || '—') + ' min · ' +
                        'Missed ' + ((d.settings && d.settings.missed_calls_threshold) || '—');
                }
            }

            if (recentEl) {
                recentEl.innerHTML = (d.recent || []).map(function (r) {
                    return '<li><span class="ucc-badge ucc-badge-' + escapeHtml(r.severity) + '">' +
                        escapeHtml(r.severity) + '</span> ' + escapeHtml(r.message) +
                        ' <small>' + escapeHtml(r.created_at) + '</small></li>';
                }).join('') || '<li class="ucc-empty">—</li>';
            }
        });
    }

    UCC.fetch('analytics', { params: { days: 7 } }).then(function (res) {
        if (!res.success || !res.data) return;
        var k = res.data.kpis || {};
        var set = function (id, val) {
            var el = document.getElementById(id);
            if (el) el.textContent = String(val == null ? '—' : val);
        };
        set('kpiMessages', k.messages_period);
        set('kpiCalls', k.calls_today);
        set('kpiAnswered', k.calls_answered);
        set('kpiMissed', k.calls_missed);
        set('kpiQueue', k.queue_waiting);
        set('kpiOnline', k.agents_online);

        renderBarChart(document.getElementById('uccChartMessages'), (res.data.series && res.data.series.messages) || [], '#3b82f6');
        renderBarChart(document.getElementById('uccChartCalls'), (res.data.series && res.data.series.calls) || [], '#14b8a6');

        var outcomes = document.getElementById('uccCallOutcomes');
        if (outcomes) {
            var items = res.data.call_outcomes || [];
            outcomes.innerHTML = items.length ? items.map(function (o) {
                return '<li><span>' + escapeHtml(o.status) + '</span><strong>' + o.count + '</strong></li>';
            }).join('') : '<li class="ucc-empty">—</li>';
        }

        var agents = document.getElementById('uccTopAgents');
        if (agents) {
            var top = res.data.top_agents || [];
            agents.innerHTML = top.length ? top.map(function (a, i) {
                return '<li><span>' + (i + 1) + '. ' + escapeHtml(a.name) + '</span><strong>' + a.calls + '</strong></li>';
            }).join('') : '<li class="ucc-empty">—</li>';
        }
    });

    var csvBtn = document.getElementById('uccExportCsv');
    if (csvBtn) {
        csvBtn.addEventListener('click', function (e) {
            e.preventDefault();
            window.location.href = exportUrl('csv');
        });
    }
    var printBtn = document.getElementById('uccExportPrint');
    if (printBtn) {
        printBtn.addEventListener('click', function (e) {
            e.preventDefault();
            window.open(exportUrl('html') + '&print=1', '_blank');
        });
    }

    loadSla();
    setInterval(loadSla, 60000);
})();
