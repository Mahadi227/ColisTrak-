-- ColisTrak — Network routes: cities, routes, distances, costs

CREATE TABLE IF NOT EXISTS network_cities (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(100) NOT NULL,
    code            VARCHAR(20) NOT NULL,
    region          VARCHAR(80) NULL,
    country_code    VARCHAR(2) NOT NULL DEFAULT 'CI',
    latitude        DECIMAL(10,8) NULL,
    longitude       DECIMAL(11,8) NULL,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_network_cities_code (code),
    KEY idx_network_cities_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS network_routes (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    route_code          VARCHAR(30) NOT NULL,
    name                VARCHAR(120) NOT NULL,
    origin_city_id      INT UNSIGNED NOT NULL,
    destination_city_id INT UNSIGNED NOT NULL,
    distance_km         DECIMAL(10,2) NULL,
    duration_min        INT UNSIGNED NULL,
    road_type           VARCHAR(30) NOT NULL DEFAULT 'highway',
    status              ENUM('active','inactive','planned') NOT NULL DEFAULT 'active',
    notes               VARCHAR(255) NULL,
    created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_network_routes_code (route_code),
    KEY idx_network_routes_cities (origin_city_id, destination_city_id),
    KEY idx_network_routes_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS network_route_costs (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    route_id        INT UNSIGNED NOT NULL,
    cost_type       VARCHAR(30) NOT NULL DEFAULT 'operating',
    label           VARCHAR(80) NOT NULL,
    amount          DECIMAL(12,2) NOT NULL,
    currency_code   VARCHAR(3) NOT NULL DEFAULT 'XOF',
    notes           VARCHAR(255) NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_network_route_costs_route (route_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
