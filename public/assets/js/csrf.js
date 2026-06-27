(function () {
    'use strict';

    function readToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') || '' : '';
    }

    window.ColisTrak = window.ColisTrak || {};
    ColisTrak.csrfToken = readToken;

    var nativeFetch = window.fetch;
    if (typeof nativeFetch !== 'function') {
        return;
    }

    window.fetch = function (input, init) {
        init = init || {};
        var method = String(init.method || 'GET').toUpperCase();
        var unsafe = method !== 'GET' && method !== 'HEAD' && method !== 'OPTIONS';
        var token = readToken();

        if (unsafe && token) {
            var headers = new Headers(init.headers || {});
            if (!headers.has('X-CSRF-TOKEN')) {
                headers.set('X-CSRF-TOKEN', token);
            }
            init.headers = headers;
        }

        return nativeFetch.call(this, input, init);
    };
})();
