(function () {
  'use strict';

  var mapEl = document.getElementById('branchMap');
  var fleetEl = document.getElementById('branchMapFleet');
  if (!mapEl || typeof maplibregl === 'undefined') return;

  var lat = parseFloat(mapEl.getAttribute('data-lat')) || 5.36;
  var lng = parseFloat(mapEl.getAttribute('data-lng')) || -4.01;
  var key = mapEl.getAttribute('data-maptiler') || '';

  var style = key
    ? 'https://api.maptiler.com/maps/streets-v2/style.json?key=' + encodeURIComponent(key)
    : {
      version: 8,
      sources: {
        osm: {
          type: 'raster',
          tiles: ['https://tile.openstreetmap.org/{z}/{x}/{y}.png'],
          tileSize: 256,
        },
      },
      layers: [{ id: 'osm', type: 'raster', source: 'osm' }],
    };

  var map = new maplibregl.Map({
    container: mapEl,
    style: style,
    center: [lng, lat],
    zoom: 13,
  });

  map.addControl(new maplibregl.NavigationControl(), 'top-right');

  new maplibregl.Marker({ color: '#0d9488' })
    .setLngLat([lng, lat])
    .setPopup(new maplibregl.Popup().setHTML('<strong>Branch</strong>'))
    .addTo(map);

  function loadFleet() {
    if (!window.BranchApi) return;
    BranchApi.get('live_map').then(function (res) {
      if (!res.success || !res.vehicles) return;
      if (fleetEl) {
        fleetEl.innerHTML = res.vehicles.map(function (v) {
          return '<span class="branch-badge is-info" style="margin-right:6px">' +
            branchEsc(v.registration_number) + ' · ' + branchEsc(v.status) + '</span>';
        }).join('') || '—';
      }
      res.vehicles.forEach(function (v, i) {
        var vlat = parseFloat(v.latitude) || lat;
        var vlng = parseFloat(v.longitude) || lng;
        var offset = (i + 1) * 0.002;
        new maplibregl.Marker({ color: '#2563eb' })
          .setLngLat([vlng + offset, vlat + offset])
          .setPopup(new maplibregl.Popup().setHTML(
            '<strong>' + branchEsc(v.registration_number) + '</strong><br>' + branchEsc(v.type)
          ))
          .addTo(map);
      });
    });
  }

  map.on('load', loadFleet);
})();
