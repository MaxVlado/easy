<?php

declare(strict_types=1);

namespace App\Core\Filters;

use App\Core\QueryBuilder;

interface FilterInterface
{
    public function apply(QueryBuilder $query, mixed $value): void;
}
