(function () {
  'use strict';
  var list = document.getElementById('refundList');
  var dialog = document.getElementById('refundDialog');
  function load() {
    var status = document.getElementById('refundFilter').value;
    CashierApi.get('refund_requests', { status: status }).then(function (res) {
      if (!res.rows || !res.rows.length) { list.innerHTML = '<p class="cashier-muted">—</p>'; return; }
      list.innerHTML = res.rows.map(function (r) {
        return '<div class="cashier-card"><strong>' + cashierEsc(r.payment_reference) + '</strong> ' +
          cashierEsc(r.amount) + ' — <em>' + cashierEsc(r.status) + '</em><br>' + cashierEsc(r.reason) + '</div>';
      }).join('');
    });
  }
  document.getElementById('refundNewBtn')?.addEventListener('click', function () { dialog.showModal(); });
  document.getElementById('refundCancel')?.addEventListener('click', function () { dialog.close(); });
  document.getElementById('refundFilter')?.addEventListener('change', load);
  document.getElementById('refundForm')?.addEventListener('submit', function (e) {
    e.preventDefault();
    CashierApi.post('refund_request', Object.fromEntries(new FormData(e.target))).then(function (res) {
      if (res.success) { dialog.close(); e.target.reset(); load(); cashierToast('OK', true); }
      else cashierToast(res.error || 'Error', false);
    });
  });
  load();
})();
