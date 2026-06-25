<?php

declare(strict_types=1);

namespace App\Services;

require_once __DIR__ . '/AdminSchema.php';

/**
 * Driver support hub — dispatch contact, FAQ, incident reports.
 */
final class DriverSupportService
{
  private static ?bool $hasIncidentsTable = null;

  /** @return list<array{id: string, icon: string, db_type: string, label_fr: string, label_en: string}> */
  public static function incidentTypes(): array
  {
    return [
      ['id' => 'breakdown', 'icon' => 'fa-truck-medical', 'db_type' => 'breakdown', 'label_fr' => 'Panne véhicule', 'label_en' => 'Vehicle breakdown'],
      ['id' => 'accident', 'icon' => 'fa-car-burst', 'db_type' => 'accident', 'label_fr' => 'Accident', 'label_en' => 'Accident'],
      ['id' => 'lost_parcel', 'icon' => 'fa-box-open', 'db_type' => 'lost_parcel', 'label_fr' => 'Colis perdu', 'label_en' => 'Lost parcel'],
      ['id' => 'damaged_parcel', 'icon' => 'fa-box-tissue', 'db_type' => 'damaged_parcel', 'label_fr' => 'Colis endommagé', 'label_en' => 'Damaged parcel'],
      ['id' => 'delay', 'icon' => 'fa-clock', 'db_type' => 'delay', 'label_fr' => 'Retard / route', 'label_en' => 'Delay / route'],
      ['id' => 'other', 'icon' => 'fa-ellipsis', 'db_type' => 'other', 'label_fr' => 'Autre', 'label_en' => 'Other'],
    ];
  }

  /** @return list<array{id: string, icon: string, question_fr: string, question_en: string, answer_fr: string, answer_en: string}> */
  public static function faqItems(): array
  {
    return [
      [
        'id' => 'scan',
        'icon' => 'fa-barcode',
        'question_fr' => 'Comment scanner un colis ?',
        'question_en' => 'How do I scan a parcel?',
        'answer_fr' => 'Ouvrez la mission, appuyez sur Scanner et pointez le code-barres. Le statut se met à jour automatiquement.',
        'answer_en' => 'Open your mission, tap Scan, and point at the barcode. Status updates automatically.',
      ],
      [
        'id' => 'delivery',
        'icon' => 'fa-circle-check',
        'question_fr' => 'Comment confirmer une livraison ?',
        'question_en' => 'How do I confirm a delivery?',
        'answer_fr' => 'Sur le colis, choisissez « Marquer livré », ajoutez la photo et la signature si demandées, puis validez.',
        'answer_en' => 'On the parcel, choose Mark delivered, add photo and signature when required, then submit.',
      ],
      [
        'id' => 'gps',
        'icon' => 'fa-location-crosshairs',
        'question_fr' => 'Le GPS ne fonctionne pas',
        'question_en' => 'GPS is not working',
        'answer_fr' => 'Autorisez la localisation dans les paramètres du téléphone et dans Paramètres → GPS & position.',
        'answer_en' => 'Allow location in phone settings and in Settings → GPS & position.',
      ],
      [
        'id' => 'vehicle',
        'icon' => 'fa-wrench',
        'question_fr' => 'Problème véhicule',
        'question_en' => 'Vehicle issue',
        'answer_fr' => 'Utilisez Maintenance pour un signalement détaillé, ou signalez un incident urgent ci-dessous.',
        'answer_en' => 'Use Maintenance for a detailed report, or submit an urgent incident below.',
      ],
    ];
  }

  public static function hasIncidentsTable(\PDO $db): bool
  {
    if (self::$hasIncidentsTable !== null) {
      return self::$hasIncidentsTable;
    }
    self::$hasIncidentsTable = admin_schema_has_table($db, 'incidents');

    return self::$hasIncidentsTable;
  }

  /** @return array{phone: string, email: string, label: string} */
  public static function dispatchContact(\PDO $db, ?int $agencyId, string $locale = 'fr'): array
  {
    $phone = '';
    $email = '';
    $label = $locale === 'en' ? 'Dispatch center' : 'Centre de dispatch';

    try {
      $stmt = $db->query("
        SELECT setting_key, setting_value
        FROM system_settings
        WHERE setting_key IN ('company.phone', 'company.email', 'company.name')
      ");
      $rows = $stmt->fetchAll(\PDO::FETCH_KEY_PAIR) ?: [];
      $phone = trim((string) ($rows['company.phone'] ?? ''));
      $email = trim((string) ($rows['company.email'] ?? ''));
      $company = trim((string) ($rows['company.name'] ?? ''));
      if ($company !== '') {
        $label = $company;
      }
    } catch (\Throwable) {
    }

    if ($phone === '' && $agencyId !== null && $agencyId > 0) {
      try {
        $stmt = $db->prepare('SELECT phone, name FROM agencies WHERE id = ? LIMIT 1');
        $stmt->execute([$agencyId]);
        $agency = $stmt->fetch(\PDO::FETCH_ASSOC);
        if ($agency) {
          $phone = trim((string) ($agency['phone'] ?? ''));
          if (!empty($agency['name'])) {
            $label = (string) $agency['name'];
          }
        }
      } catch (\Throwable) {
      }
    }

    if ($phone === '') {
      $phone = '+22500000000';
    }

    return [
      'phone' => $phone,
      'email' => $email !== '' ? $email : 'support@colistrak.local',
      'label' => $label,
    ];
  }

  /** @return array{total: int, open: int, last_at: ?string} */
  public static function driverIncidentStats(\PDO $db, int $driverId): array
  {
    if (!self::hasIncidentsTable($db) || $driverId <= 0) {
      return ['total' => 0, 'open' => 0, 'last_at' => null];
    }

    $stmt = $db->prepare('
      SELECT COUNT(*) AS total,
             SUM(CASE WHEN status IN ("open", "investigating") THEN 1 ELSE 0 END) AS open_count,
             MAX(created_at) AS last_at
      FROM incidents
      WHERE reported_by = ?
    ');
    $stmt->execute([$driverId]);
    $row = $stmt->fetch(\PDO::FETCH_ASSOC) ?: [];

    return [
      'total' => (int) ($row['total'] ?? 0),
      'open' => (int) ($row['open_count'] ?? 0),
      'last_at' => $row['last_at'] ?? null,
    ];
  }

  /**
   * @return list<array<string, mixed>>
   */
  public static function recentDriverIncidents(\PDO $db, int $driverId, int $limit = 5): array
  {
    if (!self::hasIncidentsTable($db) || $driverId <= 0) {
      return [];
    }

    $typeCol = admin_schema_has_column($db, 'incidents', 'incident_type') ? 'incident_type' : 'type';

    $stmt = $db->prepare('
      SELECT id, reference, ' . $typeCol . ' AS incident_type, severity, description, status, created_at
      FROM incidents
      WHERE reported_by = ?
      ORDER BY created_at DESC
      LIMIT ' . (int) max(1, min($limit, 20)) . '
    ');
    $stmt->execute([$driverId]);
    $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];

    return array_map(static function (array $row): array {
      return [
        'id' => (int) $row['id'],
        'reference' => (string) ($row['reference'] ?? ''),
        'incident_type' => (string) ($row['incident_type'] ?? 'other'),
        'severity' => (string) ($row['severity'] ?? 'medium'),
        'description' => (string) ($row['description'] ?? ''),
        'status' => (string) ($row['status'] ?? 'open'),
        'created_at' => (string) ($row['created_at'] ?? ''),
      ];
    }, $rows);
  }

  /**
   * @return array{success: bool, error?: string, data?: array<string, mixed>}
   */
  public static function saveIncident(
    \PDO $db,
    int $driverId,
    string $issueType,
    string $description,
    string $severity = 'medium',
    ?int $missionId = null,
    ?int $vehicleId = null,
    ?int $agencyId = null
  ): array {
    if (!self::hasIncidentsTable($db)) {
      return ['success' => false, 'error' => 'Incident module not available'];
    }

    $description = trim($description);
    if ($description === '') {
      return ['success' => false, 'error' => 'Description required'];
    }

    $dbType = 'other';
    foreach (self::incidentTypes() as $item) {
      if ($item['id'] === $issueType) {
        $dbType = $item['db_type'];
        break;
      }
    }

    $allowedSeverity = ['low', 'medium', 'high', 'critical'];
    if (!in_array($severity, $allowedSeverity, true)) {
      $severity = 'medium';
    }

    $typeCol = admin_schema_has_column($db, 'incidents', 'incident_type') ? 'incident_type' : 'type';
    $reference = self::nextIncidentReference($db);
    $columns = ['reference', 'reported_by', $typeCol, 'severity', 'description', 'status'];
    $values = [$reference, $driverId, $dbType, $severity, $description, 'open'];
    $placeholders = ['?', '?', '?', '?', '?', '?'];

    if (admin_schema_has_column($db, 'incidents', 'agency_id') && $agencyId !== null && $agencyId > 0) {
      $columns[] = 'agency_id';
      $values[] = $agencyId;
      $placeholders[] = '?';
    }
    if (admin_schema_has_column($db, 'incidents', 'mission_id') && $missionId !== null && $missionId > 0) {
      $columns[] = 'mission_id';
      $values[] = $missionId;
      $placeholders[] = '?';
    }
    if (admin_schema_has_column($db, 'incidents', 'vehicle_id') && $vehicleId !== null && $vehicleId > 0) {
      $columns[] = 'vehicle_id';
      $values[] = $vehicleId;
      $placeholders[] = '?';
    }

    $sql = 'INSERT INTO incidents (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $placeholders) . ')';
    $db->prepare($sql)->execute($values);

    return [
      'success' => true,
      'data' => [
        'id' => (int) $db->lastInsertId(),
        'reference' => $reference,
        'status' => 'open',
        'created_at' => date('Y-m-d H:i:s'),
      ],
    ];
  }

  private static function nextIncidentReference(\PDO $db): string
  {
    $prefix = 'INC-' . date('Ymd') . '-';
    $stmt = $db->prepare('SELECT reference FROM incidents WHERE reference LIKE ? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$prefix . '%']);
    $last = $stmt->fetchColumn();
    $seq = 1;
    if (is_string($last) && preg_match('/-(\d+)$/', $last, $m)) {
      $seq = (int) $m[1] + 1;
    }

    return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
  }
}
