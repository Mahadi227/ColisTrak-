<?php

declare(strict_types=1);

/**
 * ColisTrak — Bootstrap application
 */

define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('CONFIG_PATH', ROOT_PATH . '/config');
define('STORAGE_PATH', ROOT_PATH . '/storage');
define('VIEW_PATH', APP_PATH . '/Views');

$autoload = ROOT_PATH . '/vendor/autoload.php';
if (!is_file($autoload)) {
    http_response_code(500);
    exit(
        'ColisTrak: dependencies not installed. Run: composer install' . PHP_EOL
        . 'See: https://getcomposer.org/download'
    );
}

require $autoload;

$dotenv = Dotenv\Dotenv::createImmutable(ROOT_PATH);
$dotenv->safeLoad();

$config = [
    'app'       => require CONFIG_PATH . '/app.php',
    'database'  => require CONFIG_PATH . '/database.php',
    'auth'      => require CONFIG_PATH . '/auth.php',
];

date_default_timezone_set($config['app']['timezone']);

$jwtSecret = $config['auth']['jwt_secret'] ?? '';
$insecureSecrets = ['insecure-dev-secret', 'change-me-to-a-random-64-character-secret-key', ''];
if (($config['app']['env'] ?? 'local') === 'production' && in_array($jwtSecret, $insecureSecrets, true)) {
    http_response_code(500);
    exit('ColisTrak: JWT_SECRET must be set to a strong random value in production.');
}

return new App\Core\Application($config);
