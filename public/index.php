<?php

declare(strict_types=1);

session_start();

require dirname(__DIR__) . '/vendor/autoload.php';

$app = require dirname(__DIR__) . '/config/app.php';

$container = new App\Core\Container();
$container->singleton(App\Core\Request::class, static fn () => App\Core\Request::createFromGlobals());

$dbConfig = require dirname(__DIR__) . '/config/database.php';

try {
    App\Core\Database::connect($dbConfig);
} catch (Throwable $e) {
    if ($app['debug']) {
        throw $e;
    }
    App\Core\Logger::error($e->getMessage());
    http_response_code(500);
    echo '500 Server Error';
    exit;
}

$router = new App\Core\Router($container);

require dirname(__DIR__) . '/config/routes.php';

$request = $container->get(App\Core\Request::class);

try {
    $router->dispatch($request->method, (string) ($request->server['REQUEST_URI'] ?? '/'));
} catch (Throwable $e) {
    if ($app['debug']) {
        throw $e;
    }
    App\Core\Logger::error($e->getMessage());
    http_response_code(500);
    echo '500 Server Error';
}
