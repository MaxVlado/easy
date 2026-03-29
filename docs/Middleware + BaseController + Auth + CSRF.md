# Продолжение: Middleware + BaseController + Auth + CSRF

---

## 1. Middleware

### Цель

* проверка доступа
* выполнение логики до контроллера

---

## Контракт Middleware

```php
<?php

namespace App\Core;

interface MiddlewareInterface
{
    public function handle($request, callable $next);
}
```

---

## Обновление Router (поддержка middleware)

Добавить в Router:

```php
protected array $middleware = [];

public function middleware(array $middleware): self
{
    $this->middleware = $middleware;
    return $this;
}

protected function addRoute(string $method, string $uri, $action): void
{
    $this->routes[$method][] = [
        'uri' => $this->normalize($uri),
        'action' => $action,
        'middleware' => $this->middleware,
    ];

    $this->middleware = [];
}
```

---

## Выполнение middleware

В `dispatch()` заменить вызов:

```php
return $this->runMiddlewareStack(
    $route['middleware'],
    fn() => $this->callAction($route['action'], $params)
);
```

---

## Метод runMiddlewareStack

```php
protected function runMiddlewareStack(array $middlewares, callable $destination)
{
    $pipeline = array_reduce(
        array_reverse($middlewares),
        fn($next, $middleware) => function ($request) use ($middleware, $next) {
            $instance = new $middleware;
            return $instance->handle($request, $next);
        },
        $destination
    );

    return $pipeline($_REQUEST);
}
```

---

## 2. AuthMiddleware

```php
<?php

namespace App\Middleware;

use App\Core\MiddlewareInterface;

class AuthMiddleware implements MiddlewareInterface
{
    public function handle($request, callable $next)
    {
        if (empty($_SESSION['user_id'])) {
            header('Location: /login');
            exit;
        }

        return $next($request);
    }
}
```

---

## 3. GuestMiddleware

```php
class GuestMiddleware implements MiddlewareInterface
{
    public function handle($request, callable $next)
    {
        if (!empty($_SESSION['user_id'])) {
            header('Location: /');
            exit;
        }

        return $next($request);
    }
}
```

---

## Использование

```php
$router->middleware([AuthMiddleware::class])
       ->get('/dashboard', [DashboardController::class, 'index']);

$router->middleware([GuestMiddleware::class])
       ->get('/login', [AuthController::class, 'login']);
```

---

## 4. BaseController

### Назначение

* общие методы
* работа с view
* редиректы

---

## BaseController.php

```php
<?php

namespace App\Core;

class BaseController
{
    protected function view(string $view, array $data = [])
    {
        extract($data);

        require __DIR__ . "/../../views/{$view}.php";
    }

    protected function redirect(string $url)
    {
        header("Location: {$url}");
        exit;
    }

    protected function back()
    {
        $url = $_SERVER['HTTP_REFERER'] ?? '/';
        $this->redirect($url);
    }

    protected function session(string $key, $value = null)
    {
        if ($value !== null) {
            $_SESSION[$key] = $value;
        }

        return $_SESSION[$key] ?? null;
    }
}
```

---

## 5. CSRF защита

### Генерация токена

```php
function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf'];
}
```

---

## Вставка в форму

```html
<input type="hidden" name="_csrf" value="<?= csrf_token() ?>">
```

---

## Проверка токена

```php
function verify_csrf(): void
{
    $token = $_POST['_csrf'] ?? '';

    if (!$token || $token !== ($_SESSION['_csrf'] ?? null)) {
        http_response_code(419);
        echo 'CSRF token mismatch';
        exit;
    }
}
```

---

## Использование в контроллере

```php
public function store()
{
    verify_csrf();

    // логика
}
```

---

## 6. Auth (простая реализация)

---

## AuthService.php

```php
<?php

namespace App\Service;

class AuthService
{
    public function attempt(string $email, string $password): bool
    {
        // псевдокод
        $user = $this->findUserByEmail($email);

        if (!$user) {
            return false;
        }

        if (!password_verify($password, $user['password'])) {
            return false;
        }

        $_SESSION['user_id'] = $user['id'];

        return true;
    }

    public function user()
    {
        return $_SESSION['user_id'] ?? null;
    }

    public function check(): bool
    {
        return !empty($_SESSION['user_id']);
    }

    public function logout(): void
    {
        unset($_SESSION['user_id']);
    }

    protected function findUserByEmail(string $email)
    {
        // через Repository
    }
}
```

---

## 7. Пример AuthController

```php
class AuthController extends BaseController
{
    public function login()
    {
        return $this->view('auth/login');
    }

    public function authenticate()
    {
        verify_csrf();

        $auth = new AuthService();

        if (!$auth->attempt($_POST['email'], $_POST['password'])) {
            return $this->back();
        }

        return $this->redirect('/dashboard');
    }

    public function logout()
    {
        (new AuthService())->logout();
        return $this->redirect('/login');
    }
}
```

---

## Итог

Теперь у тебя есть:

* Router с middleware pipeline
* Middleware (auth/guest)
* BaseController
* CSRF защита
* Базовая авторизация

👉 Это уже полноценный минимальный backend без фреймворка


