<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = comm_page_init();
$locale = $ctx['locale'];

comm_render_head(comm_t('comm_video', $locale), $ctx);
comm_render_shell_start('video_calls', $ctx);
?>
<main class="ucc-page ucc-video-page">
    <header class="ucc-page-head">
        <h1><?= htmlspecialchars(comm_t('comm_video', $locale)) ?></h1>
        <p class="ucc-page-lead"><?= htmlspecialchars(comm_t('comm_video_start', $locale)) ?></p>
    </header>

    <div class="ucc-calls-grid">
        <section class="ucc-card ucc-dial-panel">
            <input type="search" class="ucc-search" id="uccVideoSearch" placeholder="<?= htmlspecialchars(comm_t('comm_search', $locale)) ?>">
            <ul class="ucc-contact-pick-list" id="uccVideoContacts">
                <li class="ucc-empty"><?= htmlspecialchars(comm_t('comm_loading', $locale)) ?></li>
            </ul>
        </section>
        <section class="ucc-card">
            <h2><i class="fa-solid fa-video"></i> <?= htmlspecialchars(comm_t('comm_video', $locale)) ?></h2>
            <p class="ucc-muted"><?= htmlspecialchars(comm_t('comm_video_camera', $locale)) ?> · <?= htmlspecialchars(comm_t('comm_video_fullscreen', $locale)) ?></p>
            <ul class="ucc-feature-list">
                <li><i class="fa-solid fa-check"></i> 1:1 HD video</li>
                <li><i class="fa-solid fa-check"></i> <?= htmlspecialchars(comm_t('comm_recording', $locale)) ?> WebM</li>
                <li><i class="fa-solid fa-check"></i> Screen share</li>
            </ul>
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
comm_render_shell_end($ctx, ['video-calls.js']);
?>
