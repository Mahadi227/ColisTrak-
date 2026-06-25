-- ColisTrak Database Schema

-- --------------------------------------------------------
-- 1. Core & Identity (RBAC & Multi-Agency)
-- --------------------------------------------------------

-- Agencies (Agences)
CREATE TABLE agencies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    code VARCHAR(20) UNIQUE NOT NULL,
    address TEXT,
    city VARCHAR(50),
    country VARCHAR(50),
    phone VARCHAR(20),
    email VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Roles
CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) UNIQUE NOT NULL, -- e.g., super_admin, admin, mini_admin, chef_agence, agent, receptionist, magasinier, chauffeur, client
    description VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Permissions
CREATE TABLE permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) UNIQUE NOT NULL, -- e.g., 'create_parcel', 'manage_users'
    description VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Role-Permissions (RBAC link)
CREATE TABLE role_permissions (
    role_id INT NOT NULL,
    permission_id INT NOT NULL,
    PRIMARY KEY (role_id, permission_id),
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
);

-- Users
CREATE TABLE users (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    agency_id INT NULL, -- Nullable for super_admins or general clients
    role_id INT NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
    last_login_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (agency_id) REFERENCES agencies(id) ON DELETE SET NULL,
    FOREIGN KEY (role_id) REFERENCES roles(id)
);
CREATE INDEX idx_users_agency ON users(agency_id);

-- --------------------------------------------------------
-- 2. Warehousing & Logistics
-- --------------------------------------------------------

-- Warehouses
CREATE TABLE warehouses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    agency_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    address TEXT,
    capacity_m3 DECIMAL(10,2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (agency_id) REFERENCES agencies(id) ON DELETE CASCADE
);

-- Storage Zones (e.g., Transit, Fragile, Cold Storage)
CREATE TABLE storage_zones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    warehouse_id INT NOT NULL,
    name VARCHAR(50) NOT NULL,
    type VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (warehouse_id) REFERENCES warehouses(id) ON DELETE CASCADE
);

-- Storage Slots (Exact bins/shelves within a zone)
CREATE TABLE storage_slots (
    id INT AUTO_INCREMENT PRIMARY KEY,
    zone_id INT NOT NULL,
    name VARCHAR(50) NOT NULL,
    status ENUM('available', 'reserved', 'damaged') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (zone_id) REFERENCES storage_zones(id) ON DELETE CASCADE
);

-- Parcels
CREATE TABLE parcels (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    tracking_number VARCHAR(50) UNIQUE NOT NULL,
    sender_id BIGINT NOT NULL, -- Client who sent it
    receiver_name VARCHAR(100) NOT NULL,
    receiver_phone VARCHAR(20) NOT NULL,
    receiver_address TEXT NOT NULL,
    origin_agency_id INT NOT NULL,
    destination_agency_id INT NOT NULL,
    current_agency_id INT NULL,
    current_warehouse_id INT NULL,
    current_zone_id INT NULL,
    current_slot_id INT NULL,
    weight_kg DECIMAL(8,2) NOT NULL,
    volume_m3 DECIMAL(8,2),
    status ENUM('pending', 'received_at_agency', 'in_transit', 'arrived_at_destination', 'out_for_delivery', 'delivered', 'returned', 'lost') DEFAULT 'pending',
    declared_value DECIMAL(12,2),
    notes TEXT,
    image_path VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id),
    FOREIGN KEY (origin_agency_id) REFERENCES agencies(id),
    FOREIGN KEY (destination_agency_id) REFERENCES agencies(id),
    FOREIGN KEY (current_agency_id) REFERENCES agencies(id),
    FOREIGN KEY (current_warehouse_id) REFERENCES warehouses(id),
    FOREIGN KEY (current_zone_id) REFERENCES storage_zones(id),
    FOREIGN KEY (current_slot_id) REFERENCES storage_slots(id)
);
CREATE INDEX idx_parcel_tracking ON parcels(tracking_number);
CREATE INDEX idx_parcel_status ON parcels(status);

-- Parcel Tracking History
CREATE TABLE parcel_tracking_history (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    parcel_id BIGINT NOT NULL,
    agency_id INT NULL,
    handled_by BIGINT NULL, -- User who updated the status
    status ENUM('pending', 'received_at_agency', 'in_transit', 'arrived_at_destination', 'out_for_delivery', 'delivered', 'returned', 'lost') NOT NULL,
    location_desc VARCHAR(255),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (parcel_id) REFERENCES parcels(id) ON DELETE CASCADE,
    FOREIGN KEY (agency_id) REFERENCES agencies(id),
    FOREIGN KEY (handled_by) REFERENCES users(id)
);

-- --------------------------------------------------------
-- 3. Fleet & Transport Missions
-- --------------------------------------------------------

-- Vehicles
CREATE TABLE vehicles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    agency_id INT NOT NULL,
    registration_number VARCHAR(20) UNIQUE NOT NULL,
    type VARCHAR(50), -- e.g., Truck, Van, Motorcycle
    capacity_kg DECIMAL(10,2),
    capacity_m3 DECIMAL(10,2),
    status ENUM('available', 'in_transit', 'maintenance', 'out_of_service') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (agency_id) REFERENCES agencies(id)
);

-- Transport Missions
CREATE TABLE transport_missions (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    reference VARCHAR(50) UNIQUE NOT NULL,
    vehicle_id INT NOT NULL,
    driver_id BIGINT NOT NULL, -- User with role 'chauffeur'
    origin_agency_id INT NOT NULL,
    destination_agency_id INT NOT NULL,
    status ENUM('scheduled', 'in_progress', 'completed', 'cancelled') DEFAULT 'scheduled',
    departure_time DATETIME NULL,
    estimated_arrival_time DATETIME NULL,
    actual_arrival_time DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id),
    FOREIGN KEY (driver_id) REFERENCES users(id),
    FOREIGN KEY (origin_agency_id) REFERENCES agencies(id),
    FOREIGN KEY (destination_agency_id) REFERENCES agencies(id)
);

-- Manifests (Parcels assigned to a mission)
CREATE TABLE mission_parcels (
    mission_id BIGINT NOT NULL,
    parcel_id BIGINT NOT NULL,
    loaded_at TIMESTAMP NULL,
    unloaded_at TIMESTAMP NULL,
    status ENUM('pending', 'loaded', 'unloaded', 'missing') DEFAULT 'pending',
    PRIMARY KEY (mission_id, parcel_id),
    FOREIGN KEY (mission_id) REFERENCES transport_missions(id) ON DELETE CASCADE,
    FOREIGN KEY (parcel_id) REFERENCES parcels(id) ON DELETE CASCADE
);

-- GPS Tracking (Vehicle Location History)
CREATE TABLE vehicle_locations (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    vehicle_id INT NOT NULL,
    mission_id BIGINT NULL,
    latitude DECIMAL(10,8) NOT NULL,
    longitude DECIMAL(11,8) NOT NULL,
    speed_kmh DECIMAL(5,2),
    recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE,
    FOREIGN KEY (mission_id) REFERENCES transport_missions(id) ON DELETE CASCADE
);
CREATE INDEX idx_vehicle_location_time ON vehicle_locations(vehicle_id, recorded_at);

-- --------------------------------------------------------
-- 4. Incidents, Pricing & Notifications
-- --------------------------------------------------------

-- Incident Management
CREATE TABLE incidents (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    reference VARCHAR(50) UNIQUE NOT NULL,
    reported_by BIGINT NOT NULL,
    mission_id BIGINT NULL,
    vehicle_id INT NULL,
    parcel_id BIGINT NULL,
    type ENUM('accident', 'breakdown', 'lost_parcel', 'damaged_parcel', 'delay', 'other') NOT NULL,
    severity ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
    description TEXT NOT NULL,
    status ENUM('open', 'investigating', 'resolved', 'closed') DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (reported_by) REFERENCES users(id),
    FOREIGN KEY (mission_id) REFERENCES transport_missions(id),
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id),
    FOREIGN KEY (parcel_id) REFERENCES parcels(id)
);

-- Pricing Tariffs (Dynamic Pricing)
CREATE TABLE pricing_tariffs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    origin_agency_id INT NOT NULL,
    destination_agency_id INT NOT NULL,
    base_price DECIMAL(10,2) NOT NULL,
    price_per_kg DECIMAL(10,2) NOT NULL,
    price_per_m3 DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (origin_agency_id) REFERENCES agencies(id),
    FOREIGN KEY (destination_agency_id) REFERENCES agencies(id),
    UNIQUE(origin_agency_id, destination_agency_id)
);

-- Notifications
CREATE TABLE notifications (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type VARCHAR(50), -- e.g., 'parcel_update', 'mission_assigned', 'system_alert'
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE INDEX idx_notifications_user ON notifications(user_id, is_read);
