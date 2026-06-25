<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__, 2) . '/app/Services/DriverChatService.php';
require_once dirname(__DIR__, 2) . '/app/Services/Communication/Legacy/DriverChatAdapter.php';
require_once dirname(__DIR__) . '/includes/driver_call_center.php';

use App\Services\Communication\Legacy\DriverChatAdapter;
use App\Services\Communication\CommSchema;
use App\Services\DriverChatService;

$ctx = driver_page_init();
$locale = $ctx['locale'];
$assets = $ctx['assetsPrefix'];
$db = Database::connect();
$driverId = (int) $ctx['driverId'];
$agencyId = isset($ctx['agencyId']) ? (int) $ctx['agencyId'] : null;
$missionId = isset($ctx['mission']['id']) ? (int) $ctx['mission']['id'] : null;
$driverName = (string) ($ctx['driverName'] ?? 'Driver');
$mediaBase = Auth::url('api/driver_portal.php');

CommSchema::ensureTables($db);
$moduleReady = DriverChatAdapter::isUnifiedEnabled($db) || DriverChatService::hasTables($db);
$bundle = $moduleReady
    ? DriverChatAdapter::buildPageBundle($db, $driverId, $driverName, $agencyId ?: null, $missionId, $locale, $mediaBase)
    : [
        'thread' => [],
        'contact' => [],
        'stats' => ['total' => 0, 'unread' => 0, 'today' => 0, 'voice' => 0, 'last_at' => null, 'last_label' => ''],
        'messages' => [],
        'quick_replies' => [],
    ];

$contact = $bundle['contact'] ?? [];
$thread = $bundle['thread'] ?? [];
$stats = $bundle['stats'] ?? [];
$messages = $bundle['messages'] ?? [];
$quickReplies = $bundle['quick_replies'] ?? [];
$contactLabel = (string) ($contact['label'] ?? driver_t('chat_dispatch', $locale));
$callCenterCfg = driver_call_center_boot($db, $ctx, $locale);

$labelKeys = [
    'chat_title', 'chat_subtitle', 'chat_dispatch', 'chat_online_hint', 'chat_placeholder',
    'chat_send', 'chat_voice_hold', 'chat_voice_recording', 'chat_voice_send', 'chat_voice_cancel',
    'chat_empty', 'chat_empty_hint', 'chat_loading', 'chat_error', 'chat_module_missing', 'chat_mic_denied',
    'chat_upload_failed', 'chat_voice_unsupported', 'chat_kpi_unread', 'chat_status_live', 'chat_status_syncing',
    'chat_new_messages', 'chat_scroll_bottom', 'chat_you', 'chat_voice_note', 'chat_pending', 'chat_quick_replies',
    'chat_voice_slide_cancel', 'chat_voice_release_send', 'chat_voice_hold_hint',
    'support_call_now', 'cancel',
];
$labels = [];
foreach ($labelKeys as $key) {
    $labels[$key] = driver_t($key, $locale);
}

$ctx['bodyClass'] = 'drv-body-chat';
$ctx['headExtraCss'] = array_merge($ctx['headExtraCss'] ?? [], [
    $assets . 'css/driver-chat.css',
    $assets . 'css/driver-call-center.css',
]);

driver_render_head(driver_t('chat_title', $locale), $ctx);
driver_render_header($ctx, [
    'back' => driver_url('profile.php'),
    'title' => driver_t('chat_title', $locale),
    'showGps' => false,
]);
?>
<main class="drv-chat-app" id="driverChatApp">
    <?php if (!$moduleReady): ?>
    <section class="drv-chat-frame drv-chat-frame--error">
        <div class="drv-chat-empty">
            <div class="drv-chat-empty-icon"><i class="fa-solid fa-comments" aria-hidden="true"></i></div>
            <h2><?= htmlspecialchars(driver_t('chat_module_missing', $locale)) ?></h2>
        </div>
    </section>
    <?php else: ?>

    <section class="drv-chat-frame" id="chatFrame">
        <header class="drv-chat-toolbar">
            <div class="drv-chat-contact">
                <div class="drv-chat-contact-avatar" aria-hidden="true">
                    <i class="fa-solid fa-headset"></i>
                    <span class="drv-chat-live-dot"></span>
                </div>
                <div class="drv-chat-contact-text">
                    <strong><?= htmlspecialchars($contactLabel) ?></strong>
                    <span class="drv-chat-contact-status" id="chatStatusText">
                        <i class="fa-solid fa-circle" aria-hidden="true"></i>
                        <?= htmlspecialchars(driver_t('chat_status_live', $locale)) ?>
                    </span>
                </div>
            </div>
            <div class="drv-chat-toolbar-actions">
                <?php if ((int) ($stats['unread'] ?? 0) > 0): ?>
                <span class="drv-chat-unread-pill" id="chatUnreadPill"><?= (int) $stats['unread'] ?></span>
                <?php else: ?>
                <span class="drv-chat-unread-pill" id="chatUnreadPill" hidden>0</span>
                <?php endif; ?>
                <?php if (!empty($callCenterCfg['bundle']['phone'])): ?>
                <button type="button" class="drv-chat-toolbar-btn" data-call-center-open data-call-source="chat" aria-label="<?= htmlspecialchars(driver_t('support_call_now', $locale)) ?>">
                    <i class="fa-solid fa-phone" aria-hidden="true"></i>
                </button>
                <?php endif; ?>
            </div>
        </header>

        <div class="drv-chat-banner" id="chatBanner" role="alert" hidden></div>

        <div class="drv-chat-body">
            <div class="drv-chat-messages" id="chatMessages" aria-live="polite" aria-relevant="additions">
                <div class="drv-chat-empty" id="chatEmptyState" hidden>
                    <div class="drv-chat-empty-icon"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i></div>
                    <h3><?= htmlspecialchars(driver_t('chat_empty', $locale)) ?></h3>
                    <p><?= htmlspecialchars(driver_t('chat_empty_hint', $locale)) ?></p>
                </div>
            </div>
            <button type="button" class="drv-chat-jump" id="chatScrollBtn" hidden>
                <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                <span id="chatScrollBtnLabel"><?= htmlspecialchars(driver_t('chat_scroll_bottom', $locale)) ?></span>
            </button>
        </div>

        <footer class="drv-chat-dock" id="chatDock">
            <div class="drv-chat-quick" id="chatQuickReplies" aria-label="<?= htmlspecialchars(driver_t('chat_quick_replies', $locale)) ?>">
                <?php foreach ($quickReplies as $reply): ?>
                <button type="button" class="drv-chat-quick-chip" data-text="<?= htmlspecialchars($reply['text']) ?>">
                    <i class="fa-solid fa-<?= htmlspecialchars($reply['icon']) ?>" aria-hidden="true"></i>
                    <span><?= htmlspecialchars($reply['text']) ?></span>
                </button>
                <?php endforeach; ?>
            </div>
            <form class="drv-chat-composer" id="chatComposer">
                <div class="drv-chat-composer-inner" id="chatComposerNormal">
                    <label class="drv-chat-input-wrap">
                        <span class="sr-only"><?= htmlspecialchars(driver_t('chat_placeholder', $locale)) ?></span>
                        <textarea id="chatInput" class="drv-chat-input" rows="1" placeholder="<?= htmlspecialchars(driver_t('chat_placeholder', $locale)) ?>"></textarea>
                    </label>
                    <button type="button" class="drv-chat-action is-mic" id="chatMicBtn" title="<?= htmlspecialchars(driver_t('chat_voice_hold_hint', $locale)) ?>">
                        <i class="fa-solid fa-microphone" aria-hidden="true"></i>
                    </button>
                    <button type="submit" class="drv-chat-action is-send" id="chatSendBtn" title="<?= htmlspecialchars(driver_t('chat_send', $locale)) ?>" hidden>
                        <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                    </button>
                </div>
                <div class="drv-chat-composer-rec" id="chatComposerRec" hidden>
                    <button type="button" class="drv-chat-rec-discard" id="chatRecDiscard" aria-label="<?= htmlspecialchars(driver_t('chat_voice_cancel', $locale)) ?>">
                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                        <span id="chatRecDiscardLabel"><?= htmlspecialchars(driver_t('chat_voice_slide_cancel', $locale)) ?></span>
                    </button>
                    <div class="drv-chat-rec-live">
                        <span class="drv-chat-rec-dot" aria-hidden="true"></span>
                        <strong class="drv-chat-rec-time" id="chatRecordingTimer">0:00</strong>
                        <div class="drv-chat-rec-wave" id="chatRecWave" aria-hidden="true">
                            <span></span><span></span><span></span><span></span><span></span><span></span>
                        </div>
                        <span class="drv-chat-rec-hint" id="chatRecHint"><?= htmlspecialchars(driver_t('chat_voice_release_send', $locale)) ?></span>
                    </div>
                    <button type="button" class="drv-chat-action is-send is-rec-send" id="chatVoiceSendBtn" title="<?= htmlspecialchars(driver_t('chat_voice_send', $locale)) ?>">
                        <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                    </button>
                </div>
            </form>
        </footer>
    </section>
    <?php endif; ?>
</main>
<?php driver_render_call_center_sheet($locale); ?>
<script>
window.__DRIVER_CALL_CENTER__ = <?= json_encode($callCenterCfg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
window.__DRIVER_CHAT__ = <?= json_encode([
    'locale' => $locale,
    'labels' => $labels,
    'threadId' => (int) ($thread['id'] ?? 0),
    'contactName' => $contactLabel,
    'driverName' => $driverName,
    'initialMessages' => $messages,
    'initialStats' => $stats,
    'api' => [
        'messages' => Auth::url('api/driver_portal.php?action=chat_messages'),
        'send' => Auth::url('api/driver_portal.php?action=chat_send'),
        'voice' => Auth::url('api/driver_portal.php?action=chat_voice'),
        'markRead' => Auth::url('api/driver_portal.php?action=chat_mark_read'),
    ],
    'ready' => $moduleReady,
    'pollMs' => 5000,
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
</script>
<?php
driver_render_bottom_nav('more');
driver_render_scripts($ctx, ['scripts' => ['driver-call-center.js', 'driver-chat.js']]);
