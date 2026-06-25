(function () {
  'use strict';

  var search = document.getElementById('branchCustomerSearch');
  var refresh = document.getElementById('branchCustomersRefresh');
  var tbody = document.querySelector('#branchCustomersTable tbody');

  function load() {
    if (!tbody || !window.BranchApi) return;
    BranchApi.get('customers', { q: search ? search.value : '' }).then(function (res) {
      if (!res.success || !res.rows || !res.rows.length) {
        tbody.innerHTML = '<tr><td colspan="6" class="branch-empty">—</td></tr>';
        return;
      }
      tbody.innerHTML = res.rows.map(function (r) {
        return '<tr>' +
          '<td>' + branchEsc(r.customer_code || '—') + '</td>' +
          '<td><strong>' + branchEsc(r.full_name) + '</strong></td>' +
          '<td>' + branchEsc(r.phone) + '</td>' +
          '<td>' + branchEsc(r.email || '—') + '</td>' +
          '<td>' + branchEsc(r.shipment_count) + '</td>' +
          '<td><span class="branch-badge ' + branchStatusClass(r.status) + '">' + branchEsc(r.status) + '</span></td></tr>';
      }).join('');
    });
  }

  if (search) search.addEventListener('input', debounce(load, 300));
  if (refresh) refresh.addEventListener('click', load);
  load();

  function debounce(fn, ms) {
    var t;
    return function () { clearTimeout(t); t = setTimeout(fn, ms); };
  }
})();
