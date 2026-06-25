<?php
require 'config/database.php';
try {
    $db = Database::connect();
    
    $db->exec("
    CREATE TABLE IF NOT EXISTS warehouses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        agency_id INT NOT NULL,
        name VARCHAR(100) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (agency_id) REFERENCES agencies(id) ON DELETE CASCADE
    );
    ");

    $db->exec("
    CREATE TABLE IF NOT EXISTS storage_zones (
        id INT AUTO_INCREMENT PRIMARY KEY,
        warehouse_id INT NOT NULL,
        name VARCHAR(50) NOT NULL,
        type ENUM('receiving', 'dispatch', 'long_term', 'quarantine') DEFAULT 'receiving',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (warehouse_id) REFERENCES warehouses(id) ON DELETE CASCADE
    );
    ");

    $db->exec("
    CREATE TABLE IF NOT EXISTS storage_slots (
        id INT AUTO_INCREMENT PRIMARY KEY,
        zone_id INT NOT NULL,
        name VARCHAR(50) NOT NULL,
        status ENUM('available', 'reserved', 'damaged') DEFAULT 'available',
        FOREIGN KEY (zone_id) REFERENCES storage_zones(id) ON DELETE CASCADE
    );
    ");

    // Fix parcels if missing current_slot_id
    try {
        $db->exec("ALTER TABLE parcels ADD COLUMN current_slot_id INT NULL AFTER current_agency_id");
        $db->exec("ALTER TABLE parcels ADD FOREIGN KEY (current_slot_id) REFERENCES storage_slots(id) ON DELETE SET NULL");
    } catch(Exception $e) { } // Ignore if already exists

    // Fix parcels if missing image_path
    try {
        $db->exec("ALTER TABLE parcels ADD COLUMN image_path VARCHAR(255) NULL AFTER status");
    } catch(Exception $e) { } // Ignore if already exists

    echo "Tables created successfully.\n";
} catch(Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
