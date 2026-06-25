(function () {
  'use strict';

  var driversEl = document.getElementById('branchDriversList');
  var missionsEl = document.getElementById('branchAssignMissions');
  var refreshBtn = document.getElementById('branchDriversRefresh');

  function load() {
    if (!window.BranchApi) return;
    BranchApi.get('drivers').then(function (res) {
      if (!res.success) return;
      renderDrivers(res.drivers || []);
      renderMissions(res.missions || [], res.drivers || []);
    });
  }

  function renderDrivers(drivers) {
    if (!driversEl) return;
    if (!drivers.length) {
      driversEl.innerHTML = '<p class="branch-empty">—</p>';
      return;
    }
    driversEl.innerHTML = drivers.map(function (d) {
      return '<div class="branch-driver-card">' +
        '<div><strong>' + branchEsc(d.first_name + ' ' + d.last_name) + '</strong><br>' +
        '<small>' + branchEsc(d.phone || d.email || '') + '</small></div>' +
        '<div><span class="branch-badge is-info">' + (d.active_missions || 0) + ' active</span> ' +
        '<span class="branch-badge is-success">' + (d.completed_today || 0) + ' today</span></div></div>';
    }).join('');
  }

  function renderMissions(missions, drivers) {
    if (!missionsEl) return;
    if (!missions.length) {
      missionsEl.innerHTML = '<p class="branch-empty">—</p>';
      return;
    }
    var opts = drivers.map(function (d) {
      return '<option value="' + d.id + '">' + branchEsc(d.first_name + ' ' + d.last_name) + '</option>';
    }).join('');

    missionsEl.innerHTML = missions.map(function (m) {
      return '<div class="branch-assign-row" data-mission="' + m.id + '">' +
        '<strong>' + branchEsc(m.reference) + '</strong> ' +
        '<span class="branch-badge ' + branchStatusClass(m.status) + '">' + branchEsc(m.status) + '</span> ' +
        '<span>' + branchEsc(m.parcel_count) + ' parcels</span> ' +
        '<select class="branch-driver-select">' + opts + '</select> ' +
        '<button type="button" class="branch-btn branch-assign-btn">Assign</button></div>';
    }).join('');

    missionsEl.querySelectorAll('.branch-assign-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var row = btn.closest('.branch-assign-row');
        var missionId = row.getAttribute('data-mission');
        var driverId = row.querySelector('.branch-driver-select').value;
        BranchApi.post('assign_driver', { mission_id: missionId, driver_id: driverId }).then(function (r) {
          if (r.success) load();
          else alert(r.error || 'Error');
        });
      });
    });
  }

  if (refreshBtn) refreshBtn.addEventListener('click', load);
  load();
})();
