/**
 * ColisTrak Theme System
 * Modes: light | dark | system (follows OS preference)
 */
(function (global) {
    'use strict';

    var STORAGE_KEY = 'colistrak-theme';
    var MODES = ['light', 'dark', 'system'];

    function getStoredMode() {
        try {
            var stored = localStorage.getItem(STORAGE_KEY);
            return MODES.indexOf(stored) !== -1 ? stored : 'system';
        } catch (e) {
            return 'system';
        }
    }

    function getSystemTheme() {
        return global.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }

    function resolveTheme(mode) {
        return mode === 'system' ? getSystemTheme() : mode;
    }

    function applyTheme(mode) {
        var resolved = resolveTheme(mode);
        document.documentElement.setAttribute('data-theme', resolved);
        document.documentElement.setAttribute('data-theme-mode', mode);
        document.documentElement.style.colorScheme = resolved;
    }

    function setTheme(mode) {
        if (MODES.indexOf(mode) === -1) {
            mode = 'system';
        }
        try {
            localStorage.setItem(STORAGE_KEY, mode);
        } catch (e) {
            /* ignore */
        }
        applyTheme(mode);
        updateSwitcherUI(mode);
        document.dispatchEvent(new CustomEvent('colistrak-theme-change', { detail: { mode: mode } }));
    }

    function updateSwitcherUI(mode) {
        document.querySelectorAll('[data-theme-switcher]').forEach(function (switcher) {
            switcher.querySelectorAll('[data-theme-set]').forEach(function (btn) {
                var isActive = btn.getAttribute('data-theme-set') === mode;
                btn.classList.toggle('is-active', isActive);
                btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
            });
        });
    }

    function bindSwitchers() {
        document.querySelectorAll('[data-theme-set]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                setTheme(btn.getAttribute('data-theme-set'));
            });
        });
    }

    function init() {
        var mode = getStoredMode();
        applyTheme(mode);
        updateSwitcherUI(mode);
        bindSwitchers();

        global.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function () {
            if (getStoredMode() === 'system') {
                applyTheme('system');
            }
        });
    }

    global.ColisTrakTheme = {
        getStoredMode: getStoredMode,
        getSystemTheme: getSystemTheme,
        resolveTheme: resolveTheme,
        applyTheme: applyTheme,
        setTheme: setTheme,
        init: init,
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})(window);
