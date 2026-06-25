/**
 * ColisTrak Admin — Profile
 */
(function () {
    'use strict';

    var cfg = window.__COLISTRAK_PROFILE__ || {};
    var apiUrl = cfg.apiUrl || '';

    function t(key) {
        return (cfg.labels && cfg.labels[key]) || key;
    }

    function showBanner(message, type) {
        var banner = document.getElementById('profileBanner');
        if (!banner) return;
        banner.hidden = false;
        banner.className = 'admin-parcels-banner' + (type ? ' is-' + type : '');
        banner.textContent = message;
    }

    function formatDate(value) {
        if (!value) return t('users_never_login');
        var d = new Date(value);
        if (isNaN(d.getTime())) return String(value);
        return d.toLocaleString(cfg.locale === 'en' ? 'en-GB' : 'fr-FR');
    }

    function roleLabel(name) {
        return String(name || '').replace(/_/g, ' ');
    }

    function fillProfile(p) {
        document.getElementById('profileFirstName').value = p.first_name || '';
        document.getElementById('profileLastName').value = p.last_name || '';
        document.getElementById('profileEmail').value = p.email || '';
        document.getElementById('profileRole').value = roleLabel(p.role_name);
        document.getElementById('profileAgency').value = p.agency_name || '—';
        document.getElementById('profileMemberSince').value = formatDate(p.created_at);
        document.getElementById('profileLastLogin').value = formatDate(p.last_login_at);
        document.getElementById('profilePhone').value = p.phone || '';
        document.getElementById('profileLocale').value = p.locale || cfg.locale || 'fr';
        document.getElementById('profileLoading').hidden = true;
        document.getElementById('profileContent').hidden = false;
    }

    async function loadProfile() {
        try {
            var res = await fetch(apiUrl + '?action=me', { credentials: 'same-origin' });
            var data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.error || t('profile_error'));
            fillProfile(data.profile);
        } catch (err) {
            document.getElementById('profileLoading').innerHTML =
                '<div class="admin-parcels-empty">' + (err.message || t('profile_error')) + '</div>';
            showBanner(err.message || t('profile_error'), 'error');
        }
    }

    async function saveProfile(e) {
        e.preventDefault();
        var btn = document.getElementById('profileSaveBtn');
        if (btn) btn.disabled = true;
        try {
            var res = await fetch(apiUrl + '?action=update', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    first_name: document.getElementById('profileFirstName').value.trim(),
                    last_name: document.getElementById('profileLastName').value.trim(),
                    phone: document.getElementById('profilePhone').value.trim(),
                    locale: document.getElementById('profileLocale').value,
                }),
            });
            var data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.error || t('profile_error'));
            fillProfile(data.profile);
            showBanner(t('profile_saved'), 'success');
        } catch (err) {
            showBanner(err.message || t('profile_error'), 'error');
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    async function savePassword(e) {
        e.preventDefault();
        var btn = document.getElementById('passwordSaveBtn');
        if (btn) btn.disabled = true;
        try {
            var res = await fetch(apiUrl + '?action=change_password', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    current_password: document.getElementById('profileCurrentPassword').value,
                    new_password: document.getElementById('profileNewPassword').value,
                    confirm_password: document.getElementById('profileConfirmPassword').value,
                }),
            });
            var data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.error || t('profile_error'));
            document.getElementById('passwordForm').reset();
            showBanner(t('profile_password_saved'), 'success');
        } catch (err) {
            showBanner(err.message || t('profile_error'), 'error');
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.getElementById('profileForm')?.addEventListener('submit', saveProfile);
        document.getElementById('profilePrefsForm')?.addEventListener('submit', saveProfile);
        document.getElementById('passwordForm')?.addEventListener('submit', savePassword);
        document.getElementById('profileLocale')?.addEventListener('change', function () {
            document.getElementById('profileForm').dispatchEvent(new Event('submit', { cancelable: true }));
        });
        loadProfile();
    });
})();
