<?php

declare(strict_types=1);

use App\Core\Response;

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf'];
}

function verify_csrf(): void
{
    if (!csrf_valid()) {
        http_response_code(419);
        (Response::html('CSRF token mismatch', 419))->send();
        exit;
    }
}

function csrf_valid(): bool
{
    $token = $_POST['_csrf'] ?? '';

    return $token !== '' && $token === ($_SESSION['_csrf'] ?? null);
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Базовый путь админки из config/app.php (например `/admin`). */
function admin_path(string $suffix = ''): string
{
    $app = require dirname(__DIR__) . '/config/app.php';
    $base = trim((string) ($app['admin_path'] ?? 'admin'), '/');
    $suffix = trim($suffix, '/');

    return $suffix === '' ? '/' . $base : '/' . $base . '/' . $suffix;
}
