<?php

declare(strict_types=1);

require_once __DIR__ . '/_account.php';

$labelKeys = [
    'profile_loading', 'profile_error', 'profile_saved', 'profile_password_saved',
    'profile_section_identity', 'profile_section_security', 'profile_section_preferences',
    'profile_role', 'profile_agency', 'profile_member_since', 'profile_last_login',
    'profile_locale', 'profile_current_password', 'profile_new_password',
    'profile_confirm_password', 'profile_change_password', 'profile_save',
    'users_first_name', 'users_last_name', 'users_email', 'users_never_login', 'cancel',
];

$ctx = admin_account_page_init($labelKeys);
$ctx['apiUrl'] = Auth::url('api/profile_manager.php');
$locale = $ctx['locale'];
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<head>
    <?php admin_render_head(admin_t('profile_title', $locale), $locale); ?>
</head>
<body>
<div class="admin-shell">
    <?php admin_render_sidebar('profile', $locale); ?>
    <div class="admin-main">
        <?php admin_render_command_bar($ctx['userName'], $locale, $ctx['agencyName']); ?>
        <?php admin_render_account_subnav('profile', $locale); ?>

        <header class="admin-page-header">
            <div>
                <h1><?= htmlspecialchars(admin_t('profile_title', $locale)) ?></h1>
                <p><?= htmlspecialchars(admin_t('profile_subtitle', $locale)) ?></p>
            </div>
        </header>

        <div class="admin-content admin-account-content">
            <div class="admin-parcels-banner" id="profileBanner" hidden role="status"></div>

            <div class="admin-account-grid" id="profileLoading">
                <div class="admin-parcels-loading">
                    <i class="fa-solid fa-spinner fa-spin"></i>
                    <?= htmlspecialchars(admin_t('profile_loading', $locale)) ?>
                </div>
            </div>

            <div class="admin-account-grid" id="profileContent" hidden>
                <section class="admin-panel admin-account-panel">
                    <header class="admin-panel-head"><h2><?= htmlspecialchars(admin_t('profile_section_identity', $locale)) ?></h2></header>
                    <form id="profileForm" class="admin-form-grid admin-account-form">
                        <label class="admin-form-field">
                            <span><?= htmlspecialchars(admin_t('users_first_name', $locale)) ?></span>
                            <input type="text" id="profileFirstName" required>
                        </label>
                        <label class="admin-form-field">
                            <span><?= htmlspecialchars(admin_t('users_last_name', $locale)) ?></span>
                            <input type="text" id="profileLastName" required>
                        </label>
                        <label class="admin-form-field">
                            <span><?= htmlspecialchars(admin_t('users_email', $locale)) ?></span>
                            <input type="email" id="profileEmail" disabled>
                        </label>
                        <label class="admin-form-field">
                            <span><?= htmlspecialchars(admin_t('profile_role', $locale)) ?></span>
                            <input type="text" id="profileRole" disabled>
                        </label>
                        <label class="admin-form-field">
                            <span><?= htmlspecialchars(admin_t('profile_agency', $locale)) ?></span>
                            <input type="text" id="profileAgency" disabled>
                        </label>
                        <label class="admin-form-field">
                            <span><?= htmlspecialchars(admin_t('profile_member_since', $locale)) ?></span>
                            <input type="text" id="profileMemberSince" disabled>
                        </label>
                        <label class="admin-form-field">
                            <span><?= htmlspecialchars(admin_t('profile_last_login', $locale)) ?></span>
                            <input type="text" id="profileLastLogin" disabled>
                        </label>
                        <label class="admin-form-field">
                            <span><?= htmlspecialchars(admin_t('agencies_phone', $locale)) ?></span>
                            <input type="tel" id="profilePhone">
                        </label>
                        <div class="admin-form-actions">
                            <button type="submit" class="admin-parcels-primary" id="profileSaveBtn">
                                <i class="fa-solid fa-floppy-disk"></i>
                                <?= htmlspecialchars(admin_t('profile_save', $locale)) ?>
                            </button>
                        </div>
                    </form>
                </section>

                <section class="admin-panel admin-account-panel">
                    <header class="admin-panel-head"><h2><?= htmlspecialchars(admin_t('profile_section_preferences', $locale)) ?></h2></header>
                    <form id="profilePrefsForm" class="admin-form-grid admin-account-form">
                        <label class="admin-form-field">
                            <span><?= htmlspecialchars(admin_t('profile_locale', $locale)) ?></span>
                            <select id="profileLocale">
                                <option value="fr">Français</option>
                                <option value="en">English</option>
                            </select>
                        </label>
                    </form>
                </section>

                <section class="admin-panel admin-account-panel">
                    <header class="admin-panel-head"><h2><?= htmlspecialchars(admin_t('profile_section_security', $locale)) ?></h2></header>
                    <form id="passwordForm" class="admin-form-grid admin-account-form">
                        <label class="admin-form-field">
                            <span><?= htmlspecialchars(admin_t('profile_current_password', $locale)) ?></span>
                            <input type="password" id="profileCurrentPassword" autocomplete="current-password">
                        </label>
                        <label class="admin-form-field">
                            <span><?= htmlspecialchars(admin_t('profile_new_password', $locale)) ?></span>
                            <input type="password" id="profileNewPassword" autocomplete="new-password">
                        </label>
                        <label class="admin-form-field">
                            <span><?= htmlspecialchars(admin_t('profile_confirm_password', $locale)) ?></span>
                            <input type="password" id="profileConfirmPassword" autocomplete="new-password">
                        </label>
                        <div class="admin-form-actions">
                            <button type="submit" class="admin-parcels-secondary" id="passwordSaveBtn">
                                <i class="fa-solid fa-key"></i>
                                <?= htmlspecialchars(admin_t('profile_change_password', $locale)) ?>
                            </button>
                        </div>
                    </form>
                </section>
            </div>
        </div>
    </div>
</div>

<?php admin_account_render_script_config($ctx, 'PROFILE'); ?>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/theme.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin-profile.js"></script>
</body>
</html>
