(function () {
    'use strict';

    var list = document.getElementById('uccVideoContacts');
    var search = document.getElementById('uccVideoSearch');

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
            return '<li><button type="button" class="ucc-dial-btn is-video" data-id="' + c.id + '" data-name="' + escapeHtml(c.name) + '">' +
                '<strong><i class="fa-solid fa-video"></i> ' + escapeHtml(c.name) + '</strong>' +
                '<span>' + escapeHtml(c.type) + '</span></button></li>';
        }).join('');
        list.querySelectorAll('.is-video').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = parseInt(btn.getAttribute('data-id'), 10);
                if (!UCC.WebRTC) return;
                UCC.WebRTC.initiate(id, 'video').catch(function () {});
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
})();
