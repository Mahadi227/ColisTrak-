(function () {
  'use strict';
  var tbody = document.querySelector('#paymentHistoryTable tbody');
  function load(q) {
    CashierApi.get('payment_history', { q: q || '' }).then(function (res) {
      if (!res.rows || !res.rows.length) {
        tbody.innerHTML = '<tr><td colspan="6">—</td></tr>';
        return;
      }
      tbody.innerHTML = res.rows.map(function (p) {
        return '<tr><td><strong>' + cashierEsc(p.reference) + '</strong></td><td>' + cashierEsc(p.amount) +
          '</td><td>' + cashierEsc(p.method) + '</td><td>' + cashierEsc(p.status) + '</td><td>' + cashierEsc(p.created_at) +
          '</td><td><a href="receipts.php?payment_id=' + p.id + '">Receipt</a></td></tr>';
      }).join('');
    });
  }
  var search = document.getElementById('historySearch');
  search?.addEventListener('input', debounce(function () { load(search.value.trim()); }, 250));
  document.getElementById('historyRefresh')?.addEventListener('click', function () { load(search ? search.value : ''); });
  load('');
  function debounce(fn, ms) { var t; return function () { clearTimeout(t); t = setTimeout(fn, ms); }; }
})();
