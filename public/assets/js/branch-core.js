(function () {
  'use strict';

  var cfg = window.__BRANCH__ || {};
  var apiUrl = cfg.apiUrl || '';

  window.BranchApi = {
    get: function (action, params) {
      var qs = new URLSearchParams(Object.assign({ action: action }, params || {}));
      return fetch(apiUrl + '?' + qs.toString(), { credentials: 'same-origin' })
        .then(function (r) { return r.json(); });
    },
    post: function (action, body) {
      return fetch(apiUrl + '?action=' + encodeURIComponent(action), {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body || {}),
      }).then(function (r) { return r.json(); });
    },
  };

  var toggle = document.getElementById('branchMenuToggle');
  var sidebar = document.getElementById('branchSidebar');
  if (toggle && sidebar) {
    toggle.addEventListener('click', function () {
      sidebar.classList.toggle('is-open');
    });
  }

  window.branchEsc = function (s) {
    var d = document.createElement('div');
    d.textContent = s == null ? '' : String(s);
    return d.innerHTML;
  };

  window.branchStatusClass = function (status) {
    var s = String(status || '').toLowerCase();
    if (s === 'delivered' || s === 'completed' || s === 'active') return 'is-success';
    if (s.indexOf('transit') >= 0 || s === 'in_progress' || s === 'scheduled') return 'is-info';
    if (s === 'pending' || s === 'processing') return 'is-warn';
    if (s === 'cancelled' || s === 'returned' || s === 'suspended') return 'is-danger';
    return 'is-muted';
  };
})();
