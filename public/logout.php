<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap/autoload.php';

use App\Security\SecurityKernel;

SecurityKernel::guest();

require_once __DIR__ . '/../app/Core/Auth.php';

use App\Session\SessionManager;

SessionManager::start();

$auth = new Auth();
$auth->logout();

SessionManager::sendNoCacheHeaders();

header('Location: ' . Auth::url('login.php?logged_out=1'));
exit;
