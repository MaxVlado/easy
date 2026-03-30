<?php

declare(strict_types=1);

use App\Controller\Admin\DashboardController;
use App\Controller\Admin\PostController;
use App\Controller\Admin\UploadController;
use App\Controller\AuthController;
use App\Controller\BlogController;
use App\Controller\HomeController;
use App\Core\Router;
use App\Middleware\AuthMiddleware;
use App\Middleware\GuestMiddleware;

/** @var Router $router */

$router->get('/', [HomeController::class, 'index']);

$router->get('/blog', [BlogController::class, 'index']);
$router->get('/blog/{slug}', [BlogController::class, 'show']);

$router->middleware([GuestMiddleware::class])
    ->get('/login', [AuthController::class, 'login']);

$router->middleware([GuestMiddleware::class])
    ->post('/login', [AuthController::class, 'authenticate']);

$router->get('/logout', [AuthController::class, 'logout']);

$router->middleware([AuthMiddleware::class])
    ->get('/dashboard', [HomeController::class, 'dashboard']);

$router->middleware([AuthMiddleware::class])
    ->get(admin_path(''), [DashboardController::class, 'home']);

$router->middleware([AuthMiddleware::class])
    ->get(admin_path('posts/create'), [PostController::class, 'create']);

$router->middleware([AuthMiddleware::class])
    ->get(admin_path('posts/{id}/edit'), [PostController::class, 'edit']);

$router->middleware([AuthMiddleware::class])
    ->post(admin_path('posts/{id}/delete'), [PostController::class, 'destroy']);

$router->middleware([AuthMiddleware::class])
    ->post(admin_path('posts/{id}/edit'), [PostController::class, 'update']);

$router->middleware([AuthMiddleware::class])
    ->post(admin_path('posts'), [PostController::class, 'store']);

$router->middleware([AuthMiddleware::class])
    ->get(admin_path('posts'), [PostController::class, 'index']);

$router->middleware([AuthMiddleware::class])
    ->post(admin_path('upload'), [UploadController::class, 'image']);
