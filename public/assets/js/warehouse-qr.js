(function () {
  'use strict';
  var cfg = window.__WH__ || {};
  var input = document.getElementById('whQrInput');
  var result = document.getElementById('whQrResult');
  var preview = document.getElementById('whQrPreview');
  var summary = document.getElementById('whQrSummary');
  var btnReceive = document.getElementById('whQrReceive');
  var lastCode = '';

  function lookup(code) {
    lastCode = code;
    WhApi.get('lookup', { code: code }).then(function (res) {
      if (!res.success) { result.hidden = true; whToast(res.error || 'Not found', false); return; }
      result.hidden = false;
      preview.innerHTML = '<img src="' + whQrUrl(res.parcel.tracking_number) + '" alt="QR">';
      summary.innerHTML = whParcelSummary(res.parcel);
    });
  }

  input?.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') { lookup(input.value.trim()); input.select(); }
  });

  btnReceive?.addEventListener('click', function () {
    var code = (input?.value || lastCode).trim();
    if (!code) return;
    WhApi.post('receive', { code: code }).then(function (res) {
      whToast(res.success ? cfg.labels.received_ok : (res.error || 'Error'), res.success);
    });
  });
})();
