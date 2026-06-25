<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = agent_page_init();
$locale = $ctx['locale'];

agent_render_head(agent_t('communication', $locale), $ctx);
agent_render_shell_start('communication', $ctx);
?>
<div class="agent-page">
    <header class="agent-page-head">
        <h1><?= htmlspecialchars(agent_t('communication', $locale)) ?></h1>
    </header>
    <section class="agent-comm-hub">
        <div class="agent-comm-links">
            <a href="<?= htmlspecialchars($ctx['commUrl']) ?>" class="agent-action-btn is-primary">
                <i class="fa-solid fa-tower-broadcast"></i>
                <span><?= htmlspecialchars(agent_t('open_comm', $locale)) ?></span>
            </a>
            <a href="<?= htmlspecialchars(Auth::url('communication/chat.php')) ?>" class="agent-action-btn">
                <i class="fa-solid fa-comments"></i> Chat
            </a>
            <a href="<?= htmlspecialchars(Auth::url('communication/support.php')) ?>" class="agent-action-btn">
                <i class="fa-solid fa-headset"></i> Support
            </a>
        </div>
    </section>
</div>
<?php
agent_render_shell_end($ctx);
