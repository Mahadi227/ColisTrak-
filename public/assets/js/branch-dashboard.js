(function () {
  'use strict';
  // Dashboard auto-refresh KPIs every 60s
  if (!window.BranchApi) return;

  function refresh() {
    BranchApi.get('dashboard').then(function (res) {
      if (!res.success) return;
      document.querySelectorAll('.branch-stat-value').forEach(function (el, i) {
        var keys = ['total_parcels', 'in_transit', 'delivered_today', 'pending', 'active_missions', 'staff_count', 'driver_count'];
        if (keys[i] && res.kpis) {
          var v = res.kpis[keys[i]];
          el.textContent = keys[i] === 'delivery_rate' ? v + '%' : v;
        }
      });
    });
  }

  setInterval(refresh, 60000);
})();
