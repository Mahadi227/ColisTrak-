<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../../../app/Services/Communication/ThreadService.php';
require_once __DIR__ . '/../../../app/Services/Communication/MessageService.php';
require_once __DIR__ . '/../../../app/Services/Communication/MediaService.php';
require_once __DIR__ . '/../../../app/Services/Communication/PresenceService.php';
require_once __DIR__ . '/../../../app/Services/Communication/ContactDirectoryService.php';
require_once __DIR__ . '/../../../app/Services/Communication/CommNotificationService.php';
require_once __DIR__ . '/../../../app/Services/Communication/CommPermission.php';
require_once __DIR__ . '/../../../app/Services/Communication/CallService.php';
require_once __DIR__ . '/../../../app/Services/Communication/SupportWorkspaceService.php';
require_once __DIR__ . '/../../../app/Services/Communication/RecordingService.php';
require_once __DIR__ . '/../../../app/Services/Communication/ConferenceService.php';
require_once __DIR__ . '/../../../app/Services/Communication/QueueService.php';
require_once __DIR__ . '/../../../app/Services/Communication/PushNotificationService.php';
require_once __DIR__ . '/../../../app/Services/Communication/DispatchInboxService.php';
require_once __DIR__ . '/../../../app/Services/Communication/LiveKitService.php';
require_once __DIR__ . '/../../../app/Services/Communication/MobileCommService.php';
require_once __DIR__ . '/../../../app/Services/Communication/CommAnalyticsService.php';
require_once __DIR__ . '/../../../app/Services/Communication/AnalyticsExportService.php';
require_once __DIR__ . '/../../../app/Services/Communication/SlaAlertService.php';

use App\Services\Communication\AnalyticsExportService;
use App\Services\Communication\CallService;
use App\Services\Communication\CommAnalyticsService;
use App\Services\Communication\CommNotificationService;
use App\Services\Communication\CommPermission;
use App\Services\Communication\ConferenceService;
use App\Services\Communication\ContactDirectoryService;
use App\Services\Communication\DispatchInboxService;
use App\Services\Communication\LiveKitService;
use App\Services\Communication\MediaService;
use App\Services\Communication\MessageService;
use App\Services\Communication\MobileCommService;
use App\Services\Communication\PresenceService;
use App\Services\Communication\PushNotificationService;
use App\Services\Communication\QueueService;
use App\Services\Communication\RecordingService;
use App\Services\Communication\SlaAlertService;
use App\Services\Communication\SupportWorkspaceService;
use App\Services\Communication\ThreadService;

$db = Database::connect();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$input = json_decode(file_get_contents('php://input') ?: '', true) ?? $_POST;
$locale = $_GET['lang'] ?? $_SESSION['locale'] ?? 'fr';
$mediaBase = Auth::url('api/v1/comm.php?action=media');

if ($action === 'media' && $method === 'GET') {
    $ctx = comm_api_authenticate($db);
    if ($ctx === null) {
        comm_api_json(401, ['success' => false, 'error' => 'unauthorized']);
    }
    if (!CommPermission::canAccess($db, $ctx['user_id'], $ctx['role_slug'])) {
        comm_api_json(403, ['success' => false, 'error' => 'forbidden']);
    }
    $messageId = (int) ($_GET['id'] ?? 0);
    $meta = MessageService::getMessageForMedia($db, $messageId, $ctx['user_id'], $ctx['role_slug']);
    if (!$meta || empty($meta['media_path'])) {
        comm_api_json(404, ['success' => false, 'error' => 'not_found']);
    }
    $path = MediaService::absolutePath((string) $meta['media_path']);
    if (!is_readable($path)) {
        comm_api_json(404, ['success' => false, 'error' => 'not_found']);
    }
    header('Content-Type: ' . ($meta['media_mime'] ?? 'application/octet-stream'));
    header('Content-Length: ' . (string) filesize($path));
    header('Cache-Control: private, max-age=3600');
    readfile($path);
    exit;
}

if ($action === 'recording_media' && $method === 'GET') {
    $ctx = comm_api_authenticate($db);
    if ($ctx === null) {
        comm_api_json(401, ['success' => false, 'error' => 'unauthorized']);
    }
    if (!CommPermission::canAccess($db, $ctx['user_id'], $ctx['role_slug'])) {
        comm_api_json(403, ['success' => false, 'error' => 'forbidden']);
    }
    $recordingId = (int) ($_GET['id'] ?? 0);
    $meta = RecordingService::getForMedia($db, $recordingId, $ctx['user_id'], $ctx['role_slug']);
    if (!$meta || empty($meta['storage_path'])) {
        comm_api_json(404, ['success' => false, 'error' => 'not_found']);
    }
    $path = RecordingService::absolutePath((string) $meta['storage_path']);
    if (!is_readable($path)) {
        comm_api_json(404, ['success' => false, 'error' => 'not_found']);
    }
    header('Content-Type: ' . ($meta['mime_type'] ?? 'video/webm'));
    header('Content-Length: ' . (string) filesize($path));
    header('Cache-Control: private, max-age=3600');
    header('Accept-Ranges: bytes');
    readfile($path);
    exit;
}

$ctx = comm_api_require_auth($db);
$userId = $ctx['user_id'];
$roleSlug = $ctx['role_slug'];
$agencyId = $ctx['agency_id'];

if ($action === 'analytics_export' && $method === 'GET') {
    $result = CommAnalyticsService::getBundle($db, $userId, $roleSlug, $agencyId, (int) ($_GET['days'] ?? 7));
    if (!$result['success'] || empty($result['data'])) {
        comm_api_json(403, ['success' => false, 'error' => 'forbidden']);
    }
    $format = strtolower((string) ($_GET['format'] ?? 'csv'));
    if ($format === 'html') {
        header('Content-Type: text/html; charset=utf-8');
        $print = !empty($_GET['print']);
        echo AnalyticsExportService::toHtml($result['data'], $locale, 'ColisTrak UCC Analytics');
        exit;
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="ucc-analytics-' . date('Y-m-d') . '.csv"');
    echo AnalyticsExportService::toCsv($result['data'], $locale);
    exit;
}

PresenceService::heartbeat($db, $userId);

try {
    switch ($action) {
        case 'dashboard':
            if ($method !== 'GET') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            $threads = ThreadService::listForUser($db, $userId, $roleSlug, $agencyId, $locale, 10);
            $unread = array_sum(array_column($threads, 'unread_count'));
            $notifs = CommNotificationService::listUnread($db, $userId, 10);
            comm_api_json(200, [
                'success' => true,
                'data' => [
                    'threads' => $threads,
                    'unread_messages' => $unread,
                    'notifications' => $notifs,
                    'presence' => PresenceService::get($db, $userId),
                ],
            ]);
            break;

        case 'threads':
            if ($method === 'GET') {
                $threads = ThreadService::listForUser($db, $userId, $roleSlug, $agencyId, $locale, 80);
                comm_api_json(200, ['success' => true, 'data' => $threads]);
            }
            comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            break;

        case 'messages':
            if ($method === 'GET') {
                $threadId = (int) ($_GET['thread_id'] ?? 0);
                $afterId = isset($_GET['after_id']) ? (int) $_GET['after_id'] : null;
                $messages = MessageService::listMessages($db, $threadId, $userId, $roleSlug, $afterId, $mediaBase, $locale);
                MessageService::markRead($db, $threadId, $userId, $roleSlug);
                comm_api_json(200, [
                    'success' => true,
                    'data' => [
                        'messages' => $messages,
                        'stats' => MessageService::threadStats($db, $threadId, $userId, $roleSlug),
                    ],
                ]);
            }
            if ($method === 'POST') {
                if (!CommPermission::canSendChat($db, $userId, $roleSlug)) {
                    comm_api_json(403, ['success' => false, 'error' => 'forbidden']);
                }
                $threadId = (int) ($input['thread_id'] ?? 0);
                $body = trim((string) ($input['body'] ?? ''));
                $result = MessageService::sendText($db, $threadId, $userId, $roleSlug, $ctx['name'], $body, $mediaBase, $locale);
                if (!$result['success']) {
                    comm_api_json(422, ['success' => false, 'error' => $result['error'] ?? 'send_failed']);
                }
                comm_api_json(200, ['success' => true, 'data' => $result['message']]);
            }
            comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            break;

        case 'voice':
            if ($method !== 'POST') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            if (!CommPermission::canSendChat($db, $userId, $roleSlug)) {
                comm_api_json(403, ['success' => false, 'error' => 'forbidden']);
            }
            $threadId = (int) ($_POST['thread_id'] ?? $input['thread_id'] ?? 0);
            $duration = isset($_POST['duration_sec']) ? (int) $_POST['duration_sec'] : null;
            $file = $_FILES['voice'] ?? $_FILES['file'] ?? [];
            $result = MessageService::sendVoice($db, $threadId, $userId, $roleSlug, $ctx['name'], $file, $duration, $mediaBase, $locale);
            if (!$result['success']) {
                comm_api_json(422, ['success' => false, 'error' => $result['error'] ?? 'upload_failed']);
            }
            comm_api_json(200, ['success' => true, 'data' => $result['message']]);
            break;

        case 'mark_read':
            if ($method !== 'POST') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            $threadId = (int) ($input['thread_id'] ?? 0);
            MessageService::markRead($db, $threadId, $userId, $roleSlug);
            comm_api_json(200, ['success' => true]);
            break;

        case 'contacts':
            if ($method !== 'GET') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            $q = trim((string) ($_GET['q'] ?? ''));
            $type = trim((string) ($_GET['type'] ?? ''));
            $contacts = ContactDirectoryService::search($db, $userId, $roleSlug, $agencyId, $q, $type);
            comm_api_json(200, ['success' => true, 'data' => $contacts]);
            break;

        case 'presence':
            if ($method === 'POST') {
                $status = trim((string) ($input['status'] ?? 'online'));
                PresenceService::heartbeat($db, $userId, $status);
                comm_api_json(200, ['success' => true]);
            }
            if ($method === 'GET') {
                comm_api_json(200, ['success' => true, 'data' => PresenceService::get($db, $userId)]);
            }
            comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            break;

        case 'notifications':
            if ($method === 'GET') {
                comm_api_json(200, ['success' => true, 'data' => CommNotificationService::listUnread($db, $userId, 50)]);
            }
            if ($method === 'POST') {
                CommNotificationService::markRead($db, $userId, isset($input['id']) ? (int) $input['id'] : null);
                comm_api_json(200, ['success' => true]);
            }
            comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            break;

        case 'call_config':
            if ($method !== 'GET') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            comm_api_json(200, ['success' => true, 'data' => CallService::rtcConfig($db)]);
            break;

        case 'call_active':
            if ($method !== 'GET') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            comm_api_json(200, ['success' => true, 'data' => CallService::findActiveCallForUser($db, $userId)]);
            break;

        case 'call_initiate':
            if ($method !== 'POST') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            $result = CallService::initiate(
                $db,
                $userId,
                $roleSlug,
                (int) ($input['callee_id'] ?? 0),
                (string) ($input['call_type'] ?? 'audio'),
                isset($input['thread_id']) ? (int) $input['thread_id'] : null,
                $input['context_type'] ?? null,
                isset($input['context_id']) ? (int) $input['context_id'] : null,
                $agencyId
            );
            if (!$result['success']) {
                comm_api_json(422, ['success' => false, 'error' => $result['error'] ?? 'failed']);
            }
            comm_api_json(200, $result);
            break;

        case 'call_answer':
            if ($method !== 'POST') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            $result = CallService::answer($db, (int) ($input['call_id'] ?? 0), $userId, $roleSlug);
            if (!$result['success']) {
                comm_api_json(422, ['success' => false, 'error' => $result['error'] ?? 'failed']);
            }
            comm_api_json(200, $result);
            break;

        case 'call_reject':
            if ($method !== 'POST') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            $result = CallService::reject($db, (int) ($input['call_id'] ?? 0), $userId);
            comm_api_json($result['success'] ? 200 : 422, $result);
            break;

        case 'call_end':
            if ($method !== 'POST') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            $result = CallService::end($db, (int) ($input['call_id'] ?? 0), $userId);
            comm_api_json($result['success'] ? 200 : 422, $result);
            break;

        case 'call_hold':
            if ($method !== 'POST') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            $result = CallService::hold($db, (int) ($input['call_id'] ?? 0), $userId, !empty($input['hold']));
            comm_api_json($result['success'] ? 200 : 422, $result);
            break;

        case 'call_mute':
            if ($method !== 'POST') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            $result = CallService::setMute(
                $db,
                (int) ($input['call_id'] ?? 0),
                $userId,
                !empty($input['mute']),
                isset($input['mute_video']) ? (bool) $input['mute_video'] : null
            );
            comm_api_json($result['success'] ? 200 : 422, $result);
            break;

        case 'call_transfer':
            if ($method !== 'POST') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            $result = CallService::transfer($db, (int) ($input['call_id'] ?? 0), $userId, (int) ($input['target_user_id'] ?? 0));
            comm_api_json($result['success'] ? 200 : 422, $result);
            break;

        case 'call_history':
            if ($method !== 'GET') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            comm_api_json(200, ['success' => true, 'data' => CallService::history($db, $userId, (int) ($_GET['limit'] ?? 50))]);
            break;

        case 'support_workspace':
            if ($method !== 'GET') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            comm_api_json(200, [
                'success' => true,
                'data' => SupportWorkspaceService::getBundle($db, $userId, $agencyId, $locale),
            ]);
            break;

        case 'support_claim_callback':
            if ($method !== 'POST') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            $result = SupportWorkspaceService::claimCallback($db, $userId, (int) ($input['callback_id'] ?? 0));
            comm_api_json($result['success'] ? 200 : 422, $result);
            break;

        case 'support_ticket':
            if ($method !== 'POST') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            $result = SupportWorkspaceService::createTicket(
                $db,
                $userId,
                (string) ($input['subject'] ?? ''),
                (string) ($input['description'] ?? ''),
                isset($input['parcel_id']) ? (int) $input['parcel_id'] : null,
                isset($input['customer_id']) ? (int) $input['customer_id'] : null,
                isset($input['call_id']) ? (int) $input['call_id'] : null,
                isset($input['thread_id']) ? (int) $input['thread_id'] : null,
                $agencyId,
                (string) ($input['priority'] ?? 'normal')
            );
            comm_api_json($result['success'] ? 200 : 422, $result);
            break;

        case 'support_context':
            if ($method !== 'GET') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            $driverId = (int) ($_GET['user_id'] ?? 0);
            comm_api_json(200, [
                'success' => true,
                'data' => SupportWorkspaceService::customerContext($db, $driverId),
            ]);
            break;

        case 'recordings':
            if ($method !== 'GET') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            comm_api_json(200, [
                'success' => true,
                'data' => RecordingService::listForUser($db, $userId, $roleSlug, $agencyId, (int) ($_GET['limit'] ?? 50)),
            ]);
            break;

        case 'recording_upload':
            if ($method !== 'POST') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            $callId = (int) ($_POST['call_id'] ?? $input['call_id'] ?? 0);
            $duration = isset($_POST['duration_sec']) ? (int) $_POST['duration_sec'] : null;
            $file = $_FILES['recording'] ?? $_FILES['file'] ?? [];
            $result = RecordingService::saveUpload($db, $callId, $userId, $file, $duration);
            if (!$result['success']) {
                comm_api_json(422, ['success' => false, 'error' => $result['error'] ?? 'upload_failed']);
            }
            comm_api_json(200, $result);
            break;

        case 'conference_list':
            if ($method !== 'GET') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            comm_api_json(200, [
                'success' => true,
                'data' => ConferenceService::listActive($db, $agencyId),
            ]);
            break;

        case 'conference_create':
            if ($method !== 'POST') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            $result = ConferenceService::create(
                $db,
                $userId,
                (string) ($input['title'] ?? ''),
                (string) ($input['call_type'] ?? 'video'),
                $agencyId,
                (int) ($input['max_participants'] ?? 6)
            );
            if ($result['success'] && isset($result['data'])) {
                $result['data'] = comm_api_attach_livekit_token($db, $result['data'], $userId, $ctx['name']);
            }
            comm_api_json($result['success'] ? 200 : 422, $result);
            break;

        case 'conference_join':
            if ($method !== 'POST') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            $roomUuid = trim((string) ($input['room_uuid'] ?? ''));
            $result = ConferenceService::join($db, $roomUuid, $userId);
            if ($result['success'] && isset($result['data']['id'], $result['data']['uuid'], $result['data']['title'])) {
                PushNotificationService::notifyConferenceInvite(
                    $db,
                    (int) $result['data']['id'],
                    (string) $result['data']['uuid'],
                    (string) $result['data']['title'],
                    $userId
                );
                $result['data'] = comm_api_attach_livekit_token($db, $result['data'], $userId, $ctx['name']);
            }
            comm_api_json($result['success'] ? 200 : 422, $result);
            break;

        case 'conference_leave':
            if ($method !== 'POST') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            ConferenceService::leave($db, trim((string) ($input['room_uuid'] ?? '')), $userId);
            comm_api_json(200, ['success' => true]);
            break;

        case 'conference_room':
            if ($method !== 'GET') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            $room = ConferenceService::getByUuid($db, trim((string) ($_GET['uuid'] ?? '')), $userId);
            if (!$room) {
                comm_api_json(404, ['success' => false, 'error' => 'not_found']);
            }
            comm_api_json(200, ['success' => true, 'data' => $room]);
            break;

        case 'push_register':
            if ($method !== 'POST') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            $result = PushNotificationService::registerDevice(
                $db,
                $userId,
                (string) ($input['token'] ?? ''),
                (string) ($input['platform'] ?? 'web'),
                isset($input['label']) ? (string) $input['label'] : null
            );
            comm_api_json($result['success'] ? 200 : 422, $result);
            break;

        case 'queue_dashboard':
            if ($method !== 'GET') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            comm_api_json(200, ['success' => true, 'data' => QueueService::dashboard($db, $userId, $agencyId)]);
            break;

        case 'queue_agent_status':
            if ($method !== 'POST') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            $result = QueueService::setAgentStatus($db, $userId, (string) ($input['status'] ?? 'available'));
            comm_api_json($result['success'] ? 200 : 422, $result);
            break;

        case 'queue_assign':
            if ($method !== 'POST') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            $result = QueueService::assignNext(
                $db,
                $userId,
                isset($input['queue_id']) ? (int) $input['queue_id'] : null
            );
            comm_api_json($result['success'] ? 200 : 422, $result);
            break;

        case 'queue_complete':
            if ($method !== 'POST') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            QueueService::completeEntry($db, (int) ($input['entry_id'] ?? 0), $userId);
            comm_api_json(200, ['success' => true]);
            break;

        case 'dispatch_inbox':
            if ($method !== 'GET') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            $result = DispatchInboxService::getInbox(
                $db,
                $userId,
                $roleSlug,
                $agencyId,
                $locale,
                isset($_GET['filter']) ? (string) $_GET['filter'] : null
            );
            comm_api_json($result['success'] ? 200 : 403, $result);
            break;

        case 'dispatch_context':
            if ($method !== 'GET') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            $threadId = (int) ($_GET['thread_id'] ?? 0);
            $ctxData = DispatchInboxService::driverContextForThread($db, $threadId, $roleSlug, $agencyId);
            if (!$ctxData) {
                comm_api_json(404, ['success' => false, 'error' => 'not_found']);
            }
            comm_api_json(200, ['success' => true, 'data' => $ctxData]);
            break;

        case 'dispatch_claim':
            if ($method !== 'POST') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            $result = DispatchInboxService::claimThread($db, (int) ($input['thread_id'] ?? 0), $userId, $roleSlug);
            comm_api_json($result['success'] ? 200 : 403, $result);
            break;

        case 'mobile_bootstrap':
            if ($method !== 'GET') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            $commPath = Auth::url('api/v1/comm.php');
            $appBase = preg_replace('#api/v1/comm\.php.*$#', '', $commPath);
            comm_api_json(200, [
                'success' => true,
                'data' => MobileCommService::bootstrap($db, $ctx, $locale, $appBase),
            ]);
            break;

        case 'comm_summary':
            if ($method !== 'GET') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            comm_api_json(200, [
                'success' => true,
                'data' => CommAnalyticsService::summary($db, $userId, $roleSlug, $agencyId),
            ]);
            break;

        case 'analytics':
            if ($method !== 'GET') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            $result = CommAnalyticsService::getBundle(
                $db,
                $userId,
                $roleSlug,
                $agencyId,
                (int) ($_GET['days'] ?? 7)
            );
            comm_api_json($result['success'] ? 200 : 403, $result);
            break;

        case 'sla_status':
            if ($method !== 'GET') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            if (!CommAnalyticsService::canViewAnalytics($db, $userId, $roleSlug)) {
                comm_api_json(403, ['success' => false, 'error' => 'forbidden']);
            }
            comm_api_json(200, [
                'success' => true,
                'data' => SlaAlertService::status($db, $agencyId, $roleSlug),
            ]);
            break;

        case 'api_manifest':
            if ($method !== 'GET') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            comm_api_json(200, [
                'success' => true,
                'data' => CommAnalyticsService::apiManifest(Auth::url('api/v1/comm.php')),
            ]);
            break;

        case 'livekit_token':
            if ($method !== 'POST') {
                comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
            }
            $result = LiveKitService::tokenForRoom(
                $db,
                trim((string) ($input['room'] ?? '')),
                $userId,
                (string) ($ctx['name'] ?? 'User'),
                !isset($input['can_publish']) || (bool) $input['can_publish']
            );
            comm_api_json($result['success'] ? 200 : 422, $result);
            break;

        default:
            comm_api_json(404, ['success' => false, 'error' => 'unknown_action']);
    }
} catch (Throwable $e) {
    comm_api_json(500, ['success' => false, 'error' => 'server_error']);
}
