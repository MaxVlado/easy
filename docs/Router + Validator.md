# Реализация: Router + Validator (сигнатуры и минимальная логика)

## 1. Router

### Назначение

* регистрация маршрутов
* матчинг URL
* вызов контроллера
* поддержка параметров (`/users/{id}`)

---

## Router.php

```php
<?php

namespace App\Core;

class Router
{
    protected array $routes = [];

    public function get(string $uri, $action): void
    {
        $this->addRoute('GET', $uri, $action);
    }

    public function post(string $uri, $action): void
    {
        $this->addRoute('POST', $uri, $action);
    }

    public function put(string $uri, $action): void
    {
        $this->addRoute('PUT', $uri, $action);
    }

    public function delete(string $uri, $action): void
    {
        $this->addRoute('DELETE', $uri, $action);
    }

    protected function addRoute(string $method, string $uri, $action): void
    {
        $this->routes[$method][] = [
            'uri' => $this->normalize($uri),
            'action' => $action,
        ];
    }

    public function dispatch(string $method, string $uri)
    {
        $uri = $this->normalize($uri);

        foreach ($this->routes[$method] ?? [] as $route) {
            $pattern = $this->convertToRegex($route['uri'], $paramNames);

            if (preg_match($pattern, $uri, $matches)) {
                array_shift($matches);
                $params = array_combine($paramNames, $matches);

                return $this->callAction($route['action'], $params);
            }
        }

        http_response_code(404);
        echo '404 Not Found';
        exit;
    }

    protected function callAction($action, array $params)
    {
        if (is_callable($action)) {
            return call_user_func_array($action, $params);
        }

        if (is_array($action)) {
            [$class, $method] = $action;

            $controller = new $class;

            return call_user_func_array([$controller, $method], $params);
        }

        throw new \Exception('Invalid route action');
    }

    protected function convertToRegex(string $uri, &$paramNames = []): string
    {
        $pattern = preg_replace_callback('/\{(\w+)\}/', function ($matches) use (&$paramNames) {
            $paramNames[] = $matches[1];
            return '([^/]+)';
        }, $uri);

        return '#^' . $pattern . '$#';
    }

    protected function normalize(string $uri): string
    {
        return '/' . trim($uri, '/');
    }
}
```

---

## Пример использования

```php
$router = new Router();

$router->get('/users', [UserController::class, 'index']);
$router->get('/users/{id}', [UserController::class, 'show']);

$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
```

---

## 2. Validator

### Назначение

* проверка входных данных
* возврат ошибок
* простые правила

---

## Validator.php

```php
<?php

namespace App\Core;

class Validator
{
    protected array $errors = [];

    public function validate(array $data, array $rules): bool
    {
        $this->errors = [];

        foreach ($rules as $field => $ruleString) {
            $rulesList = explode('|', $ruleString);

            foreach ($rulesList as $rule) {
                [$ruleName, $param] = $this->parseRule($rule);

                $value = $data[$field] ?? null;

                $method = 'validate' . ucfirst($ruleName);

                if (method_exists($this, $method)) {
                    $this->$method($field, $value, $param);
                }
            }
        }

        return empty($this->errors);
    }

    public function errors(): array
    {
        return $this->errors;
    }

    protected function parseRule(string $rule): array
    {
        if (str_contains($rule, ':')) {
            return explode(':', $rule, 2);
        }

        return [$rule, null];
    }

    protected function addError(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }

    // ===== RULES =====

    protected function validateRequired(string $field, $value): void
    {
        if (is_null($value) || $value === '') {
            $this->addError($field, 'The field is required');
        }
    }

    protected function validateEmail(string $field, $value): void
    {
        if ($value && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->addError($field, 'Invalid email format');
        }
    }

    protected function validateMin(string $field, $value, $param): void
    {
        if ($value && mb_strlen($value) < (int)$param) {
            $this->addError($field, "Minimum length is {$param}");
        }
    }

    protected function validateMax(string $field, $value, $param): void
    {
        if ($value && mb_strlen($value) > (int)$param) {
            $this->addError($field, "Maximum length is {$param}");
        }
    }
}
```

---

## Пример использования

```php
$validator = new Validator();

$isValid = $validator->validate($_POST, [
    'email' => 'required|email',
    'name'  => 'required|min:3|max:50',
]);

if (!$isValid) {
    $errors = $validator->errors();
}
```

---

## Минимальные улучшения (сразу предусмотреть)

### Router

* добавить middleware (через обёртку action)
* поддержка prefix (группы маршрутов)

### Validator

* кастомные сообщения
* правило `confirmed`
* правило `numeric`

---

## Итог

* Router — покрывает базовый HTTP lifecycle
* Validator — покрывает 80% форм

Достаточно для старта без фреймворка
