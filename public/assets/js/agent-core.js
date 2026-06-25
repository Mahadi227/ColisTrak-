(function () {
  'use strict';

  var cfg = window.__AGENT__ || {};

  window.AgentApi = {
    get: function (action, params) {
      var qs = new URLSearchParams(Object.assign({ action: action }, params || {}));
      return fetch(cfg.apiUrl + '?' + qs.toString(), { credentials: 'same-origin' }).then(function (r) { return r.json(); });
    },
    post: function (action, body) {
      return fetch(cfg.apiUrl + '?action=' + encodeURIComponent(action), {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body || {}),
      }).then(function (r) { return r.json(); });
    },
    put: function (action, body) {
      return fetch(cfg.apiUrl + '?action=' + encodeURIComponent(action), {
        method: 'PUT',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body || {}),
      }).then(function (r) { return r.json(); });
    },
  };

  window.agentEsc = function (s) {
    var d = document.createElement('div');
    d.textContent = s == null ? '' : String(s);
    return d.innerHTML;
  };

  window.agentStatusClass = function (status) {
    var s = String(status || '').toLowerCase();
    if (s === 'delivered' || s === 'completed') return 'is-success';
    if (s.indexOf('transit') >= 0 || s === 'in_progress' || s === 'scheduled') return 'is-info';
    if (s === 'pending' || s === 'processing' || s === 'received') return 'is-warn';
    if (s === 'cancelled' || s === 'returned') return 'is-danger';
    return 'is-muted';
  };

  window.agentToast = function (msg, ok) {
    var el = document.getElementById('agentToast');
    if (!el) return;
    el.textContent = msg;
    el.hidden = false;
    el.className = 'agent-toast' + (ok ? ' is-ok' : '');
    setTimeout(function () { el.hidden = true; }, 2800);
  };

  window.agentQrUrl = function (tracking) {
    return 'https://api.qrserver.com/v1/create-qr-code/?size=280x280&data=' + encodeURIComponent(tracking) + '&margin=8';
  };

  window.agentRenderBarcode = function (svg, value) {
    if (!svg || !value) return;
    var bars = '';
    var w = 2;
    for (var i = 0; i < value.length; i++) {
      var code = value.charCodeAt(i);
      if (code % 2 === 0) bars += '<rect x="' + (i * 8) + '" y="0" width="' + w + '" height="40" fill="#000"/>';
    }
    svg.setAttribute('viewBox', '0 0 ' + (value.length * 8) + ' 40');
    svg.innerHTML = bars;
  };

  window.agentParcelSummary = function (p) {
    if (!p) return '';
    return '<p><span class="agent-badge ' + agentStatusClass(p.status) + '">' + agentEsc(p.status) + '</span></p>' +
      '<p><strong>' + agentEsc(p.tracking_number) + '</strong></p>' +
      (p.barcode_value ? '<p class="agent-barcode-display">' + agentEsc(p.barcode_value) + '</p>' : '') +
      '<p>' + agentEsc(p.receiver_name) + ' · ' + agentEsc(p.receiver_phone) + '</p>' +
      '<p>' + agentEsc(p.origin_name) + ' → ' + agentEsc(p.destination_name) + '</p>';
  };

  document.addEventListener('keydown', function (e) {
    if (e.target && (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA' || e.target.tagName === 'SELECT')) {
      if (e.key !== 'Escape') return;
    }
    if (e.key === 'n' || e.key === 'N') {
      if (!e.ctrlKey && !e.metaKey) { window.location.href = 'create_parcel.php'; }
    }
    if (e.key === 'b' || e.key === 'B') {
      if (!e.ctrlKey && !e.metaKey) { window.location.href = 'barcode.php'; }
    }
    if (e.key === '/') {
      e.preventDefault();
      window.location.href = 'search_customer.php';
    }
  });
})();
