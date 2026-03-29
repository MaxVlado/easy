# Завершение: View Engine + Database + Flash + Query Builder

---

## 1. View Engine (layout + sections)

### Цель

* поддержка layout
* секции как в Blade (`@yield`, `@section`)

---

## View.php (Core)

```php
<?php

namespace App\Core;

class View
{
    protected static array $sections = [];
    protected static array $sectionStack = [];

    public static function render(string $view, array $data = [], string $layout = 'layouts/main')
    {
        extract($data);

        ob_start();
        require __DIR__ . "/../../views/{$view}.php";
        $content = ob_get_clean();

        self::$sections['content'] = $content;

        require __DIR__ . "/../../views/{$layout}.php";
    }

    public static function start(string $name): void
    {
        self::$sectionStack[] = $name;
        ob_start();
    }

    public static function end(): void
    {
        $name = array_pop(self::$sectionStack);
        self::$sections[$name] = ob_get_clean();
    }

    public static function yield(string $name, $default = '')
    {
        echo self::$sections[$name] ?? $default;
    }
}
```

---

## Использование

### layout (`views/layouts/main.php`)

```php
<html>
<head>
    <title><?php \App\Core\View::yield('title', 'App'); ?></title>
</head>
<body>

<?php \App\Core\View::yield('content'); ?>

</body>
</html>
```

---

### page (`views/pages/home.php`)

```php
<?php \App\Core\View::start('title'); ?>
Главная
<?php \App\Core\View::end(); ?>

<h1>Home</h1>
```

---

## Обновление BaseController

```php
protected function view(string $view, array $data = [])
{
    \App\Core\View::render($view, $data);
}
```

---

## 2. Database (PDO)

---

## Database.php

```php
<?php

namespace App\Core;

use PDO;

class Database
{
    protected static ?PDO $pdo = null;

    public static function connect(array $config): PDO
    {
        if (!self::$pdo) {
            self::$pdo = new PDO(
                $config['dsn'],
                $config['username'],
                $config['password'],
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
                ]
            );
        }

        return self::$pdo;
    }

    public static function pdo(): PDO
    {
        return self::$pdo;
    }
}
```

---

## config/database.php

```php
return [
    'dsn' => 'mysql:host=127.0.0.1;dbname=test;charset=utf8mb4',
    'username' => 'root',
    'password' => '',
];
```

---

## 3. Query Builder (минимальный)

---

## QueryBuilder.php

```php
<?php

namespace App\Core;

class QueryBuilder
{
    protected string $table;
    protected array $where = [];
    protected array $bindings = [];

    public function table(string $table): self
    {
        $this->table = $table;
        return $this;
    }

    public function where(string $field, string $operator, $value): self
    {
        $this->where[] = "{$field} {$operator} ?";
        $this->bindings[] = $value;

        return $this;
    }

    public function get(): array
    {
        $sql = "SELECT * FROM {$this->table}";

        if ($this->where) {
            $sql .= " WHERE " . implode(' AND ', $this->where);
        }

        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($this->bindings);

        return $stmt->fetchAll();
    }

    public function first()
    {
        return $this->get()[0] ?? null;
    }

    public function insert(array $data): bool
    {
        $fields = implode(',', array_keys($data));
        $placeholders = implode(',', array_fill(0, count($data), '?'));

        $sql = "INSERT INTO {$this->table} ({$fields}) VALUES ({$placeholders})";

        return Database::pdo()->prepare($sql)->execute(array_values($data));
    }
}
```

---

## Пример

```php
$user = (new QueryBuilder())
    ->table('users')
    ->where('email', '=', 'test@mail.com')
    ->first();
```

---

## 4. Repository пример

```php
class UserRepository
{
    public function findByEmail(string $email)
    {
        return (new QueryBuilder())
            ->table('users')
            ->where('email', '=', $email)
            ->first();
    }
}
```

---

## 5. Flash сообщения

---

## Flash.php

```php
<?php

namespace App\Core;

class Flash
{
    public static function set(string $key, string $message): void
    {
        $_SESSION['_flash'][$key] = $message;
    }

    public static function get(string $key): ?string
    {
        $message = $_SESSION['_flash'][$key] ?? null;
        unset($_SESSION['_flash'][$key]);

        return $message;
    }
}
```

---

## Использование

```php
Flash::set('success', 'Сохранено');
```

```php
<?php if ($msg = \App\Core\Flash::get('success')): ?>
    <div><?= $msg ?></div>
<?php endif; ?>
```

---

## 6. Улучшения QueryBuilder (минимум)

Добавить:

```php
public function update(array $data): bool
public function delete(): bool
public function limit(int $limit): self
```

---

## 7. Финальная сборка (index.php)

```php
session_start();

$config = require __DIR__ . '/../config/database.php';

\App\Core\Database::connect($config);

$router = new \App\Core\Router();

require __DIR__ . '/../config/routes.php';

$router->dispatch($_SERVER['REQUEST_METHOD'], parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
```

---

## Итог

У тебя теперь есть полный минимальный стек:

* Router + middleware pipeline
* Controller слой
* View engine (layout + sections)
* Validator
* Auth + session
* CSRF защита
* Database (PDO)
* Query Builder
* Repository слой
* Flash сообщения

👉 Это полноценный микро-фреймворк без зависимостей

---

## Ограничения системы (осознанно)

* нет DI контейнера
* нет ORM
* нет событий
* нет очередей

---

## Коротко

Ты построил:
👉 упрощённый аналог Laravel (ядро)


