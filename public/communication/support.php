<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = comm_page_init();
$locale = $ctx['locale'];

comm_render_head(comm_t('comm_support', $locale), $ctx);
comm_render_shell_start('support', $ctx);
?>
<main class="ucc-support-app" id="uccSupportApp">
    <header class="ucc-page-head ucc-support-head">
        <h1><?= htmlspecialchars(comm_t('comm_support', $locale)) ?></h1>
        <div class="ucc-support-stats" id="uccSupportStats">
            <span class="ucc-pill"><i class="fa-solid fa-phone-volume"></i> <strong id="uccStatCallbacks">0</strong> <?= htmlspecialchars(comm_t('comm_support_callbacks', $locale)) ?></span>
            <span class="ucc-pill"><i class="fa-solid fa-ticket"></i> <strong id="uccStatTickets">0</strong> <?= htmlspecialchars(comm_t('comm_support_tickets', $locale)) ?></span>
            <span class="ucc-pill"><i class="fa-solid fa-headset"></i> <strong id="uccStatCalls">0</strong> <?= htmlspecialchars(comm_t('comm_call_active', $locale)) ?></span>
        </div>
    </header>

    <div class="ucc-support-grid">
        <section class="ucc-card ucc-support-acd">
            <div class="ucc-acd-head">
                <h2><?= htmlspecialchars(comm_t('comm_support_queue', $locale)) ?></h2>
                <div class="ucc-acd-status" id="uccAgentStatus">
                    <button type="button" class="ucc-pill is-active" data-status="available"><?= htmlspecialchars(comm_t('comm_queue_status_available', $locale)) ?></button>
                    <button type="button" class="ucc-pill" data-status="busy"><?= htmlspecialchars(comm_t('comm_queue_status_busy', $locale)) ?></button>
                    <button type="button" class="ucc-pill" data-status="away"><?= htmlspecialchars(comm_t('comm_queue_status_away', $locale)) ?></button>
                </div>
            </div>
            <button type="button" class="ucc-btn-primary ucc-acd-assign" id="uccQueueAssign">
                <i class="fa-solid fa-forward"></i> <?= htmlspecialchars(comm_t('comm_queue_take_next', $locale)) ?>
            </button>
            <ul class="ucc-queue-list" id="uccAcdQueue">
                <li class="ucc-empty"><?= htmlspecialchars(comm_t('comm_loading', $locale)) ?></li>
            </ul>
            <h3><?= htmlspecialchars(comm_t('comm_queue_agents', $locale)) ?></h3>
            <ul class="ucc-agent-list" id="uccAcdAgents"></ul>
        </section>

        <section class="ucc-card ucc-support-queue">
            <h2><?= htmlspecialchars(comm_t('comm_support_callbacks', $locale)) ?></h2>
            <ul class="ucc-queue-list" id="uccCallbackList">
                <li class="ucc-empty"><?= htmlspecialchars(comm_t('comm_loading', $locale)) ?></li>
            </ul>
        </section>

        <section class="ucc-card ucc-support-center">
            <h2><?= htmlspecialchars(comm_t('comm_support_tickets', $locale)) ?></h2>
            <form class="ucc-ticket-form" id="uccTicketForm">
                <input type="text" id="uccTicketSubject" placeholder="<?= htmlspecialchars(comm_t('comm_support_new_ticket', $locale)) ?>" required>
                <textarea id="uccTicketDesc" rows="2" placeholder="…"></textarea>
                <button type="submit" class="ucc-btn-primary"><?= htmlspecialchars(comm_t('comm_support_new_ticket', $locale)) ?></button>
            </form>
            <ul class="ucc-ticket-list" id="uccTicketList"></ul>
        </section>

        <aside class="ucc-card ucc-support-context" id="uccContextPanel">
            <h2>360°</h2>
            <div id="uccContextBody" class="ucc-muted"><?= htmlspecialchars(comm_t('comm_select_thread', $locale)) ?></div>
        </aside>
    </div>
</main>
<script>
window.__UCC__ = <?= json_encode([
    'locale' => $locale,
    'api' => $ctx['apiBase'],
    'authApi' => $ctx['authApi'],
    'wsUrl' => $ctx['wsUrl'],
    'labels' => comm_translations()[$locale],
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
</script>
<?php
comm_render_shell_end($ctx, ['support.js']);
?>
