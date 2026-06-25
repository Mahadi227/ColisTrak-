<?php
require_once __DIR__ . '/config/database.php';

try {
    $db = Database::connect();
    
    // Add columns
    $db->exec("ALTER TABLE agencies ADD COLUMN type ENUM('hub', 'branch', 'partner') DEFAULT 'branch' AFTER name");
    $db->exec("ALTER TABLE agencies ADD COLUMN parent_agency_id INT NULL AFTER type");
    
    // Add foreign key
    $db->exec("ALTER TABLE agencies ADD CONSTRAINT fk_agency_parent FOREIGN KEY (parent_agency_id) REFERENCES agencies(id) ON DELETE SET NULL");

    echo "Database schema patched successfully.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
