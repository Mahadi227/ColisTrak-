<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = comm_page_init();
$locale = $ctx['locale'];

comm_render_head(comm_t('comm_chat', $locale), $ctx);
comm_render_shell_start('chat', $ctx);
?>
<main class="ucc-chat-app" id="uccChatApp">
    <aside class="ucc-chat-list" id="uccThreadList">
        <header class="ucc-chat-list-head">
            <h2><?= htmlspecialchars(comm_t('comm_chat', $locale)) ?></h2>
            <input type="search" class="ucc-search" id="uccThreadSearch" placeholder="<?= htmlspecialchars(comm_t('comm_search', $locale)) ?>">
        </header>
        <ul class="ucc-thread-list" id="uccThreads">
            <li class="ucc-empty"><?= htmlspecialchars(comm_t('comm_loading', $locale)) ?></li>
        </ul>
    </aside>
    <section class="ucc-chat-panel" id="uccChatPanel">
        <div class="ucc-chat-empty" id="uccChatEmpty">
            <i class="fa-solid fa-comments"></i>
            <p><?= htmlspecialchars(comm_t('comm_select_thread', $locale)) ?></p>
        </div>
        <div class="ucc-chat-active" id="uccChatActive" hidden>
            <header class="ucc-chat-toolbar">
                <div class="ucc-chat-peer">
                    <span class="ucc-avatar" id="uccPeerAvatar">D</span>
                    <div>
                        <strong id="uccPeerName"><?= htmlspecialchars(comm_t('comm_dispatch', $locale)) ?></strong>
                        <span class="ucc-peer-status" id="uccPeerStatus"><?= htmlspecialchars(comm_t('comm_online', $locale)) ?></span>
                    </div>
                </div>
            </header>
            <div class="ucc-messages" id="uccMessages" aria-live="polite"></div>
            <footer class="ucc-composer">
                <form id="uccComposer">
                    <textarea id="uccInput" rows="1" placeholder="<?= htmlspecialchars(comm_t('comm_placeholder', $locale)) ?>"></textarea>
                    <button type="submit" class="ucc-send-btn" title="<?= htmlspecialchars(comm_t('comm_send', $locale)) ?>">
                        <i class="fa-solid fa-paper-plane"></i>
                    </button>
                </form>
            </footer>
        </div>
    </section>
</main>
<script>
window.__UCC__ = <?= json_encode([
    'locale' => $locale,
    'api' => $ctx['apiBase'],
    'authApi' => $ctx['authApi'],
    'wsUrl' => $ctx['wsUrl'],
    'threadId' => isset($_GET['thread']) ? (int) $_GET['thread'] : null,
    'labels' => comm_translations()[$locale],
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
</script>
<?php
comm_render_shell_end($ctx, ['chat.js']);
?>
