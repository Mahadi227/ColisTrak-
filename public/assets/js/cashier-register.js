(function () {
  'use strict';
  document.getElementById('openRegisterForm')?.addEventListener('submit', function (e) {
    e.preventDefault();
    CashierApi.post('open_register', Object.fromEntries(new FormData(e.target))).then(function (res) {
      if (res.success) location.reload();
      else cashierToast(res.error || 'Error', false);
    });
  });
})();
