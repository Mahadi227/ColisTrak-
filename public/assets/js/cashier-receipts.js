(function () {
  'use strict';
  function load(id) {
    CashierApi.get('payment_detail', { payment_id: id }).then(function (res) {
      if (!res.success) { cashierToast(res.error || 'Not found', false); return; }
      var p = res.payment;
      var doc = document.getElementById('receiptPrint');
      doc.hidden = false;
      var html = '';
      html += '<dt>Reference</dt><dd>' + cashierEsc(p.reference) + '</dd>';
      html += '<dt>Amount</dt><dd>' + cashierEsc(p.amount) + '</dd>';
      html += '<dt>Method</dt><dd>' + cashierEsc(p.method) + '</dd>';
      html += '<dt>Date</dt><dd>' + cashierEsc(p.paid_at || p.created_at) + '</dd>';
      if (p.receipt) html += '<dt>Receipt #</dt><dd>' + cashierEsc(p.receipt.receipt_number) + '</dd>';
      if (p.items) p.items.forEach(function (it) {
        html += '<dt>Parcel</dt><dd>' + cashierEsc(it.tracking_number) + '</dd>';
      });
      document.getElementById('receiptFields').innerHTML = html;
    });
  }
  var search = document.getElementById('receiptSearch');
  document.getElementById('receiptLoadBtn')?.addEventListener('click', function () { load(search.value.trim()); });
  document.getElementById('receiptPrintBtn')?.addEventListener('click', function () { window.print(); });
  if (search && search.value) load(search.value);
})();
