(function () {
  'use strict';
  var search = document.getElementById('customerSearch');
  var grid = document.getElementById('customerResults');
  var timer;

  function load(q) {
    AgentApi.get('customers', { q: q || '' }).then(function (res) {
      if (!res.rows || !res.rows.length) {
        grid.innerHTML = '<p class="agent-muted">—</p>';
        return;
      }
      grid.innerHTML = res.rows.map(function (c) {
        return '<div class="agent-customer-card"><strong>' + agentEsc(c.full_name) + '</strong><br>' +
          agentEsc(c.phone) + '<br><small>' + agentEsc(c.email || '') + '</small></div>';
      }).join('');
    });
  }

  search?.addEventListener('input', function () {
    clearTimeout(timer);
    timer = setTimeout(function () { load(search.value.trim()); }, 200);
  });
  load('');
})();
