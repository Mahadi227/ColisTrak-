(function () {
  'use strict';
  document.getElementById('closeRegisterForm')?.addEventListener('submit', function (e) {
    e.preventDefault();
    CashierApi.post('close_register', Object.fromEntries(new FormData(e.target))).then(function (res) {
      if (!res.success) { cashierToast(res.error || 'Error', false); return; }
      var el = document.getElementById('closeResult');
      el.hidden = false;
      var s = res.session;
      el.innerHTML = '<p><strong>Closed</strong></p><p>Expected: ' + cashierEsc(s.expected_cash) +
        ' · Counted: ' + cashierEsc(s.closing_cash) + ' · Variance: ' + cashierEsc(s.variance) + '</p>';
      cashierToast('OK', true);
    });
  });
})();
