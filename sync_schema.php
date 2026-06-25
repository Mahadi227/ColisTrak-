<?php
require 'config/database.php';
try {
    $db = Database::connect();
    $schema = file_get_contents('database/schema.sql');
    
    // Replace CREATE TABLE with CREATE TABLE IF NOT EXISTS
    $schema = str_replace('CREATE TABLE', 'CREATE TABLE IF NOT EXISTS', $schema);
    
    // Execute
    $db->exec($schema);
    echo "Schema executed safely.\n";
} catch(Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
