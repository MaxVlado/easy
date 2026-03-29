# Pagination (минимальная, но правильная реализация)

---

## Цель

* ограничение выборки (LIMIT/OFFSET)
* общее количество записей (COUNT)
* генерация ссылок (prev/next/pages)

---

## 1. Pagination класс

---

## Pagination.php

```php
<?php

namespace App\Core;

class Pagination
{
    public int $currentPage;
    public int $perPage;
    public int $total;
    public int $lastPage;
    public array $data;

    public function __construct(array $data, int $total, int $perPage, int $currentPage)
    {
        $this->data = $data;
        $this->total = $total;
        $this->perPage = $perPage;
        $this->currentPage = $currentPage;
        $this->lastPage = (int) ceil($total / $perPage);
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

    public function pages(): array
    {
        return range(1, $this->lastPage);
    }
}
```

---

## 2. Обновление QueryBuilder

Добавить свойства:

```php
protected ?int $limit = null;
protected ?int $offset = null;
```

---

### limit()

```php
public function limit(int $limit): self
{
    $this->limit = $limit;
    return $this;
}
```

---

### offset()

```php
public function offset(int $offset): self
{
    $this->offset = $offset;
    return $this;
}
```

---

## 3. Метод paginate()

```php
public function paginate(int $perPage = 15): \App\Core\Pagination
{
    $page = (int)($_GET['page'] ?? 1);
    $page = max($page, 1);

    // COUNT
    $countSql = "SELECT COUNT(*) FROM {$this->table}";

    if ($this->where) {
        $countSql .= " WHERE " . implode(' AND ', $this->where);
    }

    $stmt = Database::pdo()->prepare($countSql);
    $stmt->execute($this->bindings);
    $total = (int) $stmt->fetchColumn();

    // DATA
    $offset = ($page - 1) * $perPage;

    $this->limit($perPage)->offset($offset);

    $dataSql = "SELECT * FROM {$this->table}";

    if ($this->where) {
        $dataSql .= " WHERE " . implode(' AND ', $this->where);
    }

    $dataSql .= " LIMIT {$this->limit} OFFSET {$this->offset}";

    $stmt = Database::pdo()->prepare($dataSql);
    $stmt->execute($this->bindings);

    $data = $stmt->fetchAll();

    return new \App\Core\Pagination($data, $total, $perPage, $page);
}
```

---

## 4. Использование

```php
$users = (new QueryBuilder())
    ->table('users')
    ->where('active', '=', 1)
    ->paginate(10);
```

---

## 5. В контроллере

```php
return $this->view('users/index', [
    'users' => $users
]);
```

---

## 6. View (pagination UI)

```php
<?php if ($users->hasPages()): ?>

<div class="pagination">

    <?php if ($users->hasPrev()): ?>
        <a href="?page=<?= $users->prevPage() ?>">←</a>
    <?php endif; ?>

    <?php foreach ($users->pages() as $page): ?>
        <a href="?page=<?= $page ?>"
           style="<?= $page == $users->currentPage ? 'font-weight:bold' : '' ?>">
            <?= $page ?>
        </a>
    <?php endforeach; ?>

    <?php if ($users->hasNext()): ?>
        <a href="?page=<?= $users->nextPage() ?>">→</a>
    <?php endif; ?>

</div>

<?php endif; ?>
```

---

## 7. Минимальные улучшения (рекомендуется)

### 1. Сохранение query параметров

```php
$query = $_GET;
$query['page'] = $page;

$url = '?' . http_build_query($query);
```

---

### 2. Ограничение количества страниц

```php
public function pages(int $window = 5): array
{
    $start = max(1, $this->currentPage - $window);
    $end = min($this->lastPage, $this->currentPage + $window);

    return range($start, $end);
}
```

---

### 3. Защита от больших значений

```php
$perPage = min($perPage, 100);
```

---

## Итог

Ты получил:

* paginate() в QueryBuilder
* Pagination объект
* UI генерацию

---

## Коротко

Это:

👉 80% функционала пагинации Laravel
без усложнения

---


