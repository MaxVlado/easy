<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\UserRepository;

class AuthService
{
    public function __construct(
        protected UserRepository $users,
    ) {
    }

    public function attempt(string $email, string $password): bool
    {
        $user = $this->users->findByEmail($email);

        if ($user === null) {
            return false;
        }

        if (!password_verify($password, (string) $user['password'])) {
            return false;
        }

        $_SESSION['user_id'] = (int) $user['id'];

        return true;
    }

    public function user(): ?int
    {
        return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    }

    public function check(): bool
    {
        return !empty($_SESSION['user_id']);
    }

    public function logout(): void
    {
        unset($_SESSION['user_id']);
    }
}
