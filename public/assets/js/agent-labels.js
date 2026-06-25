(function () {
  'use strict';

  function lookup(code) {
    if (!code) return;
    AgentApi.get('lookup', { code: code }).then(function (res) {
      if (!res.success) { agentToast(res.error || 'Not found', false); return; }
      var p = res.parcel;
      var area = document.getElementById('labelPrintArea');
      area.hidden = false;
      document.getElementById('labelTracking').textContent = p.tracking_number;
      document.getElementById('labelBarcode').textContent = p.barcode_value || p.tracking_number;
      document.getElementById('labelRecipient').textContent = p.receiver_name;
      document.getElementById('labelAddress').textContent = p.receiver_address || '';
      document.getElementById('labelDest').textContent = p.destination_name || '—';
      document.getElementById('labelQr').src = agentQrUrl(p.tracking_number);
      agentRenderBarcode(document.getElementById('labelBarcodeSvg'), p.barcode_value || p.tracking_number);
    });
  }

  var input = document.getElementById('labelLookup');
  var btn = document.getElementById('labelLookupBtn');
  var pre = new URLSearchParams(window.location.search).get('code');
  if (pre) lookup(pre);
  if (btn) btn.addEventListener('click', function () { lookup(input.value.trim()); });
  if (input) input.addEventListener('keydown', function (e) { if (e.key === 'Enter') lookup(input.value.trim()); });
  document.getElementById('btnDoPrint')?.addEventListener('click', function () { window.print(); });
})();
