(function () {
  'use strict';
  var cfg = window.__WH__ || {};
  var input = document.getElementById('whIncomingScan');
  var btn = document.getElementById('whIncomingReceive');
  var result = document.getElementById('whIncomingResult');
  var summary = document.getElementById('whIncomingSummary');
  var list = document.getElementById('whIncomingList');
  var lastCode = '';

  function loadList() {
    WhApi.get('incoming').then(function (res) {
      if (!res.success) return;
      list.innerHTML = whRenderParcelTable(res.items, cfg.labels);
    });
  }

  function lookup(code) {
    lastCode = code;
    WhApi.get('lookup', { code: code }).then(function (res) {
      if (!res.success) { result.hidden = true; whToast(res.error || 'Not found', false); return; }
      result.hidden = false;
      summary.innerHTML = whParcelSummary(res.parcel);
    });
  }

  function receive() {
    var code = (input?.value || lastCode).trim();
    if (!code) return;
    WhApi.post('receive', { code: code }).then(function (res) {
      whToast(res.success ? (cfg.labels.received_ok || 'OK') : (res.error || 'Error'), res.success);
      if (res.success) { loadList(); input?.select(); }
    });
  }

  input?.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') { lookup(input.value.trim()); receive(); }
  });
  btn?.addEventListener('click', receive);
  loadList();
})();
