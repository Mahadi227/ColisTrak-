(function () {
  'use strict';

  var cfg = window.__WH__ || {};

  window.WhApi = {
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

  window.whEsc = function (s) {
    var d = document.createElement('div');
    d.textContent = s == null ? '' : String(s);
    return d.innerHTML;
  };

  window.whStatusClass = function (status) {
    var s = String(status || '').toLowerCase();
    if (s === 'delivered' || s === 'loaded' || s === 'sorted') return 'is-success';
    if (s.indexOf('transit') >= 0 || s === 'assigned' || s === 'in_warehouse') return 'is-info';
    if (s === 'pending' || s === 'processing' || s === 'received' || s === 'received_at_agency') return 'is-warn';
    if (s === 'cancelled' || s === 'returned' || s === 'damaged') return 'is-danger';
    return 'is-muted';
  };

  window.whToast = function (msg, ok) {
    var el = document.getElementById('whToast');
    if (!el) return;
    el.textContent = msg;
    el.hidden = false;
    el.className = 'wh-toast' + (ok ? ' is-ok' : '');
    setTimeout(function () { el.hidden = true; }, 2800);
  };

  window.whQrUrl = function (tracking) {
    return 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' + encodeURIComponent(tracking) + '&margin=6';
  };

  window.whRenderBarcode = function (svg, value) {
    if (!svg || !value) return;
    var bars = '';
    for (var i = 0; i < value.length; i++) {
      if (value.charCodeAt(i) % 2 === 0) {
        bars += '<rect x="' + (i * 8) + '" y="0" width="2" height="40" fill="#000"/>';
      }
    }
    svg.setAttribute('viewBox', '0 0 ' + (value.length * 8) + ' 40');
    svg.innerHTML = bars;
  };

  window.whParcelSummary = function (p) {
    if (!p) return '';
    return '<p><span class="wh-badge ' + whStatusClass(p.status) + '">' + whEsc(p.status) + '</span></p>' +
      '<p><strong>' + whEsc(p.tracking_number) + '</strong></p>' +
      (p.slot_name ? '<p>' + whEsc(p.zone_name) + ' / ' + whEsc(p.slot_name) + '</p>' : '') +
      '<p>' + whEsc(p.receiver_name) + '</p>' +
      (p.destination_name ? '<p>→ ' + whEsc(p.destination_name) + '</p>' : '');
  };

  window.whRenderParcelTable = function (items, labels) {
    if (!items || !items.length) return '<p class="wh-muted">' + whEsc(labels.no_data || 'No data') + '</p>';
    var html = '<table class="wh-table"><thead><tr>' +
      '<th>' + whEsc(labels.tracking || 'Tracking') + '</th>' +
      '<th>' + whEsc(labels.recipient || 'Recipient') + '</th>' +
      '<th>' + whEsc(labels.destination || 'Destination') + '</th>' +
      '<th>' + whEsc(labels.status || 'Status') + '</th></tr></thead><tbody>';
    items.forEach(function (p) {
      html += '<tr><td><code>' + whEsc(p.tracking_number) + '</code></td>' +
        '<td>' + whEsc(p.receiver_name) + '</td>' +
        '<td>' + whEsc(p.destination_name) + '</td>' +
        '<td><span class="wh-badge ' + whStatusClass(p.status) + '">' + whEsc(p.status) + '</span></td></tr>';
    });
    return html + '</tbody></table>';
  };

  document.addEventListener('keydown', function (e) {
    if (e.target && (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA' || e.target.tagName === 'SELECT')) {
      if (e.key !== 'Escape') return;
    }
    var key = e.key.toUpperCase();
    var map = { I: 'incoming.php', O: 'outgoing.php', B: 'barcode_scanner.php', Q: 'qr_scanner.php' };
    if (map[key] && !e.ctrlKey && !e.metaKey && !e.altKey) {
      var link = document.querySelector('.wh-nav-link[data-hotkey="' + key + '"]');
      if (link) { e.preventDefault(); window.location.href = link.getAttribute('href'); }
    }
  });
})();
