<?php
// C:\xampp\htdocs\dashboard\workstation\ColisTrak\public\logout.php
require_once __DIR__ . '/../app/Core/Auth.php';

$auth = new Auth();
$auth->logout();

header('Location: ' . Auth::url('login.php'));
exit;
