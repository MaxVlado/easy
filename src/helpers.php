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
    $token = $_POST['_csrf'] ?? '';

    if (!$token || $token !== ($_SESSION['_csrf'] ?? null)) {
        http_response_code(419);
        (Response::html('CSRF token mismatch', 419))->send();
        exit;
    }
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
