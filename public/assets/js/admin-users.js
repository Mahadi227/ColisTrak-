/**
 * ColisTrak Admin — User directory module
 */
(function () {
    'use strict';

    var cfg = window.__COLISTRAK_USERS__ || {};
    var apiUrl = cfg.apiUrl || '';
    var allUsers = [];
    var allRoles = [];
    var allAgencies = [];
    var currentEditUserId = null;
    var currentUserId = cfg.currentUserId || 0;

    function t(key, vars) {
        var text = (cfg.labels && cfg.labels[key]) || key;
        if (!vars) return text;
        Object.keys(vars).forEach(function (k) {
            text = text.replace(':' + k, String(vars[k]));
        });
        return text;
    }

    function statusLabel(status) {
        return (cfg.statusLabels && cfg.statusLabels[status]) || status;
    }

    function escapeHtml(value) {
        var div = document.createElement('div');
        div.textContent = value == null ? '' : String(value);
        return div.innerHTML;
    }

    function roleLabel(name) {
        return String(name || '').replace(/_/g, ' ');
    }

    function statusClass(status) {
        if (status === 'active') return 'is-delivered';
        if (status === 'suspended') return 'is-alert';
        return 'is-transit';
    }

    function openModal(id) {
        var el = document.getElementById(id);
        if (el) el.classList.add('is-open');
    }

    function closeModal(id) {
        var el = document.getElementById(id);
        if (el) el.classList.remove('is-open');
    }

    function showBanner(message, type) {
        var banner = document.getElementById('usersBanner');
        if (!banner) return;
        banner.hidden = false;
        banner.className = 'admin-parcels-banner' + (type ? ' is-' + type : '');
        banner.textContent = message;
    }

    function hideBanner() {
        var banner = document.getElementById('usersBanner');
        if (banner) banner.hidden = true;
    }

    function formatDate(value) {
        if (!value) return t('users_never_login');
        var d = new Date(value);
        if (isNaN(d.getTime())) return String(value);
        return d.toLocaleString(cfg.locale === 'en' ? 'en-GB' : 'fr-FR', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        });
    }

    function updateKpis(stats) {
        if (!stats) return;
        var map = {
            kpiUsersTotal: stats.total,
            kpiUsersActive: stats.active,
            kpiUsersSuspended: stats.suspended,
            kpiUsersUnassigned: stats.unassigned,
        };
        Object.keys(map).forEach(function (id) {
            var el = document.getElementById(id);
            if (el) el.textContent = map[id] != null ? String(map[id]) : '0';
        });
    }

    function populateFilters() {
        var roleFilter = document.getElementById('userRoleFilter');
        var agencyFilter = document.getElementById('userAgencyFilter');
        var createRole = document.getElementById('userRole');
        var editRole = document.getElementById('editUserRole');
        var createAgency = document.getElementById('userAgency');

        if (roleFilter) {
            roleFilter.innerHTML = '<option value="">' + escapeHtml(t('users_filter_all')) + '</option>' +
                allRoles.map(function (r) {
                    return '<option value="' + escapeHtml(r.name) + '">' + escapeHtml(roleLabel(r.name)) + '</option>';
                }).join('');
        }

        var roleOptions = allRoles.map(function (r) {
            return '<option value="' + r.id + '">' + escapeHtml(roleLabel(r.name)) + '</option>';
        }).join('');

        if (createRole) createRole.innerHTML = roleOptions;
        if (editRole) editRole.innerHTML = roleOptions;

        var agencyOptions = '<option value="">' + escapeHtml(t('users_agency_global')) + '</option>' +
            allAgencies.map(function (a) {
                return '<option value="' + a.id + '">' + escapeHtml(a.name) + '</option>';
            }).join('');

        if (agencyFilter) {
            agencyFilter.innerHTML = '<option value="">' + escapeHtml(t('users_filter_all')) + '</option>' +
                allAgencies.map(function (a) {
                    return '<option value="' + a.id + '">' + escapeHtml(a.name) + '</option>';
                }).join('') +
                '<option value="0">' + escapeHtml(t('users_global')) + '</option>';
        }

        if (createAgency) createAgency.innerHTML = agencyOptions;
    }

    function filteredUsers() {
        var q = (document.getElementById('userSearchInput')?.value || '').trim().toLowerCase();
        var role = document.getElementById('userRoleFilter')?.value || '';
        var status = document.getElementById('userStatusFilter')?.value || '';
        var agency = document.getElementById('userAgencyFilter')?.value || '';

        return allUsers.filter(function (u) {
            if (role && u.role_name !== role) return false;
            if (status && u.status !== status) return false;
            if (agency === '0' && u.agency_id) return false;
            if (agency && agency !== '0' && String(u.agency_id) !== agency) return false;
            if (!q) return true;

            var hay = [
                u.first_name,
                u.last_name,
                u.email,
                u.role_name,
                u.agency_name,
            ].join(' ').toLowerCase();

            return hay.indexOf(q) !== -1;
        });
    }

    function renderUsers() {
        var tbody = document.getElementById('userTableBody');
        var countEl = document.getElementById('userResultCount');
        if (!tbody) return;

        var users = filteredUsers();
        if (countEl) countEl.textContent = t('users_results', { count: users.length });

        if (!users.length) {
            tbody.innerHTML = '<tr><td colspan="7" class="admin-parcels-empty">' + escapeHtml(t('users_empty')) + '</td></tr>';
            return;
        }

        tbody.innerHTML = users.map(function (u) {
            var isSelf = Number(u.id) === Number(currentUserId);
            var nextStatus = u.status === 'active' ? 'suspended' : 'active';
            var toggleTitle = u.status === 'active' ? t('users_suspend') : t('users_activate');
            var toggleIcon = u.status === 'active' ? 'fa-ban' : 'fa-check';

            return (
                '<tr>' +
                    '<td><strong>' + escapeHtml(u.first_name + ' ' + u.last_name) + '</strong></td>' +
                    '<td>' + escapeHtml(u.email) + '</td>' +
                    '<td><span class="admin-status-pill is-transit">' + escapeHtml(roleLabel(u.role_name)) + '</span></td>' +
                    '<td>' + (u.agency_name
                        ? escapeHtml(u.agency_name)
                        : '<span class="admin-parcels-sub">' + escapeHtml(t('users_global')) + '</span>') +
                    '</td>' +
                    '<td><span class="admin-status-pill ' + statusClass(u.status) + '">' + escapeHtml(statusLabel(u.status)) + '</span></td>' +
                    '<td class="admin-time-cell">' + escapeHtml(formatDate(u.last_login_at)) + '</td>' +
                    '<td class="admin-users-actions">' +
                        '<button type="button" class="admin-users-icon-btn" data-action="role" data-id="' + u.id + '" data-role="' + u.role_id + '" title="' + escapeHtml(t('users_change_role')) + '"' + (isSelf ? ' disabled' : '') + '>' +
                            '<i class="fa-solid fa-user-tag"></i>' +
                        '</button>' +
                        '<button type="button" class="admin-users-icon-btn" data-action="activity" data-id="' + u.id + '" title="' + escapeHtml(t('users_activity')) + '">' +
                            '<i class="fa-solid fa-clock-rotate-left"></i>' +
                        '</button>' +
                        '<button type="button" class="admin-users-icon-btn" data-action="status" data-id="' + u.id + '" data-status="' + nextStatus + '" title="' + escapeHtml(toggleTitle) + '"' + (isSelf ? ' disabled' : '') + '>' +
                            '<i class="fa-solid ' + toggleIcon + '"></i>' +
                        '</button>' +
                    '</td>' +
                '</tr>'
            );
        }).join('');

        tbody.querySelectorAll('[data-action]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var action = btn.getAttribute('data-action');
                var id = parseInt(btn.getAttribute('data-id'), 10);
                if (action === 'role') openRoleModal(id, parseInt(btn.getAttribute('data-role'), 10));
                if (action === 'activity') {
                    var user = allUsers.find(function (x) { return Number(x.id) === id; });
                    viewActivity(id, user ? user.first_name + ' ' + user.last_name : '');
                }
                if (action === 'status') updateStatus(id, btn.getAttribute('data-status'));
            });
        });
    }

    async function fetchList() {
        var tbody = document.getElementById('userTableBody');
        var btn = document.getElementById('usersRefreshBtn');
        hideBanner();

        if (btn) {
            var icon = btn.querySelector('i');
            if (icon) icon.classList.add('fa-spin');
        }

        if (tbody) {
            tbody.innerHTML = '<tr><td colspan="7" class="admin-parcels-loading"><i class="fa-solid fa-spinner fa-spin"></i> ' + escapeHtml(t('users_loading')) + '</td></tr>';
        }

        try {
            var res = await fetch(apiUrl + '?action=list', { credentials: 'same-origin' });
            var data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.error || t('users_error'));

            allUsers = data.users || [];
            allRoles = data.roles || [];
            allAgencies = data.agencies || [];
            updateKpis(data.stats);
            populateFilters();
            renderUsers();
        } catch (err) {
            if (tbody) {
                tbody.innerHTML = '<tr><td colspan="7" class="admin-parcels-empty">' + escapeHtml(err.message || t('users_error')) + '</td></tr>';
            }
            showBanner(err.message || t('users_error'), 'error');
        } finally {
            if (btn) {
                var iconDone = btn.querySelector('i');
                if (iconDone) iconDone.classList.remove('fa-spin');
            }
        }
    }

    function openRoleModal(userId, roleId) {
        currentEditUserId = userId;
        var sel = document.getElementById('editUserRole');
        if (sel) sel.value = String(roleId);
        openModal('roleUserModal');
    }

    async function saveRole() {
        if (!currentEditUserId) return;
        var roleId = document.getElementById('editUserRole')?.value;
        if (!roleId) return;

        try {
            var res = await fetch(apiUrl + '?action=update_role', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ user_id: currentEditUserId, role_id: parseInt(roleId, 10) }),
            });
            var data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.error || t('users_error'));
            closeModal('roleUserModal');
            await fetchList();
        } catch (err) {
            showBanner(err.message || t('users_error'), 'error');
        }
    }

    async function updateStatus(userId, newStatus) {
        if (!confirm(t('users_confirm_status', { status: statusLabel(newStatus) }))) return;

        try {
            var res = await fetch(apiUrl + '?action=update_status', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ user_id: userId, status: newStatus }),
            });
            var data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.error || t('users_error'));
            await fetchList();
        } catch (err) {
            showBanner(err.message || t('users_error'), 'error');
        }
    }

    async function viewActivity(userId, name) {
        var title = document.getElementById('activityUserModalTitle');
        var feed = document.getElementById('activityUserFeed');
        if (title) title.textContent = t('users_activity') + ' — ' + (name || '');
        if (feed) {
            feed.innerHTML = '<div class="admin-parcels-loading"><i class="fa-solid fa-spinner fa-spin"></i> ' + escapeHtml(t('users_loading')) + '</div>';
        }
        openModal('activityUserModal');

        try {
            var res = await fetch(apiUrl + '?action=activity&user_id=' + encodeURIComponent(userId), { credentials: 'same-origin' });
            var data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.error || t('users_error'));

            if (!feed) return;
            if (!data.activity || !data.activity.length) {
                feed.innerHTML = '<p class="admin-parcels-empty">' + escapeHtml(t('users_activity_empty')) + '</p>';
                return;
            }

            feed.innerHTML = data.activity.map(function (item) {
                return (
                    '<article class="admin-users-activity-item">' +
                        '<div class="admin-users-activity-type">' + escapeHtml(String(item.type || '').replace(/_/g, ' ')) + '</div>' +
                        '<div class="admin-users-activity-desc">' + escapeHtml(item.description || item.status || '—') + '</div>' +
                        '<div class="admin-users-activity-meta">' + escapeHtml(formatDate(item.created_at)) + '</div>' +
                    '</article>'
                );
            }).join('');
        } catch (err) {
            if (feed) feed.innerHTML = '<p class="admin-parcels-empty">' + escapeHtml(err.message || t('users_error')) + '</p>';
        }
    }

    async function createUser(e) {
        e.preventDefault();
        var btn = document.getElementById('createUserBtn');
        var form = document.getElementById('createUserForm');
        if (!form) return;

        var payload = Object.fromEntries(new FormData(form).entries());
        if (!payload.agency_id) delete payload.agency_id;

        if (btn) btn.disabled = true;
        try {
            var res = await fetch(apiUrl + '?action=create', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload),
            });
            var data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.error || t('users_error'));
            closeModal('createUserModal');
            form.reset();
            document.getElementById('userPassword').value = 'password123';
            await fetchList();
        } catch (err) {
            showBanner(err.message || t('users_error'), 'error');
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    function bindControls() {
        document.getElementById('usersRefreshBtn')?.addEventListener('click', fetchList);
        document.getElementById('userSearchInput')?.addEventListener('input', renderUsers);
        document.getElementById('userRoleFilter')?.addEventListener('change', renderUsers);
        document.getElementById('userStatusFilter')?.addEventListener('change', renderUsers);
        document.getElementById('userAgencyFilter')?.addEventListener('change', renderUsers);
        document.getElementById('saveUserRoleBtn')?.addEventListener('click', saveRole);
        document.getElementById('createUserForm')?.addEventListener('submit', createUser);

        document.querySelectorAll('[data-modal-open]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                openModal(btn.getAttribute('data-modal-open'));
            });
        });

        document.querySelectorAll('[data-modal-close]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                closeModal(btn.getAttribute('data-modal-close'));
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        bindControls();
        fetchList();
    });
})();
