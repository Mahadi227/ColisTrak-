<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = agent_page_init();
$locale = $ctx['locale'];

agent_render_head(agent_t('register_customer', $locale), $ctx);
agent_render_shell_start('register_customer', $ctx);
?>
<div class="agent-page agent-page--form">
    <header class="agent-page-head">
        <h1><?= htmlspecialchars(agent_t('register_customer', $locale)) ?></h1>
    </header>

    <form id="agentRegisterCustomer" class="agent-form agent-form--fast">
        <div class="agent-form-row">
            <label><?= htmlspecialchars(agent_t('name', $locale)) ?> *</label>
            <input type="text" name="full_name" required autofocus autocomplete="name">
        </div>
        <div class="agent-form-row">
            <label><?= htmlspecialchars(agent_t('phone', $locale)) ?> *</label>
            <input type="tel" name="phone" required autocomplete="tel">
        </div>
        <div class="agent-form-row">
            <label><?= htmlspecialchars(agent_t('email', $locale)) ?></label>
            <input type="email" name="email" autocomplete="email">
        </div>
        <div class="agent-form-row">
            <label><?= htmlspecialchars(agent_t('address', $locale)) ?></label>
            <input type="text" name="address_line1">
        </div>
        <div class="agent-form-row agent-form-row--half">
            <div>
                <label><?= htmlspecialchars($locale === 'fr' ? 'Ville' : 'City') ?></label>
                <input type="text" name="city" value="<?= htmlspecialchars($ctx['agency']['city'] ?? '') ?>">
            </div>
            <div>
                <label><?= htmlspecialchars($locale === 'fr' ? 'Type' : 'Type') ?></label>
                <select name="type">
                    <option value="individual"><?= $locale === 'fr' ? 'Particulier' : 'Individual' ?></option>
                    <option value="company"><?= $locale === 'fr' ? 'Entreprise' : 'Company' ?></option>
                </select>
            </div>
        </div>
        <div class="agent-form-actions">
            <button type="submit" class="agent-btn agent-btn--primary agent-btn--lg">
                <i class="fa-solid fa-check"></i> <?= htmlspecialchars(agent_t('save', $locale)) ?>
            </button>
            <a href="create_parcel.php" class="agent-btn agent-btn--lg"><?= htmlspecialchars(agent_t('create_parcel', $locale)) ?> →</a>
        </div>
    </form>
</div>
<?php
agent_render_shell_end($ctx, ['agent-register.js']);
