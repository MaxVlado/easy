<?php

declare(strict_types=1);

namespace App\Core;

class BaseController
{
    protected function view(string $view, array $data = []): void
    {
        View::render($view, $data);
    }

    protected function adminView(string $view, array $data = []): void
    {
        View::render($view, $data, 'layouts/admin');
    }

    protected function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }

    protected function back(): void
    {
        $url = $_SERVER['HTTP_REFERER'] ?? '/';
        $this->redirect($url);
    }

    protected function session(string $key, mixed $value = null): mixed
    {
        if ($value !== null) {
            $_SESSION[$key] = $value;
        }

        return $_SESSION[$key] ?? null;
    }
}
