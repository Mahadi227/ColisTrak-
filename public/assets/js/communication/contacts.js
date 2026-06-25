(function () {
    'use strict';

    var mount = document.getElementById('uccContactsMount');
    if (!mount) return;

    UCC.fetch('contacts', { params: { q: '' } }).then(function (res) {
        if (!res.success || !res.data) {
            mount.innerHTML = '<p class="ucc-empty">' + UCC.label('comm_error') + '</p>';
            return;
        }
        mount.innerHTML = res.data.map(function (c) {
            return '<div class="ucc-contact-row"><div><strong>' + escapeHtml(c.name) + '</strong><br>' +
                '<small>' + escapeHtml(c.type) + ' · ' + escapeHtml(c.role || c.phone || c.email || '') + '</small></div></div>';
        }).join('');
    });

    function escapeHtml(v) {
        var d = document.createElement('div');
        d.textContent = v == null ? '' : String(v);
        return d.innerHTML;
    }
})();
