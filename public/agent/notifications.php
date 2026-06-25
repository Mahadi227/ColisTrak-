<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = agent_page_init();
$locale = $ctx['locale'];

agent_render_head(agent_t('notifications', $locale), $ctx);
agent_render_shell_start('notifications', $ctx);
?>
<div class="agent-page">
    <header class="agent-page-head">
        <h1><?= htmlspecialchars(agent_t('notifications', $locale)) ?></h1>
    </header>
    <div class="agent-toolbar">
        <button type="button" class="agent-btn" id="agentNotifMarkAll"><?= $locale === 'fr' ? 'Tout marquer lu' : 'Mark all read' ?></button>
    </div>
    <ul id="agentNotifList" class="agent-notif-list">
        <li class="agent-muted"><?= htmlspecialchars(agent_t('loading', $locale)) ?></li>
    </ul>
</div>
<?php
agent_render_shell_end($ctx, ['agent-notifications.js']);
