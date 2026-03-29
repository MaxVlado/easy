<?php

declare(strict_types=1);

namespace App\Core;

use Exception;
use ReflectionClass;

class Container implements ContainerInterface
{
    /** @var array<string, mixed> */
    protected array $bindings = [];

    /** @var array<string, mixed|null> */
    protected array $instances = [];

    public function bind(string $id, mixed $concrete): void
    {
        $this->bindings[$id] = $concrete;
    }

    public function singleton(string $id, mixed $concrete): void
    {
        $this->bindings[$id] = $concrete;
        $this->instances[$id] = null;
    }

    public function get(string $id): mixed
    {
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

    protected function resolve(string $id): mixed
    {
        if (isset($this->bindings[$id])) {
            $concrete = $this->bindings[$id];

            if ($concrete instanceof \Closure) {
                return $concrete($this);
            }

            if (is_string($concrete) && class_exists($concrete)) {
                return $this->resolve($concrete);
            }

            return $concrete;
        }

        if (!class_exists($id)) {
            throw new Exception("Class {$id} not found");
        }

        $reflection = new ReflectionClass($id);

        if (!$reflection->isInstantiable()) {
            throw new Exception("Class {$id} is not instantiable");
        }

        $constructor = $reflection->getConstructor();

        if (!$constructor) {
            return new $id();
        }

        $dependencies = [];

        foreach ($constructor->getParameters() as $param) {
            $type = $param->getType();

            if (!$type instanceof \ReflectionNamedType || $type->isBuiltin()) {
                throw new Exception("Cannot resolve parameter {$param->getName()}");
            }

            $dependencies[] = $this->get($type->getName());
        }

        return $reflection->newInstanceArgs($dependencies);
    }
}
