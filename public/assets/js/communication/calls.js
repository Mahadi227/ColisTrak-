(function () {
    'use strict';

    var list = document.getElementById('uccDialContacts');
    var search = document.getElementById('uccDialSearch');

    function escapeHtml(v) {
        var d = document.createElement('div');
        d.textContent = v == null ? '' : String(v);
        return d.innerHTML;
    }

    function render(contacts) {
        if (!list) return;
        if (!contacts.length) {
            list.innerHTML = '<li class="ucc-empty">' + UCC.label('comm_no_threads') + '</li>';
            return;
        }
        list.innerHTML = contacts.map(function (c) {
            return '<li><button type="button" class="ucc-dial-btn" data-id="' + c.id + '" data-name="' + escapeHtml(c.name) + '">' +
                '<strong>' + escapeHtml(c.name) + '</strong>' +
                '<span>' + escapeHtml(c.type) + (c.phone ? ' · ' + escapeHtml(c.phone) : '') + '</span></button></li>';
        }).join('');
        list.querySelectorAll('.ucc-dial-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = parseInt(btn.getAttribute('data-id'), 10);
                var name = btn.getAttribute('data-name');
                if (!UCC.WebRTC) return;
                UCC.WebRTC.initiate(id, 'audio').then(function () {
                    var info = document.getElementById('uccActiveCallInfo');
                    var no = document.getElementById('uccNoActiveCall');
                    var peer = document.getElementById('uccActivePeer');
                    if (info) info.hidden = false;
                    if (no) no.hidden = true;
                    if (peer) peer.textContent = name;
                }).catch(function () {});
            });
        });
    }

    function load(q) {
        UCC.fetch('contacts', { params: { q: q || '' } }).then(function (res) {
            if (res.success) render(res.data || []);
        });
    }

    if (search) {
        var t;
        search.addEventListener('input', function () {
            clearTimeout(t);
            t = setTimeout(function () { load(search.value); }, 300);
        });
    }

    load('');

    document.addEventListener('call:active', function (ev) {
        var d = ev.detail || {};
        var info = document.getElementById('uccActiveCallInfo');
        var no = document.getElementById('uccNoActiveCall');
        var peer = document.getElementById('uccActivePeer');
        var st = document.getElementById('uccActiveStatus');
        if (info) info.hidden = false;
        if (no) no.hidden = true;
        if (peer) peer.textContent = d.peer_name || '';
        if (st) st.textContent = UCC.label('comm_call_active');
    });

    document.addEventListener('call:ended', function () {
        var info = document.getElementById('uccActiveCallInfo');
        var no = document.getElementById('uccNoActiveCall');
        if (info) info.hidden = true;
        if (no) no.hidden = false;
    });
})();
