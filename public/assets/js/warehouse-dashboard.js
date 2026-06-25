(function () {
  'use strict';
  var input = document.getElementById('whDashScan');
  var result = document.getElementById('whDashResult');
  var summary = document.getElementById('whDashSummary');
  var cfg = window.__WH__ || {};

  function lookup(code) {
    if (!code) return;
    WhApi.get('lookup', { code: code }).then(function (res) {
      if (!res.success) { result.hidden = true; whToast(res.error || 'Not found', false); return; }
      result.hidden = false;
      summary.innerHTML = whParcelSummary(res.parcel);
    });
  }

  input?.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') { lookup(input.value.trim()); input.select(); }
  });
})();
