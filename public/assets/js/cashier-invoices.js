(function () {
  'use strict';
  function generate(id) {
    CashierApi.post('generate_invoice', { payment_id: id }).then(function (res) {
      if (!res.success) { cashierToast(res.error || 'Error', false); return; }
      return CashierApi.get('payment_detail', { payment_id: id });
    }).then(function (res) {
      if (!res || !res.success) return;
      var p = res.payment;
      document.getElementById('invoiceDoc').hidden = false;
      var html = '';
      html += '<dt>Invoice #</dt><dd>' + cashierEsc(p.invoice ? p.invoice.invoice_number : '') + '</dd>';
      html += '<dt>Payment</dt><dd>' + cashierEsc(p.reference) + '</dd>';
      html += '<dt>Total</dt><dd>' + cashierEsc(p.amount) + '</dd>';
      html += '<dt>Date</dt><dd>' + cashierEsc(p.paid_at || p.created_at) + '</dd>';
      document.getElementById('invoiceFields').innerHTML = html;
    });
  }
  var input = document.getElementById('invoicePaymentId');
  document.getElementById('invoiceGenBtn')?.addEventListener('click', function () { generate(input.value); });
  document.getElementById('invoicePrintBtn')?.addEventListener('click', function () { window.print(); });
  if (input && input.value) generate(input.value);
})();
