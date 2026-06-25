(function () {
  'use strict';
  var cfg = window.__WH__ || {};
  var input = document.getElementById('whBarcodeInput');
  var result = document.getElementById('whBarcodeResult');
  var summary = document.getElementById('whBarcodeSummary');
  var svg = document.getElementById('whBarcodeSvg');
  var slotSel = document.getElementById('whBarcodeSlot');
  var btnReceive = document.getElementById('whBarcodeReceive');
  var btnAssign = document.getElementById('whBarcodeAssign');
  var lastCode = '';

  WhApi.get('slots').then(function (res) {
    if (!res.success || !slotSel) return;
    res.items.forEach(function (s) {
      var opt = document.createElement('option');
      opt.value = s.id;
      opt.textContent = (s.warehouse_name || '') + ' / ' + (s.zone_name || '') + ' / ' + s.name;
      slotSel.appendChild(opt);
    });
  });

  function lookup(code) {
    lastCode = code;
    WhApi.get('lookup', { code: code }).then(function (res) {
      if (!res.success) { result.hidden = true; whToast(res.error || 'Not found', false); return; }
      result.hidden = false;
      var bc = res.parcel.barcode_value || res.parcel.tracking_number;
      whRenderBarcode(svg, bc);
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

  btnAssign?.addEventListener('click', function () {
    var code = (input?.value || lastCode).trim();
    var slotId = parseInt(slotSel?.value || '0', 10);
    if (!code || !slotId) return;
    WhApi.post('assign_slot', { code: code, slot_id: slotId }).then(function (res) {
      whToast(res.success ? cfg.labels.slot_assigned : (res.error || 'Error'), res.success);
    });
  });
})();
