(function () {
  'use strict';
  var cfg = window.__WH__ || {};
  var input = document.getElementById('whLoadScan');
  var btn = document.getElementById('whLoadAdd');
  var list = document.getElementById('whLoadList');

  function loadQueue() {
    WhApi.get('loading_queue').then(function (res) {
      if (!res.success) return;
      if (!res.items.length) {
        list.innerHTML = '<p class="wh-muted">—</p>';
        return;
      }
      var html = '<table class="wh-table"><thead><tr><th>Tracking</th><th>Recipient</th><th>Weight</th><th></th></tr></thead><tbody>';
      res.items.forEach(function (q) {
        html += '<tr><td><code>' + whEsc(q.tracking_number) + '</code></td>' +
          '<td>' + whEsc(q.receiver_name) + '</td>' +
          '<td>' + whEsc(q.weight_kg) + '</td>' +
          '<td><button type="button" class="wh-btn wh-btn--primary wh-load-done" data-id="' + q.id + '">Loaded</button></td></tr>';
      });
      list.innerHTML = html + '</tbody></table>';
      list.querySelectorAll('.wh-load-done').forEach(function (b) {
        b.addEventListener('click', function () {
          WhApi.put('mark_loaded', { queue_id: parseInt(b.getAttribute('data-id'), 10) }).then(function (r) {
            if (r.success) loadQueue();
          });
        });
      });
    });
  }

  function addLoad() {
    var code = input?.value.trim();
    if (!code) return;
    WhApi.post('loading_queue', { code: code }).then(function (res) {
      whToast(res.success ? 'Added' : (res.error || 'Error'), res.success);
      if (res.success) { loadQueue(); input?.select(); }
    });
  }

  input?.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') addLoad();
  });
  btn?.addEventListener('click', addLoad);
  loadQueue();
})();
