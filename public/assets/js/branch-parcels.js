(function () {
  'use strict';

  var search = document.getElementById('branchParcelSearch');
  var status = document.getElementById('branchParcelStatus');
  var refresh = document.getElementById('branchParcelsRefresh');
  var tbody = document.querySelector('#branchParcelsTable tbody');

  function load() {
    if (!tbody || !window.BranchApi) return;
    BranchApi.get('parcels', {
      q: search ? search.value : '',
      status: status ? status.value : 'all',
    }).then(function (res) {
      if (!res.success || !res.rows || !res.rows.length) {
        tbody.innerHTML = '<tr><td colspan="5" class="branch-empty">—</td></tr>';
        return;
      }
      tbody.innerHTML = res.rows.map(function (r) {
        return '<tr>' +
          '<td><strong>' + branchEsc(r.tracking_number) + '</strong></td>' +
          '<td><span class="branch-badge ' + branchStatusClass(r.status) + '">' + branchEsc(r.status) + '</span></td>' +
          '<td>' + branchEsc(r.recipient_name) + '</td>' +
          '<td>' + branchEsc(r.origin_name) + ' → ' + branchEsc(r.destination_name) + '</td>' +
          '<td>' + branchEsc(r.updated_at) + '</td></tr>';
      }).join('');
    });
  }

  if (search) search.addEventListener('input', debounce(load, 300));
  if (status) status.addEventListener('change', load);
  if (refresh) refresh.addEventListener('click', load);
  load();

  function debounce(fn, ms) {
    var t;
    return function () { clearTimeout(t); t = setTimeout(fn, ms); };
  }
})();
