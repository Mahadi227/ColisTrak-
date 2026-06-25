(function () {
  'use strict';

  var status = document.getElementById('branchShipmentStatus');
  var refresh = document.getElementById('branchShipmentsRefresh');
  var tbody = document.querySelector('#branchShipmentsTable tbody');

  function load() {
    if (!tbody || !window.BranchApi) return;
    BranchApi.get('shipments', { status: status ? status.value : 'all' }).then(function (res) {
      if (!res.success || !res.rows || !res.rows.length) {
        tbody.innerHTML = '<tr><td colspan="6" class="branch-empty">—</td></tr>';
        return;
      }
      tbody.innerHTML = res.rows.map(function (r) {
        return '<tr>' +
          '<td><strong>' + branchEsc(r.reference) + '</strong></td>' +
          '<td><span class="branch-badge ' + branchStatusClass(r.status) + '">' + branchEsc(r.status) + '</span></td>' +
          '<td>' + branchEsc(r.driver_name || '—') + '</td>' +
          '<td>' + branchEsc(r.vehicle_reg || '—') + '</td>' +
          '<td>' + branchEsc(r.parcel_count) + '</td>' +
          '<td>' + branchEsc(r.origin_name) + ' → ' + branchEsc(r.destination_name) + '</td></tr>';
      }).join('');
    });
  }

  if (status) status.addEventListener('change', load);
  if (refresh) refresh.addEventListener('click', load);
  load();
})();
