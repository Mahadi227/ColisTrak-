(function () {
  'use strict';
  var tracking = document.getElementById('payTracking');
  var card = document.getElementById('payParcelCard');
  var success = document.getElementById('paySuccess');

  function lookup() {
    var code = tracking.value.trim();
    if (!code) return;
    CashierApi.get('lookup_parcel', { code: code }).then(function (res) {
      if (!res.success) { cashierToast(res.error || 'Not found', false); return; }
      var p = res.parcel;
      document.getElementById('payParcelId').value = p.id;
      document.getElementById('payAmount').value = p.amount_due > 0 ? p.amount_due : '';
      document.getElementById('payParcelInfo').innerHTML =
        '<p><strong>' + cashierEsc(p.tracking_number) + '</strong></p>' +
        '<p>' + cashierEsc(p.receiver_name) + '</p>' +
        '<p>' + cashierEsc(p.payment_status) + ' · delivery: ' + cashierEsc(p.delivery_status) + ' (read-only)</p>';
      card.hidden = false;
    });
  }

  document.getElementById('payLookupBtn')?.addEventListener('click', lookup);
  tracking?.addEventListener('keydown', function (e) { if (e.key === 'Enter') lookup(); });

  document.getElementById('paySubmitBtn')?.addEventListener('click', function () {
    CashierApi.post('receive_payment', {
      parcel_id: document.getElementById('payParcelId').value,
      amount: document.getElementById('payAmount').value,
      method: document.getElementById('payMethod').value,
      transaction_ref: document.getElementById('payTxnRef').value,
    }).then(function (res) {
      if (!res.success) { cashierToast(res.error || 'Error', false); return; }
      card.hidden = true;
      success.hidden = false;
      document.getElementById('paySuccessRef').textContent = res.reference;
      document.getElementById('payReceiptLink').href = 'receipts.php?payment_id=' + res.payment_id;
      document.getElementById('payInvoiceLink').href = 'invoices.php?payment_id=' + res.payment_id;
      cashierToast(window.__CASHIER__.labels.payment_received, true);
    });
  });
})();
