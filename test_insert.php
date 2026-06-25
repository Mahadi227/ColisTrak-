<?php
require 'config/database.php';
try { 
    $db = Database::connect(); 
    $stmt = $db->prepare("INSERT INTO agencies (name, code, type, parent_agency_id, address, city, country) VALUES ('Test', 'TEST1234', 'hub', NULL, NULL, 'Test City', NULL)"); 
    $stmt->execute(); 
    echo 'Success'; 
} catch(Exception $e) { 
    echo $e->getMessage(); 
}
