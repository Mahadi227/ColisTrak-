(function () {
  'use strict';
  var cfg = window.__WH__ || {};
  var input = document.getElementById('whOutgoingScan');
  var btn = document.getElementById('whOutgoingDispatch');
  var result = document.getElementById('whOutgoingResult');
  var summary = document.getElementById('whOutgoingSummary');
  var list = document.getElementById('whOutgoingList');
  var lastCode = '';

  function loadList() {
    WhApi.get('outgoing').then(function (res) {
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

  function dispatch() {
    var code = (input?.value || lastCode).trim();
    if (!code) return;
    WhApi.post('dispatch', { code: code }).then(function (res) {
      whToast(res.success ? (cfg.labels.dispatched_ok || 'OK') : (res.error || 'Error'), res.success);
      if (res.success) { loadList(); input?.select(); }
    });
  }

  input?.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') { lookup(input.value.trim()); dispatch(); }
  });
  btn?.addEventListener('click', dispatch);
  loadList();
})();
