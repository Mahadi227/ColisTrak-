/**
 * ColisTrak Driver — Settings page
 */
(function () {
    'use strict';

    var cfg = window.__DRIVER_SETTINGS__ || {};
    var prefs = cfg.preferences || {};
    var defaults = cfg.defaults || {};
    var saveTimer = null;
    var STORAGE_PREFIX = 'colistrak-driver-';

    function t(key) {
        return (cfg.labels && cfg.labels[key]) || key;
    }

    function prefKey(name) {
        return STORAGE_PREFIX + name.replace(/_/g, '-');
    }

    function syncLocalStorage(next) {
        var map = {
            map_style: 'map-style',
            map_follow: 'map-follow',
            map_route: 'map-route',
            map_trails: 'map-trails',
            map_agencies: 'map-agencies',
            gps_background: 'gps-background',
            gps_high_accuracy: 'gps-high-accuracy',
            nav_app: 'nav-app',
        };
        Object.keys(map).forEach(function (pref) {
            if (next[pref] === undefined) return;
            try {
                localStorage.setItem(prefKey(map[pref]), String(next[pref]));
            } catch (e) { /* ignore */ }
        });
    }

    function setSaveState(state) {
        var pill = document.getElementById('driverSettingsSavePill');
        var text = document.getElementById('driverSettingsSaveText');
        if (!pill) return;
        if (state === 'hidden') {
            pill.hidden = true;
            return;
        }
        pill.hidden = false;
        pill.classList.toggle('is-success', state === 'success');
        pill.classList.toggle('is-error', state === 'error');
        if (text) {
            text.textContent = state === 'saving'
                ? t('settings_saving')
                : (state === 'error' ? t('settings_error') : t('settings_saved'));
        }
        if (state === 'success' || state === 'error') {
            clearTimeout(setSaveState._timer);
            setSaveState._timer = setTimeout(function () { setSaveState('hidden'); }, 2200);
        }
    }

    function showToast(message, type) {
        var toast = document.getElementById('driverSettingsToast');
        if (!toast) return;
        toast.textContent = message;
        toast.className = 'drv-settings-toast is-visible' + (type ? ' is-' + type : '');
        clearTimeout(showToast._timer);
        showToast._timer = setTimeout(function () {
            toast.classList.remove('is-visible');
        }, 2400);
    }

    function collectFormPreferences() {
        var next = Object.assign({}, prefs);
        document.querySelectorAll('[data-pref]').forEach(function (el) {
            var key = el.getAttribute('data-pref');
            if (!key) return;
            if (el.type === 'checkbox') {
                next[key] = el.checked;
            } else if (el.type === 'hidden' || el.tagName === 'SELECT') {
                next[key] = el.value;
            }
        });
        return next;
    }

    function applyChoiceUI(pref, value) {
        document.querySelectorAll('[data-choice-pref="' + pref + '"]').forEach(function (btn) {
            var active = btn.getAttribute('data-choice-value') === value;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        var hidden = document.querySelector('[data-pref="' + pref + '"]');
        if (hidden) hidden.value = value;
    }

    function savePreferences(patch, locale) {
        var api = cfg.saveApi;
        if (!api) return Promise.resolve();
        setSaveState('saving');
        var body = { preferences: patch || collectFormPreferences() };
        if (locale) body.locale = locale;

        return fetch(api, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify(body),
        })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (!data || !data.success) throw new Error('save');
                prefs = data.data.preferences || prefs;
                syncLocalStorage(prefs);
                setSaveState('success');
                showToast(t('settings_saved'), 'success');
                if (locale) {
                    window.location.href = cfg.pageUrl + '?lang=' + encodeURIComponent(locale);
                }
            })
            .catch(function () {
                setSaveState('error');
                showToast(t('settings_error'), 'error');
            });
    }

    function queueSave() {
        if (saveTimer) clearTimeout(saveTimer);
        saveTimer = setTimeout(function () {
            saveTimer = null;
            savePreferences(collectFormPreferences());
        }, 450);
    }

    function bindToggles() {
        document.querySelectorAll('[data-pref]').forEach(function (el) {
            el.addEventListener('change', queueSave);
        });
    }

    function bindChoices() {
        document.querySelectorAll('[data-choice-pref]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var pref = btn.getAttribute('data-choice-pref');
                var value = btn.getAttribute('data-choice-value');
                if (!pref || !value) return;
                applyChoiceUI(pref, value);
                queueSave();
            });
        });
    }

    function bindLanguage() {
        document.querySelectorAll('[data-lang-set]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var lang = btn.getAttribute('data-lang-set');
                if (!lang || lang === cfg.locale) return;
                savePreferences(collectFormPreferences(), lang);
            });
        });
    }

    function bindReset() {
        var btn = document.getElementById('driverResetSettingsBtn');
        if (!btn) return;
        btn.addEventListener('click', function () {
            if (!window.confirm(t('settings_reset_confirm'))) return;
            prefs = Object.assign({}, defaults);
            document.querySelectorAll('[data-pref]').forEach(function (el) {
                var key = el.getAttribute('data-pref');
                if (!key || defaults[key] === undefined) return;
                if (el.type === 'checkbox') {
                    el.checked = !!defaults[key];
                } else {
                    el.value = String(defaults[key]);
                }
            });
            applyChoiceUI('map_style', defaults.map_style || 'streets');
            applyChoiceUI('nav_app', defaults.nav_app || 'ask');
            savePreferences(Object.assign({}, defaults));
        });
    }

    function bindCacheClear() {
        var btn = document.getElementById('driverClearCacheBtn');
        if (!btn) return;
        btn.addEventListener('click', function () {
            if (!window.confirm(t('settings_clear_confirm'))) return;
            var theme;
            try { theme = localStorage.getItem('colistrak-theme'); } catch (e) { theme = null; }
            try {
                Object.keys(localStorage).forEach(function (key) {
                    if (key.indexOf(STORAGE_PREFIX) === 0) {
                        localStorage.removeItem(key);
                    }
                });
                if (theme) localStorage.setItem('colistrak-theme', theme);
            } catch (e) { /* ignore */ }
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.getRegistrations().then(function (regs) {
                    regs.forEach(function (reg) { reg.unregister(); });
                });
            }
            if ('caches' in window) {
                caches.keys().then(function (keys) {
                    keys.forEach(function (key) { caches.delete(key); });
                });
            }
            syncLocalStorage(prefs);
            showToast(t('settings_cleared'), 'success');
            setTimeout(function () { window.location.reload(); }, 900);
        });
    }

    function updateGpsPermissionStatus() {
        var el = document.getElementById('driverGpsPermissionStatus');
        if (!el) return;
        if (!navigator.permissions || !navigator.permissions.query) {
            el.textContent = t('settings_gps_unknown');
            return;
        }
        navigator.permissions.query({ name: 'geolocation' }).then(function (result) {
            function apply() {
                if (result.state === 'granted') {
                    el.textContent = t('settings_gps_granted');
                    el.className = 'is-on';
                } else if (result.state === 'prompt') {
                    el.textContent = t('settings_gps_pending');
                    el.className = '';
                } else {
                    el.textContent = t('settings_gps_blocked');
                    el.className = 'is-off';
                }
            }
            apply();
            result.addEventListener('change', apply);
        }).catch(function () {
            el.textContent = t('settings_gps_unknown');
        });
    }

    function init() {
        syncLocalStorage(prefs);
        bindToggles();
        bindChoices();
        bindLanguage();
        bindReset();
        bindCacheClear();
        updateGpsPermissionStatus();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
