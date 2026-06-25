/**
 * ColisTrak Driver — Support hub
 */
(function () {
    'use strict';

    var cfg = window.__DRIVER_SUPPORT__ || {};

    function t(key) {
        return (cfg.labels && cfg.labels[key]) || key;
    }

    function setFeedback(message, type) {
        var el = document.getElementById('supportFeedback');
        if (!el) return;
        el.hidden = !message;
        el.textContent = message || '';
        el.className = 'drv-support-feedback' + (type ? ' is-' + type : '');
    }

    function bindIssuePicker() {
        var input = document.getElementById('supportIssueInput');
        document.querySelectorAll('#supportIssuePicker .drv-support-issue-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var type = btn.getAttribute('data-issue-type');
                if (!type || !input) return;
                input.value = type;
                document.querySelectorAll('#supportIssuePicker .drv-support-issue-btn').forEach(function (b) {
                    b.classList.toggle('is-active', b === btn);
                });
            });
        });
    }

    function bindSubmit() {
        var btn = document.getElementById('supportSubmitBtn');
        if (!btn || !cfg.saveApi) return;

        btn.addEventListener('click', function () {
            var descEl = document.getElementById('supportDescription');
            var description = descEl ? descEl.value.trim() : '';
            if (!description) {
                descEl && descEl.focus();
                return;
            }

            btn.disabled = true;
            btn.classList.add('is-loading');
            setFeedback('', '');

            var issueEl = document.getElementById('supportIssueInput');
            var severityEl = document.getElementById('supportSeverity');

            fetch(cfg.saveApi, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({
                    issue_type: issueEl ? issueEl.value : 'breakdown',
                    description: description,
                    severity: severityEl ? severityEl.value : 'medium',
                    mission_id: cfg.missionId,
                    vehicle_id: cfg.vehicleId,
                }),
            })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    if (!data || !data.success) throw new Error('save');
                    setFeedback(t('support_incident_saved'), 'success');
                    setTimeout(function () { window.location.reload(); }, 900);
                })
                .catch(function () {
                    setFeedback(t('support_incident_error'), 'error');
                    btn.disabled = false;
                    btn.classList.remove('is-loading');
                });
        });
    }

    function init() {
        bindIssuePicker();
        bindSubmit();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
