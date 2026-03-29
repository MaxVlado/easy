<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Filters\FilterInterface;
use InvalidArgumentException;

class QueryBuilder
{
    protected string $table = '';

    /** @var list<string> */
    protected array $where = [];

    /** @var list<mixed> */
    protected array $bindings = [];

    protected ?string $orderBy = null;

    protected string $orderDirection = 'asc';

    /** @var list<string> */
    protected array $allowedSorts = [];

    /** @var array<string, class-string<FilterInterface>> */
    protected array $filters = [];

    protected ?int $limit = null;

    protected ?int $offset = null;

    public function table(string $table): self
    {
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $table)) {
            throw new InvalidArgumentException('Invalid table name');
        }

        $this->table = $table;

        return $this;
    }

    public function where(string $field, string $operator, mixed $value): self
    {
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $field)) {
            throw new InvalidArgumentException('Invalid field name');
        }

        $this->where[] = "`{$field}` {$operator} ?";
        $this->bindings[] = $value;

        return $this;
    }

    public function allowedSorts(array $fields): self
    {
        $this->allowedSorts = $fields;

        return $this;
    }

    public function orderBy(string $field, string $direction = 'asc'): self
    {
        if ($this->allowedSorts !== [] && !in_array($field, $this->allowedSorts, true)) {
            return $this;
        }

        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $field)) {
            return $this;
        }

        $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';

        $this->orderBy = $field;
        $this->orderDirection = $direction;

        return $this;
    }

    public function applySortingFromRequest(): self
    {
        $field = $_GET['sort'] ?? null;
        $direction = $_GET['dir'] ?? 'asc';

        if (is_string($field) && $field !== '') {
            $this->orderBy($field, is_string($direction) ? $direction : 'asc');
        }

        return $this;
    }

    /**
     * @param array<string, class-string<FilterInterface>> $filters
     */
    public function filters(array $filters): self
    {
        $this->filters = $filters;

        return $this;
    }

    public function applyFiltersFromRequest(): self
    {
        foreach ($this->filters as $key => $filterClass) {
            $value = $_GET[$key] ?? null;

            if ($value === null || $value === '') {
                continue;
            }

            $filter = new $filterClass();

            if (!$filter instanceof FilterInterface) {
                throw new InvalidArgumentException('Filter must implement FilterInterface');
            }

            $filter->apply($this, $value);
        }

        return $this;
    }

    public function limit(int $limit): self
    {
        $this->limit = $limit;

        return $this;
    }

    public function offset(int $offset): self
    {
        $this->offset = $offset;

        return $this;
    }

    /** @return list<array<string, mixed>> */
    public function get(): array
    {
        $sql = $this->buildSelectSql();

        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($this->bindings);

        return $stmt->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function first(): ?array
    {
        $this->limit(1);
        $rows = $this->get();

        return $rows[0] ?? null;
    }

    public function insert(array $data): bool
    {
        if ($data === []) {
            return false;
        }

        $fields = array_keys($data);
        foreach ($fields as $f) {
            if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', (string) $f)) {
                throw new InvalidArgumentException('Invalid field name');
            }
        }

        $quoted = '`' . implode('`,`', $fields) . '`';
        $placeholders = implode(',', array_fill(0, count($data), '?'));

        $sql = "INSERT INTO `{$this->table}` ({$quoted}) VALUES ({$placeholders})";

        return Database::pdo()->prepare($sql)->execute(array_values($data));
    }

    public function update(array $data): bool
    {
        if ($data === []) {
            return false;
        }

        $sets = [];
        $bindings = [];
        foreach ($data as $field => $value) {
            if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', (string) $field)) {
                throw new InvalidArgumentException('Invalid field name');
            }
            $sets[] = "`{$field}` = ?";
            $bindings[] = $value;
        }

        $sql = 'UPDATE `' . $this->table . '` SET ' . implode(', ', $sets);
        if ($this->where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $this->where);
        }

        $bindings = [...$bindings, ...$this->bindings];

        return Database::pdo()->prepare($sql)->execute($bindings);
    }

    public function delete(): bool
    {
        $sql = 'DELETE FROM `' . $this->table . '`';
        if ($this->where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $this->where);
        }

        return Database::pdo()->prepare($sql)->execute($this->bindings);
    }

    public function paginate(int $perPage = 15): Pagination
    {
        $perPage = min(max($perPage, 1), 100);
        $page = (int) ($_GET['page'] ?? 1);
        $page = max($page, 1);

        $countSql = 'SELECT COUNT(*) FROM `' . $this->table . '`';
        if ($this->where !== []) {
            $countSql .= ' WHERE ' . implode(' AND ', $this->where);
        }

        $stmt = Database::pdo()->prepare($countSql);
        $stmt->execute($this->bindings);
        $total = (int) $stmt->fetchColumn();

        $offset = ($page - 1) * $perPage;

        $savedLimit = $this->limit;
        $savedOffset = $this->offset;
        $this->limit = null;
        $this->offset = null;

        $dataSql = $this->buildSelectSql();

        $this->limit = $savedLimit;
        $this->offset = $savedOffset;

        $dataSql .= ' LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset;

        $stmt = Database::pdo()->prepare($dataSql);
        $stmt->execute($this->bindings);
        /** @var array<int, array<string, mixed>> $data */
        $data = $stmt->fetchAll();

        return new Pagination($data, $total, $perPage, $page);
    }

    protected function buildSelectSql(): string
    {
        if ($this->table === '') {
            throw new InvalidArgumentException('Table not set');
        }

        $sql = 'SELECT * FROM `' . $this->table . '`';

        if ($this->where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $this->where);
        }

        if ($this->orderBy !== null) {
            $sql .= ' ORDER BY `' . $this->orderBy . '` ' . $this->orderDirection;
        }

        if ($this->limit !== null) {
            $sql .= ' LIMIT ' . (int) $this->limit;
        }

        if ($this->offset !== null) {
            $sql .= ' OFFSET ' . (int) $this->offset;
        }

        return $sql;
    }
}
