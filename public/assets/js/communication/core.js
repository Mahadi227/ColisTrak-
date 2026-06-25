/**
 * ColisTrak UCC — core API client + WebSocket
 */
(function () {
    'use strict';

    window.UCC = window.UCC || {};

    var cfg = window.__UCC__ || {};
    var ws = null;
    var wsToken = null;

    function apiUrl(action, params) {
        var url = (cfg.api || '') + (cfg.api.indexOf('?') >= 0 ? '&' : '?') + 'action=' + encodeURIComponent(action);
        if (params) {
            Object.keys(params).forEach(function (k) {
                url += '&' + encodeURIComponent(k) + '=' + encodeURIComponent(params[k]);
            });
        }
        return url;
    }

    UCC.fetch = function (action, options) {
        options = options || {};
        var url = apiUrl(action, options.params);
        return fetch(url, {
            method: options.method || 'GET',
            credentials: 'same-origin',
            headers: options.headers || { 'Content-Type': 'application/json' },
            body: options.body ? JSON.stringify(options.body) : undefined,
        }).then(function (r) { return r.json(); });
    };

    UCC.label = function (key) {
        return (cfg.labels && cfg.labels[key]) || key;
    };

    UCC.connectWs = function () {
        if (!cfg.authApi || !cfg.wsUrl) return Promise.resolve();
        return fetch(cfg.authApi, { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (payload) {
                if (!payload.success || !payload.data) return;
                wsToken = payload.data.ws_token;
                var url = payload.data.ws_url || cfg.wsUrl;
                try {
                    ws = new WebSocket(url + '?token=' + encodeURIComponent(wsToken));
                    UCC._ws = ws;
                    ws.onmessage = function (ev) {
                        try {
                            var msg = JSON.parse(ev.data);
                            document.dispatchEvent(new CustomEvent('ucc:ws', { detail: msg }));
                            (UCC._wsHandlers || []).forEach(function (fn) { fn(msg); });
                        } catch (e) {}
                    };
                    ws.onclose = function () {
                        UCC._ws = null;
                        setTimeout(function () { UCC.connectWs(); }, 5000);
                    };
                } catch (e) {}
            })
            .catch(function () {});
    };

    UCC._wsSend = function (obj) {
        if (UCC._ws && UCC._ws.readyState === 1) {
            UCC._ws.send(JSON.stringify(obj));
        }
    };

    UCC.heartbeat = function () {
        UCC.fetch('presence', { method: 'POST', body: { status: 'online' } }).catch(function () {});
    };

    UCC.registerPush = function () {
        try {
            var token = localStorage.getItem('ucc_push_token');
            if (!token) {
                token = 'web_' + Math.random().toString(36).slice(2) + Date.now();
                localStorage.setItem('ucc_push_token', token);
            }
            UCC.fetch('push_register', {
                method: 'POST',
                body: { token: token, platform: 'web', label: navigator.userAgent.slice(0, 120) },
            }).catch(function () {});
        } catch (e) {}
    };

    document.addEventListener('DOMContentLoaded', function () {
        UCC.heartbeat();
        UCC.connectWs().then(function () { UCC.registerPush(); });
        setInterval(UCC.heartbeat, 60000);
    });
})();
