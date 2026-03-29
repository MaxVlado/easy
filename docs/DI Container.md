# DI Container (минимальный, но правильный)

---

## Цель

* убрать `new` из кода
* управлять зависимостями
* внедрять сервисы автоматически

---

## Контракт (необязательно, но полезно)

```php
<?php

namespace App\Core;

interface ContainerInterface
{
    public function get(string $id);
    public function has(string $id): bool;
}
```

---

## Container.php

```php
<?php

namespace App\Core;

use ReflectionClass;
use Exception;

class Container implements ContainerInterface
{
    protected array $bindings = [];
    protected array $instances = [];

    public function bind(string $id, $concrete): void
    {
        $this->bindings[$id] = $concrete;
    }

    public function singleton(string $id, $concrete): void
    {
        $this->bindings[$id] = $concrete;
        $this->instances[$id] = null;
    }

    public function get(string $id)
    {
        // singleton instance
        if (array_key_exists($id, $this->instances) && $this->instances[$id] !== null) {
            return $this->instances[$id];
        }

        $object = $this->resolve($id);

        if (array_key_exists($id, $this->instances)) {
            $this->instances[$id] = $object;
        }

        return $object;
    }

    public function has(string $id): bool
    {
        return isset($this->bindings[$id]) || class_exists($id);
    }

    protected function resolve(string $id)
    {
        // binding
        if (isset($this->bindings[$id])) {
            $concrete = $this->bindings[$id];

            if (is_callable($concrete)) {
                return $concrete($this);
            }

            return $concrete;
        }

        // auto-resolve class
        if (!class_exists($id)) {
            throw new Exception("Class {$id} not found");
        }

        $reflection = new ReflectionClass($id);

        if (!$reflection->isInstantiable()) {
            throw new Exception("Class {$id} is not instantiable");
        }

        $constructor = $reflection->getConstructor();

        if (!$constructor) {
            return new $id;
        }

        $dependencies = [];

        foreach ($constructor->getParameters() as $param) {
            $type = $param->getType();

            if (!$type) {
                throw new Exception("Cannot resolve parameter {$param->getName()}");
            }

            $dependencies[] = $this->get($type->getName());
        }

        return $reflection->newInstanceArgs($dependencies);
    }
}
```

---

## 2. Интеграция в Router

### Обновить Router

```php
protected Container $container;

public function __construct(Container $container)
{
    $this->container = $container;
}
```

---

### Обновить callAction()

```php
protected function callAction($action, array $params)
{
    if (is_array($action)) {
        [$class, $method] = $action;

        $controller = $this->container->get($class);

        return call_user_func_array([$controller, $method], $params);
    }

    return call_user_func_array($action, $params);
}
```

---

## 3. Использование в index.php

```php
$container = new \App\Core\Container();

$container->singleton(\App\Core\Database::class, function () {
    $config = require __DIR__ . '/../config/database.php';
    return \App\Core\Database::connect($config);
});

$router = new \App\Core\Router($container);
```

---

## 4. Авто-внедрение зависимостей

### Пример сервиса

```php
class UserService
{
    public function __construct(
        protected UserRepository $repo
    ) {}
}
```

---

### Контроллер

```php
class UserController extends BaseController
{
    public function __construct(
        protected UserService $service
    ) {}

    public function index()
    {
        $users = $this->service->all();
        return $this->view('users/index', compact('users'));
    }
}
```

👉 Container сам создаст:

* UserController
* UserService
* UserRepository

---

## 5. Примеры bind

### Интерфейс → реализация

```php
$container->bind(
    UserRepositoryInterface::class,
    UserRepository::class
);
```

---

### Сложная зависимость

```php
$container->bind(AuthService::class, function ($c) {
    return new AuthService(
        $c->get(UserRepository::class)
    );
});
```

---

## 6. Singleton пример

```php
$container->singleton(Logger::class, function () {
    return new Logger('/storage/logs/app.log');
});
```

---

## 7. Улучшение: Method injection (опционально)

👉 Чтобы внедрять зависимости прямо в методы:

```php
public function store(Request $request, UserService $service)
```

Нужно:

```php
protected function callAction($action, array $params)
{
    [$class, $method] = $action;

    $controller = $this->container->get($class);

    $reflection = new \ReflectionMethod($controller, $method);

    $dependencies = [];

    foreach ($reflection->getParameters() as $param) {
        $type = $param->getType();

        if ($type && !$type->isBuiltin()) {
            $dependencies[] = $this->container->get($type->getName());
        } else {
            $dependencies[] = $params[$param->getName()] ?? null;
        }
    }

    return $reflection->invokeArgs($controller, $dependencies);
}
```

---

## 8. Итог

Теперь у тебя есть:

* DI Container (auto-resolve)
* Constructor injection
* Singleton / bind
* Интеграция с Router
* (опционально) Method injection

---

## Коротко

Ты получил:

👉 полноценный DI слой уровня фреймворка

Без:

* сложной конфигурации
* XML/YAML
* магии

---

## Важное ограничение

* нет scoped lifecycle
* нет autowire кеша
* нет compile container

👉 Но для твоей задачи этого достаточно

---

## Финальный результат

Теперь вся система:

* Router
* Middleware
* Controller
* View
* Validator
* Database
* DI Container

👉 = минимальный собственный framework

---


