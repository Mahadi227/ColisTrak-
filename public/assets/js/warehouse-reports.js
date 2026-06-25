(function () {
  'use strict';
  var cfg = window.__WH__ || {};
  var container = document.getElementById('whReportKpis');
  var daysSel = document.getElementById('whReportDays');

  function load() {
    var days = daysSel?.value || 7;
    WhApi.get('reports', { days: days }).then(function (res) {
      if (!res.success) return;
      var r = res.report;
      var cards = [
        { key: 'incoming', val: r.incoming, icon: 'fa-arrow-down' },
        { key: 'outgoing', val: r.outgoing, icon: 'fa-arrow-up' },
        { key: 'in_slots', val: r.in_slots, icon: 'fa-boxes-stacked' },
        { key: 'scans', val: r.scans, icon: 'fa-barcode' },
        { key: 'sort_pending', val: r.sort_pending, icon: 'fa-sort' },
        { key: 'load_pending', val: r.load_pending, icon: 'fa-truck-ramp-box' },
      ];
      container.innerHTML = cards.map(function (c) {
        return '<article class="wh-kpi"><i class="fa-solid ' + c.icon + '"></i><strong>' + c.val + '</strong><span>' + whEsc(c.key) + '</span></article>';
      }).join('');
    });
  }

  daysSel?.addEventListener('change', load);
  load();
})();
