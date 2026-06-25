<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = agent_page_init();
$locale = $ctx['locale'];

agent_render_head(agent_t('delivery_requests', $locale), $ctx);
agent_render_shell_start('delivery_requests', $ctx);
?>
<div class="agent-page">
    <header class="agent-page-head agent-page-head--split">
        <div>
            <h1><?= htmlspecialchars(agent_t('delivery_requests', $locale)) ?></h1>
        </div>
        <button type="button" class="agent-btn agent-btn--primary" id="btnNewRequest">
            <i class="fa-solid fa-plus"></i> <?= htmlspecialchars(agent_t('new_request', $locale)) ?>
        </button>
    </header>

    <div class="agent-toolbar">
        <select id="drFilter" class="agent-select">
            <option value="all">All</option>
            <option value="pending">pending</option>
            <option value="scheduled">scheduled</option>
            <option value="in_progress">in_progress</option>
            <option value="completed">completed</option>
        </select>
    </div>

    <div id="drList" class="agent-dr-list"></div>

    <dialog id="drDialog" class="agent-dialog">
        <form id="drForm" class="agent-form agent-form--fast">
            <h2><?= htmlspecialchars(agent_t('new_request', $locale)) ?></h2>
            <div class="agent-form-row">
                <label><?= htmlspecialchars(agent_t('requester', $locale)) ?> *</label>
                <input type="text" name="requester_name" required>
            </div>
            <div class="agent-form-row">
                <label><?= htmlspecialchars(agent_t('phone', $locale)) ?> *</label>
                <input type="tel" name="requester_phone" required>
            </div>
            <div class="agent-form-row">
                <label><?= htmlspecialchars(agent_t('pickup', $locale)) ?> *</label>
                <input type="text" name="pickup_address" required>
            </div>
            <div class="agent-form-row">
                <label><?= htmlspecialchars(agent_t('delivery', $locale)) ?> *</label>
                <input type="text" name="delivery_address" required>
            </div>
            <div class="agent-form-row agent-form-row--half">
                <div>
                    <label><?= htmlspecialchars(agent_t('parcels_count', $locale)) ?></label>
                    <input type="number" name="parcel_count" min="1" value="1">
                </div>
                <div>
                    <label><?= htmlspecialchars(agent_t('preferred_date', $locale)) ?></label>
                    <input type="date" name="preferred_date">
                </div>
            </div>
            <div class="agent-form-row">
                <label><?= htmlspecialchars(agent_t('notes', $locale)) ?></label>
                <input type="text" name="notes">
            </div>
            <div class="agent-form-actions">
                <button type="button" class="agent-btn" id="drCancel"><?= $locale === 'fr' ? 'Annuler' : 'Cancel' ?></button>
                <button type="submit" class="agent-btn agent-btn--primary"><?= htmlspecialchars(agent_t('save', $locale)) ?></button>
            </div>
        </form>
    </dialog>
</div>
<?php
agent_render_shell_end($ctx, ['agent-delivery-requests.js']);
