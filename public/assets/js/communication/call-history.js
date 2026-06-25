(function () {
    'use strict';

    var tbody = document.querySelector('#uccHistoryTable tbody');
    if (!tbody) return;

    function escapeHtml(v) {
        var d = document.createElement('div');
        d.textContent = v == null ? '' : String(v);
        return d.innerHTML;
    }

    function formatDuration(sec) {
        if (!sec) return '—';
        var m = Math.floor(sec / 60);
        var s = sec % 60;
        return m + ':' + String(s).padStart(2, '0');
    }

    UCC.fetch('call_history').then(function (res) {
        if (!res.success || !res.data || !res.data.length) {
            tbody.innerHTML = '<tr><td colspan="5" class="ucc-empty">—</td></tr>';
            return;
        }
        tbody.innerHTML = res.data.map(function (row) {
            return '<tr><td>' + escapeHtml(row.peer_name) + ' <small>(' + escapeHtml(row.direction) + ')</small></td>' +
                '<td>' + escapeHtml(row.call_type) + '</td>' +
                '<td><span class="ucc-badge">' + escapeHtml(row.status) + '</span></td>' +
                '<td>' + formatDuration(row.duration_sec) + '</td>' +
                '<td>' + escapeHtml(row.started_at || '') + '</td></tr>';
        }).join('');
    });
})();
