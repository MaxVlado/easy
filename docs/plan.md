# ТЗ: Веб-приложение на чистом PHP + Vanilla JS (обновлённая версия)

---

## Контекст

Разработка веб-приложения без использования фреймворков.

Цель:

* минимальные зависимости
* простой деплой
* предсказуемая архитектура
* контроль над всем стеком
* расширяемость без переписывания

---

## Ограничения

Запрещено:

* PHP-фреймворки
* JS-фреймворки (React, Vue и т.д.)
* сложные сборщики

Допускается:

* Composer (опционально)
* небольшие standalone-библиотеки

---

## Стек

| Слой     | Технология              |
| -------- | ----------------------- |
| Backend  | PHP 8+                  |
| Frontend | HTML + CSS + Vanilla JS |
| Шаблоны  | PHP                     |
| БД       | MySQL / PostgreSQL      |
| HTTP     | Nginx / Apache          |

---

## Архитектура

Упрощённый MVC + Service + Repository + Core слой.

---

## Структура проекта

```
/public
  index.php

/src
  /Controller
  /Service
  /Repository
  /Middleware
  /Core
    Router.php
    Request.php
    Response.php
    View.php
    Container.php
    Database.php
    QueryBuilder.php
    Pagination.php
    Validator.php
    Logger.php
    Flash.php

/config
  routes.php
  database.php
  app.php

/views
  layouts/
  pages/
  partials/

/storage
  logs/
```

---

## Точка входа

`/public/index.php`

Ответственность:

* запуск session
* инициализация Container
* подключение конфигов
* подключение БД
* регистрация роутов
* запуск Router

---

## DI Container

Минимальный контейнер:

* auto-resolve через Reflection
* bind / singleton
* внедрение зависимостей в контроллеры

Пример:

```php
$container->bind(UserRepositoryInterface::class, UserRepository::class);
```

---

## Роутинг

```php
$router->get('/users', [UserController::class, 'index']);
$router->post('/users', [UserController::class, 'store']);
```

Требования:

* GET / POST / PUT / DELETE
* параметры (`/users/{id}`)
* middleware
* 404 fallback
* интеграция с DI контейнером

---

## Middleware

Контракт:

```php
handle($request, $next)
```

Реализация:

* AuthMiddleware
* GuestMiddleware

Pipeline выполняется внутри Router.

---

## Request / Response

### Request

* GET / POST / FILES
* method
* route params

---

### Response

* HTML
* JSON
* redirect
* status code

---

## Контроллеры

Тонкий слой.

```php
class UserController
{
    public function index()
    {
        // только orchestration
    }
}
```

Запрещено:

* бизнес-логика
* SQL

---

## View Engine

Реализовать:

* layouts
* sections (`start/end/yield`)
* partials

Без сторонних шаблонизаторов.

---

## Database

* PDO
* один connection (singleton)

---

## QueryBuilder

Минимальный fluent API:

```php
->table('users')
->where('active', '=', 1)
->orderBy('id', 'desc')
->paginate(10);
```

---

## Pagination

Объект Pagination:

* data
* currentPage
* lastPage
* total

Функционал:

* LIMIT / OFFSET
* генерация страниц
* prev / next

---

## Сортировка

```php
->allowedSorts(['id','name'])
->applySortingFromRequest()
```

Требования:

* whitelist полей
* asc / desc
* защита от SQL-инъекций

---

## Фильтры

Через классы:

```php
->filters([
  'active' => ActiveFilter::class
])
->applyFiltersFromRequest()
```

Требования:

* изоляция логики
* масштабируемость
* отсутствие if-логики в контроллере

---

## Repository слой

Отвечает за:

* работу с QueryBuilder
* SQL

---

## Service слой

Отвечает за:

* бизнес-логику
* координацию репозиториев

---

## Валидация

```php
$validator->validate($data, [
  'email' => 'required|email'
]);
```

Правила:

* required
* email
* min / max

---

## Сессии и авторизация

* session_start()
* хранение user_id

AuthService:

* login
* logout
* check

---

## CSRF защита

* генерация токена
* hidden input
* проверка на POST

---

## Flash сообщения

```php
Flash::set('success', 'Saved');
Flash::get('success');
```

---

## Логирование

```php
Logger::error($message);
```

Хранение:

```
/storage/logs/app.log
```

---

## Обработка ошибок

* 404
* 500

---

## Frontend

Только Vanilla JS:

* fetch
* события
* простая динамика

---

## Безопасность

Обязательно:

* htmlspecialchars
* CSRF
* валидация
* whitelist сортировки

---

## Конфигурация

```
/config
  app.php
  database.php
  routes.php
```

---

## Деплой

* без сборки
* загрузка файлов
* web root → /public

---

## Что НЕ входит

* ORM
* очереди
* события
* сложный DI
* WebSockets

---

## Что добавлено (по сравнению с базовой версией)

* DI Container
* Pagination
* Sorting
* Filters
* QueryBuilder
* View Engine (sections)

---

## Критерии качества

* нет бизнес-логики в контроллерах
* нет SQL в view
* фильтры вынесены в классы
* сортировка безопасна
* слабая связанность

---

## Итог

Система:

👉 минимальный кастомный PHP-фреймворк

С балансом:

* контроль
* простота
* расширяемость

Без:

* лишней абстракции
* скрытой магии


