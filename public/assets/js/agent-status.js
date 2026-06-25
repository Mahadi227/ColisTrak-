(function () {
  'use strict';
  var parcelId = null;

  function lookup(code) {
    AgentApi.get('lookup', { code: code }).then(function (res) {
      if (!res.success) { agentToast(res.error || 'Not found', false); return; }
      parcelId = res.parcel.id;
      document.getElementById('statusPanel').hidden = false;
      document.getElementById('statusParcelId').value = parcelId;
      document.getElementById('statusParcelInfo').innerHTML = agentParcelSummary(res.parcel);
      document.getElementById('statusSelect').value = res.parcel.status;
    });
  }

  var input = document.getElementById('statusLookup');
  document.getElementById('statusLookupBtn')?.addEventListener('click', function () { lookup(input.value.trim()); });
  input?.addEventListener('keydown', function (e) { if (e.key === 'Enter') lookup(input.value.trim()); });

  document.getElementById('statusUpdateBtn')?.addEventListener('click', function () {
    AgentApi.put('update_status', {
      id: document.getElementById('statusParcelId').value,
      status: document.getElementById('statusSelect').value,
    }).then(function (res) {
      agentToast(res.success ? 'OK' : (res.error || 'Error'), res.success);
      if (res.success && input) lookup(input.value.trim());
    });
  });
})();
