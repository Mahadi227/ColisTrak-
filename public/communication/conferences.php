<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = comm_page_init();
$locale = $ctx['locale'];

comm_render_head(comm_t('comm_conferences', $locale), $ctx);
comm_render_shell_start('conferences', $ctx);
?>
<main class="ucc-page ucc-conference-page">
    <header class="ucc-page-head">
        <h1><?= htmlspecialchars(comm_t('comm_conferences', $locale)) ?></h1>
        <p class="ucc-page-lead"><?= htmlspecialchars(comm_t('comm_conference_active', $locale)) ?></p>
    </header>

    <div class="ucc-conference-grid" id="uccConferenceLobby">
        <section class="ucc-card">
            <h2><i class="fa-solid fa-plus"></i> <?= htmlspecialchars(comm_t('comm_conference_create', $locale)) ?></h2>
            <form class="ucc-conference-form" id="uccCreateConference">
                <input type="text" id="uccConfTitle" placeholder="<?= htmlspecialchars(comm_t('comm_conference_title', $locale)) ?>" required>
                <select id="uccConfType">
                    <option value="video"><?= htmlspecialchars(comm_t('comm_video', $locale)) ?></option>
                    <option value="audio"><?= htmlspecialchars(comm_t('comm_calls', $locale)) ?></option>
                </select>
                <button type="submit" class="ucc-btn-primary"><?= htmlspecialchars(comm_t('comm_conference_create', $locale)) ?></button>
            </form>
        </section>

        <section class="ucc-card">
            <h2><i class="fa-solid fa-door-open"></i> <?= htmlspecialchars(comm_t('comm_conference_join', $locale)) ?></h2>
            <div class="ucc-conference-join">
                <input type="text" id="uccConfJoinUuid" placeholder="UUID…">
                <button type="button" class="ucc-btn-primary" id="uccConfJoinBtn"><?= htmlspecialchars(comm_t('comm_conference_join', $locale)) ?></button>
            </div>
        </section>

        <section class="ucc-card ucc-conference-list-card">
            <h2><?= htmlspecialchars(comm_t('comm_conference_active', $locale)) ?></h2>
            <ul class="ucc-conference-list" id="uccConferenceList">
                <li class="ucc-empty"><?= htmlspecialchars(comm_t('comm_loading', $locale)) ?></li>
            </ul>
        </section>
    </div>

    <div class="ucc-conference-room" id="uccConferenceRoom" hidden>
        <header class="ucc-conf-room-head">
            <div>
                <h2 id="uccConfRoomTitle">—</h2>
                <p class="ucc-muted" id="uccConfRoomMeta"></p>
            </div>
            <button type="button" class="ucc-btn-danger" id="uccConfLeaveBtn">
                <i class="fa-solid fa-right-from-bracket"></i> <?= htmlspecialchars(comm_t('comm_conference_leave', $locale)) ?>
            </button>
        </header>
        <div class="ucc-conf-video-grid" id="uccConfVideoGrid"></div>
        <aside class="ucc-conf-sidebar">
            <h3><?= htmlspecialchars(comm_t('comm_conference_participants', $locale)) ?></h3>
            <ul id="uccConfParticipants"></ul>
        </aside>
    </div>
</main>
<script>
window.__UCC__ = <?= json_encode([
    'locale' => $locale,
    'userId' => $ctx['userId'],
    'api' => $ctx['apiBase'],
    'authApi' => $ctx['authApi'],
    'wsUrl' => $ctx['wsUrl'],
    'labels' => comm_translations()[$locale],
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
</script>
<?php
comm_render_shell_end($ctx, ['conferences.js']);
?>
