<?php
require 'config/database.php';
try { 
    $db = Database::connect(); 
    $code = 'AG-' . strtoupper(substr(md5(uniqid()), 0, 4)); 
    $stmt = $db->prepare("INSERT INTO agencies (name, code, type, parent_agency_id, address, city, country) VALUES ('Test3', :code, 'hub', NULL, NULL, 'Test City', NULL)"); 
    $stmt->execute(['code'=>$code]); 
    echo 'Success'; 
} catch(Exception $e) { 
    echo $e->getMessage(); 
}
