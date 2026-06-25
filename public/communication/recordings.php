<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = comm_page_init();
$locale = $ctx['locale'];

comm_render_head(comm_t('comm_recordings', $locale), $ctx);
comm_render_shell_start('recordings', $ctx);
?>
<main class="ucc-page">
    <header class="ucc-page-head">
        <h1><?= htmlspecialchars(comm_t('comm_recordings', $locale)) ?></h1>
        <p class="ucc-page-lead"><?= htmlspecialchars(comm_t('comm_recording', $locale)) ?></p>
    </header>

    <section class="ucc-card ucc-recordings-layout">
        <div class="ucc-recordings-list" id="uccRecordingsList">
            <p class="ucc-empty"><?= htmlspecialchars(comm_t('comm_loading', $locale)) ?></p>
        </div>
        <div class="ucc-recordings-player" id="uccRecordingsPlayer">
            <video id="uccRecordingVideo" controls playsinline class="ucc-recording-video" hidden></video>
            <audio id="uccRecordingAudio" controls class="ucc-recording-audio" hidden></audio>
            <p class="ucc-muted" id="uccRecordingPlaceholder"><?= htmlspecialchars(comm_t('comm_play', $locale)) ?></p>
        </div>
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
comm_render_shell_end($ctx, ['recordings.js']);
?>
