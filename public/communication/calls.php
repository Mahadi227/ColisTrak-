<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = comm_page_init();
$locale = $ctx['locale'];

comm_render_head(comm_t('comm_calls', $locale), $ctx);
comm_render_shell_start('calls', $ctx);
?>
<main class="ucc-page ucc-calls-page">
    <header class="ucc-page-head">
        <h1><?= htmlspecialchars(comm_t('comm_calls', $locale)) ?></h1>
        <p class="ucc-page-lead"><?= htmlspecialchars(comm_t('comm_call_dial', $locale)) ?></p>
    </header>

    <div class="ucc-calls-grid">
        <section class="ucc-card ucc-dial-panel">
            <input type="search" class="ucc-search" id="uccDialSearch" placeholder="<?= htmlspecialchars(comm_t('comm_search', $locale)) ?>">
            <ul class="ucc-contact-pick-list" id="uccDialContacts">
                <li class="ucc-empty"><?= htmlspecialchars(comm_t('comm_loading', $locale)) ?></li>
            </ul>
        </section>
        <section class="ucc-card ucc-call-active-panel" id="uccActiveCallPanel">
            <h2><?= htmlspecialchars(comm_t('comm_call_active', $locale)) ?></h2>
            <p id="uccNoActiveCall" class="ucc-muted"><?= htmlspecialchars(comm_t('comm_select_thread', $locale)) ?></p>
            <div id="uccActiveCallInfo" hidden>
                <strong id="uccActivePeer"></strong>
                <p id="uccActiveStatus" class="ucc-call-status-line"></p>
            </div>
        </section>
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
comm_render_shell_end($ctx, ['calls.js']);
?>
