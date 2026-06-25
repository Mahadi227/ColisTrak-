<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = agent_page_init();
$locale = $ctx['locale'];

agent_render_head(agent_t('search_customer', $locale), $ctx);
agent_render_shell_start('search_customer', $ctx);
?>
<div class="agent-page">
    <header class="agent-page-head">
        <h1><?= htmlspecialchars(agent_t('search_customer', $locale)) ?></h1>
    </header>

    <div class="agent-scan-bar">
        <input type="search" id="customerSearch" class="agent-input-lg" placeholder="<?= htmlspecialchars(agent_t('search', $locale)) ?>" autofocus>
    </div>

    <div id="customerResults" class="agent-customer-grid"></div>
</div>
<?php
agent_render_shell_end($ctx, ['agent-customers.js']);
