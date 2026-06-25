(function () {
  'use strict';
  var el = document.getElementById('agentRecentParcels');
  if (!el || !window.AgentApi) return;

  AgentApi.get('recent_parcels').then(function (res) {
    if (!res.success || !res.rows || !res.rows.length) {
      el.innerHTML = '<p class="agent-muted">—</p>';
      return;
    }
    el.innerHTML = res.rows.map(function (p) {
      return '<div class="agent-recent-item"><span><strong>' + agentEsc(p.tracking_number) + '</strong> ' + agentEsc(p.receiver_name) + '</span>' +
        '<span class="agent-badge ' + agentStatusClass(p.status) + '">' + agentEsc(p.status) + '</span></div>';
    }).join('');
  });
})();
