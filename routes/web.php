<?php

declare(strict_types=1);

/**
 * Web routes — staff UI + portail public
 * Implémentation complète : Étape 13 (Backend)
 */

use App\Core\Router;

/** @var Router $router */

// Auth (guest)
// $router->get('/login', [LoginController::class, 'show']);
// $router->post('/login', [LoginController::class, 'login']);

// Portail public
// $router->get('/track', [TrackingController::class, 'index']);

// Admin (auth + RBAC)
// $router->group(['prefix' => '/admin', 'middleware' => ['web', 'auth']], function () use ($router) {
//     $router->get('/dashboard', [DashboardController::class, 'index']);
// });
