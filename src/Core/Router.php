<?php

declare(strict_types=1);

namespace App\Core;

use InvalidArgumentException;
use ReflectionMethod;

class Router
{
    /** @var array<string, list<array{uri: string, action: mixed, middleware: list<class-string>}> */
    protected array $routes = [];

    /** @var list<class-string> */
    protected array $middleware = [];

    public function __construct(
        protected Container $container,
    ) {
    }

    public function get(string $uri, mixed $action): void
    {
        $this->addRoute('GET', $uri, $action);
    }

    public function post(string $uri, mixed $action): void
    {
        $this->addRoute('POST', $uri, $action);
    }

    public function put(string $uri, mixed $action): void
    {
        $this->addRoute('PUT', $uri, $action);
    }

    public function delete(string $uri, mixed $action): void
    {
        $this->addRoute('DELETE', $uri, $action);
    }

    /** @param list<class-string> $middleware */
    public function middleware(array $middleware): self
    {
        $this->middleware = $middleware;

        return $this;
    }

    protected function addRoute(string $method, string $uri, mixed $action): void
    {
        $this->routes[$method][] = [
            'uri' => $this->normalize($uri),
            'action' => $action,
            'middleware' => $this->middleware,
        ];
        $this->middleware = [];
    }

    public function dispatch(string $method, string $uri): void
    {
        $uri = $this->normalize(parse_url($uri, PHP_URL_PATH) ?: '/');
        $method = strtoupper($method);

        foreach ($this->routes[$method] ?? [] as $route) {
            $paramNames = [];
            $pattern = $this->convertToRegex($route['uri'], $paramNames);

            if (preg_match($pattern, $uri, $matches)) {
                array_shift($matches);
                /** @var array<string, string> $params */
                $params = array_combine($paramNames, $matches) ?: [];

                $request = $this->container->get(Request::class)->withRouteParams($params);

                $destination = fn (Request $req) => $this->callAction($route['action'], $params, $req);

                $result = $this->runMiddlewareStack(
                    $route['middleware'],
                    $destination,
                    $request,
                );

                $this->emit($result);

                return;
            }
        }

        $this->emit(Response::html('<h1>404 Not Found</h1>', 404));
    }

    protected function emit(mixed $result): void
    {
        if ($result instanceof Response) {
            $result->send();
            return;
        }

        if ($result !== null && $result !== '') {
            echo $result;
        }
    }

    /**
     * @param list<class-string> $middlewares
     * @param callable(Request): mixed $destination
     */
    protected function runMiddlewareStack(array $middlewares, callable $destination, Request $request): mixed
    {
        $pipeline = array_reduce(
            array_reverse($middlewares),
            static function (callable $next, string $middleware): callable {
                return static function (Request $req) use ($middleware, $next) {
                    $instance = new $middleware();

                    return $instance->handle($req, $next);
                };
            },
            $destination,
        );

        return $pipeline($request);
    }

    protected function callAction(mixed $action, array $params, Request $request): mixed
    {
        if (is_callable($action) && !is_array($action)) {
            return $action($request, ...array_values($params));
        }

        if (!is_array($action)) {
            throw new InvalidArgumentException('Invalid route action');
        }

        [$class, $method] = $action;
        $controller = $this->container->get($class);

        $ref = new ReflectionMethod($controller, $method);
        $args = [];

        foreach ($ref->getParameters() as $param) {
            $type = $param->getType();
            $name = $param->getName();

            if ($type instanceof \ReflectionNamedType && !$type->isBuiltin()) {
                $typeName = $type->getName();
                if ($typeName === Request::class) {
                    $args[] = $request;
                } else {
                    $args[] = $this->container->get($typeName);
                }

                continue;
            }

            if (array_key_exists($name, $params)) {
                $val = $params[$name];
                if ($type instanceof \ReflectionNamedType && $type->isBuiltin()) {
                    $tn = $type->getName();
                    if ($tn === 'int' && is_numeric($val)) {
                        $args[] = (int) $val;
                    } elseif ($tn === 'float' && is_numeric($val)) {
                        $args[] = (float) $val;
                    } elseif ($tn === 'bool') {
                        $args[] = filter_var($val, FILTER_VALIDATE_BOOLEAN);
                    } else {
                        $args[] = $val;
                    }
                } else {
                    $args[] = $val;
                }
            } elseif ($param->isDefaultValueAvailable()) {
                $args[] = $param->getDefaultValue();
            } else {
                $args[] = null;
            }
        }

        return $controller->{$method}(...$args);
    }

    protected function convertToRegex(string $uri, ?array &$paramNames = null): string
    {
        $paramNames = [];
        $pattern = preg_replace_callback('/\{(\w+)\}/', static function (array $matches) use (&$paramNames): string {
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
