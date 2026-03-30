<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Database;
use App\Core\Pagination;
use App\Core\QueryBuilder;

class PostRepository
{
    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        return (new QueryBuilder())
            ->table('posts')
            ->where('id', '=', $id)
            ->first();
    }

    /** @return array<string, mixed>|null */
    public function findVisibleBySlug(string $slug): ?array
    {
        $row = (new QueryBuilder())
            ->table('posts')
            ->where('slug', '=', $slug)
            ->where('is_visible', '=', 1)
            ->first();

        return $row;
    }

    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        $qb = (new QueryBuilder())
            ->table('posts')
            ->where('slug', '=', $slug);

        if ($exceptId !== null) {
            $qb->where('id', '!=', $exceptId);
        }

        return $qb->first() !== null;
    }

    public function paginateVisible(int $perPage = 10): Pagination
    {
        return (new QueryBuilder())
            ->table('posts')
            ->where('is_visible', '=', 1)
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    public function paginateAll(int $perPage = 15): Pagination
    {
        return (new QueryBuilder())
            ->table('posts')
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $ok = (new QueryBuilder())->table('posts')->insert($data);

        if (!$ok) {
            throw new \RuntimeException('Не удалось создать запись');
        }

        return (int) Database::pdo()->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        $qb = (new QueryBuilder())->table('posts')->where('id', '=', $id);

        return $qb->update($data);
    }

    public function delete(int $id): bool
    {
        return (new QueryBuilder())
            ->table('posts')
            ->where('id', '=', $id)
            ->delete();
    }
}
