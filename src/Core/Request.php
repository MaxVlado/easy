<?php

declare(strict_types=1);

namespace App\Core;

class Request
{
    /** @param array<string, mixed> $query */
    /** @param array<string, mixed> $request */
    /** @param array<string, mixed> $files */
    /** @param array<string, mixed> $server */
    /** @param array<string, string> $routeParams */
    public function __construct(
        public array $query,
        public array $request,
        public array $files,
        public array $server,
        public string $method,
        public array $routeParams = [],
    ) {
    }

    public static function createFromGlobals(): self
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($method === 'POST' && isset($_POST['_method'])) {
            $m = strtoupper((string) $_POST['_method']);
            if (in_array($m, ['PUT', 'PATCH', 'DELETE'], true)) {
                $method = $m;
            }
        }

        return new self($_GET, $_POST, $_FILES, $_SERVER, $method);
    }

    public function withRouteParams(array $params): self
    {
        $clone = clone $this;
        $clone->routeParams = $params;

        return $clone;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->request[$key] ?? $this->query[$key] ?? $default;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function getRouteParam(string $key, mixed $default = null): mixed
    {
        return $this->routeParams[$key] ?? $default;
    }
}
