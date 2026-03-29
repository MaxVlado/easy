<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\QueryBuilder;

class UserRepository
{
    /** @return array<string, mixed>|null */
    public function findByEmail(string $email): ?array
    {
        return (new QueryBuilder())
            ->table('users')
            ->where('email', '=', $email)
            ->first();
    }
}
