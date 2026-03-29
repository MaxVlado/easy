<?php

declare(strict_types=1);

namespace App\Core;

class Pagination
{
    public int $currentPage;
    public int $perPage;
    public int $total;
    public int $lastPage;
    /** @var array<int, array<string, mixed>> */
    public array $data;

    /** @param array<int, array<string, mixed>> $data */
    public function __construct(array $data, int $total, int $perPage, int $currentPage)
    {
        $this->data = $data;
        $this->total = $total;
        $this->perPage = $perPage;
        $this->currentPage = $currentPage;
        $this->lastPage = max(1, (int) ceil($total / $perPage));
    }

    public function hasPages(): bool
    {
        return $this->lastPage > 1;
    }

    public function hasNext(): bool
    {
        return $this->currentPage < $this->lastPage;
    }

    public function hasPrev(): bool
    {
        return $this->currentPage > 1;
    }

    public function nextPage(): int
    {
        return min($this->currentPage + 1, $this->lastPage);
    }

    public function prevPage(): int
    {
        return max($this->currentPage - 1, 1);
    }

    /** @return list<int> */
    public function pages(?int $window = null): array
    {
        if ($window === null) {
            return range(1, $this->lastPage);
        }

        $start = max(1, $this->currentPage - $window);
        $end = min($this->lastPage, $this->currentPage + $window);

        return range($start, $end);
    }
}
