<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\PostRepository;

class PostService
{
    public function __construct(
        protected PostRepository $posts,
    ) {
    }

    public function paginatePublic(int $perPage = 10): \App\Core\Pagination
    {
        return $this->posts->paginateVisible($perPage);
    }

    /** @return array<string, mixed>|null */
    public function findPublicBySlug(string $slug): ?array
    {
        return $this->posts->findVisibleBySlug($slug);
    }

    public function paginateAdmin(int $perPage = 15): \App\Core\Pagination
    {
        return $this->posts->paginateAll($perPage);
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        return $this->posts->findById($id);
    }

    /**
     * @param array<string, mixed> $input
     * @return array{errors: array<string, list<string>>, id?: int}
     */
    public function create(array $input, int $userId): array
    {
        $title = trim((string) ($input['title'] ?? ''));
        $slugInput = trim((string) ($input['slug'] ?? ''));
        $content = (string) ($input['content'] ?? '');
        $isVisible = !empty($input['is_visible']);
        $metaTitle = trim((string) ($input['meta_title'] ?? ''));
        $metaDescription = trim((string) ($input['meta_description'] ?? ''));

        $errors = [];

        if ($title === '') {
            $errors['title'][] = 'Укажите заголовок';
        }

        if ($content === '') {
            $errors['content'][] = 'Укажите текст записи';
        }

        if ($errors !== []) {
            return ['errors' => $errors];
        }

        $slug = $slugInput !== ''
            ? $this->ensureUniqueSlug($this->normalizeSlug($slugInput))
            : $this->ensureUniqueSlug($this->slugFromTitle($title));

        $row = [
            'user_id' => $userId,
            'title' => $title,
            'slug' => $slug,
            'content' => $content,
            'is_visible' => $isVisible ? 1 : 0,
            'meta_title' => $metaTitle === '' ? null : $metaTitle,
            'meta_description' => $metaDescription === '' ? null : $metaDescription,
        ];

        $id = $this->posts->create($row);

        return ['errors' => [], 'id' => $id];
    }

    /**
     * @param array<string, mixed> $input
     * @return array{errors: array<string, list<string>>}
     */
    public function update(int $id, array $input): array
    {
        $existing = $this->posts->findById($id);

        if ($existing === null) {
            return ['errors' => ['id' => ['Запись не найдена']]];
        }

        $title = trim((string) ($input['title'] ?? ''));
        $slugInput = trim((string) ($input['slug'] ?? ''));
        $content = (string) ($input['content'] ?? '');
        $isVisible = !empty($input['is_visible']);
        $metaTitle = trim((string) ($input['meta_title'] ?? ''));
        $metaDescription = trim((string) ($input['meta_description'] ?? ''));

        $errors = [];

        if ($title === '') {
            $errors['title'][] = 'Укажите заголовок';
        }

        if ($content === '') {
            $errors['content'][] = 'Укажите текст записи';
        }

        if ($errors !== []) {
            return ['errors' => $errors];
        }

        $slug = $slugInput !== ''
            ? $this->ensureUniqueSlug($this->normalizeSlug($slugInput), $id)
            : $this->ensureUniqueSlug($this->slugFromTitle($title), $id);

        $row = [
            'title' => $title,
            'slug' => $slug,
            'content' => $content,
            'is_visible' => $isVisible ? 1 : 0,
            'meta_title' => $metaTitle === '' ? null : $metaTitle,
            'meta_description' => $metaDescription === '' ? null : $metaDescription,
        ];

        $this->posts->update($id, $row);

        return ['errors' => []];
    }

    public function delete(int $id): bool
    {
        $existing = $this->posts->findById($id);

        if ($existing === null) {
            return false;
        }

        return $this->posts->delete($id);
    }

    public function normalizeSlug(string $s): string
    {
        $s = mb_strtolower(trim($s));
        $s = preg_replace('/[^\p{L}\p{N}]+/u', '-', $s) ?? '';
        $s = trim($s, '-');

        return $s !== '' ? $s : 'post';
    }

    public function slugFromTitle(string $title): string
    {
        return $this->normalizeSlug($title);
    }

    public function ensureUniqueSlug(string $slug, ?int $exceptId = null): string
    {
        $base = $slug;
        $n = 1;

        while ($this->posts->slugExists($slug, $exceptId)) {
            $slug = $base . '-' . $n;
            $n++;
        }

        return $slug;
    }
}
