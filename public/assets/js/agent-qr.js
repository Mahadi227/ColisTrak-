(function () {
  'use strict';
  function lookup(code) {
    if (!code) return;
    AgentApi.get('lookup', { code: code }).then(function (res) {
      if (!res.success) { agentToast(res.error || 'Not found', false); return; }
      document.getElementById('qrDisplay').hidden = false;
      document.getElementById('qrTracking').textContent = res.parcel.tracking_number;
      document.getElementById('qrImage').src = agentQrUrl(res.parcel.tracking_number);
    });
  }
  var input = document.getElementById('qrLookup');
  document.getElementById('qrLookupBtn')?.addEventListener('click', function () { lookup(input.value.trim()); });
  input?.addEventListener('keydown', function (e) { if (e.key === 'Enter') lookup(input.value.trim()); });
  document.getElementById('qrPrintBtn')?.addEventListener('click', function () { window.print(); });
  if (input && input.value) lookup(input.value.trim());
})();
