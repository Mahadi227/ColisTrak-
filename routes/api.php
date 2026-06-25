<?php

declare(strict_types=1);

/**
 * API routes — /api/v1/*
 * Implémentation complète : Étape 15 (API)
 */

use App\Core\Router;

/** @var Router $router */

// $router->group(['prefix' => '/api/v1', 'middleware' => ['api']], function () use ($router) {
//     $router->post('/auth/login', [AuthController::class, 'login']);
//
//     $router->group(['middleware' => ['jwt']], function () use ($router) {
//         $router->get('/parcels', [ParcelController::class, 'index']);
//     });
// });
