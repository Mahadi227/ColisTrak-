<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = comm_page_init();
$locale = $ctx['locale'];

comm_render_head(comm_t('comm_history', $locale), $ctx);
comm_render_shell_start('call_history', $ctx);
?>
<main class="ucc-page">
    <header class="ucc-page-head">
        <h1><?= htmlspecialchars(comm_t('comm_call_history', $locale)) ?></h1>
    </header>
    <section class="ucc-card">
        <table class="ucc-table" id="uccHistoryTable">
            <thead>
                <tr>
                    <th><?= htmlspecialchars(comm_t('comm_contacts', $locale)) ?></th>
                    <th>Type</th>
                    <th>Status</th>
                    <th>Durée</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <tr><td colspan="5" class="ucc-empty"><?= htmlspecialchars(comm_t('comm_loading', $locale)) ?></td></tr>
            </tbody>
        </table>
    </section>
</main>
<script>
window.__UCC__ = <?= json_encode([
    'locale' => $locale,
    'api' => $ctx['apiBase'],
    'authApi' => $ctx['authApi'],
    'wsUrl' => $ctx['wsUrl'],
    'labels' => comm_translations()[$locale],
], JSON_UNESCAPED_UNICODE) ?>;
</script>
<?php
comm_render_shell_end($ctx, ['call-history.js']);
?>
