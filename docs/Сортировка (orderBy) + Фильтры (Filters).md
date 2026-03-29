# Сортировка (orderBy) + Фильтры (Filters)

---

## 1. Сортировка (orderBy)

### Цель

* сортировка по колонкам
* поддержка asc/desc
* защита от SQL-инъекций

---

## Обновление QueryBuilder

### Добавить свойства

```php
protected ?string $orderBy = null;
protected string $orderDirection = 'asc';
protected array $allowedSorts = [];
```

---

### Разрешённые поля (важно!)

```php
public function allowedSorts(array $fields): self
{
    $this->allowedSorts = $fields;
    return $this;
}
```

---

### orderBy()

```php
public function orderBy(string $field, string $direction = 'asc'): self
{
    // защита
    if (!in_array($field, $this->allowedSorts)) {
        return $this;
    }

    $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';

    $this->orderBy = $field;
    $this->orderDirection = $direction;

    return $this;
}
```

---

### Применение из запроса

```php
public function applySortingFromRequest(): self
{
    $field = $_GET['sort'] ?? null;
    $direction = $_GET['dir'] ?? 'asc';

    if ($field) {
        $this->orderBy($field, $direction);
    }

    return $this;
}
```

---

### Добавить в SQL (в get() и paginate())

```php
if ($this->orderBy) {
    $sql .= " ORDER BY {$this->orderBy} {$this->orderDirection}";
}
```

---

## Использование

```php
$users = (new QueryBuilder())
    ->table('users')
    ->allowedSorts(['id', 'name', 'email', 'created_at'])
    ->applySortingFromRequest()
    ->paginate(10);
```

---

## View (ссылки)

```php
<a href="?sort=name&dir=asc">Name ↑</a>
<a href="?sort=name&dir=desc">Name ↓</a>
```

---

## 2. Фильтры (Filters)

---

## Цель

* фильтрация по параметрам
* масштабируемость
* чистый код

---

## Подход: Filter классы

---

## FilterInterface

```php
<?php

namespace App\Core\Filters;

use App\Core\QueryBuilder;

interface FilterInterface
{
    public function apply(QueryBuilder $query, $value): void;
}
```

---

## Пример фильтра

### ActiveFilter.php

```php
class ActiveFilter implements FilterInterface
{
    public function apply(QueryBuilder $query, $value): void
    {
        if ($value !== null) {
            $query->where('active', '=', (int)$value);
        }
    }
}
```

---

### RoleFilter.php

```php
class RoleFilter implements FilterInterface
{
    public function apply(QueryBuilder $query, $value): void
    {
        if ($value) {
            $query->where('role_id', '=', $value);
        }
    }
}
```

---

## Добавить в QueryBuilder

```php
protected array $filters = [];
```

---

### registerFilters()

```php
public function filters(array $filters): self
{
    $this->filters = $filters;
    return $this;
}
```

---

### applyFilters()

```php
public function applyFiltersFromRequest(): self
{
    foreach ($this->filters as $key => $filterClass) {
        $value = $_GET[$key] ?? null;

        if ($value === null || $value === '') {
            continue;
        }

        $filter = new $filterClass;
        $filter->apply($this, $value);
    }

    return $this;
}
```

---

## Использование

```php
$users = (new QueryBuilder())
    ->table('users')
    ->filters([
        'active' => ActiveFilter::class,
        'role'   => RoleFilter::class,
    ])
    ->applyFiltersFromRequest()
    ->paginate(10);
```

---

## View (пример)

```php
<form method="GET">
    <select name="active">
        <option value="">All</option>
        <option value="1">Active</option>
        <option value="0">Inactive</option>
    </select>

    <select name="role">
        <option value="">All roles</option>
        <option value="1">Admin</option>
    </select>

    <button type="submit">Filter</button>
</form>
```

---

## 3. Комбинация (вместе)

```php
$users = (new QueryBuilder())
    ->table('users')
    ->allowedSorts(['id', 'name', 'email'])
    ->filters([
        'active' => ActiveFilter::class,
    ])
    ->applyFiltersFromRequest()
    ->applySortingFromRequest()
    ->paginate(10);
```

---

## 4. Важные моменты

### 1. Безопасность

✔ сортировка только через whitelist
✔ фильтры через классы

---

### 2. Расширяемость

Можно легко добавить:

* DateRangeFilter
* SearchFilter
* LikeFilter

---

### 3. Не смешивать

❌ не писать:

```php
if ($_GET['active']) { ... }
```

✔ только через Filter классы

---

## Итог

Ты получил:

* orderBy с защитой
* динамическую сортировку
* фильтры через классы
* масштабируемую систему

---

## Коротко

Это уже:

👉 уровень нормального админ-фреймворка
без лишней сложности
