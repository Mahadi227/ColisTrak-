(function () {
  'use strict';
  var grid = document.getElementById('whMapGrid');

  WhApi.get('map').then(function (res) {
    if (!res.success || !res.items.length) {
      grid.innerHTML = '<p class="wh-muted">No warehouse data. Provision warehouse from admin.</p>';
      return;
    }

    var byWh = {};
    res.items.forEach(function (row) {
      var whId = row.warehouse_id || 0;
      if (!byWh[whId]) byWh[whId] = { name: row.warehouse_name, zones: {} };
      var zId = row.zone_id || 0;
      if (!zId) return;
      if (!byWh[whId].zones[zId]) byWh[whId].zones[zId] = { name: row.zone_name, slots: [] };
      if (row.slot_id) {
        byWh[whId].zones[zId].slots.push(row);
      }
    });

    var html = '';
    Object.keys(byWh).forEach(function (whKey) {
      var wh = byWh[whKey];
      html += '<div class="wh-map-warehouse"><h3>' + whEsc(wh.name) + '</h3><div class="wh-map-zones">';
      Object.keys(wh.zones).forEach(function (zKey) {
        var zone = wh.zones[zKey];
        html += '<div class="wh-map-zone"><h4>' + whEsc(zone.name) + '</h4><div class="wh-slot-grid">';
        zone.slots.forEach(function (s) {
          var occ = s.tracking_number ? ' is-occupied' : ' is-empty';
          var title = s.tracking_number ? s.tracking_number : 'empty';
          html += '<div class="wh-slot' + occ + '" title="' + whEsc(title) + '">' + whEsc((s.slot_name || '').slice(-3)) + '</div>';
        });
        html += '</div></div>';
      });
      html += '</div></div>';
    });
    grid.innerHTML = html;
  });
})();
