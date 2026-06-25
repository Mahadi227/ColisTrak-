(function () {
  'use strict';
  var input = document.getElementById('whSortScan');
  var lane = document.getElementById('whSortLane');
  var btn = document.getElementById('whSortAdd');
  var list = document.getElementById('whSortList');

  function loadQueue() {
    WhApi.get('sort_queue').then(function (res) {
      if (!res.success) return;
      if (!res.items.length) {
        list.innerHTML = '<p class="wh-muted">—</p>';
        return;
      }
      var html = '<table class="wh-table"><thead><tr><th>Lane</th><th>Tracking</th><th>Recipient</th><th></th></tr></thead><tbody>';
      res.items.forEach(function (q) {
        html += '<tr><td><strong>' + whEsc(q.sort_lane) + '</strong></td>' +
          '<td><code>' + whEsc(q.tracking_number) + '</code></td>' +
          '<td>' + whEsc(q.receiver_name) + '</td>' +
          '<td><button type="button" class="wh-btn wh-sort-done" data-id="' + q.id + '">✓</button></td></tr>';
      });
      list.innerHTML = html + '</tbody></table>';
      list.querySelectorAll('.wh-sort-done').forEach(function (b) {
        b.addEventListener('click', function () {
          WhApi.put('sort_complete', { queue_id: parseInt(b.getAttribute('data-id'), 10) }).then(function (r) {
            if (r.success) loadQueue();
          });
        });
      });
    });
  }

  function addSort() {
    var code = input?.value.trim();
    if (!code) return;
    WhApi.post('sort_queue', { code: code, lane: lane?.value || 'A' }).then(function (res) {
      whToast(res.success ? 'Queued' : (res.error || 'Error'), res.success);
      if (res.success) { loadQueue(); input?.select(); }
    });
  }

  input?.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') addSort();
  });
  btn?.addEventListener('click', addSort);
  loadQueue();
})();
