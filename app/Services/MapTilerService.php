<?php

declare(strict_types=1);

namespace App\Services;

/**
 * MapTiler tiles & driving directions (West Africa / OSM coverage).
 */
final class MapTilerService
{
    private static bool $envLoaded = false;

    public static function projectRoot(): string
    {
        return dirname(__DIR__, 2);
    }

    public static function ensureEnv(): void
    {
        if (self::$envLoaded) {
            return;
        }
        $root = self::projectRoot();
        if (file_exists($root . '/vendor/autoload.php')) {
            require_once $root . '/vendor/autoload.php';
        }
        if (class_exists(\Dotenv\Dotenv::class) && file_exists($root . '/.env')) {
            \Dotenv\Dotenv::createImmutable($root)->safeLoad();
        }
        self::$envLoaded = true;
    }

    public static function apiKey(): string
    {
        self::ensureEnv();

        return trim((string) ($_ENV['MAPTILER_API_KEY'] ?? getenv('MAPTILER_API_KEY') ?: ''));
    }

    public static function isConfigured(): bool
    {
        return self::apiKey() !== '';
    }

    /**
     * @param list<array{0: float|int|string, 1: float|int|string}> $waypoints [lng, lat]
     * @return array{
     *   success: bool,
     *   coordinates: list<array{0: float, 1: float}>,
     *   distance_m: ?float,
     *   duration_s: ?float,
     *   provider: string,
     *   error?: string
     * }
     */
    public static function fetchDrivingRoute(array $waypoints): array
    {
        $normalized = self::normalizeWaypoints($waypoints);
        if (count($normalized) < 2) {
            return [
                'success' => false,
                'coordinates' => [],
                'distance_m' => null,
                'duration_s' => null,
                'provider' => 'none',
                'error' => 'At least two waypoints are required.',
            ];
        }

        $coordStr = implode(';', array_map(
            static fn(array $p): string => $p[0] . ',' . $p[1],
            $normalized
        ));

        if (self::isConfigured()) {
            $maptiler = self::fetchFromProvider(
                'https://api.maptiler.com/directions/driving/' . $coordStr
                    . '?geometries=geojson&key=' . rawurlencode(self::apiKey()),
                'maptiler',
                $normalized
            );
            if ($maptiler['success']) {
                return $maptiler;
            }
        }

        return self::fetchFromProvider(
            'https://router.project-osrm.org/route/v1/driving/' . $coordStr
                . '?overview=full&geometries=geojson&steps=false',
            'osrm',
            $normalized
        );
    }

    /**
     * @param list<array{0: float|int|string, 1: float|int|string}> $waypoints
     * @return list<array{0: float, 1: float}>
     */
    public static function normalizeWaypoints(array $waypoints): array
    {
        $out = [];
        foreach ($waypoints as $point) {
            if (!is_array($point) || count($point) < 2) {
                continue;
            }
            $lng = (float) $point[0];
            $lat = (float) $point[1];
            if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
                continue;
            }
            $out[] = [round($lng, 6), round($lat, 6)];
        }

        return $out;
    }

    /**
     * @param list<array{0: float, 1: float}> $fallback
     * @return array{success: bool, coordinates: list<array{0: float, 1: float}>, distance_m: ?float, duration_s: ?float, provider: string, error?: string}
     */
    private static function fetchFromProvider(string $url, string $provider, array $fallback): array
    {
        $payload = self::httpGetJson($url);
        if ($payload === null) {
            return [
                'success' => false,
                'coordinates' => $fallback,
                'distance_m' => null,
                'duration_s' => null,
                'provider' => $provider,
                'error' => 'Routing request failed.',
            ];
        }

        if ($provider === 'osrm' && ($payload['code'] ?? '') !== 'Ok') {
            return [
                'success' => false,
                'coordinates' => $fallback,
                'distance_m' => null,
                'duration_s' => null,
                'provider' => $provider,
                'error' => (string) ($payload['message'] ?? 'OSRM routing failed.'),
            ];
        }

        $parsed = self::parseRoutePayload($payload, $fallback);
        $parsed['provider'] = $provider;

        return $parsed;
    }

    /**
     * @param list<array{0: float, 1: float}> $fallback
     * @return array{success: bool, coordinates: list<array{0: float, 1: float}>, distance_m: ?float, duration_s: ?float, provider: string, error?: string}
     */
    private static function parseRoutePayload(array $payload, array $fallback): array
    {
        $route = $payload['routes'][0] ?? null;
        if (!is_array($route)) {
            return [
                'success' => false,
                'coordinates' => $fallback,
                'distance_m' => null,
                'duration_s' => null,
                'provider' => 'unknown',
                'error' => 'No route returned.',
            ];
        }

        $geometry = $route['geometry'] ?? null;
        $coords = null;
        if (is_array($geometry) && isset($geometry['coordinates']) && is_array($geometry['coordinates'])) {
            $coords = $geometry['coordinates'];
        } elseif (is_array($geometry)) {
            $coords = $geometry;
        }

        if (!is_array($coords) || count($coords) < 2) {
            return [
                'success' => false,
                'coordinates' => $fallback,
                'distance_m' => null,
                'duration_s' => null,
                'provider' => 'unknown',
                'error' => 'Invalid route geometry.',
            ];
        }

        $line = [];
        foreach ($coords as $coord) {
            if (!is_array($coord) || count($coord) < 2) {
                continue;
            }
            $line[] = [(float) $coord[0], (float) $coord[1]];
        }

        if (count($line) < 2) {
            return [
                'success' => false,
                'coordinates' => $fallback,
                'distance_m' => null,
                'duration_s' => null,
                'provider' => 'unknown',
                'error' => 'Empty route geometry.',
            ];
        }

        return [
            'success' => true,
            'coordinates' => $line,
            'distance_m' => isset($route['distance']) ? (float) $route['distance'] : null,
            'duration_s' => isset($route['duration']) ? (float) $route['duration'] : null,
            'provider' => 'unknown',
        ];
    }

    /** @return array<string, mixed>|null */
    private static function httpGetJson(string $url): ?array
    {
        $body = self::httpGet($url);
        if ($body === null || $body === '') {
            return null;
        }

        $decoded = json_decode($body, true);

        return is_array($decoded) ? $decoded : null;
    }

    private static function httpGet(string $url): ?string
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 15,
                CURLOPT_HTTPHEADER => ['Accept: application/json', 'User-Agent: ColisTrak/1.0'],
            ]);
            $body = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($body !== false && $code >= 200 && $code < 300) {
                return (string) $body;
            }
        }

        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 12,
                'header' => "Accept: application/json\r\nUser-Agent: ColisTrak/1.0\r\n",
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);

        $body = @file_get_contents($url, false, $context);
        if ($body === false || $body === '') {
            return null;
        }

        return $body;
    }
}
