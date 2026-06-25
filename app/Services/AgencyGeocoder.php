<?php

declare(strict_types=1);

/** @return array<string, array{0: float, 1: float}> */
function agency_geocoder_known_cities(): array
{
    return [
        'abidjan'        => [5.3600, -3.9740],
        'bouake'         => [7.6939, -5.0303],
        'bouaké'         => [7.6939, -5.0303],
        'yamoussoukro'   => [6.8276, -5.2893],
        'san-pedro'      => [4.7485, -6.6363],
        'san-pédro'      => [4.7485, -6.6363],
        'korhogo'        => [9.4580, -5.6296],
        'daloa'          => [6.8770, -6.4503],
        'man'            => [7.4125, -7.5533],
        'gagnoa'         => [6.1319, -5.9506],
        'niamey'         => [13.5127, 2.1128],
        'accra'          => [5.6037, -0.1870],
        'lome'           => [6.1256, 1.2254],
        'lomé'           => [6.1256, 1.2254],
        'cotonou'        => [6.3654, 2.4183],
        'dakar'          => [14.7167, -17.4677],
        'bamako'         => [12.6392, -8.0029],
        'ouagadougou'    => [12.3714, -1.5197],
    ];
}

/** @return array<string, array{0: float, 1: float}> */
function agency_geocoder_known_codes(): array
{
    return [
        'AG-ABJ1' => [5.3600, -3.9740],
        'AG-BKE1' => [7.6939, -5.0303],
        'AG-CCD1' => [5.3489, -3.9869],
        'AG-YPG1' => [5.3378, -4.0639],
        'AG-YAK1' => [6.8276, -5.2893],
    ];
}

function agency_geocoder_normalize_key(string $value): string
{
    $value = trim($value);
    if ($value === '') {
        return '';
    }

    if (function_exists('mb_strtolower')) {
        return mb_strtolower($value, 'UTF-8');
    }

    return strtolower($value);
}

/** @return array{0: string, 1: string} */
function agency_geocoder_parse_location(string $city, ?string $country = null): array
{
    $city = trim($city);
    $country = trim((string) ($country ?: 'Ivory Coast'));

    if ($city !== '' && str_contains($city, '/')) {
        $parts = array_map('trim', explode('/', $city, 2));
        $parsedCity = $parts[0] ?? $city;
        $parsedCountry = $parts[1] ?? $country;
        return [$parsedCity !== '' ? $parsedCity : $city, $parsedCountry !== '' ? $parsedCountry : $country];
    }

    if ($city !== '' && str_contains($city, ',')) {
        $parts = array_map('trim', explode(',', $city, 2));
        return [
            $parts[0] ?? $city,
            $parts[1] ?? $country,
        ];
    }

    return [$city, $country];
}

/** @return ?array{0: float, 1: float} */
function agency_geocoder_lookup_city(string $city): ?array
{
    $key = agency_geocoder_normalize_key($city);
    if ($key === '') {
        return null;
    }

    $known = agency_geocoder_known_cities();
    if (isset($known[$key])) {
        return $known[$key];
    }

    foreach ($known as $name => $coords) {
        if (str_contains($key, $name) || str_contains($name, $key)) {
            return $coords;
        }
    }

    return null;
}

/** @return ?array{0: float, 1: float} */
function agency_geocoder_nominatim(string $city, string $country): ?array
{
    if ($city === '') {
        return null;
    }

    $query = $city . ', ' . $country;
    $url = 'https://nominatim.openstreetmap.org/search?' . http_build_query([
        'q'      => $query,
        'format' => 'json',
        'limit'  => 1,
    ]);

    $context = stream_context_create([
        'http' => [
            'method'  => 'GET',
            'header'  => "User-Agent: ColisTrak/1.0 (logistics; admin map)\r\nAccept-Language: en\r\n",
            'timeout' => 6,
        ],
    ]);

    $raw = @file_get_contents($url, false, $context);
    if ($raw === false) {
        return null;
    }

    $json = json_decode($raw, true);
    if (!is_array($json) || !isset($json[0]['lat'], $json[0]['lon'])) {
        return null;
    }

    return [(float) $json[0]['lat'], (float) $json[0]['lon']];
}

/** @return ?array{0: float, 1: float} */
function agency_geocoder_parent_coords(PDO $db, ?int $parentAgencyId, int $agencyId): ?array
{
    if (!$parentAgencyId) {
        return null;
    }

    $stmt = $db->prepare('SELECT latitude, longitude, city FROM agencies WHERE id = ? LIMIT 1');
    $stmt->execute([$parentAgencyId]);
    $parent = $stmt->fetch();
    if (!$parent) {
        return null;
    }

    $coords = null;
    if ($parent['latitude'] !== null && $parent['longitude'] !== null) {
        $coords = [(float) $parent['latitude'], (float) $parent['longitude']];
    } else {
        $coords = agency_geocoder_lookup_city((string) ($parent['city'] ?? ''));
    }

    if (!$coords) {
        return null;
    }

    $seed = ($agencyId * 37 + $parentAgencyId * 17) % 1000;
    $latOffset = (($seed % 21) - 10) / 8000;
    $lngOffset = ((int) ($seed / 21) - 10) / 8000;

    return [$coords[0] + $latOffset, $coords[1] + $lngOffset];
}

/** @return ?array{0: float, 1: float} */
function agency_geocoder_resolve_row(array $row, ?PDO $db = null, bool $allowRemote = true): ?array
{
    if (isset($row['latitude'], $row['longitude']) && $row['latitude'] !== null && $row['longitude'] !== null) {
        return [(float) $row['latitude'], (float) $row['longitude']];
    }

    $code = (string) ($row['code'] ?? '');
    if ($code !== '' && isset(agency_geocoder_known_codes()[$code])) {
        return agency_geocoder_known_codes()[$code];
    }

    [$city, $country] = agency_geocoder_parse_location(
        (string) ($row['city'] ?? ''),
        isset($row['country']) ? (string) $row['country'] : 'Ivory Coast'
    );

    $coords = agency_geocoder_lookup_city($city);
    if (!$coords && $allowRemote) {
        $coords = agency_geocoder_nominatim($city, $country);
    }

    if (!$coords && $db) {
        $parentId = isset($row['parent_agency_id']) ? (int) $row['parent_agency_id'] : 0;
        $agencyId = isset($row['id']) ? (int) $row['id'] : 0;
        if ($parentId > 0 && $agencyId > 0) {
            $coords = agency_geocoder_parent_coords($db, $parentId, $agencyId);
        }
    }

    return $coords;
}

function agency_geocoder_persist(PDO $db, int $agencyId, float $lat, float $lng): void
{
    $hasCoords = (bool) $db->query("SHOW COLUMNS FROM agencies LIKE 'latitude'")->fetch();
    if (!$hasCoords) {
        return;
    }

    $stmt = $db->prepare('UPDATE agencies SET latitude = ?, longitude = ? WHERE id = ?');
    $stmt->execute([$lat, $lng, $agencyId]);
}

/**
 * Resolve coordinates for an agency and persist when possible.
 *
 * @return ?array{0: float, 1: float}
 */
function agency_geocoder_sync_agency(PDO $db, int $agencyId, bool $allowRemote = true): ?array
{
    $hasCoords = (bool) $db->query("SHOW COLUMNS FROM agencies LIKE 'latitude'")->fetch();
    $hasCountry = (bool) $db->query("SHOW COLUMNS FROM agencies LIKE 'country'")->fetch();

    $select = 'id, code, city, parent_agency_id';
    if ($hasCoords) {
        $select .= ', latitude, longitude';
    }
    if ($hasCountry) {
        $select .= ', country';
    }

    $stmt = $db->prepare("SELECT {$select} FROM agencies WHERE id = ? LIMIT 1");
    $stmt->execute([$agencyId]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }

    if ($hasCoords && $row['latitude'] !== null && $row['longitude'] !== null) {
        return [(float) $row['latitude'], (float) $row['longitude']];
    }

    $coords = agency_geocoder_resolve_row($row, $db, $allowRemote);
    if ($coords && $hasCoords) {
        agency_geocoder_persist($db, $agencyId, $coords[0], $coords[1]);
    }

    return $coords;
}
