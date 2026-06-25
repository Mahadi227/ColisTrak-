(function () {
  'use strict';
  var input = document.getElementById('barcodeInput');
  var result = document.getElementById('barcodeResult');
  var summary = document.getElementById('barcodeSummary');
  var link = document.getElementById('barcodeHistoryLink');

  function lookup(code) {
    if (!code) return;
    AgentApi.get('lookup', { code: code }).then(function (res) {
      if (!res.success) { result.hidden = true; agentToast(res.error || 'Not found', false); return; }
      result.hidden = false;
      summary.innerHTML = agentParcelSummary(res.parcel);
      link.href = 'parcel_history.php?code=' + encodeURIComponent(res.parcel.tracking_number);
    });
  }

  input?.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') { lookup(input.value.trim()); input.select(); }
  });
})();
