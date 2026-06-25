(function () {
  'use strict';
  var cfg = window.__CASHIER__ || {};
  window.CashierApi = {
    get: function (action, params) {
      var qs = new URLSearchParams(Object.assign({ action: action }, params || {}));
      return fetch(cfg.apiUrl + '?' + qs.toString(), { credentials: 'same-origin' }).then(function (r) { return r.json(); });
    },
    post: function (action, body) {
      return fetch(cfg.apiUrl + '?action=' + encodeURIComponent(action), {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body || {}),
      }).then(function (r) { return r.json(); });
    },
  };
  window.cashierEsc = function (s) {
    var d = document.createElement('div');
    d.textContent = s == null ? '' : String(s);
    return d.innerHTML;
  };
  window.cashierToast = function (msg, ok) {
    var el = document.getElementById('cashierToast');
    if (!el) return;
    el.textContent = msg;
    el.hidden = false;
    el.className = 'cashier-toast' + (ok ? ' is-ok' : '');
    setTimeout(function () { el.hidden = true; }, 2800);
  };
  document.addEventListener('keydown', function (e) {
    if (e.target && ['INPUT', 'TEXTAREA', 'SELECT'].indexOf(e.target.tagName) >= 0 && e.key !== 'Escape') return;
    if (e.key === 'p' || e.key === 'P') location.href = 'receive_payments.php';
    if (e.key === 'h' || e.key === 'H') location.href = 'payment_history.php';
  });
})();
