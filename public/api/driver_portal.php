<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/Core/Auth.php';
require_once __DIR__ . '/../../app/Services/DriverPortalService.php';
require_once __DIR__ . '/../../app/Services/DriverRouteMapService.php';
require_once __DIR__ . '/../../app/Services/VehicleLocationService.php';
require_once __DIR__ . '/../../app/Services/DriverPreferencesService.php';
require_once __DIR__ . '/../../app/Services/MapTilerService.php';
require_once __DIR__ . '/../../app/Services/DriverVehicleService.php';
require_once __DIR__ . '/../../app/Services/DriverSupportService.php';
require_once __DIR__ . '/../../app/Services/DriverChatService.php';
require_once __DIR__ . '/../../app/Services/Communication/Legacy/DriverChatAdapter.php';

use App\Services\Communication\Legacy\DriverChatAdapter;
require_once __DIR__ . '/../../app/Services/DriverCallCenterService.php';

use App\Services\DriverCallCenterService;
use App\Services\DriverChatService;
use App\Services\DriverPreferencesService;
use App\Services\MapTilerService;
use App\Services\DriverVehicleService;
use App\Services\DriverSupportService;

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

function driver_portal_json(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function driver_portal_require_driver(): int
{
    Auth::requireLogin();
    $role = $_SESSION['role_slug'] ?? $_SESSION['role'] ?? '';
    if (!DriverPortalService::isDriverRole($role)) {
        driver_portal_json(403, ['success' => false, 'error' => 'Forbidden — driver access only']);
    }
    return (int) $_SESSION['user_id'];
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$driverId = driver_portal_require_driver();
$db = Database::connect();
$input = json_decode(file_get_contents('php://input') ?: '', true) ?? [];
$mediaBaseUrl = Auth::url('api/driver_portal.php');

if ($action === 'chat_media' && $method === 'GET') {
    $messageId = (int) ($_GET['id'] ?? 0);
    if ($messageId <= 0) {
        http_response_code(404);
        exit;
    }
    $meta = DriverChatAdapter::getMessageForMedia($db, $messageId, $driverId);
    if (!$meta || empty($meta['media_path']) || ($meta['message_type'] ?? '') !== 'voice') {
        http_response_code(404);
        exit;
    }
    $path = DriverChatAdapter::absoluteMediaPath((string) $meta['media_path']);
    if (!is_readable($path)) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: ' . ((string) ($meta['media_mime'] ?? 'audio/webm') ?: 'audio/webm'));
    header('Content-Length: ' . (string) filesize($path));
    header('Cache-Control: private, max-age=3600');
    readfile($path);
    exit;
}

try {
    switch ($action) {
        case 'profile':
            if ($method !== 'GET') {
                driver_portal_json(405, ['success' => false, 'error' => 'Method not allowed']);
            }
            driver_portal_json(200, [
                'success' => true,
                'data' => [
                    'id' => $driverId,
                    'name' => $_SESSION['name'] ?? '',
                    'agency_id' => $_SESSION['agency_id'] ?? null,
                    'delivery_settings' => DriverPortalService::deliverySettings($db),
                ],
            ]);
            break;

        case 'missions':
            if ($method !== 'GET') {
                driver_portal_json(405, ['success' => false, 'error' => 'Method not allowed']);
            }
            $status = $_GET['status'] ?? null;
            driver_portal_json(200, [
                'success' => true,
                'data' => DriverPortalService::missionsForDriver($db, $driverId, $status),
            ]);
            break;

        case 'mission':
            if ($method !== 'GET') {
                driver_portal_json(405, ['success' => false, 'error' => 'Method not allowed']);
            }
            $missionId = (int) ($_GET['id'] ?? 0);
            if ($missionId <= 0) {
                driver_portal_json(400, ['success' => false, 'error' => 'id is required']);
            }
            $mission = DriverPortalService::missionDetail($db, $driverId, $missionId);
            if (!$mission) {
                driver_portal_json(404, ['success' => false, 'error' => 'Mission not found']);
            }
            driver_portal_json(200, ['success' => true, 'data' => $mission]);
            break;

        case 'mission_start':
            if ($method !== 'POST') {
                driver_portal_json(405, ['success' => false, 'error' => 'Method not allowed']);
            }
            $missionId = (int) ($input['mission_id'] ?? $_POST['mission_id'] ?? 0);
            if ($missionId <= 0 || !DriverPortalService::startMission($db, $driverId, $missionId)) {
                driver_portal_json(422, ['success' => false, 'error' => 'Cannot start mission']);
            }
            driver_portal_json(200, ['success' => true, 'data' => ['mission_id' => $missionId, 'status' => 'in_progress']]);
            break;

        case 'mission_complete':
            if ($method !== 'POST') {
                driver_portal_json(405, ['success' => false, 'error' => 'Method not allowed']);
            }
            $missionId = (int) ($input['mission_id'] ?? $_POST['mission_id'] ?? 0);
            if ($missionId <= 0 || !DriverPortalService::completeMission($db, $driverId, $missionId)) {
                driver_portal_json(422, ['success' => false, 'error' => 'Cannot complete mission']);
            }
            driver_portal_json(200, ['success' => true, 'data' => ['mission_id' => $missionId, 'status' => 'completed']]);
            break;

        case 'parcel_lookup':
            if ($method !== 'GET') {
                driver_portal_json(405, ['success' => false, 'error' => 'Method not allowed']);
            }
            $tracking = trim($_GET['tracking'] ?? '');
            if ($tracking === '') {
                driver_portal_json(400, ['success' => false, 'error' => 'tracking is required']);
            }
            $tracking = DriverPortalService::normalizeScanCode($tracking);
            $parcel = DriverPortalService::findParcelForDriver($db, $driverId, $tracking);
            if (!$parcel) {
                driver_portal_json(404, ['success' => false, 'error' => 'Parcel not found']);
            }
            driver_portal_json(200, [
                'success' => true,
                'data' => [
                    'id' => (int) $parcel['id'],
                    'tracking_number' => $parcel['tracking_number'],
                    'status' => $parcel['status'],
                    'receiver_name' => $parcel['receiver_name'],
                    'receiver_address' => $parcel['receiver_address'],
                    'receiver_city' => $parcel['receiver_city'],
                    'mission_id' => (int) $parcel['mission_id'],
                    'mission_ref' => $parcel['mission_ref'],
                    'load_status' => $parcel['load_status'],
                ],
            ]);
            break;

        case 'parcel_status':
            if (!in_array($method, ['POST', 'PUT'], true)) {
                driver_portal_json(405, ['success' => false, 'error' => 'Method not allowed']);
            }
            $tracking = trim($input['tracking_number'] ?? $input['tracking'] ?? $_POST['tracking_number'] ?? '');
            $status = trim($input['status'] ?? $_POST['status'] ?? '');
            $notes = $input['notes'] ?? $_POST['notes'] ?? null;
            if ($tracking === '' || $status === '') {
                driver_portal_json(400, ['success' => false, 'error' => 'tracking and status are required']);
            }
            $result = DriverPortalService::updateParcelStatus($db, $driverId, $tracking, $status, $notes);
            if (!$result['success']) {
                driver_portal_json(422, ['success' => false, 'error' => $result['error']]);
            }
            driver_portal_json(200, ['success' => true, 'data' => $result]);
            break;

        case 'parcel_load':
            if ($method !== 'POST') {
                driver_portal_json(405, ['success' => false, 'error' => 'Method not allowed']);
            }
            $tracking = trim($input['tracking_number'] ?? $_POST['tracking_number'] ?? '');
            $missionId = (int) ($input['mission_id'] ?? $_POST['mission_id'] ?? 0);
            if ($tracking === '' || $missionId <= 0) {
                driver_portal_json(400, ['success' => false, 'error' => 'tracking_number and mission_id are required']);
            }
            $result = DriverPortalService::loadParcel($db, $driverId, $tracking, $missionId);
            if (!$result['success']) {
                driver_portal_json(422, ['success' => false, 'error' => $result['error']]);
            }
            driver_portal_json(200, ['success' => true, 'data' => $result]);
            break;

        case 'parcel_deliver':
            if ($method !== 'POST') {
                driver_portal_json(405, ['success' => false, 'error' => 'Method not allowed']);
            }

            $tracking = trim($_POST['tracking_number'] ?? $input['tracking_number'] ?? '');
            if ($tracking === '') {
                driver_portal_json(400, ['success' => false, 'error' => 'tracking_number is required']);
            }

            $signatureFile = null;
            if (!empty($_POST['signature_data'])) {
                $signatureFile = ['base64' => $_POST['signature_data']];
            } elseif (isset($_FILES['signature'])) {
                $signatureFile = $_FILES['signature'];
            }

            $photoFile = $_FILES['photo'] ?? null;

            $result = DriverPortalService::deliverParcel($db, $driverId, $tracking, [
                'recipient_name' => $_POST['recipient_name'] ?? $input['recipient_name'] ?? '',
                'notes' => $_POST['notes'] ?? $input['notes'] ?? '',
                'latitude' => $_POST['latitude'] ?? $input['latitude'] ?? null,
                'longitude' => $_POST['longitude'] ?? $input['longitude'] ?? null,
            ], [
                'signature' => $signatureFile,
                'photo' => $photoFile,
            ]);

            if (!$result['success']) {
                driver_portal_json(422, ['success' => false, 'error' => $result['error']]);
            }
            driver_portal_json(200, ['success' => true, 'data' => $result]);
            break;

        case 'location_update':
            if ($method !== 'POST') {
                driver_portal_json(405, ['success' => false, 'error' => 'Method not allowed']);
            }
            $vehicleId = (int) ($input['vehicle_id'] ?? $_POST['vehicle_id'] ?? 0);
            $latitude = filter_var($input['latitude'] ?? $_POST['latitude'] ?? null, FILTER_VALIDATE_FLOAT);
            $longitude = filter_var($input['longitude'] ?? $_POST['longitude'] ?? null, FILTER_VALIDATE_FLOAT);
            if ($vehicleId <= 0 || $latitude === false || $longitude === false) {
                driver_portal_json(422, ['success' => false, 'error' => 'vehicle_id, latitude and longitude are required']);
            }
            if (!DriverPortalService::driverOwnsVehicle($db, $driverId, $vehicleId)) {
                driver_portal_json(403, ['success' => false, 'error' => 'Vehicle not assigned to you']);
            }
            $speed = filter_var($input['speed'] ?? $_POST['speed'] ?? null, FILTER_VALIDATE_FLOAT);
            $heading = filter_var($input['heading'] ?? $_POST['heading'] ?? null, FILTER_VALIDATE_FLOAT);
            $accuracy = filter_var($input['accuracy'] ?? $_POST['accuracy'] ?? null, FILTER_VALIDATE_FLOAT);
            $result = VehicleLocationService::record(
                $db,
                $vehicleId,
                $driverId,
                (float) $latitude,
                (float) $longitude,
                $speed !== false ? (float) $speed : null,
                $heading !== false ? (float) $heading : null,
                $accuracy !== false ? (float) $accuracy : null
            );
            if (!$result['success']) {
                driver_portal_json(422, ['success' => false, 'error' => $result['error'] ?? 'Failed']);
            }
            driver_portal_json(200, ['success' => true, 'data' => $result]);
            break;

        case 'route_map':
            if ($method !== 'GET') {
                driver_portal_json(405, ['success' => false, 'error' => 'Method not allowed']);
            }
            $locale = $_SESSION['locale'] ?? 'fr';
            $payload = DriverRouteMapService::buildPayload($db, $driverId, (string) ($_SESSION['name'] ?? 'Driver'), $locale);
            $payload['timestamp'] = time();
            driver_portal_json(200, $payload);
            break;

        case 'deliveries_today':
            if ($method !== 'GET') {
                driver_portal_json(405, ['success' => false, 'error' => 'Method not allowed']);
            }
            $missions = DriverPortalService::missionsForDriver($db, $driverId, 'in_progress');
            $mission = $missions[0] ?? null;
            if (!$mission) {
                $scheduled = DriverPortalService::missionsForDriver($db, $driverId, 'scheduled');
                $mission = $scheduled[0] ?? null;
            }
            $deliveries = [];
            if ($mission) {
                $detail = DriverPortalService::missionDetail($db, $driverId, (int) $mission['id']);
                $deliveries = $detail['parcels'] ?? [];
            }
            driver_portal_json(200, ['success' => true, 'data' => ['mission' => $mission, 'deliveries' => $deliveries]]);
            break;

        case 'settings':
            if ($method !== 'GET') {
                driver_portal_json(405, ['success' => false, 'error' => 'Method not allowed']);
            }
            $bundle = DriverPreferencesService::getForDriver($db, $driverId);
            driver_portal_json(200, [
                'success' => true,
                'data' => [
                    'locale' => $bundle['locale'],
                    'preferences' => $bundle['preferences'],
                    'profile' => $bundle['profile'],
                    'maptiler_configured' => MapTilerService::isConfigured(),
                ],
            ]);
            break;

        case 'settings_save':
            if (!in_array($method, ['POST', 'PUT'], true)) {
                driver_portal_json(405, ['success' => false, 'error' => 'Method not allowed']);
            }
            $locale = isset($input['locale']) ? trim((string) $input['locale']) : null;
            $preferences = isset($input['preferences']) && is_array($input['preferences'])
                ? $input['preferences']
                : [];
            $saved = DriverPreferencesService::saveForDriver($db, $driverId, $preferences, $locale);
            driver_portal_json(200, [
                'success' => true,
                'data' => [
                    'locale' => $saved['locale'],
                    'preferences' => $saved['preferences'],
                ],
            ]);
            break;

        case 'vehicle_inspection':
            if ($method !== 'GET') {
                driver_portal_json(405, ['success' => false, 'error' => 'Method not allowed']);
            }
            $vehicleId = (int) ($_GET['vehicle_id'] ?? 0);
            $vehicle = DriverVehicleService::resolveVehicle($db, $driverId, $vehicleId > 0 ? $vehicleId : null);
            $locale = $_SESSION['locale'] ?? 'fr';
            $checklist = array_map(static function (array $item) use ($locale): array {
                return [
                    'id' => $item['id'],
                    'icon' => $item['icon'],
                    'label' => $locale === 'en' ? $item['label_en'] : $item['label_fr'],
                ];
            }, DriverVehicleService::inspectionChecklist());
            driver_portal_json(200, [
                'success' => true,
                'data' => [
                    'vehicle' => $vehicle,
                    'checklist' => $checklist,
                    'history' => $vehicle ? DriverVehicleService::recentInspections($db, (int) $vehicle['id']) : [],
                    'module_ready' => DriverVehicleService::hasInspectionTable($db),
                ],
            ]);
            break;

        case 'vehicle_inspection_save':
            if ($method !== 'POST') {
                driver_portal_json(405, ['success' => false, 'error' => 'Method not allowed']);
            }
            $vehicleId = (int) ($input['vehicle_id'] ?? 0);
            $checklist = is_array($input['checklist'] ?? null) ? $input['checklist'] : [];
            $odometer = isset($input['odometer_km']) ? (int) $input['odometer_km'] : null;
            if ($odometer !== null && $odometer <= 0) {
                $odometer = null;
            }
            $notes = trim((string) ($input['notes'] ?? ''));
            $result = DriverVehicleService::saveInspection($db, $driverId, $vehicleId, $checklist, $odometer, $notes);
            if (!$result['success']) {
                driver_portal_json(422, ['success' => false, 'error' => $result['error'] ?? 'Save failed']);
            }
            driver_portal_json(200, ['success' => true, 'data' => $result['data']]);
            break;

        case 'vehicle_fuel_save':
            if ($method !== 'POST') {
                driver_portal_json(405, ['success' => false, 'error' => 'Method not allowed']);
            }
            $vehicleId = (int) ($input['vehicle_id'] ?? 0);
            $fuelType = trim((string) ($input['fuel_type'] ?? 'diesel'));
            $liters = (float) ($input['liters'] ?? 0);
            $cost = isset($input['cost_amount']) && $input['cost_amount'] !== '' && $input['cost_amount'] !== null
                ? (float) $input['cost_amount']
                : null;
            $odometer = isset($input['odometer_km']) ? (int) $input['odometer_km'] : null;
            if ($odometer !== null && $odometer <= 0) {
                $odometer = null;
            }
            $station = trim((string) ($input['station_name'] ?? ''));
            $notes = trim((string) ($input['notes'] ?? ''));
            $result = DriverVehicleService::saveFuel($db, $driverId, $vehicleId, $fuelType, $liters, $cost, $odometer, $station, $notes);
            if (!$result['success']) {
                driver_portal_json(422, ['success' => false, 'error' => $result['error'] ?? 'Save failed']);
            }
            driver_portal_json(200, ['success' => true, 'data' => $result['data']]);
            break;

        case 'vehicle_maintenance_save':
            if ($method !== 'POST') {
                driver_portal_json(405, ['success' => false, 'error' => 'Method not allowed']);
            }
            $vehicleId = (int) ($input['vehicle_id'] ?? 0);
            $issueType = trim((string) ($input['issue_type'] ?? ''));
            $description = trim((string) ($input['description'] ?? ''));
            $odometer = isset($input['odometer_km']) ? (int) $input['odometer_km'] : null;
            if ($odometer !== null && $odometer <= 0) {
                $odometer = null;
            }
            $locale = $_SESSION['locale'] ?? 'fr';
            $result = DriverVehicleService::saveMaintenanceReport($db, $driverId, $vehicleId, $issueType, $description, $odometer, $locale);
            if (!$result['success']) {
                driver_portal_json(422, ['success' => false, 'error' => $result['error'] ?? 'Save failed']);
            }
            driver_portal_json(200, ['success' => true, 'data' => $result['data']]);
            break;

        case 'support_incident_save':
            if ($method !== 'POST') {
                driver_portal_json(405, ['success' => false, 'error' => 'Method not allowed']);
            }
            $issueType = trim((string) ($input['issue_type'] ?? ''));
            $description = trim((string) ($input['description'] ?? ''));
            $severity = trim((string) ($input['severity'] ?? 'medium'));
            $missionId = isset($input['mission_id']) ? (int) $input['mission_id'] : null;
            $vehicleId = isset($input['vehicle_id']) ? (int) $input['vehicle_id'] : null;
            $agencyId = isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : null;
            $result = DriverSupportService::saveIncident(
                $db,
                $driverId,
                $issueType,
                $description,
                $severity,
                $missionId,
                $vehicleId,
                $agencyId
            );
            if (!$result['success']) {
                driver_portal_json(422, ['success' => false, 'error' => $result['error'] ?? 'Save failed']);
            }
            driver_portal_json(200, ['success' => true, 'data' => $result['data']]);
            break;

        case 'chat_thread':
            if ($method !== 'GET') {
                driver_portal_json(405, ['success' => false, 'error' => 'Method not allowed']);
            }
            $locale = $_SESSION['locale'] ?? 'fr';
            $agencyId = isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : null;
            $missionId = isset($_GET['mission_id']) ? (int) $_GET['mission_id'] : null;
            $driverName = trim((string) ($_SESSION['name'] ?? 'Driver'));
            $bundle = DriverChatAdapter::openDispatchThread($db, $driverId, $driverName, $agencyId, $missionId, $locale);
            driver_portal_json(200, ['success' => true, 'data' => $bundle]);
            break;

        case 'chat_messages':
            if ($method !== 'GET') {
                driver_portal_json(405, ['success' => false, 'error' => 'Method not allowed']);
            }
            $threadId = (int) ($_GET['thread_id'] ?? 0);
            $afterId = isset($_GET['after_id']) ? (int) $_GET['after_id'] : null;
            $locale = $_SESSION['locale'] ?? 'fr';
            if ($threadId <= 0) {
                driver_portal_json(400, ['success' => false, 'error' => 'thread_id is required']);
            }
            $messages = DriverChatAdapter::listMessages($db, $threadId, $driverId, $afterId, $mediaBaseUrl, $locale);
            if ($afterId === null) {
                DriverChatAdapter::markRead($db, $threadId, $driverId);
            }
            driver_portal_json(200, [
                'success' => true,
                'data' => $messages,
                'stats' => DriverChatAdapter::threadStats($db, $threadId, $driverId),
            ]);
            break;

        case 'chat_send':
            if ($method !== 'POST') {
                driver_portal_json(405, ['success' => false, 'error' => 'Method not allowed']);
            }
            $threadId = (int) ($input['thread_id'] ?? $_POST['thread_id'] ?? 0);
            $body = trim((string) ($input['body'] ?? $_POST['body'] ?? ''));
            $driverName = trim((string) ($_SESSION['name'] ?? 'Driver'));
            $locale = $_SESSION['locale'] ?? 'fr';
            if ($threadId <= 0) {
                driver_portal_json(400, ['success' => false, 'error' => 'thread_id is required']);
            }
            $result = DriverChatAdapter::sendText($db, $threadId, $driverId, $driverName, $body, $mediaBaseUrl, $locale);
            if (!$result['success']) {
                driver_portal_json(422, ['success' => false, 'error' => $result['error'] ?? 'Send failed']);
            }
            driver_portal_json(200, ['success' => true, 'data' => $result['message']]);
            break;

        case 'chat_voice':
            if ($method !== 'POST') {
                driver_portal_json(405, ['success' => false, 'error' => 'Method not allowed']);
            }
            $threadId = (int) ($_POST['thread_id'] ?? $input['thread_id'] ?? 0);
            $durationSec = isset($_POST['duration_sec']) ? (int) $_POST['duration_sec'] : null;
            $driverName = trim((string) ($_SESSION['name'] ?? 'Driver'));
            $locale = $_SESSION['locale'] ?? 'fr';
            if ($threadId <= 0) {
                driver_portal_json(400, ['success' => false, 'error' => 'thread_id is required']);
            }
            $file = $_FILES['voice'] ?? $_FILES['audio'] ?? [];
            $result = DriverChatAdapter::sendVoice($db, $threadId, $driverId, $driverName, $file, $durationSec, $mediaBaseUrl, $locale);
            if (!$result['success']) {
                driver_portal_json(422, ['success' => false, 'error' => $result['error'] ?? 'Upload failed']);
            }
            driver_portal_json(200, ['success' => true, 'data' => $result['message']]);
            break;

        case 'chat_mark_read':
            if ($method !== 'POST') {
                driver_portal_json(405, ['success' => false, 'error' => 'Method not allowed']);
            }
            $threadId = (int) ($input['thread_id'] ?? $_POST['thread_id'] ?? 0);
            if ($threadId <= 0) {
                driver_portal_json(400, ['success' => false, 'error' => 'thread_id is required']);
            }
            DriverChatAdapter::markRead($db, $threadId, $driverId);
            driver_portal_json(200, ['success' => true]);
            break;

        case 'call_center':
            if ($method !== 'GET') {
                driver_portal_json(405, ['success' => false, 'error' => 'Method not allowed']);
            }
            $locale = $_SESSION['locale'] ?? 'fr';
            $agencyId = isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : null;
            driver_portal_json(200, [
                'success' => true,
                'data' => DriverCallCenterService::getBundle($db, $agencyId, $locale),
            ]);
            break;

        case 'call_center_log':
            if ($method !== 'POST') {
                driver_portal_json(405, ['success' => false, 'error' => 'Method not allowed']);
            }
            $agencyId = isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : null;
            $missionId = isset($input['mission_id']) ? (int) $input['mission_id'] : null;
            $channel = trim((string) ($input['channel'] ?? 'phone'));
            $phone = trim((string) ($input['phone'] ?? ''));
            $source = trim((string) ($input['source'] ?? 'support'));
            $result = DriverCallCenterService::logCall($db, $driverId, $agencyId, $missionId, $channel, $phone, $source);
            driver_portal_json(200, $result);
            break;

        case 'call_center_callback':
            if ($method !== 'POST') {
                driver_portal_json(405, ['success' => false, 'error' => 'Method not allowed']);
            }
            $locale = $_SESSION['locale'] ?? 'fr';
            $agencyId = isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : null;
            $missionId = isset($input['mission_id']) ? (int) $input['mission_id'] : null;
            $phone = trim((string) ($input['phone'] ?? ''));
            $notes = trim((string) ($input['notes'] ?? ''));
            $source = trim((string) ($input['source'] ?? 'support'));
            $result = DriverCallCenterService::requestCallback(
                $db,
                $driverId,
                $agencyId,
                $missionId,
                $phone,
                $notes,
                $source,
                $locale
            );
            if (!$result['success']) {
                driver_portal_json(422, ['success' => false, 'error' => $result['error'] ?? 'Request failed']);
            }
            driver_portal_json(200, $result);
            break;

        default:
            driver_portal_json(404, ['success' => false, 'error' => 'Unknown action']);
    }
} catch (Throwable $e) {
    driver_portal_json(500, ['success' => false, 'error' => 'Server error']);
}
