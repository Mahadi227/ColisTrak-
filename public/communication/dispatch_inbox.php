<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = comm_page_init();
$locale = $ctx['locale'];

if (!\App\Services\Communication\CommPermission::canViewAllThreads($ctx['db'], $ctx['userId'], $ctx['roleSlug'])) {
    http_response_code(403);
    die('403 Forbidden');
}

comm_render_head(comm_t('comm_dispatch_inbox', $locale), $ctx);
comm_render_shell_start('dispatch_inbox', $ctx);
?>
<main class="ucc-dispatch-app" id="uccDispatchApp">
    <header class="ucc-page-head ucc-dispatch-head">
        <div>
            <h1><?= htmlspecialchars(comm_t('comm_dispatch_inbox', $locale)) ?></h1>
            <p class="ucc-page-lead"><?= htmlspecialchars(comm_t('comm_dispatch', $locale)) ?></p>
        </div>
        <div class="ucc-dispatch-stats" id="uccDispatchStats">
            <span class="ucc-pill"><strong id="uccInboxTotal">0</strong> total</span>
            <span class="ucc-pill"><strong id="uccInboxUnread">0</strong> <?= htmlspecialchars(comm_t('comm_unread', $locale)) ?></span>
            <span class="ucc-pill"><strong id="uccInboxToday">0</strong> <?= htmlspecialchars(comm_t('comm_filter_today', $locale)) ?></span>
        </div>
    </header>

    <div class="ucc-dispatch-filters" id="uccDispatchFilters">
        <button type="button" class="ucc-pill is-active" data-filter=""><?= htmlspecialchars(comm_t('comm_filter_all', $locale)) ?></button>
        <button type="button" class="ucc-pill" data-filter="unread"><?= htmlspecialchars(comm_t('comm_filter_unread', $locale)) ?></button>
        <button type="button" class="ucc-pill" data-filter="today"><?= htmlspecialchars(comm_t('comm_filter_today', $locale)) ?></button>
    </div>

    <div class="ucc-dispatch-grid">
        <aside class="ucc-card ucc-dispatch-list-wrap">
            <input type="search" class="ucc-search" id="uccDispatchSearch" placeholder="<?= htmlspecialchars(comm_t('comm_search', $locale)) ?>">
            <ul class="ucc-dispatch-list" id="uccDispatchList">
                <li class="ucc-empty"><?= htmlspecialchars(comm_t('comm_loading', $locale)) ?></li>
            </ul>
        </aside>

        <section class="ucc-card ucc-dispatch-chat" id="uccDispatchChat">
            <div class="ucc-chat-empty" id="uccDispatchEmpty">
                <i class="fa-solid fa-inbox"></i>
                <p><?= htmlspecialchars(comm_t('comm_select_thread', $locale)) ?></p>
            </div>
            <div class="ucc-dispatch-active" id="uccDispatchActive" hidden>
                <header class="ucc-dispatch-toolbar">
                    <div>
                        <strong id="uccDispatchDriverName">—</strong>
                        <span class="ucc-muted" id="uccDispatchDriverMeta"></span>
                    </div>
                    <div class="ucc-dispatch-actions">
                        <button type="button" class="ucc-btn-sm" id="uccDispatchClaim"><?= htmlspecialchars(comm_t('comm_dispatch_claim', $locale)) ?></button>
                        <button type="button" class="ucc-btn-sm ucc-btn-primary" id="uccDispatchCall">
                            <i class="fa-solid fa-phone"></i> <?= htmlspecialchars(comm_t('comm_dispatch_call', $locale)) ?>
                        </button>
                    </div>
                </header>
                <div class="ucc-messages ucc-dispatch-messages" id="uccDispatchMessages"></div>
                <footer class="ucc-composer">
                    <form id="uccDispatchComposer">
                        <textarea id="uccDispatchInput" rows="1" placeholder="<?= htmlspecialchars(comm_t('comm_placeholder', $locale)) ?>"></textarea>
                        <button type="submit" class="ucc-send-btn"><i class="fa-solid fa-paper-plane"></i></button>
                    </form>
                </footer>
            </div>
        </section>

        <aside class="ucc-card ucc-dispatch-context" id="uccDispatchContext">
            <h2>360°</h2>
            <div id="uccDispatchContextBody" class="ucc-muted"><?= htmlspecialchars(comm_t('comm_select_thread', $locale)) ?></div>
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
comm_render_shell_end($ctx, ['dispatch-inbox.js']);
?>
