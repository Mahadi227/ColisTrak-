(function () {
  'use strict';
  function load(code) {
    AgentApi.get('history', { code: code }).then(function (res) {
      if (!res.success) { agentToast(res.error || 'Not found', false); return; }
      document.getElementById('historyParcel').hidden = false;
      document.getElementById('historyParcel').innerHTML = agentParcelSummary(res.parcel);
      var tl = document.getElementById('historyTimeline');
      if (!res.history || !res.history.length) {
        tl.innerHTML = '<li class="agent-muted">—</li>';
        return;
      }
      tl.innerHTML = res.history.map(function (h) {
        return '<li><span class="agent-badge ' + agentStatusClass(h.status) + '">' + agentEsc(h.status) + '</span> ' +
          agentEsc(h.created_at) + (h.notes ? ' — ' + agentEsc(h.notes) : '') + '</li>';
      }).join('');
    });
  }
  var input = document.getElementById('historyLookup');
  document.getElementById('historyLookupBtn')?.addEventListener('click', function () { load(input.value.trim()); });
  input?.addEventListener('keydown', function (e) { if (e.key === 'Enter') load(input.value.trim()); });
  if (input && input.value) load(input.value.trim());
})();
