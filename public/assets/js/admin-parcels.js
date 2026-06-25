/**
 * ColisTrak Admin — Parcels module (Customer-aware)
 */
(function () {
    'use strict';

    var cfg = window.__COLISTRAK_PARCELS__ || {};
    var apiUrl = cfg.apiUrl || '';
    var customerApiUrl = cfg.customerApiUrl || '';
    var customersProfileUrl = cfg.customersProfileUrl || '';
    var customersEnabled = !!cfg.customersEnabled;
    var currentEditingId = null;
    var selectedCustomer = null;
    var newCustomerMode = false;
    var customerSearchTimer;

    function t(key) {
        return (cfg.labels && cfg.labels[key]) || key;
    }

    function escapeHtml(value) {
        var div = document.createElement('div');
        div.textContent = value == null ? '' : String(value);
        return div.innerHTML;
    }

    function statusLabel(status) {
        return (cfg.statusLabels && cfg.statusLabels[status]) || status.replace(/_/g, ' ');
    }

    function statusClass(status) {
        if (status === 'delivered') return 'is-delivered';
        if (['in_transit', 'out_for_delivery', 'assigned', 'arrived_at_destination'].indexOf(status) >= 0) return 'is-transit';
        if (['lost', 'damaged', 'returned', 'cancelled'].indexOf(status) >= 0) return 'is-alert';
        return '';
    }

    function formatDate(value) {
        if (!value) return '—';
        var d = new Date(String(value).replace(' ', 'T'));
        if (isNaN(d.getTime())) return value;
        return cfg.locale === 'fr'
            ? d.toLocaleDateString('fr-FR') + ' ' + d.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' })
            : d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }) + ' ' + d.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
    }

    function colCount() {
        return customersEnabled ? 8 : 7;
    }

    function showBanner(msg, type) {
        var b = document.getElementById('parcelsBanner');
        if (!b) return;
        b.hidden = false;
        b.className = 'admin-parcels-banner' + (type ? ' is-' + type : '');
        b.textContent = msg;
    }

    function openDrawer(id) {
        var el = document.getElementById(id);
        if (!el) return;
        el.classList.add('is-open');
        document.body.style.overflow = 'hidden';
        syncParcelPreview();
    }

    function closeDrawer(id) {
        var el = document.getElementById(id);
        if (!el) return;
        el.classList.remove('is-open');
        if (!document.querySelector('.admin-drawer.is-open')) {
            document.body.style.overflow = '';
        }
    }

    function openModal(id) {
        var el = document.getElementById(id);
        if (el) el.classList.add('is-open');
    }

    function closeModal(id) {
        var el = document.getElementById(id);
        if (el) el.classList.remove('is-open');
    }

    function fieldValue(id) {
        var el = document.getElementById(id);
        return el && el.value ? String(el.value).trim() : '';
    }

    function selectLabel(id) {
        var sel = document.getElementById(id);
        if (!sel || !sel.selectedOptions.length) return '—';
        return sel.selectedOptions[0].textContent.trim();
    }

    function senderLabel() {
        if (selectedCustomer) {
            return selectedCustomer.full_name || t('parcels_sender_client');
        }
        if (newCustomerMode) {
            return fieldValue('customer_full_name') || t('customer_new_toggle');
        }
        if (!customersEnabled) {
            return selectLabel('sender_id');
        }
        return t('parcels_sender_client');
    }

    function senderMeta() {
        if (selectedCustomer) {
            return [selectedCustomer.phone, selectedCustomer.customer_code, selectedCustomer.city].filter(Boolean).join(' · ');
        }
        if (newCustomerMode) {
            var parts = [];
            var phone = fieldValue('customer_phone');
            var city = fieldValue('customer_city');
            var type = fieldValue('customer_type');
            if (phone) parts.push(phone);
            if (city) parts.push(city);
            if (type) parts.push(type === 'company' ? t('customer_company') : t('customer_individual'));
            return parts.join(' · ');
        }
        return '';
    }

    function syncParcelPreview() {
        var previewSender = document.getElementById('parcelPreviewSender');
        var previewMeta = document.getElementById('parcelPreviewMeta');
        var previewRoute = document.getElementById('parcelPreviewRoute');
        var previewStatus = document.getElementById('parcelPreviewStatus');
        var previewIcon = document.getElementById('parcelPreviewIcon');

        var origin = selectLabel('origin_agency_id');
        var destination = selectLabel('destination_agency_id');
        var receiver = fieldValue('receiver_name') || '—';
        var receiverPhone = fieldValue('receiver_phone');
        var weight = fieldValue('weight_kg');
        var volume = fieldValue('volume_m3');
        var declared = fieldValue('declared_value');

        var route = origin + ' → ' + destination;
        var receiverLine = receiver;
        if (receiverPhone) receiverLine += ' · ' + receiverPhone;

        var packageParts = [];
        if (weight) packageParts.push(weight + ' kg');
        if (volume) packageParts.push(volume + ' m³');
        if (declared) packageParts.push(declared + ' XOF');

        var meta = senderMeta();
        if (!meta) meta = t('parcels_form_hint');

        if (previewSender) previewSender.textContent = senderLabel();
        if (previewMeta) previewMeta.textContent = meta;
        if (previewRoute) previewRoute.textContent = route + ' · ' + receiverLine;
        if (previewStatus) previewStatus.textContent = packageParts.length ? packageParts.join(' · ') : '—';

        if (previewIcon) {
            var icon = 'fa-box';
            if (newCustomerMode) icon = fieldValue('customer_type') === 'company' ? 'fa-building' : 'fa-user';
            else if (selectedCustomer) icon = selectedCustomer.type === 'company' ? 'fa-building' : 'fa-user';
            previewIcon.innerHTML = '<i class="fa-solid ' + icon + '"></i>';
        }
    }

    function setCustomerType(type) {
        var input = document.getElementById('customer_type');
        if (input) input.value = type;
        document.querySelectorAll('#customerTypePicker .admin-vehicle-type-option').forEach(function (btn) {
            btn.classList.toggle('is-active', btn.getAttribute('data-customer-type') === type);
        });
        syncParcelPreview();
    }

    function buildQuery() {
        var q = document.getElementById('parcelSearchInput');
        var status = document.getElementById('parcelStatusFilter');
        var params = new URLSearchParams();
        if (q && q.value.trim()) params.set('q', q.value.trim());
        if (status && status.value) params.set('status', status.value);
        var qs = params.toString();
        return qs ? '?' + qs : '';
    }

    function updateResultCount(count) {
        var el = document.getElementById('parcelResultCount');
        if (el) el.textContent = t('parcels_results').replace(':count', String(count));
    }

    async function fetchParcels() {
        var tbody = document.getElementById('parcelTableBody');
        if (!tbody) return;

        var cols = colCount();
        tbody.innerHTML = '<tr><td colspan="' + cols + '" class="admin-parcels-loading"><i class="fa-solid fa-spinner fa-spin"></i> ' + escapeHtml(t('parcels_loading')) + '</td></tr>';

        try {
            var res = await fetch(apiUrl + buildQuery(), { credentials: 'same-origin' });
            var result = await res.json();

            if (!res.ok) throw new Error(result.error || t('parcels_error'));

            tbody.innerHTML = '';
            updateResultCount(result.count || (result.data ? result.data.length : 0));

            if (!result.data || result.data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="' + cols + '" class="admin-parcels-empty">' + escapeHtml(t('parcels_empty')) + '</td></tr>';
                return;
            }

            result.data.forEach(function (p) {
                var tr = document.createElement('tr');
                var imageUrl = p.image_url || p.image_path || '';
                var senderCell = '';

                if (customersEnabled) {
                    var senderMetaText = p.sender_phone || '';
                    if (p.sender_code) senderMetaText = p.sender_code + (senderMetaText ? ' · ' + senderMetaText : '');
                    senderCell =
                        '<td><strong>' + escapeHtml(p.sender_name || '—') + '</strong>' +
                        (senderMetaText ? '<br><span class="admin-parcels-sub">' + escapeHtml(senderMetaText) + '</span>' : '') +
                        '</td>';
                }

                tr.innerHTML =
                    '<td><span class="admin-tracking-code">' + escapeHtml(p.tracking_number) + '</span></td>' +
                    senderCell +
                    '<td><strong>' + escapeHtml(p.receiver_name) + '</strong><br><span class="admin-parcels-sub">' + escapeHtml(p.receiver_phone) + '</span></td>' +
                    '<td class="admin-parcels-route">' +
                        escapeHtml(p.origin || '—') +
                        ' <i class="fa-solid fa-arrow-right"></i> ' +
                        escapeHtml(p.destination || '—') +
                    '</td>' +
                    '<td class="admin-parcels-mono">' + escapeHtml(p.weight_kg) + ' kg</td>' +
                    '<td><span class="admin-status-pill ' + statusClass(p.status) + '">' + escapeHtml(statusLabel(p.status)) + '</span></td>' +
                    '<td class="admin-time-cell">' + escapeHtml(formatDate(p.created_at)) + '</td>' +
                    '<td><button type="button" class="admin-parcels-btn" data-action="view">' +
                        '<i class="fa-solid fa-qrcode"></i> ' + escapeHtml(t('parcels_view')) +
                    '</button></td>';

                tr.querySelector('[data-action="view"]').addEventListener('click', function () {
                    viewParcel(p.id, p.tracking_number, imageUrl, p.status);
                });
                tbody.appendChild(tr);
            });
        } catch (err) {
            tbody.innerHTML = '<tr><td colspan="' + cols + '" class="admin-parcels-empty">' + escapeHtml(err.message || t('parcels_error')) + '</td></tr>';
        }
    }

    function viewParcel(id, tracking, imageUrl, status) {
        currentEditingId = id;
        document.getElementById('qrTrackingText').textContent = tracking;
        document.getElementById('qrImage').src =
            'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' + encodeURIComponent(tracking) + '&margin=8';

        var photoEl = document.getElementById('parcelPhoto');
        if (imageUrl) {
            photoEl.src = imageUrl;
            photoEl.hidden = false;
        } else {
            photoEl.hidden = true;
        }

        document.getElementById('statusUpdateSelect').value = status;
        openModal('qrModal');
    }

    function clearCustomerSelection() {
        selectedCustomer = null;
        var hidden = document.getElementById('sender_customer_id');
        var selectedBox = document.getElementById('customerSelected');
        var results = document.getElementById('customerResults');
        var profileLink = document.getElementById('viewCustomerProfileLink');

        if (hidden) hidden.value = '';
        if (selectedBox) selectedBox.hidden = true;
        if (results) { results.hidden = true; results.innerHTML = ''; }
        if (profileLink) profileLink.hidden = true;
        syncParcelPreview();
    }

    function setSelectedCustomer(customer) {
        selectedCustomer = customer;
        newCustomerMode = false;

        var hidden = document.getElementById('sender_customer_id');
        var selectedBox = document.getElementById('customerSelected');
        var results = document.getElementById('customerResults');
        var newForm = document.getElementById('newCustomerForm');
        var searchInput = document.getElementById('customerSearchInput');
        var profileLink = document.getElementById('viewCustomerProfileLink');

        if (hidden) hidden.value = customer ? String(customer.id) : '';

        if (customer && selectedBox) {
            document.getElementById('selectedCustomerName').textContent = customer.full_name || '—';
            var meta = [customer.phone, customer.city, customer.customer_code].filter(Boolean).join(' · ');
            document.getElementById('selectedCustomerMeta').textContent = meta || '—';
            selectedBox.hidden = false;
            if (searchInput) searchInput.value = '';
            if (results) { results.hidden = true; results.innerHTML = ''; }
            if (profileLink && customersProfileUrl) {
                profileLink.href = customersProfileUrl + '?id=' + customer.id;
                profileLink.hidden = false;
            }
        } else if (selectedBox) {
            selectedBox.hidden = true;
            if (profileLink) profileLink.hidden = true;
        }

        if (newForm) newForm.hidden = true;
        syncParcelPreview();
    }

    function clearSelectedCustomer() {
        clearCustomerSelection();
        var searchInput = document.getElementById('customerSearchInput');
        if (searchInput) {
            searchInput.focus();
            searchCustomers(searchInput.value.trim());
        }
    }

    function toggleNewCustomerForm() {
        newCustomerMode = !newCustomerMode;
        var newForm = document.getElementById('newCustomerForm');
        var selectedBox = document.getElementById('customerSelected');
        var hidden = document.getElementById('sender_customer_id');
        var toggleBtn = document.getElementById('toggleNewCustomerBtn');

        if (newCustomerMode) {
            clearCustomerSelection();
            if (hidden) hidden.value = '';
            if (newForm) newForm.hidden = false;
            if (selectedBox) selectedBox.hidden = true;
            if (toggleBtn) toggleBtn.classList.add('is-active');
            setCustomerType('individual');
            document.getElementById('customer_full_name')?.focus();
        } else {
            if (newForm) newForm.hidden = true;
            if (toggleBtn) toggleBtn.classList.remove('is-active');
        }
        syncParcelPreview();
    }

    function renderCustomerResults(items) {
        var results = document.getElementById('customerResults');
        if (!results) return;

        results.innerHTML = '';
        if (!items.length) {
            results.innerHTML = '<div class="admin-customer-empty">' + escapeHtml(t('customer_no_results')) + '</div>';
        } else {
            items.forEach(function (c) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'admin-customer-result-item';
                var meta = [c.phone, c.city, c.customer_code].filter(Boolean).join(' · ');
                btn.innerHTML = '<strong>' + escapeHtml(c.full_name) + '</strong><span>' + escapeHtml(meta) + '</span>';
                btn.addEventListener('click', function () {
                    setSelectedCustomer(c);
                });
                results.appendChild(btn);
            });
        }
        results.hidden = false;
    }

    async function searchCustomers(query) {
        var results = document.getElementById('customerResults');
        if (!results || !customerApiUrl) return;

        try {
            var url = customerApiUrl + '?action=list';
            if (query) url += '&q=' + encodeURIComponent(query);
            var res = await fetch(url, { credentials: 'same-origin' });
            var data = await res.json();
            if (!res.ok) throw new Error(data.error || t('parcels_error'));
            renderCustomerResults(data.rows || data.data || []);
        } catch (err) {
            results.innerHTML = '<div class="admin-customer-empty">' + escapeHtml(err.message) + '</div>';
            results.hidden = false;
        }
    }

    function validateCustomerBeforeSubmit() {
        if (!customersEnabled) return true;

        if (newCustomerMode) {
            var name = document.getElementById('customer_full_name');
            var phone = document.getElementById('customer_phone');
            if (!name || !phone || !name.value.trim() || !phone.value.trim()) {
                showBanner(t('customer_required'), 'error');
                return false;
            }
            return true;
        }

        var hidden = document.getElementById('sender_customer_id');
        if (!hidden || !hidden.value) {
            showBanner(t('customer_required'), 'error');
            return false;
        }
        return true;
    }

    function resetCreateForm() {
        var form = document.getElementById('createParcelForm');
        if (form) form.reset();
        selectedCustomer = null;
        newCustomerMode = false;
        var hidden = document.getElementById('sender_customer_id');
        if (hidden) hidden.value = '';
        var country = document.getElementById('customer_country');
        if (country) country.value = 'CI';
        var newForm = document.getElementById('newCustomerForm');
        if (newForm) newForm.hidden = true;
        var selectedBox = document.getElementById('customerSelected');
        if (selectedBox) selectedBox.hidden = true;
        var results = document.getElementById('customerResults');
        if (results) { results.hidden = true; results.innerHTML = ''; }
        var profileLink = document.getElementById('viewCustomerProfileLink');
        if (profileLink) profileLink.hidden = true;
        var toggleBtn = document.getElementById('toggleNewCustomerBtn');
        if (toggleBtn) toggleBtn.classList.remove('is-active');
        setCustomerType('individual');
        syncParcelPreview();
    }

    function bindCreateForm() {
        var form = document.getElementById('createParcelForm');
        if (!form) return;

        form.addEventListener('input', syncParcelPreview);
        form.addEventListener('change', syncParcelPreview);

        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            if (!validateCustomerBeforeSubmit()) return;

            var btn = document.getElementById('submitBtn');
            var originalHtml = btn.innerHTML;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> ' + escapeHtml(t('parcels_processing'));
            btn.disabled = true;

            try {
                var res = await fetch(apiUrl, {
                    method: 'POST',
                    body: new FormData(form),
                    credentials: 'same-origin',
                });
                var result = await res.json();
                if (!res.ok) throw new Error(result.error || t('parcels_error'));

                closeDrawer('parcelCreateDrawer');
                resetCreateForm();
                showBanner(t('parcels_create_submit'), 'success');
                await fetchParcels();
                viewParcel(result.parcel_id, result.tracking_number, result.image_path, 'pending');
            } catch (err) {
                showBanner(err.message || t('parcels_upload_fail'), 'error');
            } finally {
                btn.innerHTML = originalHtml;
                btn.disabled = false;
            }
        });
    }

    function bindCustomerUi() {
        if (!customersEnabled) return;

        var searchInput = document.getElementById('customerSearchInput');
        if (searchInput) {
            searchInput.addEventListener('input', function () {
                clearTimeout(customerSearchTimer);
                customerSearchTimer = setTimeout(function () {
                    searchCustomers(searchInput.value.trim());
                }, 250);
            });
            searchInput.addEventListener('focus', function () {
                searchCustomers(searchInput.value.trim());
            });
        }

        document.getElementById('changeCustomerBtn')?.addEventListener('click', clearSelectedCustomer);
        document.getElementById('toggleNewCustomerBtn')?.addEventListener('click', toggleNewCustomerForm);

        document.getElementById('customerTypePicker')?.addEventListener('click', function (e) {
            var btn = e.target.closest('.admin-vehicle-type-option');
            if (!btn) return;
            e.preventDefault();
            setCustomerType(btn.getAttribute('data-customer-type'));
        });
    }

    function bindStatusUpdate() {
        var btn = document.getElementById('updateStatusBtn');
        if (!btn) return;

        btn.addEventListener('click', async function () {
            var status = document.getElementById('statusUpdateSelect').value;
            try {
                var res = await fetch(apiUrl, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    credentials: 'same-origin',
                    body: JSON.stringify({ id: currentEditingId, status: status }),
                });
                if (!res.ok) {
                    var result = await res.json();
                    throw new Error(result.error || t('parcels_update_fail'));
                }
                closeModal('qrModal');
                fetchParcels();
            } catch (err) {
                showBanner(err.message || t('parcels_update_fail'), 'error');
            }
        });
    }

    function bindFilters() {
        var search = document.getElementById('parcelSearchInput');
        var status = document.getElementById('parcelStatusFilter');
        var refresh = document.getElementById('parcelRefreshBtn');
        var debounce;

        if (search) {
            search.addEventListener('input', function () {
                clearTimeout(debounce);
                debounce = setTimeout(fetchParcels, 350);
            });
        }

        if (status) status.addEventListener('change', fetchParcels);
        if (refresh) refresh.addEventListener('click', fetchParcels);
    }

    function bindDrawers() {
        document.getElementById('openCreateParcelBtn')?.addEventListener('click', function () {
            resetCreateForm();
            openDrawer('parcelCreateDrawer');
            if (customersEnabled) {
                searchCustomers('');
            }
        });

        document.querySelectorAll('[data-drawer-close]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                closeDrawer(btn.getAttribute('data-drawer-close'));
            });
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeDrawer('parcelCreateDrawer');
        });
    }

    function bindModals() {
        document.querySelectorAll('[data-modal-close]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                closeModal(btn.getAttribute('data-modal-close'));
            });
        });

        document.querySelectorAll('.admin-modal').forEach(function (modal) {
            modal.addEventListener('click', function (e) {
                if (e.target === modal) closeModal(modal.id);
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        bindDrawers();
        bindModals();
        bindCreateForm();
        bindCustomerUi();
        bindStatusUpdate();
        bindFilters();
        fetchParcels();
    });

    window.ColisTrakParcels = { fetchParcels: fetchParcels, openDrawer: openDrawer };
})();
