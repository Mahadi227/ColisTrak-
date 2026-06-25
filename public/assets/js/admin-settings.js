/**
 * ColisTrak Admin — Global system settings
 */
(function () {
    'use strict';

    var cfg = window.__COLISTRAK_SETTINGS__ || {};
    var apiUrl = cfg.apiUrl || '';
    var sections = [];
    var activeSection = 'company';
    var trackingPreview = '';

    function t(key) {
        return (cfg.labels && cfg.labels[key]) || key;
    }

    function escapeHtml(value) {
        var div = document.createElement('div');
        div.textContent = value == null ? '' : String(value);
        return div.innerHTML;
    }

    function showBanner(message, type) {
        var banner = document.getElementById('settingsBanner');
        if (!banner) return;
        banner.hidden = false;
        banner.className = 'admin-parcels-banner' + (type ? ' is-' + type : '');
        banner.textContent = message;
    }

    function buildTrackingPreview(values) {
        var prefix = (values['tracking.prefix'] || 'COL').trim() || 'COL';
        var separator = values['tracking.separator'] != null ? String(values['tracking.separator']) : '-';
        var includeDate = String(values['tracking.include_date'] || '1') === '1';
        var dateFormat = values['tracking.date_format'] || 'Ymd';
        var seqLen = Math.max(4, Math.min(10, parseInt(values['tracking.sequence_length'], 10) || 5));

        var now = new Date();
        var datePart = '';
        if (includeDate) {
            if (dateFormat === 'Ymd') {
                datePart = now.getFullYear()
                    + String(now.getMonth() + 1).padStart(2, '0')
                    + String(now.getDate()).padStart(2, '0');
            } else if (dateFormat === 'ymd') {
                datePart = String(now.getFullYear()).slice(-2)
                    + String(now.getMonth() + 1).padStart(2, '0')
                    + String(now.getDate()).padStart(2, '0');
            } else {
                datePart = now.getFullYear() + '-'
                    + String(now.getMonth() + 1).padStart(2, '0') + '-'
                    + String(now.getDate()).padStart(2, '0');
            }
        }

        var seq = String(1).padStart(seqLen, '0');
        var parts = [prefix];
        if (datePart) parts.push(datePart);
        parts.push(seq);
        return parts.filter(function (p) { return p !== ''; }).join(separator);
    }

    function renderField(field) {
        var html = '<label class="admin-form-field admin-settings-field" data-key="' + escapeHtml(field.key) + '">';
        html += '<span>' + escapeHtml(field.label) + '</span>';

        var type = field.type || 'text';
        var value = field.value == null ? '' : String(field.value);

        if (type === 'select' && field.options) {
            html += '<select class="admin-settings-input" data-key="' + escapeHtml(field.key) + '">';
            field.options.forEach(function (opt) {
                var selected = String(opt.value) === value ? ' selected' : '';
                html += '<option value="' + escapeHtml(opt.value) + '"' + selected + '>' + escapeHtml(opt.label) + '</option>';
            });
            html += '</select>';
        } else if (type === 'toggle') {
            var checked = value === '1' ? ' checked' : '';
            html += '<label class="admin-settings-toggle"><input type="checkbox" class="admin-settings-input" data-key="'
                + escapeHtml(field.key) + '" data-type="toggle"' + checked + '><span></span></label>';
        } else if (type === 'textarea') {
            html += '<textarea class="admin-settings-input" data-key="' + escapeHtml(field.key) + '" rows="3">'
                + escapeHtml(value) + '</textarea>';
        } else if (type === 'password') {
            html += '<input type="password" class="admin-settings-input" data-key="' + escapeHtml(field.key)
                + '" placeholder="********" autocomplete="new-password">';
        } else {
            var inputType = type === 'number' ? 'number' : (type === 'email' ? 'email' : (type === 'tel' ? 'tel' : 'text'));
            html += '<input type="' + inputType + '" class="admin-settings-input" data-key="' + escapeHtml(field.key) + '" value="'
                + escapeHtml(value) + '"';
            if (field.min != null) html += ' min="' + escapeHtml(field.min) + '"';
            if (field.max != null) html += ' max="' + escapeHtml(field.max) + '"';
            if (field.step != null) html += ' step="' + escapeHtml(field.step) + '"';
            html += '>';
        }

        html += '</label>';
        return html;
    }

    function collectSectionValues(sectionId) {
        var panel = document.querySelector('.admin-settings-panel[data-section="' + sectionId + '"]');
        if (!panel) return {};

        var values = {};
        panel.querySelectorAll('.admin-settings-input').forEach(function (input) {
            var key = input.getAttribute('data-key');
            if (!key) return;
            if (input.type === 'checkbox') {
                values[key] = input.checked ? '1' : '0';
            } else {
                values[key] = input.value;
            }
        });
        return values;
    }

    function updateTrackingPreview() {
        var panel = document.querySelector('.admin-settings-panel[data-section="tracking"]');
        var previewEl = document.getElementById('settingsTrackingPreview');
        if (!panel || !previewEl) return;
        previewEl.textContent = buildTrackingPreview(collectSectionValues('tracking'));
    }

    function render() {
        var wrap = document.getElementById('settingsWrap');
        if (!wrap || !sections.length) {
            if (wrap) wrap.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(t('settings_empty')) + '</div>';
            return;
        }

        var navHtml = '<nav class="admin-settings-tabs" role="tablist">';
        var panelsHtml = '<div class="admin-settings-panels">';

        sections.forEach(function (section, index) {
            var isActive = section.id === activeSection;
            navHtml += '<button type="button" class="admin-settings-tab' + (isActive ? ' is-active' : '') + '" data-section="'
                + escapeHtml(section.id) + '" role="tab" aria-selected="' + (isActive ? 'true' : 'false') + '">'
                + '<i class="fa-solid ' + escapeHtml(section.icon) + '" aria-hidden="true"></i>'
                + '<span>' + escapeHtml(section.label) + '</span></button>';

            panelsHtml += '<section class="admin-settings-panel admin-panel' + (isActive ? ' is-active' : '') + '" data-section="'
                + escapeHtml(section.id) + '" role="tabpanel"' + (isActive ? '' : ' hidden') + '>';
            panelsHtml += '<header class="admin-panel-head"><h2>' + escapeHtml(section.label) + '</h2></header>';
            panelsHtml += '<div class="admin-settings-form">';

            (section.fields || []).forEach(function (field) {
                panelsHtml += renderField(field);
            });

            if (section.id === 'tracking') {
                panelsHtml += '<div class="admin-settings-preview"><label>' + escapeHtml(t('settings_tracking_preview'))
                    + '</label><code id="settingsTrackingPreview">' + escapeHtml(trackingPreview) + '</code></div>';
            }

            panelsHtml += '<div class="admin-form-actions">'
                + '<button type="button" class="admin-parcels-primary admin-settings-save-section" data-section="'
                + escapeHtml(section.id) + '"><i class="fa-solid fa-floppy-disk"></i> '
                + escapeHtml(t('settings_save_section')) + '</button></div>';
            panelsHtml += '</div></section>';
        });

        navHtml += '</nav>';
        panelsHtml += '</div>';

        wrap.innerHTML = '<div class="admin-settings-shell">' + navHtml + panelsHtml + '</div>';

        wrap.querySelectorAll('.admin-settings-tab').forEach(function (tab) {
            tab.addEventListener('click', function () {
                activeSection = tab.getAttribute('data-section');
                render();
            });
        });

        wrap.querySelectorAll('.admin-settings-save-section').forEach(function (btn) {
            btn.addEventListener('click', function () {
                saveSection(btn.getAttribute('data-section'));
            });
        });

        var trackingPanel = wrap.querySelector('.admin-settings-panel[data-section="tracking"]');
        if (trackingPanel) {
            trackingPanel.querySelectorAll('.admin-settings-input').forEach(function (input) {
                input.addEventListener('input', updateTrackingPreview);
                input.addEventListener('change', updateTrackingPreview);
            });
            updateTrackingPreview();
        }
    }

    async function saveSection(sectionId) {
        if (!sectionId) return;
        var values = collectSectionValues(sectionId);
        var btn = document.querySelector('.admin-settings-save-section[data-section="' + sectionId + '"]');
        if (btn) btn.disabled = true;

        try {
            var res = await fetch(apiUrl + '?action=update_group', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ group: sectionId, settings: values }),
            });
            var data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.error || t('settings_error'));

            sections = data.sections || sections;
            trackingPreview = data.tracking_preview || trackingPreview;
            showBanner(t('settings_saved'), 'success');
            render();
        } catch (err) {
            showBanner(err.message || t('settings_error'), 'error');
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    async function loadSettings() {
        var wrap = document.getElementById('settingsWrap');
        try {
            var res = await fetch(apiUrl + '?action=list', { credentials: 'same-origin' });
            var data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.error || t('settings_error'));
            sections = data.sections || [];
            trackingPreview = data.tracking_preview || '';
            if (!sections.length) {
                wrap.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(t('settings_empty')) + '</div>';
                return;
            }
            if (!sections.find(function (s) { return s.id === activeSection; })) {
                activeSection = sections[0].id;
            }
            render();
        } catch (err) {
            if (wrap) wrap.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(err.message || t('settings_error')) + '</div>';
            showBanner(err.message || t('settings_error'), 'error');
        }
    }

    document.addEventListener('DOMContentLoaded', loadSettings);
})();
