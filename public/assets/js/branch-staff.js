(function () {
  'use strict';

  var search = document.getElementById('branchStaffSearch');
  var refresh = document.getElementById('branchStaffRefresh');
  var tbody = document.querySelector('#branchStaffTable tbody');

  function load() {
    if (!tbody || !window.BranchApi) return;
    tbody.innerHTML = '<tr><td colspan="6" class="branch-loading">…</td></tr>';
    BranchApi.get('staff', { q: search ? search.value : '' }).then(function (res) {
      if (!res.success || !res.rows || !res.rows.length) {
        tbody.innerHTML = '<tr><td colspan="6" class="branch-empty">—</td></tr>';
        return;
      }
      tbody.innerHTML = res.rows.map(function (r) {
        return '<tr>' +
          '<td><strong>' + branchEsc(r.first_name + ' ' + r.last_name) + '</strong></td>' +
          '<td>' + branchEsc(r.role_name) + '</td>' +
          '<td>' + branchEsc(r.email) + '</td>' +
          '<td>' + branchEsc(r.phone || '—') + '</td>' +
          '<td><span class="branch-badge ' + branchStatusClass(r.status) + '">' + branchEsc(r.status) + '</span></td>' +
          '<td>' + branchEsc(r.last_login_at || '—') + '</td></tr>';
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
