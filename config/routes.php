<?php

declare(strict_types=1);

use App\Controller\AuthController;
use App\Controller\HomeController;
use App\Middleware\AuthMiddleware;
use App\Middleware\GuestMiddleware;
use App\Core\Router;

/** @var Router $router */

$router->get('/', [HomeController::class, 'index']);

$router->middleware([GuestMiddleware::class])
    ->get('/login', [AuthController::class, 'login']);

$router->middleware([GuestMiddleware::class])
    ->post('/login', [AuthController::class, 'authenticate']);

$router->get('/logout', [AuthController::class, 'logout']);

$router->middleware([AuthMiddleware::class])
    ->get('/dashboard', [HomeController::class, 'dashboard']);
