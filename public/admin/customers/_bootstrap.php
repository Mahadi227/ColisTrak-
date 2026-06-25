<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/app/Core/Auth.php';
require_once dirname(__DIR__, 2) . '/includes/admin_layout.php';
require_once dirname(__DIR__, 3) . '/app/Services/CustomerSchema.php';
require_once dirname(__DIR__, 3) . '/app/Services/CustomerService.php';

/**
 * @param list<string> $extraLabelKeys
 * @return array<string, mixed>
 */
function customers_page_init(array $extraLabelKeys = []): array
{
    $auth = new Auth();
    $auth->requireLogin();

    $locale = admin_locale();
    $userName = $_SESSION['name'] ?? 'User';
    $agencyName = null;
    $scope = admin_agency_scope();
    $db = Database::connect();
    $moduleEnabled = admin_customers_enabled($db);

    if ($scope['agency_id']) {
        $stmtAg = $db->prepare('SELECT name FROM agencies WHERE id = ? LIMIT 1');
        $stmtAg->execute([$scope['agency_id']]);
        $agencyName = $stmtAg->fetchColumn() ?: null;
    }

    $labelKeys = array_unique(array_merge([
        'customers_loading', 'customers_empty', 'customers_refresh', 'customers_error', 'customers_save',
        'customers_new', 'customers_edit', 'customers_view_profile', 'customers_select', 'customers_module_off',
        'customers_col_code', 'customers_col_name', 'customers_col_phone', 'customers_col_email', 'customers_col_type',
        'customers_col_city', 'customers_col_status', 'customers_col_shipments', 'customers_col_actions',
        'customers_col_tracking', 'customers_col_receiver', 'customers_col_route', 'customers_col_payment',
        'customers_col_amount', 'customers_col_date', 'customers_col_from', 'customers_col_to', 'customers_col_location',
        'customers_kpi_total', 'customers_kpi_active', 'customers_kpi_blocked', 'customers_kpi_company',
        'customers_kpi_shipments', 'customers_kpi_delivered', 'customers_kpi_spent', 'customers_kpi_payments',
        'customers_form_identity', 'customers_form_contact', 'customers_form_address', 'customers_form_hint', 'customers_form_notes',
        'customers_loyalty_tier', 'customers_loyalty_points', 'customers_loyalty_next', 'customers_loyalty_shipments_needed',
        'customers_metric_shipments_total', 'customers_metric_shipments_delivered', 'customers_metric_shipments_active',
        'customers_metric_total_spent', 'customers_metric_avg_value',
        'customer_full_name', 'customer_phone', 'customer_email', 'customer_type', 'customer_individual', 'customer_company',
        'customer_address', 'customer_city', 'customer_country', 'customer_id_type', 'customer_id_number', 'cancel',
    ], $extraLabelKeys));

    $labels = [];
    foreach ($labelKeys as $key) {
        $labels[$key] = admin_t($key, $locale);
    }

    $statusLabels = [];
    foreach (admin_customer_statuses() as $status) {
        $statusLabels[$status] = admin_customer_status_label($status, $locale);
    }

    $typeLabels = [];
    foreach (admin_customer_types() as $type) {
        $typeLabels[$type] = admin_customer_type_label($type, $locale);
    }

    $loyaltyLabels = [];
    foreach (['bronze', 'silver', 'gold', 'platinum'] as $tier) {
        $loyaltyLabels[$tier] = admin_customer_loyalty_label($tier, $locale);
    }

    return [
        'locale' => $locale,
        'userName' => $userName,
        'agencyName' => $agencyName,
        'moduleEnabled' => $moduleEnabled,
        'canManage' => customer_schema_can_manage(),
        'labels' => $labels,
        'statusLabels' => $statusLabels,
        'typeLabels' => $typeLabels,
        'loyaltyLabels' => $loyaltyLabels,
        'apiUrl' => Auth::url('api/customer_manager.php'),
        'assetsPrefix' => Auth::url('assets/'),
        'profileBaseUrl' => Auth::url('admin/customers/profile.php'),
        'editBaseUrl' => Auth::url('admin/customers/edit.php'),
        'listBaseUrl' => Auth::url('admin/customers/customers.php'),
    ];
}

function customers_render_head(array $ctx, string $title): void
{
    admin_render_head($title, $ctx['locale']);
}

function customers_render_script_config(array $ctx, array $extra = []): void
{
    $payload = array_merge([
        'apiUrl' => $ctx['apiUrl'],
        'locale' => $ctx['locale'],
        'labels' => $ctx['labels'],
        'statusLabels' => $ctx['statusLabels'],
        'typeLabels' => $ctx['typeLabels'],
        'loyaltyLabels' => $ctx['loyaltyLabels'],
        'canManage' => $ctx['canManage'],
        'moduleEnabled' => $ctx['moduleEnabled'],
        'statuses' => admin_customer_statuses(),
        'types' => admin_customer_types(),
        'profileBaseUrl' => $ctx['profileBaseUrl'],
        'editBaseUrl' => $ctx['editBaseUrl'],
        'listBaseUrl' => $ctx['listBaseUrl'],
    ], $extra);
    echo '<script>window.__COLISTRAK_CUSTOMERS__ = ' . json_encode($payload, JSON_UNESCAPED_UNICODE) . ';</script>';
}

function customers_render_form_fields(array $ctx, string $locale, ?array $customer = null): void
{
    $c = $customer ?? [];
    ?>
    <section class="admin-drawer-section">
        <h3><?= htmlspecialchars(admin_t('customers_form_identity', $locale)) ?></h3>
        <div class="admin-form-grid">
            <div class="admin-form-group">
                <label for="custType"><?= htmlspecialchars(admin_t('customer_type', $locale)) ?> *</label>
                <select name="type" id="custType" required>
                    <?php foreach (admin_customer_types() as $type): ?>
                        <option value="<?= htmlspecialchars($type) ?>"<?= ($c['type'] ?? 'individual') === $type ? ' selected' : '' ?>>
                            <?= htmlspecialchars(admin_customer_type_label($type, $locale)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="admin-form-group admin-form-span-2">
                <label for="custName"><?= htmlspecialchars(admin_t('customer_full_name', $locale)) ?> *</label>
                <input type="text" name="full_name" id="custName" value="<?= htmlspecialchars((string) ($c['full_name'] ?? '')) ?>" required>
            </div>
            <?php if (!empty($c['id'])): ?>
                <div class="admin-form-group">
                    <label for="custStatus"><?= htmlspecialchars(admin_t('customers_col_status', $locale)) ?></label>
                    <select name="status" id="custStatus">
                        <?php foreach (admin_customer_statuses() as $status): ?>
                            <option value="<?= htmlspecialchars($status) ?>"<?= ($c['status'] ?? 'active') === $status ? ' selected' : '' ?>>
                                <?= htmlspecialchars(admin_customer_status_label($status, $locale)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="admin-drawer-section">
        <h3><?= htmlspecialchars(admin_t('customers_form_contact', $locale)) ?></h3>
        <div class="admin-form-grid">
            <div class="admin-form-group">
                <label for="custPhone"><?= htmlspecialchars(admin_t('customer_phone', $locale)) ?> *</label>
                <input type="tel" name="phone" id="custPhone" value="<?= htmlspecialchars((string) ($c['phone'] ?? '')) ?>" required>
            </div>
            <div class="admin-form-group">
                <label for="custEmail"><?= htmlspecialchars(admin_t('customer_email', $locale)) ?></label>
                <input type="email" name="email" id="custEmail" value="<?= htmlspecialchars((string) ($c['email'] ?? '')) ?>">
            </div>
            <div class="admin-form-group">
                <label for="custIdType"><?= htmlspecialchars(admin_t('customer_id_type', $locale)) ?></label>
                <input type="text" name="id_document_type" id="custIdType" value="<?= htmlspecialchars((string) ($c['id_document_type'] ?? '')) ?>">
            </div>
            <div class="admin-form-group">
                <label for="custIdNumber"><?= htmlspecialchars(admin_t('customer_id_number', $locale)) ?></label>
                <input type="text" name="id_document_number" id="custIdNumber" value="<?= htmlspecialchars((string) ($c['id_document_number'] ?? '')) ?>">
            </div>
        </div>
    </section>

    <section class="admin-drawer-section">
        <h3><?= htmlspecialchars(admin_t('customers_form_address', $locale)) ?></h3>
        <div class="admin-form-grid">
            <div class="admin-form-group admin-form-span-2">
                <label for="custAddress"><?= htmlspecialchars(admin_t('customer_address', $locale)) ?></label>
                <input type="text" name="address_line1" id="custAddress" value="<?= htmlspecialchars((string) ($c['address_line1'] ?? '')) ?>">
            </div>
            <div class="admin-form-group">
                <label for="custCity"><?= htmlspecialchars(admin_t('customer_city', $locale)) ?></label>
                <input type="text" name="city" id="custCity" value="<?= htmlspecialchars((string) ($c['city'] ?? '')) ?>">
            </div>
            <div class="admin-form-group">
                <label for="custCountry"><?= htmlspecialchars(admin_t('customer_country', $locale)) ?></label>
                <input type="text" name="country_code" id="custCountry" value="<?= htmlspecialchars((string) ($c['country_code'] ?? 'CI')) ?>" maxlength="2">
            </div>
            <div class="admin-form-group admin-form-span-2">
                <label for="custNotes"><?= htmlspecialchars(admin_t('customers_form_notes', $locale)) ?></label>
                <textarea name="notes" id="custNotes" rows="3"><?= htmlspecialchars((string) ($c['notes'] ?? '')) ?></textarea>
            </div>
        </div>
    </section>
    <?php
}
