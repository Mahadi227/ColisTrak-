<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = comm_page_init();
$locale = $ctx['locale'];
if (!isset($page)) {
    $page = basename($_SERVER['SCRIPT_NAME'], '.php');
}
$titles = [
    'calls' => comm_t('comm_calls', $locale),
    'video_calls' => comm_t('comm_video', $locale),
    'contacts' => comm_t('comm_contacts', $locale),
    'support' => comm_t('comm_support', $locale),
    'call_history' => comm_t('comm_history', $locale),
    'recordings' => comm_t('comm_recordings', $locale),
    'settings' => comm_t('comm_settings', $locale),
];
$title = $titles[$page] ?? comm_t('comm_hub', $locale);

comm_render_head($title, $ctx);
comm_render_shell_start($page, $ctx);
?>
<main class="ucc-page">
    <header class="ucc-page-head">
        <h1><?= htmlspecialchars($title) ?></h1>
    </header>
    <section class="ucc-card ucc-coming-soon">
        <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
        <h2><?= htmlspecialchars(comm_t('comm_coming_soon', $locale)) ?></h2>
        <p>VoIP · Video · Call Center — Phase 2</p>
        <?php if ($page === 'contacts'): ?>
        <div id="uccContactsMount" class="ucc-contacts-mount"></div>
        <?php endif; ?>
    </section>
</main>
<?php if ($page === 'contacts'): ?>
<script>
window.__UCC__ = <?= json_encode([
    'locale' => $locale,
    'api' => $ctx['apiBase'],
    'authApi' => $ctx['authApi'],
    'labels' => comm_translations()[$locale],
], JSON_UNESCAPED_UNICODE) ?>;
</script>
<?php
comm_render_shell_end($ctx, ['contacts.js']);
else:
comm_render_shell_end($ctx);
endif;
?>
