/**
 * ColisTrak Admin — Customer management
 */
(function () {
    'use strict';

    var cfg = window.__COLISTRAK_CUSTOMERS__ || {};
    var apiUrl = cfg.apiUrl || '';
    var page = cfg.page || 'customers';
    var listAction = cfg.listAction || 'list';
    var saveAction = cfg.saveAction || 'create';
    var canManage = !!cfg.canManage;
    var moduleEnabled = cfg.moduleEnabled !== false;
    var profileBaseUrl = cfg.profileBaseUrl || 'profile.php';
    var editBaseUrl = cfg.editBaseUrl || 'edit.php';
    var listBaseUrl = cfg.listBaseUrl || 'customers.php';

    var customers = [];
    var rows = [];
    var searchTimer = null;

    function t(key, replace) {
        var text = (cfg.labels && cfg.labels[key]) || key;
        if (replace) {
            Object.keys(replace).forEach(function (k) {
                text = text.replace(':' + k, replace[k]);
            });
        }
        return text;
    }

    function statusLabel(status) {
        return (cfg.statusLabels && cfg.statusLabels[status]) || status;
    }

    function typeLabel(type) {
        return (cfg.typeLabels && cfg.typeLabels[type]) || type;
    }

    function loyaltyLabel(tier) {
        return (cfg.loyaltyLabels && cfg.loyaltyLabels[tier]) || tier;
    }

    function statusClass(status) {
        if (status === 'active') return 'is-delivered';
        if (status === 'archived') return 'is-transit';
        return 'is-alert';
    }

    function escapeHtml(v) {
        var d = document.createElement('div');
        d.textContent = v == null ? '' : String(v);
        return d.innerHTML;
    }

    function showBanner(msg, type) {
        var b = document.getElementById('customersBanner');
        if (!b) return;
        b.hidden = false;
        b.className = 'admin-parcels-banner' + (type ? ' is-' + type : '');
        b.textContent = msg;
    }

    function currentCustomerId() {
        var sel = document.getElementById('profileCustomerSelect');
        if (sel && sel.value) return parseInt(sel.value, 10);
        return cfg.initialCustomerId || 0;
    }

    function profileUrl(id, section) {
        var url = profileBaseUrl + '?id=' + id;
        if (section && section !== 'profile') url += '&section=' + section;
        return url;
    }

    function shipmentsUrl(id) {
        return 'shipments.php?id=' + id;
    }

    function renderKpis(stats) {
        var el = document.getElementById('customersKpis');
        if (!el) return;
        var cards = [];

        if (page === 'shipments') {
            cards = [{ label: t('customers_kpi_shipments'), value: stats.total || 0 }];
        } else if (page === 'payments') {
            cards = [
                { label: t('customers_kpi_payments'), value: stats.total || 0 },
                { label: t('customers_kpi_spent'), value: (stats.amount != null ? stats.amount : 0) + ' XOF' },
            ];
        } else if (page === 'history') {
            cards = [{ label: t('customers_nav_history'), value: stats.total || 0 }];
        } else {
            cards = [
                { label: t('customers_kpi_total'), value: stats.total || 0 },
                { label: t('customers_kpi_active'), value: stats.active || 0 },
                { label: t('customers_kpi_blocked'), value: stats.blocked || 0 },
                { label: t('customers_kpi_company'), value: stats.company || 0 },
            ];
        }

        el.innerHTML = cards.map(function (c) {
            return '<article class="admin-metric-card"><span class="admin-metric-label">' + escapeHtml(c.label) +
                '</span><strong class="admin-metric-value">' + escapeHtml(String(c.value)) + '</strong></article>';
        }).join('');
    }

    function renderCustomersTable(data) {
        var wrap = document.getElementById('customersTableWrap');
        if (!wrap) return;
        if (!data.length) {
            wrap.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(t('customers_empty')) + '</div>';
            return;
        }
        var body = data.map(function (c) {
            var actions = '<td class="admin-table-actions">' +
                '<a href="' + escapeHtml(profileUrl(c.id)) + '" class="admin-table-action" title="' + escapeHtml(t('customers_view_profile')) + '"><i class="fa-solid fa-user"></i></a>';
            if (canManage) {
                actions += '<a href="' + escapeHtml(editBaseUrl + '?id=' + c.id) + '" class="admin-table-action" title="' + escapeHtml(t('customers_edit')) + '"><i class="fa-solid fa-pen"></i></a>';
            }
            actions += '</td>';
            return '<tr>' +
                '<td><span class="admin-tracking-code">' + escapeHtml(c.customer_code || '—') + '</span></td>' +
                '<td><strong>' + escapeHtml(c.full_name) + '</strong></td>' +
                '<td>' + escapeHtml(c.phone || '—') + '</td>' +
                '<td>' + escapeHtml(c.email || '—') + '</td>' +
                '<td>' + escapeHtml(typeLabel(c.type)) + '</td>' +
                '<td>' + escapeHtml(c.city || '—') + '</td>' +
                '<td><span class="admin-status-pill ' + statusClass(c.status) + '">' + escapeHtml(statusLabel(c.status)) + '</span></td>' +
                '<td>' + escapeHtml(String(c.shipment_count != null ? c.shipment_count : 0)) + '</td>' +
                actions +
            '</tr>';
        }).join('');
        wrap.innerHTML = '<table class="admin-parcels-table"><thead><tr>' +
            '<th>' + escapeHtml(t('customers_col_code')) + '</th>' +
            '<th>' + escapeHtml(t('customers_col_name')) + '</th>' +
            '<th>' + escapeHtml(t('customers_col_phone')) + '</th>' +
            '<th>' + escapeHtml(t('customers_col_email')) + '</th>' +
            '<th>' + escapeHtml(t('customers_col_type')) + '</th>' +
            '<th>' + escapeHtml(t('customers_col_city')) + '</th>' +
            '<th>' + escapeHtml(t('customers_col_status')) + '</th>' +
            '<th>' + escapeHtml(t('customers_col_shipments')) + '</th>' +
            '<th>' + escapeHtml(t('customers_col_actions')) + '</th>' +
        '</tr></thead><tbody>' + body + '</tbody></table>';
    }

    function renderShipmentsTable(data) {
        var wrap = document.getElementById('customersTableWrap');
        if (!wrap) return;
        if (!data.length) {
            wrap.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(t('customers_empty')) + '</div>';
            return;
        }
        var body = data.map(function (r) {
            return '<tr>' +
                '<td><span class="admin-tracking-code">' + escapeHtml(r.tracking_number) + '</span></td>' +
                '<td>' + escapeHtml(r.receiver_name) + '</td>' +
                '<td>' + escapeHtml((r.origin_name || '') + ' → ' + (r.destination_name || '')) + '</td>' +
                '<td><span class="admin-status-pill is-transit">' + escapeHtml(r.status) + '</span></td>' +
                '<td>' + escapeHtml(r.payment_status || '—') + '</td>' +
                '<td>' + escapeHtml(String(r.quoted_price != null ? r.quoted_price : 0) + ' XOF') + '</td>' +
                '<td>' + escapeHtml(r.created_at || '—') + '</td>' +
            '</tr>';
        }).join('');
        wrap.innerHTML = '<table class="admin-parcels-table"><thead><tr>' +
            '<th>' + escapeHtml(t('customers_col_tracking')) + '</th>' +
            '<th>' + escapeHtml(t('customers_col_receiver')) + '</th>' +
            '<th>' + escapeHtml(t('customers_col_route')) + '</th>' +
            '<th>' + escapeHtml(t('customers_col_status')) + '</th>' +
            '<th>' + escapeHtml(t('customers_col_payment')) + '</th>' +
            '<th>' + escapeHtml(t('customers_col_amount')) + '</th>' +
            '<th>' + escapeHtml(t('customers_col_date')) + '</th>' +
        '</tr></thead><tbody>' + body + '</tbody></table>';
    }

    function renderHistoryTable(data) {
        var wrap = document.getElementById('profileContent');
        if (!wrap) return;
        if (!data.length) {
            wrap.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(t('customers_empty')) + '</div>';
            return;
        }
        var body = data.map(function (r) {
            return '<tr>' +
                '<td><span class="admin-tracking-code">' + escapeHtml(r.tracking_number) + '</span></td>' +
                '<td>' + escapeHtml(r.from_status || '—') + '</td>' +
                '<td>' + escapeHtml(r.to_status) + '</td>' +
                '<td>' + escapeHtml(r.location_desc || '—') + '</td>' +
                '<td>' + escapeHtml(r.created_at || '—') + '</td>' +
            '</tr>';
        }).join('');
        wrap.innerHTML = '<div class="admin-parcels-table-wrap"><table class="admin-parcels-table"><thead><tr>' +
            '<th>' + escapeHtml(t('customers_col_tracking')) + '</th>' +
            '<th>' + escapeHtml(t('customers_col_from')) + '</th>' +
            '<th>' + escapeHtml(t('customers_col_to')) + '</th>' +
            '<th>' + escapeHtml(t('customers_col_location')) + '</th>' +
            '<th>' + escapeHtml(t('customers_col_date')) + '</th>' +
        '</tr></thead><tbody>' + body + '</tbody></table></div>';
    }

    function renderPaymentsTable(data) {
        var wrap = document.getElementById('profileContent');
        if (!wrap) return;
        if (!data.length) {
            wrap.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(t('customers_empty')) + '</div>';
            return;
        }
        var body = data.map(function (r) {
            return '<tr>' +
                '<td><span class="admin-tracking-code">' + escapeHtml(r.reference) + '</span></td>' +
                '<td>' + escapeHtml(r.method || '—') + '</td>' +
                '<td><span class="admin-status-pill ' + (r.status === 'completed' ? 'is-delivered' : 'is-transit') + '">' + escapeHtml(r.status) + '</span></td>' +
                '<td>' + escapeHtml(String(r.amount != null ? r.amount : 0) + ' XOF') + '</td>' +
                '<td>' + escapeHtml(String(r.parcel_count != null ? r.parcel_count : 0)) + '</td>' +
                '<td>' + escapeHtml(r.paid_at || r.created_at || '—') + '</td>' +
            '</tr>';
        }).join('');
        wrap.innerHTML = '<div class="admin-parcels-table-wrap"><table class="admin-parcels-table"><thead><tr>' +
            '<th>' + escapeHtml(t('customers_col_code')) + '</th>' +
            '<th>' + escapeHtml(t('customers_col_payment')) + '</th>' +
            '<th>' + escapeHtml(t('customers_col_status')) + '</th>' +
            '<th>' + escapeHtml(t('customers_col_amount')) + '</th>' +
            '<th>' + escapeHtml(t('customers_col_shipments')) + '</th>' +
            '<th>' + escapeHtml(t('customers_col_date')) + '</th>' +
        '</tr></thead><tbody>' + body + '</tbody></table></div>';
    }

    function renderStatistics(stats) {
        var el = document.getElementById('profileContent');
        if (!el) return;
        var cards = [
            { label: t('customers_metric_shipments_total'), value: stats.shipments_total },
            { label: t('customers_metric_shipments_delivered'), value: stats.shipments_delivered },
            { label: t('customers_metric_shipments_active'), value: stats.shipments_active },
            { label: t('customers_metric_total_spent'), value: (stats.total_spent != null ? stats.total_spent : 0) + ' XOF' },
            { label: t('customers_metric_avg_value'), value: (stats.avg_parcel_value != null ? stats.avg_parcel_value : 0) + ' XOF' },
            { label: t('customers_kpi_payments'), value: stats.payments_count },
        ];
        el.innerHTML = '<section class="admin-metric-strip">' + cards.map(function (c) {
            return '<article class="admin-metric-card"><span class="admin-metric-label">' + escapeHtml(c.label) +
                '</span><strong class="admin-metric-value">' + escapeHtml(String(c.value != null ? c.value : 0)) + '</strong></article>';
        }).join('') + '</section>';
    }

    function renderLoyalty(loyalty) {
        var el = document.getElementById('profileContent');
        if (!el) return;
        var tier = loyalty.tier || 'bronze';
        var nextText = loyalty.next_tier
            ? loyaltyLabel(loyalty.next_tier) + ' — ' + t('customers_loyalty_shipments_needed', { count: loyalty.shipments_to_next })
            : '—';
        el.innerHTML =
            '<div class="admin-drawer-preview" style="margin-bottom:1.5rem;">' +
                '<div class="admin-drawer-preview-icon"><i class="fa-solid fa-star"></i></div>' +
                '<div class="admin-drawer-preview-body">' +
                    '<strong>' + escapeHtml(loyaltyLabel(tier)) + '</strong>' +
                    '<span>' + escapeHtml(t('customers_loyalty_points')) + ': ' + escapeHtml(String(loyalty.points || 0)) + '</span>' +
                    '<span>' + escapeHtml(t('customers_loyalty_next')) + ': ' + escapeHtml(nextText) + '</span>' +
                '</div>' +
                '<span class="admin-status-pill is-delivered">' + escapeHtml(loyaltyLabel(tier)) + '</span>' +
            '</div>' +
            '<section class="admin-metric-strip">' +
                '<article class="admin-metric-card"><span class="admin-metric-label">' + escapeHtml(t('customers_metric_shipments_total')) +
                '</span><strong class="admin-metric-value">' + escapeHtml(String(loyalty.stats.shipments_total || 0)) + '</strong></article>' +
                '<article class="admin-metric-card"><span class="admin-metric-label">' + escapeHtml(t('customers_metric_total_spent')) +
                '</span><strong class="admin-metric-value">' + escapeHtml(String(loyalty.stats.total_spent || 0) + ' XOF') + '</strong></article>' +
            '</section>';
    }

    function renderProfileOverview(customer, stats, loyalty) {
        var el = document.getElementById('profileContent');
        if (!el) return;
        var tier = loyalty.tier || 'bronze';
        el.innerHTML =
            '<div class="admin-drawer-preview" style="margin-bottom:1.5rem;">' +
                '<div class="admin-drawer-preview-icon"><i class="fa-solid fa-user"></i></div>' +
                '<div class="admin-drawer-preview-body">' +
                    '<strong>' + escapeHtml(customer.full_name) + '</strong>' +
                    '<span>' + escapeHtml(customer.customer_code || '') + ' · ' + escapeHtml(customer.phone || '') + '</span>' +
                    '<span>' + escapeHtml(customer.email || '—') + ' · ' + escapeHtml(typeLabel(customer.type)) + '</span>' +
                    '<span>' + escapeHtml(customer.address_line1 || '') + (customer.city ? ', ' + escapeHtml(customer.city) : '') + '</span>' +
                '</div>' +
                '<span class="admin-status-pill ' + statusClass(customer.status) + '">' + escapeHtml(statusLabel(customer.status)) + '</span>' +
            '</div>' +
            '<section class="admin-metric-strip">' +
                '<article class="admin-metric-card"><span class="admin-metric-label">' + escapeHtml(t('customers_metric_shipments_total')) +
                '</span><strong class="admin-metric-value">' + escapeHtml(String(stats.shipments_total || 0)) + '</strong></article>' +
                '<article class="admin-metric-card"><span class="admin-metric-label">' + escapeHtml(t('customers_loyalty_tier')) +
                '</span><strong class="admin-metric-value">' + escapeHtml(loyaltyLabel(tier)) + '</strong></article>' +
                '<article class="admin-metric-card"><span class="admin-metric-label">' + escapeHtml(t('customers_loyalty_points')) +
                '</span><strong class="admin-metric-value">' + escapeHtml(String(loyalty.points || 0)) + '</strong></article>' +
                '<article class="admin-metric-card"><span class="admin-metric-label">' + escapeHtml(t('customers_metric_total_spent')) +
                '</span><strong class="admin-metric-value">' + escapeHtml(String(stats.total_spent || 0) + ' XOF') + '</strong></article>' +
            '</section>';
    }

    function populateCustomerSelect() {
        var sel = document.getElementById('profileCustomerSelect');
        if (!sel) return;
        sel.innerHTML = customers.map(function (c) {
            return '<option value="' + escapeHtml(c.id) + '">' + escapeHtml(c.full_name + ' (' + (c.customer_code || c.phone) + ')') + '</option>';
        }).join('');
    }

    function updateNavLinks(customerId) {
        document.querySelectorAll('.admin-agencies-subnav-link.is-disabled').forEach(function (link) {
            link.classList.remove('is-disabled');
        });
        if (customerId <= 0) return;
        var map = {
            history: profileUrl(customerId, 'history'),
            shipments: shipmentsUrl(customerId),
            payments: profileUrl(customerId, 'payments'),
            statistics: profileUrl(customerId, 'statistics'),
            loyalty: profileUrl(customerId, 'loyalty'),
        };
        document.querySelectorAll('.admin-agencies-subnav-list a').forEach(function (a) {
            var href = a.getAttribute('href') || '';
            Object.keys(map).forEach(function (key) {
                if (href.indexOf(key === 'shipments' ? 'shipments.php' : 'section=' + key) !== -1 || (key === 'shipments' && href.indexOf('shipments.php') !== -1)) {
                    a.setAttribute('href', map[key]);
                }
            });
        });
    }

    async function loadList(query) {
        try {
            var url = apiUrl + '?action=' + encodeURIComponent(listAction);
            if (query) url += '&q=' + encodeURIComponent(query);
            if (page === 'shipments' || page === 'history' || page === 'payments' || page === 'statistics' || page === 'loyalty') {
                var cid = currentCustomerId();
                if (cid <= 0) throw new Error(t('customers_select'));
                url = apiUrl + '?action=' + encodeURIComponent(listAction) + '&id=' + cid;
            }
            var res = await fetch(url, { credentials: 'same-origin' });
            var data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.error || t('customers_error'));

            if (page === 'customers') {
                rows = data.rows || [];
                renderKpis(data.stats || {});
                renderCustomersTable(rows);
                return;
            }

            if (page === 'shipments') {
                rows = data.rows || [];
                renderKpis(data.stats || {});
                renderShipmentsTable(rows);
                return;
            }

            if (page === 'profile') {
                var profileRes = await fetch(apiUrl + '?action=profile&id=' + currentCustomerId(), { credentials: 'same-origin' });
                var profileData = await profileRes.json();
                if (!profileRes.ok || !profileData.success) throw new Error(profileData.error || t('customers_error'));
                renderProfileOverview(profileData.customer, profileData.statistics || {}, profileData.loyalty || {});
                return;
            }

            if (page === 'history') {
                renderKpis(data.stats || {});
                renderHistoryTable(data.rows || []);
            } else if (page === 'payments') {
                renderKpis(data.stats || {});
                renderPaymentsTable(data.rows || []);
            } else if (page === 'statistics') {
                renderStatistics(data.stats || {});
            } else if (page === 'loyalty') {
                renderLoyalty(data.loyalty || {});
            }
        } catch (err) {
            var wrap = document.getElementById('customersTableWrap') || document.getElementById('profileContent');
            if (wrap) wrap.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(err.message) + '</div>';
            showBanner(err.message, 'error');
        }
    }

    async function loadCustomersForSelect() {
        var res = await fetch(apiUrl + '?action=list', { credentials: 'same-origin' });
        var data = await res.json();
        if (!res.ok || !data.success) throw new Error(data.error || t('customers_error'));
        customers = data.rows || [];
        populateCustomerSelect();
        if (!customers.length) {
            var el = document.getElementById('profileContent');
            if (el) el.innerHTML = '<div class="admin-parcels-empty">' + escapeHtml(t('customers_empty')) + '</div>';
            return false;
        }
        var initialId = cfg.initialCustomerId || parseInt(customers[0].id, 10);
        var sel = document.getElementById('profileCustomerSelect');
        if (sel) sel.value = String(initialId);
        updateNavLinks(initialId);
        return true;
    }

    function bindForm() {
        var form = document.getElementById('customerForm');
        if (!form) return;
        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            var submitBtn = document.getElementById('customerSubmitBtn');
            if (submitBtn) submitBtn.disabled = true;
            try {
                var fd = new FormData(form);
                var body = Object.fromEntries(fd.entries());
                if (body.id) body.id = parseInt(body.id, 10);
                else delete body.id;
                var res = await fetch(apiUrl + '?action=' + saveAction, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(body),
                });
                var data = await res.json();
                if (!res.ok || !data.success) throw new Error(data.error || t('customers_error'));
                showBanner(t('customers_save'), 'success');
                if (page === 'create') {
                    window.location.href = profileBaseUrl + '?id=' + (data.customer_id || data.customer.id);
                } else if (page === 'edit') {
                    window.location.href = profileBaseUrl + '?id=' + body.id;
                }
            } catch (err) {
                showBanner(err.message, 'error');
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    }

    function navigateWithCustomer(id) {
        if (page === 'shipments') {
            window.location.href = shipmentsUrl(id);
        } else {
            var section = page === 'profile' ? '' : page;
            window.location.href = profileUrl(id, section || null);
        }
    }

    document.addEventListener('DOMContentLoaded', async function () {
        if (!moduleEnabled) return;

        document.getElementById('customersRefreshBtn')?.addEventListener('click', function () {
            if (page === 'customers') {
                var q = document.getElementById('customersSearch');
                loadList(q ? q.value.trim() : '');
            } else {
                loadList();
            }
        });

        document.getElementById('customersSearch')?.addEventListener('input', function () {
            clearTimeout(searchTimer);
            var q = this.value.trim();
            searchTimer = setTimeout(function () { loadList(q); }, 300);
        });

        document.getElementById('profileCustomerSelect')?.addEventListener('change', function () {
            navigateWithCustomer(parseInt(this.value, 10));
        });

        if (page === 'create' || page === 'edit') bindForm();

        if (page === 'customers') {
            loadList();
        } else if (['profile', 'shipments', 'history', 'payments', 'statistics', 'loyalty'].indexOf(page) !== -1) {
            var ok = await loadCustomersForSelect();
            if (ok) loadList();
        }
    });
})();
