<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = agent_page_init();
$locale = $ctx['locale'];
$prefill = trim((string) ($_GET['code'] ?? ''));

agent_render_head(agent_t('parcel_history', $locale), $ctx);
agent_render_shell_start('parcel_history', $ctx);
?>
<div class="agent-page">
    <header class="agent-page-head">
        <h1><?= htmlspecialchars(agent_t('parcel_history', $locale)) ?></h1>
    </header>

    <div class="agent-scan-bar">
        <input type="text" id="historyLookup" class="agent-input-lg" value="<?= htmlspecialchars($prefill) ?>" placeholder="<?= htmlspecialchars(agent_t('scan_hint', $locale)) ?>" autofocus>
        <button type="button" class="agent-btn agent-btn--primary" id="historyLookupBtn"><?= htmlspecialchars(agent_t('lookup', $locale)) ?></button>
    </div>

    <div id="historyParcel" class="agent-card" hidden></div>
    <ol id="historyTimeline" class="agent-timeline"></ol>
</div>
<?php
agent_render_shell_end($ctx, ['agent-history.js']);
