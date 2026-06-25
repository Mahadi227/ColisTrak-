<?php

declare(strict_types=1);

/**
 * ColisTrak — Front Controller
 * Point d'entrée HTTP unique
 */

$app = require dirname(__DIR__) . '/bootstrap/app.php';

$app->run();
