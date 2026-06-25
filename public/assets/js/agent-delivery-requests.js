(function () {
  'use strict';
  var list = document.getElementById('drList');
  var dialog = document.getElementById('drDialog');
  var form = document.getElementById('drForm');
  var filter = document.getElementById('drFilter');

  function load() {
    AgentApi.get('delivery_requests', { status: filter ? filter.value : 'all' }).then(function (res) {
      if (!res.rows || !res.rows.length) { list.innerHTML = '<p class="agent-muted">—</p>'; return; }
      list.innerHTML = res.rows.map(function (r) {
        return '<div class="agent-dr-card"><div><strong>' + agentEsc(r.requester_name) + '</strong> ' +
          '<span class="agent-badge ' + agentStatusClass(r.status) + '">' + agentEsc(r.status) + '</span></div>' +
          '<p>' + agentEsc(r.pickup_address) + ' → ' + agentEsc(r.delivery_address) + '</p>' +
          '<small>' + agentEsc(r.created_at) + '</small></div>';
      }).join('');
    });
  }

  document.getElementById('btnNewRequest')?.addEventListener('click', function () { dialog.showModal(); });
  document.getElementById('drCancel')?.addEventListener('click', function () { dialog.close(); });
  filter?.addEventListener('change', load);
  form?.addEventListener('submit', function (e) {
    e.preventDefault();
    AgentApi.post('delivery_request', Object.fromEntries(new FormData(form))).then(function (res) {
      if (res.success) { dialog.close(); form.reset(); load(); agentToast('OK', true); }
      else agentToast(res.error || 'Error', false);
    });
  });
  load();
})();
